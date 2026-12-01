<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\RajaOngkirService;
use App\Support\Inventory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use RuntimeException;
use Throwable;
use Midtrans\Transaction;

class MidtransController extends Controller
{
    public function getSnapToken(Request $request, RajaOngkirService $ro): JsonResponse
    {
        $data = $request->validate([
            'shipping_type' => 'required|in:delivery,pickup',
            'pickup_time'   => 'nullable|string|max:50',
        ]);

        $user = $request->user();
        $delivery = $data['shipping_type'] === 'delivery';

        // Lepas stok dari percobaan bayar sebelumnya yang ditinggalkan.
        Order::releaseStaleFor($user->id);

        if ($delivery && ! $user->hasAddress()) {
            return response()->json(['message' => 'Lengkapi alamat pengiriman terlebih dahulu.'], 422);
        }

        // Isi order = item keranjang yang tercentang di database, bukan kiriman browser.
        $items = CartItem::where('user_id', $user->id)->where('selected', true)
            ->with('product.productVariants')->get()
            ->filter->isAvailable()->values();

        if ($items->isEmpty()) {
            return response()->json(['message' => 'Tidak ada produk terpilih di keranjang.'], 422);
        }

        try {
            // 1. Ongkir, di luar transaksi karena memanggil API luar.
            $ship = $delivery ? $ro->quoteForCart($user->destination_id, $items) : null;

            // 2. Order + kurangi stok + kosongkan item keranjang, satu transaksi.
            $order = DB::transaction(fn () => $this->createOrder($user, $items, $data, $ship));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ConnectionException) {
            return response()->json(['message' => 'Layanan ongkir tidak dapat dihubungi.'], 502);
        }

        // 3. Snap token, di luar transaksi. Jika gagal, batalkan order dan kembalikan stok.
        try {
            $token = $this->snapToken($order, $user);
        } catch (Throwable $e) {
            report($e);
            $order->cancelAndRestock('cancelled', 'Gagal membuat token pembayaran');

            return response()->json(['message' => 'Gagal menyiapkan pembayaran. Silakan coba lagi.'], 502);
        }

        $order->update(['snap_token' => $token]);

        return response()->json([
            'snap_token' => $token,
            'order_id' => $order->id,
            'order_number' => $order->order_number,
        ]);
    }

    private function createOrder(User $user, Collection $items, array $data, ?array $ship): Order
    {
        // Cek stok ulang dengan baris terkunci, supaya dua pembeli tidak bisa mengambil stok terakhir bersamaan.
        foreach ($items as $i) {
            $product = Product::lockForUpdate()->findOrFail($i->product_id);
            $variant = Inventory::findVariant($product, $i->size, $i->color);
            $stock = $variant
                ? (int) ProductVariant::lockForUpdate()->findOrFail($variant->id)->stock
                : (int) $product->stock;

            if ($i->quantity > $stock) {
                throw new RuntimeException('Stok ' . $product->name . ' tidak mencukupi (tersisa ' . $stock . ').');
            }
        }

        $delivery = $data['shipping_type'] === 'delivery';
        $subtotal = (int) $items->sum(fn ($i) => $i->unitPrice() * $i->quantity);
        $shippingCost = (int) ($ship['cost'] ?? 0);

        $order = Order::create([
            'user_id'           => $user->id,
            'order_number'      => 'UMI-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
            'subtotal'          => $subtotal,
            'shipping_cost'     => $shippingCost,
            'total'             => $subtotal + $shippingCost,
            'shipping_method'   => $data['shipping_type'],
            'address'           => $delivery ? $user->address : null,
            'phone'             => $user->address_phone ?: $user->phone,
            'receiver_name'     => $user->name,
            'area'              => $delivery
                ? $user->destination_label
                : trim('Ambil di toko ' . ($data['pickup_time'] ?? '')),
            'destination_id'    => $delivery ? $user->destination_id : null,
            'courier'           => $ship ? trim($ship['courier'] . ' ' . $ship['service']) : null,
            'shipping_etd'      => $ship['etd'] ?? null,
            'payment_status'    => 'pending',
            'status'            => 'new',
            'midtrans_order_id' => 'UMI-' . Str::uuid(),
        ]);

        foreach ($items as $i) {
            $order->items()->create([
                'product_id'   => $i->product_id,
                'product_name' => $i->product->name,
                'size'         => $i->size,
                'color'        => $i->color,
                'price'        => $i->unitPrice(),
                'quantity'     => $i->quantity,
            ]);

            Inventory::change(
                $i->product, $i->size, $i->color, -$i->quantity,
                'order', '#' . $order->order_number, $user->id
            );
        }

        // Item keranjang sengaja TIDAK dihapus di sini. Baru dibuang setelah pembeli memulai pembayaran
        // (Order::applyMidtransStatus), jadi bila popup ditutup produk masih ada di keranjang.

        return $order->load('items');
    }

