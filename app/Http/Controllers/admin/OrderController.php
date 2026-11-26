<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Support\AdminFormat;
use App\Support\Inventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Alur status (diisi otomatis oleh pembayaran Midtrans -> admin):
 * new (sudah dibayar, menunggu konfirmasi) -> accept -> to_pack -> "Atur Pengiriman" -> ready
 * -> "Cetak Resi" lalu "Kirim Pesanan" (isi nomor resi dari kurir) -> shipping
 * -> pembeli menekan "Pesanan Diterima" di Profil > Pesanan -> done.
 * Admin juga bisa menolak pesanan baru (new -> cancelled) atau mengoreksi status lewat "Ubah Status".
 *
 * Hanya pesanan yang sudah dibayar (payment_status = paid) yang tampil di papan ini.
 */
class OrderController extends Controller
{
    private const COURIERS = ['jne' => 'JNE Reguler', 'jnt' => 'J&T Express', 'sicepat' => 'SiCepat Reguler', 'gosend' => 'Instant Gosend'];
    private const TABS = [
        'all' => 'Semua Pesanan', 'new' => 'Pesanan Baru', 'to_pack' => 'Perlu Diproses', 'ready' => 'Siap Dikirim',
        'shipping' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan',
    ];
    private const DATES = ['today' => 'Hari Ini', 'yesterday' => 'Kemarin', 'week' => '7 Hari Terakhir', 'month' => '30 Hari Terakhir'];
    private const STATUS = [
        'new' => ['Menunggu Konfirmasi', 'new'], 'to_pack' => ['Perlu Dikemas', 'wait'], 'ready' => ['Siap Dikirim', 'paid'],
        'shipping' => ['Sedang Dikirim', 'ship'], 'done' => ['Selesai', 'done'], 'cancelled' => ['Dibatalkan', 'cancel'],
    ];
    private const REJECT_REASONS = [
        'stock' => 'Stok produk habis / tidak tersedia',
        'address' => 'Alamat pengiriman tidak lengkap / tidak valid',
        'suspect' => 'Pesanan mencurigakan / terindikasi spam',
        'request' => 'Permintaan pembatalan dari pembeli',
        'other' => 'Lainnya',
    ];

    /**
     * Kurir di pesanan berasal dari RajaOngkir sebagai teks bebas (mis. "JNE REG"), bukan kunci tetap.
     * Ambil kunci daftar kurir admin dari kata pertamanya, atau null bila tidak dikenal.
     */
    private function courierKey(?string $courier): ?string
    {
        if (! $courier) {
            return null;
        }
        if (isset(self::COURIERS[$courier])) {
            return $courier;
        }

        $first = strtolower(strtok($courier, ' '));

        return isset(self::COURIERS[$first]) ? $first : null;
    }

    private function base()
    {
        return Order::query()->where('payment_status', 'paid');
    }

