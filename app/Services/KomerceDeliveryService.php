<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien Komerce Delivery/Order API (satu akun dengan RajaOngkir, tapi API key & base URL berbeda dari API ongkir).
 *  - POST /order/api/v1/orders/store    buat order pengiriman -> order_no
 *  - POST /order/api/v1/pickup/request  minta kurir menjemput -> awb (nomor resi resmi dari kurir)
 *
 * Nomor resi TIDAK diketik admin; ia dikembalikan oleh API ini dan disimpan ke orders.tracking_number.
 * Semua kegagalan dilempar sebagai RuntimeException (pesan Indonesia) supaya langsung tampil ke admin.
 */
class KomerceDeliveryService
{
    /** True bila API key Komerce diisi; bila tidak, aplikasi membuat nomor resi sendiri (generateLocal). */
    public function isConfigured(): bool
    {
        return (string) config('services.komerce.api_key') !== '';
    }

    /**
     * Nomor resi buatan aplikasi (BUKAN resi asli kurir, tidak bisa dilacak di situs kurir).
     * Format: KODEKURIR + yymmdd + 6 angka acak, dijamin unik.
     */
    public function generateLocal(Order $order): string
    {
        $code = preg_replace('/[^A-Z]/', '', strtoupper((string) strtok((string) $order->courier, ' '))) ?: 'UMI';

        do {
            $awb = $code . now('Asia/Jakarta')->format('ymd') . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Order::where('tracking_number', $awb)->exists());

        return $awb;
    }

    private function http(): PendingRequest
    {
        $key = (string) config('services.komerce.api_key');

        if ($key === '') {
            throw new RuntimeException('API key Komerce Delivery belum diisi (KOMERCE_DELIVERY_API_KEY di .env).');
        }

        return Http::withHeaders(['x-api-key' => $key])->acceptJson()->timeout(30);
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.komerce.base_url'), '/') . $path;
    }

    /** Respons Komerce kadang HTTP 200 dengan meta.code error, jadi periksa dua-duanya. */
    private function ensureOk($response, string $fallback): void
    {
        $code = (int) ($response->json('meta.code') ?? $response->status());

        if ($code >= 200 && $code < 300) {
            return;
        }

        if (in_array($code, [401, 403], true)) {
            throw new RuntimeException('Layanan kurir menolak API key. Periksa KOMERCE_DELIVERY_API_KEY.');
        }

        throw new RuntimeException($response->json('meta.message') ?: $fallback);
    }

    /**
     * Buat order di Komerce lalu minta penjemputan; kembalikan nomor resi (AWB).
     * Dipanggil sekali per pesanan: bila order_no sudah pernah dibuat, tidak dibuat ulang.
     */
    public function dispatch(Order $order): string
    {
        $order->loadMissing('items', 'user');

        $orderNo = $order->komerce_order_no ?: $this->createOrder($order);

        // Simpan segera: bila permintaan jemput gagal, percobaan berikutnya tidak membuat order ganda.
        if (! $order->komerce_order_no) {
            $order->forceFill(['komerce_order_no' => $orderNo])->save();
        }

        return $this->requestPickup($orderNo);
    }