    private function snapToken(Order $order, User $user): string
    {
        Config::$serverKey    = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized  = config('midtrans.is_sanitized');
        Config::$is3ds        = config('midtrans.is_3ds');

        // Jumlah semua item_details harus sama dengan gross_amount, jadi ongkir ikut sebagai satu baris.
        $details = $order->items->map(fn ($i) => [
            'id'       => (string) $i->product_id,
            'price'    => (int) $i->price,
            'quantity' => (int) $i->quantity,
            'name'     => Str::limit($i->product_name, 50, ''),
        ])->all();

        if ($order->shipping_cost > 0) {
            $details[] = ['id' => 'ONGKIR', 'price' => (int) $order->shipping_cost, 'quantity' => 1, 'name' => 'Ongkos kirim'];
        }

        return Snap::getSnapToken([
            'transaction_details' => [
                'order_id'     => $order->midtrans_order_id,
                'gross_amount' => (int) $order->total,
            ],
            'item_details'     => $details,
            'customer_details' => array_filter([
                'first_name' => $user->name,
                'email'      => $user->email,
                'phone'      => $order->phone,
            ]),
            'expiry' => ['unit' => 'hours', 'duration' => 24],
        ]);
    }

    public function notification(Request $request): JsonResponse
    {
        $p = $request->all();
        $orderId    = (string) ($p['order_id'] ?? '');
        $statusCode = (string) ($p['status_code'] ?? '');
        $gross      = (string) ($p['gross_amount'] ?? '');
        $signature  = (string) ($p['signature_key'] ?? '');

        $expected = hash('sha512', $orderId . $statusCode . $gross . config('midtrans.server_key'));
        if (! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $order = Order::where('midtrans_order_id', $orderId)->first();
        if (! $order) {
            return response()->json(['ok' => true, 'message' => 'Order tidak dikenal, diabaikan.']);
        }

        // Nominal dari Midtrans harus sama dengan total di database.
        if ((int) round((float) $gross) !== (int) $order->total) {
            return response()->json(['message' => 'Nominal tidak cocok.'], 422);
        }

        $order->applyMidtransStatus(
            (string) ($p['transaction_status'] ?? ''),
            $p['fraud_status'] ?? null,
            $p['payment_type'] ?? null,
        );

        return response()->json(['ok' => true]);
    }

    /** Popup ditutup / halaman ditinggalkan sebelum bayar. Hanya pemilik order. */
    public function abandon(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $abandoned = $order->abandonIfUnpaid();
        $order->refresh();

        return response()->json([
            'abandoned' => $abandoned,
            'payment_status' => $order->payment_status,
            'order_number' => $order->order_number,
        ]);
    }

    /** Cadangan bila webhook tidak sampai (mis. lokal tanpa tunnel). Hanya pemilik order. */
    public function sync(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        Config::$serverKey    = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');

        try {
            $s = (object) Transaction::status($order->midtrans_order_id);
        } catch (Throwable $e) {
            // Belum ada transaksi di Midtrans (popup ditutup sebelum memilih metode) juga berakhir di sini.
            return response()->json(['payment_status' => $order->payment_status]);
        }

        $order->applyMidtransStatus(
            (string) ($s->transaction_status ?? ''),
            $s->fraud_status ?? null,
            $s->payment_type ?? null,
        );

        $order->refresh();

        return response()->json(['payment_status' => $order->payment_status, 'status' => $order->status]);
    }
}