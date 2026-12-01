<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Carbon;

/** Pembantu tampilan halaman pesanan pembeli (format tanggal, rupiah, status). */
class OrderView
{
    private const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public static function tgl(Carbon $d, bool $withTime = true): string
    {
        $d = $d->copy()->timezone('Asia/Jakarta');

        return $d->format('j') . ' ' . self::BULAN[(int) $d->format('n') - 1] . ' ' . $d->format('Y')
            . ($withTime ? ', ' . $d->format('H.i') . ' WIB' : '');
    }

    public static function rp(int|float|null $n): string
    {
        return 'Rp ' . number_format((int) $n, 0, ',', '.');
    }

    public static function metode(?string $m): string
    {
        return match ($m) {
            null, '' => '-',
            'qris' => 'QRIS',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'credit_card' => 'Kartu Kredit/Debit',
            'bank_transfer' => 'Transfer Bank (Virtual Account)',
            'echannel' => 'Mandiri Bill',
            'cstore' => 'Minimarket',
            default => ucwords(str_replace('_', ' ', $m)),
        };
    }

    /** @return array{0:string,1:string,2:int} [label, warna chip, tahap 0-4] */
    public static function status(Order $o): array
    {
        $pickup = $o->shipping_method === 'pickup';

        if ($o->status === 'cancelled') {
            return [in_array($o->payment_status, Order::PAID_STATES, true) ? 'Dibatalkan' : 'Tidak dibayar', 'off', 0];
        }
        if ($o->payment_status !== 'paid') {
            return ['Menunggu pembayaran', 'wait', 0];
        }

        return match ($o->status) {
            'to_pack' => ['Sedang dikemas', 'go', 2],
            'ready' => $pickup ? ['Siap diambil', 'go', 3] : ['Siap dikirim', 'go', 2],
            'shipping' => ['Dalam pengiriman', 'go', 3],
            'done' => ['Selesai', 'done', 4],
            default => ['Menunggu konfirmasi toko', 'go', 1],
        };
    }

    /**
     * Data satu pesanan untuk halaman Profil > Pesanan (kartu + modal detail/ulasan).
     * Status mengikuti papan pesanan admin: new/to_pack/ready = Diproses, shipping = Dikirim, done = Selesai.
     *
     * @return array<string,mixed>
     */
    public static function profile(Order $o): array
    {
        $pickup = $o->shipping_method === 'pickup';
        $reviews = $o->reviews->keyBy('product_id');

        $items = $o->items->map(function ($i) use ($reviews) {
            $r = $reviews->get($i->product_id);

            return [
                'product_id' => (int) $i->product_id,
                'name' => $i->product_name,
                'variant' => collect([$i->color, $i->size ? 'Ukuran ' . $i->size : null])->filter()->implode(' · ') ?: 'Tanpa varian',
                'qty' => (int) $i->quantity,
                'price' => (int) $i->price,
                'price_label' => self::rp($i->price * $i->quantity),
                'unit_label' => self::rp($i->price),
                'image' => $i->product?->image_url ?? asset('polo.jpg'),
                'category' => $i->product?->category,
                'reviewed' => (bool) $r,
                'review' => $r ? [
                    'rating' => (int) $r->rating,
                    'comment' => (string) $r->comment,
                    'date' => self::tgl($r->created_at, false),
                    'photos' => collect($r->photos ?? [])->map(fn ($p) => str_starts_with($p, 'http') ? $p : asset($p))->all(),
                    'reply' => $r->admin_reply,
                ] : null,
            ];
        })->values()->all();

        $allReviewed = count($items) > 0 && collect($items)->every(fn ($i) => $i['reviewed']);

        if ($o->status === 'cancelled') {
            [$kind, $tab, $label] = ['cancelled', 'dibatalkan', 'Dibatalkan'];
        } elseif ($o->status === 'done') {
            [$kind, $tab, $label] = $allReviewed ? ['reviewed', 'selesai', 'Selesai'] : ['done', 'selesai', 'Pesanan Selesai'];
        } elseif ($o->status === 'shipping') {
            [$kind, $tab, $label] = ['shipping', 'dikirim', 'Dikirim'];
        } elseif ($pickup && $o->status === 'ready') {
            // Ambil di toko: tidak ada kurir, pembeli menekan "diterima" setelah barang diambil.
            [$kind, $tab, $label] = ['shipping', 'dikirim', 'Siap Diambil'];
        } else {
            [$kind, $tab, $label] = ['processing', 'diproses', 'Diproses'];
        }

        $note = match ($o->status) {
            'to_pack' => 'Pesanan sedang dikemas di gudang Umi Store',
            'ready' => $pickup ? 'Pesanan siap diambil di toko' : 'Pesanan siap dikirim, menunggu kurir menjemput',
            default => 'Pembayaran diterima, menunggu konfirmasi toko',
        };

        $first = $items[0] ?? null;
        $reviewedItems = collect($items)->where('reviewed', true);

        return [
            'id' => $o->id,
            'number' => $o->order_number,
            'date' => self::tgl($o->created_at),
            'date_sort' => $o->created_at->format('Y-m-d'),
            'kind' => $kind, 'tab' => $tab, 'label' => $label, 'note' => $note,
            'pickup' => $pickup,
            'first' => $first,
            'qty' => (int) collect($items)->sum('qty'),
            'more' => max(0, count($items) - 1),
            'names' => collect($items)->pluck('name')->implode(', '),
            'subtotal' => (int) $o->subtotal, 'subtotal_label' => self::rp($o->subtotal),
            'shipping_label' => $o->shipping_cost > 0 ? self::rp($o->shipping_cost) : 'Gratis',
            'total' => (int) $o->total, 'total_label' => self::rp($o->total),
            'method' => self::metode($o->payment_method),
            'receiver' => $o->receiver_name, 'phone' => $o->phone,
            'address' => $pickup ? 'Diambil langsung di toko' : trim(($o->address ?: '') . "\n" . ($o->area ?: '')),
            'courier' => $o->courier, 'etd' => $o->shipping_etd, 'resi' => $o->tracking_number,
            'items' => $items,
            'pending_review' => collect($items)->where('reviewed', false)->count(),
            'can_return' => ReturnRules::canReturn($o),
            'return_deadline' => ($d = ReturnRules::deadline($o)) ? self::tgl($d, false) : null,
            'return_url' => route('retur.index', ['order' => $o->order_number]),
            'avg_rating' => $reviewedItems->isNotEmpty() ? round($reviewedItems->avg(fn ($i) => $i['review']['rating']), 1) : null,
            'can_cancel' => in_array($o->status, ['new', 'to_pack'], true) && $o->payment_status === 'paid',
            'cancelled_by_request' => $o->status === 'cancelled' && $o->reject_reason === 'request',
            'urls' => [
                'receive' => route('profile.pesanan.receive', $o->id),
                'cancel' => route('profile.pesanan.batal', $o->id),
                'review' => route('profile.pesanan.review', $o->id),
            ],
        ];
    }
}