    private function createOrder(Order $order): string
    {
        $s = Setting::many(['store_name' => 'Umi Store', 'store_address' => '']);
        $admin = User::where('role', 'admin')->orderBy('id')->first();

        $origin = (int) config('services.rajaongkir.origin');
        $destination = (int) ($order->destination_id ?: $order->user?->destination_id);

        if (! $origin) {
            throw new RuntimeException('Asal pengiriman toko belum diatur (RAJAONGKIR_ORIGIN di .env).');
        }
        if (! $destination) {
            throw new RuntimeException('Tujuan pengiriman pesanan ini belum tercatat. Minta pembeli melengkapi alamat.');
        }

        // Kurir di pesanan berformat "JNE CTC": kata pertama = kurir, sisanya = layanan.
        [$courier, $service] = array_pad(explode(' ', trim((string) $order->courier), 2), 2, '');
        if ($courier === '') {
            throw new RuntimeException('Data kurir pesanan ini kosong.');
        }

        $dim = config('services.komerce.default_dimension');
        $fallbackWeight = max(1, (int) config('services.rajaongkir.default_weight', 300));

        $response = $this->http()->post($this->url('/order/api/v1/orders/store'), [
            'order_date' => now()->format('Y-m-d'),
            'brand_name' => $s['store_name'],
            'shipper_name' => $s['store_name'],
            'shipper_phone' => (string) (config('services.komerce.shipper_phone') ?: ($admin?->phone ?? '')),
            'shipper_destination_id' => $origin,
            'shipper_address' => $s['store_address'] ?: (string) config('services.komerce.shipper_address'),
            'shipper_email' => (string) (config('services.komerce.shipper_email') ?: ($admin?->email ?? '')),
            'receiver_name' => (string) $order->receiver_name,
            'receiver_phone' => (string) $order->phone,
            'receiver_destination_id' => $destination,
            'receiver_address' => trim($order->address . ' ' . $order->area),
            'shipping' => strtoupper($courier),
            'shipping_type' => strtoupper($service),
            'payment_method' => 'BANK TRANSFER', // sudah dibayar lewat Midtrans, jadi bukan COD
            'shipping_cost' => (int) $order->shipping_cost,
            'shipping_cashback' => 0,
            'service_fee' => 0,
            'additional_cost' => 0,
            'grand_total' => (int) $order->total,
            'cod_value' => 0,
            'insurance_value' => 0,
            'notes' => 'Pesanan ' . $order->order_number,
            'order_details' => $order->items->map(fn ($i) => [
                'product_name' => $i->product_name,
                'product_variant_name' => implode(' ', array_filter([$i->color, $i->size])) ?: '-',
                'product_price' => (int) $i->price,
                'product_weight' => max(1, (int) ($i->product?->weight ?: $fallbackWeight)),
                'product_width' => (int) ($i->product?->width ?: $dim['width']),
                'product_height' => (int) ($i->product?->height ?: $dim['height']),
                'product_length' => (int) ($i->product?->length ?: $dim['length']),
                'qty' => (int) $i->quantity,
                'subtotal' => (int) $i->price * (int) $i->quantity,
            ])->values()->all(),
        ]);

        $this->ensureOk($response, 'Gagal membuat order pengiriman di kurir.');

        $orderNo = (string) $response->json('data.order_no');
        if ($orderNo === '') {
            throw new RuntimeException('Kurir tidak mengembalikan nomor order. Coba lagi.');
        }

        return $orderNo;
    }

    private function requestPickup(string $orderNo): string
    {
        // Aturan Komerce: jemput minimal 90 menit setelah sekarang. Ambil 95 menit, dibulatkan ke 5 menit.
        $at = now('Asia/Jakarta')->addMinutes(95)->setSecond(0);
        $at = $at->addMinutes((5 - $at->minute % 5) % 5);

        $response = $this->http()->post($this->url('/order/api/v1/pickup/request'), [
            'pickup_date' => $at->format('Y-m-d'),
            'pickup_time' => $at->format('H:i'),
            'pickup_vehicle' => (string) config('services.komerce.pickup_vehicle', 'Motor'),
            'orders' => [['order_no' => $orderNo]],
        ]);

        $this->ensureOk($response, 'Gagal meminta penjemputan kurir.');

        // Komerce membalas meta sukses walau satu order gagal, jadi periksa status per order.
        $row = collect($response->json('data') ?? [])->firstWhere('order_no', $orderNo)
            ?? ($response->json('data.0') ?? []);

        $awb = trim((string) ($row['awb'] ?? ''));

        if (($row['status'] ?? '') !== 'success' || $awb === '') {
            throw new RuntimeException('Kurir belum bisa menjadwalkan penjemputan (resi belum terbit). Coba lagi beberapa saat.');
        }

        return strtoupper($awb);
    }
}