    public function index(Request $request)
    {
        $counts = ['all' => $this->base()->count()];
        $byStatus = $this->base()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        foreach (array_keys(self::STATUS) as $key) {
            $counts[$key] = (int) ($byStatus[$key] ?? 0);
        }

        $tab = array_key_exists((string) $request->tab, self::TABS) ? $request->tab : 'all';
        $courier = (string) $request->query('courier');
        $days = ['today' => [0, 0], 'yesterday' => [1, 1], 'week' => [0, 6], 'month' => [0, 29]][(string) $request->query('date')] ?? null;
        $q = ltrim(trim((string) $request->query('q')), '#');

        $orders = $this->base()
            ->with(['user', 'items.product.productPhotos'])
            ->when($tab !== 'all', fn ($query) => $query->where('status', $tab))
            ->when(array_key_exists($courier, self::COURIERS), fn ($query) => $query->where('courier', 'like', $courier . '%'))
            ->when($courier === 'pickup', fn ($query) => $query->where('shipping_method', 'pickup'))
            ->when($days, fn ($query) => $query->whereBetween('created_at', [
                now()->subDays($days[1])->startOfDay(), now()->subDays($days[0])->endOfDay(),
            ]))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('order_number', 'like', "%{$q}%")
                    ->orWhere('tracking_number', 'like', "%{$q}%")
                    ->orWhere('receiver_name', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"));
            }))
            ->latest()
            ->paginate(6)
            ->withQueryString()
            ->through(fn (Order $o) => $this->row($o));

        return view('admin.orders.board', [
            'tabs' => self::TABS, 'couriers' => self::COURIERS, 'dates' => self::DATES,
            'rejectReasons' => self::REJECT_REASONS,
            'statusOptions' => collect(self::STATUS)->except('new')->map(fn ($s) => $s[0])->all(),
            'totalValue' => AdminFormat::rp($this->base()->where('status', '!=', 'cancelled')->sum('total')),
        ] + compact('orders', 'counts', 'tab'));
    }

    /** Halaman detail satu pesanan. */
    public function show(int $order)
    {
        $o = $this->base()->with(['user', 'items.product.productPhotos'])->findOrFail($order);

        return view('admin.orders.detail', [
            'o' => $this->row($o),
            'rejectReason' => $o->status === 'cancelled'
                ? implode(' — ', array_filter([self::REJECT_REASONS[$o->reject_reason] ?? null, $o->reject_note]))
                : null,
        ]);
    }

    /** "Atur Pengiriman": to_pack -> ready. Pesanan ambil di toko tidak butuh kurir. */
    public function ship(Request $request, int $order): RedirectResponse
    {
        $o = $this->base()->with('items')->findOrFail($order);
        $delivery = $o->shipping_method === 'delivery';

        // Kurir dikunci sesuai pilihan sistem saat checkout (ongkirnya sudah dibayar pembeli).
        // Admin hanya diminta memilih bila pesanan lama belum punya data kurir.
        $needsCourier = $delivery && ! $o->courier;

        $data = $request->validate([
            'courier' => [$needsCourier ? 'required' : 'nullable', 'in:' . implode(',', array_keys(self::COURIERS))],
            'resi' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-]+$/'],
        ]);

        if (! in_array($o->status, ['to_pack', 'ready'], true)) {
            return back()->withErrors(['status' => 'Pesanan harus dikonfirmasi dulu sebelum pengiriman diatur.']);
        }

        $courier = $delivery ? ($o->courier ?: $data['courier']) : null;

        $o->forceFill([
            'status' => 'ready',
            'courier' => $courier,
            'tracking_number' => $delivery ? (isset($data['resi']) ? strtoupper($data['resi']) : $o->tracking_number) : null,
            'confirmed_at' => $o->confirmed_at ?? now(),
            'ready_at' => $o->ready_at ?? now(),
        ])->save();

        $via = $delivery ? ' via ' . (self::COURIERS[$courier] ?? $courier) . ' dan ditandai Siap Dikirim' : ' ditandai Siap Diambil di toko';

        return back()->with('success', "Pengiriman #{$o->order_number} diatur{$via}.");
    }

    /** "Kirim Pesanan": ready -> shipping. Nomor resi dari kurir wajib diisi untuk pesanan yang dikirim. */
    public function dispatch(Request $request, int $order): RedirectResponse
    {
        $o = $this->base()->findOrFail($order);

        if ($o->status !== 'ready') {
            return back()->withErrors(['status' => 'Hanya pesanan berstatus Siap Dikirim yang bisa diserahkan ke kurir.']);
        }

        if ($o->shipping_method !== 'delivery') {
            return back()->withErrors(['status' => 'Pesanan ambil di toko tidak dikirim. Pembeli menandainya diterima saat mengambil barang.']);
        }

        $data = $request->validate([
            'resi' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-]+$/'],
        ], [
            'resi.required' => 'Nomor resi wajib diisi sebelum pesanan dikirim.',
            'resi.regex' => 'Nomor resi hanya boleh berisi huruf, angka, dan tanda hubung.',
        ]);

        $o->forceFill([
            'status' => 'shipping',
            'tracking_number' => strtoupper($data['resi']),
            'confirmed_at' => $o->confirmed_at ?? now(),
            'ready_at' => $o->ready_at ?? now(),
            'shipped_at' => now(),
        ])->save();

        return back()->with('success', "Pesanan #{$o->order_number} dikirim dengan resi " . strtoupper($data['resi']) . '. Pembeli kini melihat statusnya "Dikirim".');
    }
    
    public function pickedUp(int $order): RedirectResponse
    {
        $o = $this->base()->findOrFail($order);

        if ($o->shipping_method !== 'pickup' || $o->status !== 'ready') {
            return back()->withErrors(['status' => 'Hanya pesanan ambil di toko berstatus Siap Diambil yang bisa diselesaikan.']);
        }

        $now = now();
        $o->forceFill([
            'status' => 'done',
            'confirmed_at' => $o->confirmed_at ?? $now,
            'ready_at' => $o->ready_at ?? $now,
            'shipped_at' => $o->shipped_at ?? $now,
            'completed_at' => $now,
            'received_at' => $now,
    ])->save();

        return back()->with('success', "Pesanan #{$o->order_number} sudah diambil pembeli dan ditandai Selesai.");
    }

    public function accept(int $order): RedirectResponse
    {
        $o = $this->base()->findOrFail($order);

        if ($o->status !== 'new') {
            return back()->withErrors(['status' => 'Hanya pesanan baru yang bisa diterima.']);
        }

        $o->forceFill(['status' => 'to_pack', 'confirmed_at' => now()])->save();

        return back()->with('success', "Pesanan #{$o->order_number} diterima dan dipindahkan ke status \"Perlu Dikemas\".");
    }

    public function reject(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'reason' => 'required|in:' . implode(',', array_keys(self::REJECT_REASONS)),
            'note' => 'nullable|string|max:255',
        ]);

        $o = $this->base()->with('items.product')->findOrFail($order);

        if ($o->status !== 'new') {
            return back()->withErrors(['status' => 'Hanya pesanan baru yang bisa ditolak.']);
        }

        DB::transaction(function () use ($o, $data) {
            $this->cancel($o, $data['reason'], $data['note'] ?? null);
        });

        return back()->with('success', "Pesanan #{$o->order_number} ditolak: " . self::REJECT_REASONS[$data['reason']]
            . '. Stok sudah dikembalikan. Refund dana ke pembeli perlu diproses manual lewat dashboard Midtrans.');
    }

    public function updateStatus(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(self::STATUS)),
        ]);

        // 'new' hanya bisa dicapai lewat alur pembayaran otomatis, bukan lewat pengubahan status manual.
        if ($data['status'] === 'new') {
            return back()->withErrors(['status' => 'Status "Menunggu Konfirmasi" tidak bisa diatur secara manual.']);
        }

        $o = $this->base()->with('items.product')->findOrFail($order);

        if ($o->status === 'done') {
            return back()->withErrors(['status' => 'Pesanan yang sudah selesai tidak bisa diubah lagi.']);
        }

        if ($o->status === 'cancelled') {
            return back()->withErrors(['status' => 'Pesanan yang sudah dibatalkan tidak bisa diubah statusnya.']);
        }

        DB::transaction(function () use ($o, $data) {
            $status = $data['status'];

            if ($status === 'cancelled') {
                $this->cancel($o, 'other', 'Dibatalkan manual oleh admin');

                return;
            }

            $now = now();
            $stamps = ['status' => $status];
            $chain = ['to_pack' => ['confirmed_at'], 'ready' => ['confirmed_at', 'ready_at'],
                'shipping' => ['confirmed_at', 'ready_at', 'shipped_at'],
                'done' => ['confirmed_at', 'ready_at', 'shipped_at', 'completed_at', 'received_at']][$status];

            foreach ($chain as $col) {
                $stamps[$col] = $o->{$col} ?? $now;
            }

            $o->forceFill($stamps)->save();
        });

        return back()->with('success', "Status pesanan #{$o->order_number} diubah menjadi \"" . self::STATUS[$data['status']][0] . '".');
    }

    /** Batalkan pesanan & kembalikan stok barangnya (hanya sekali, karena status cancelled tidak bisa diubah lagi). */
    private function cancel(Order $o, string $reason, ?string $note): void
    {
        $o->forceFill([
            'status' => 'cancelled', 'reject_reason' => $reason, 'reject_note' => $note, 'cancelled_at' => now(),
        ])->save();

        foreach ($o->items as $item) {
            if ($item->product) {
                Inventory::change(
                    $item->product, $item->size, $item->color, (int) $item->quantity,
                    'order_cancel', '#' . $o->order_number, auth()->id()
                );
            }
        }
    }

    /** Foto sesuai warna yang dipesan; kalau tidak ada, pakai foto sampul produk. */
    private function itemImage($item): ?string
    {
        $match = $item->product?->productPhotos->first(fn ($p) => $item->color && strcasecmp((string) $p->label, $item->color) === 0);

        return $match ? Product::photoUrl($match->path) : $item->product?->cover_url;
    }

    private function row(Order $o): array
    {
        $first = $o->items->first();
        $variant = fn ($i) => implode(', ', array_filter([$i->size, $i->color])) ?: '-';
        $status = array_key_exists($o->status, self::STATUS) ? $o->status : 'new';
        $buyer = $o->receiver_name ?: ($o->user->name ?? 'Pembeli');
        $subtotal = (int) $o->subtotal;
        $shipping = (int) $o->shipping_cost;

        $steps = [
            ['Pesanan dibuat', $o->created_at],
            ['Pembayaran diverifikasi', $o->paid_at ?? $o->created_at],
            ['Pesanan dikonfirmasi penjual', $o->confirmed_at],
            ['Pesanan dikemas', $o->ready_at],
            ['Diserahkan ke kurir', $o->shipped_at],
            ['Pesanan diterima pelanggan', $o->completed_at],
        ];
        $reached = ['new' => 2, 'to_pack' => 3, 'ready' => 4, 'shipping' => 5, 'done' => 6];
        $steps = $status === 'cancelled'
            ? [['Pesanan dibuat', $o->created_at], ['Pesanan dibatalkan', $o->cancelled_at ?? $o->updated_at]]
            : array_slice($steps, 0, $reached[$status]);

        $pickup = $o->shipping_method === 'pickup';
        // Ambil di toko tidak lewat kurir.
        if ($pickup) {
            $steps = array_filter($steps, fn ($s) => $s[0] !== 'Diserahkan ke kurir');
        }    

        return [
            'id' => $o->id, 'no' => '#' . $o->order_number, 'ago' => AdminFormat::ago($o->created_at),
            'color' => $first?->product?->color ?? '#94A3B8',
            'buyer' => $buyer, 'phone' => $o->phone ?: ($o->user->phone ?? '-'),
            'area' => $o->area ?: ($o->shipping_method === 'pickup' ? 'Ambil di toko' : '-'),
            'address' => $o->shipping_method === 'pickup' ? 'Diambil langsung di toko' : ($o->address ?: '-'),
            'image' => $first ? $this->itemImage($first) : null,
            'show_url' => route('admin.orders.show', $o->id),
            'items' => $o->items->map(fn ($i) => [
                'image' => $this->itemImage($i),
                'product_url' => $i->product ? route('admin.products.show', $i->product_id) : null,
                'name' => $i->product_name, 'variant' => $variant($i), 'qty' => $i->quantity,
                'price_label' => AdminFormat::rp($i->price * $i->quantity),
            ])->values()->all(),
            'first' => $first?->product_name ?? '-', 'first_variant' => $first ? $variant($first) : '-',
            'qty' => (int) $o->items->sum('quantity'), 'more' => max(0, $o->items->count() - 1),
            'subtotal_label' => AdminFormat::rp($subtotal),
            'shipping_label' => $shipping ? AdminFormat::rp($shipping) : 'Gratis',
            'total' => (int) $o->total, 'total_label' => AdminFormat::rp($o->total),
            'method' => AdminFormat::paymentLabel($o->payment_method), 'verified' => $status !== 'cancelled',
            'courier_key' => $this->courierKey($o->courier),
            'courier' => $o->courier ? (self::COURIERS[$o->courier] ?? $o->courier) : ($o->shipping_method === 'pickup' ? 'Ambil di Toko' : '-'),
            'resi' => $o->tracking_number,
            'pickup' => $o->shipping_method === 'pickup',
            'etd' => $o->shipping_etd,
            'paid_label' => $o->paid_at ? AdminFormat::datetime($o->paid_at) : '-',
            'status' => $status, 'status_label' => $pickup && $status === 'ready' ? 'Siap Diambil' : self::STATUS[$status][0], 'status_tone' => self::STATUS[$status][1],
            'timeline' => collect($steps)->map(fn ($s) => [
                'label' => $s[0], 'time' => AdminFormat::datetime($s[1] ?? $o->updated_at),
            ])->values()->all(),
            'ship_url' => route('admin.orders.ship', $o->id),
            'accept_url' => route('admin.orders.accept', $o->id),
            'reject_url' => route('admin.orders.reject', $o->id),
            'status_url' => route('admin.orders.status', $o->id),
            'dispatch_url' => route('admin.orders.dispatch', $o->id),
        ];
    }
}