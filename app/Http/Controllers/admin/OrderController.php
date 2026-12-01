<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\KomerceDeliveryService;
use App\Support\AdminFormat;
use App\Support\Inventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Alur status:
 * (bayar lunas via Midtrans) -> otomatis to_pack ("Perlu Dikemas"): pesanan diterima tanpa klik admin
 * -> admin menekan "Cetak Resi": nomor resi dibuat otomatis, label dicetak, status ready ("Siap Dikirim")
 * -> admin menekan "Kirim Pesanan" (barang diserahkan ke kurir) -> shipping
 * -> pembeli menekan "Pesanan Diterima" di Profil > Pesanan -> done.
 * Admin masih bisa membatalkan pesanan (to_pack -> cancelled), mis. stok ternyata habis.
 *
 * Hanya pesanan yang sudah dibayar yang tampil di papan ini (payment_status = paid, atau refund_pending/refunded
 * untuk pesanan yang sudah dibayar lalu dibatalkan pembeli; refund dana diproses manual lewat "Tandai Refund Selesai").
 */
class OrderController extends Controller
{
    private const COURIERS = ['jne' => 'JNE Reguler'];
    private const TABS = [
        'all' => 'Semua Pesanan', 'to_pack' => 'Perlu Diproses', 'ready' => 'Siap Dikirim',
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
        return Order::query()->whereIn('payment_status', Order::PAID_STATES);
    }

    /** Sidik jari papan pesanan (jumlah + waktu perubahan terakhir). Dipakai polling AJAX di papan admin. */
    private function boardVersion(): string
    {
        $q = $this->base();

        return md5($q->count() . '|' . $q->max('updated_at'));
    }

    /** AJAX: versi papan pesanan saat ini. */
    public function sync()
    {
        return response()->json(['version' => $this->boardVersion()]);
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
            'syncVersion' => $this->boardVersion(),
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

    /** "Siap Diambil": to_pack -> ready, khusus pesanan ambil di toko. Pesanan kurir langsung lewat "Kirim Pesanan". */
    public function ship(int $order): RedirectResponse
    {
        $o = $this->base()->findOrFail($order);

        if ($o->shipping_method !== 'pickup') {
            return back()->withErrors(['status' => 'Pesanan yang dikirim lewat kurir diproses lewat tombol "Kirim Pesanan".']);
        }

        if ($o->status !== 'to_pack') {
            return back()->withErrors(['status' => 'Pesanan harus diterima dulu sebelum ditandai siap diambil.']);
        }

        $o->forceFill([
            'status' => 'ready',
            'confirmed_at' => $o->confirmed_at ?? now(),
            'ready_at' => $o->ready_at ?? now(),
        ])->save();

        return back()->with('success', "Pesanan #{$o->order_number} ditandai Siap Diambil di toko.");
    }

    /**
     * "Cetak Resi": nomor resi dibuat otomatis (Komerce bila API key diisi, bila tidak dibuat aplikasi),
     * pesanan to_pack -> ready, lalu halaman label siap cetak ditampilkan. Aman dipanggil ulang (cetak ulang):
     * resi yang sudah ada tidak dibuat lagi.
     */
    public function label(KomerceDeliveryService $komerce, int $order)
    {
        $o = $this->base()->with(['items', 'user'])->findOrFail($order);

        if ($o->shipping_method !== 'delivery') {
            return back()->withErrors(['status' => 'Pesanan ambil di toko tidak memakai resi.']);
        }

        if (! in_array($o->status, ['to_pack', 'ready', 'shipping'], true)) {
            return back()->withErrors(['status' => 'Resi hanya bisa dicetak untuk pesanan yang sudah dibayar dan belum selesai.']);
        }

        if (! $o->tracking_number) {
            try {
                $awb = $komerce->isConfigured() ? $komerce->dispatch($o) : $komerce->generateLocal($o);
            } catch (RuntimeException $e) {
                return back()->withErrors(['status' => $e->getMessage()]);
            } catch (ConnectionException) {
                return back()->withErrors(['status' => 'Layanan kurir tidak dapat dihubungi. Coba lagi sebentar lagi.']);
            }

            $now = now();
            $o->forceFill([
                'tracking_number' => $awb,
                'status' => $o->status === 'to_pack' ? 'ready' : $o->status,
                'confirmed_at' => $o->confirmed_at ?? $now,
                'ready_at' => $o->ready_at ?? $now,
            ])->save();
        }

        $s = Setting::many(['store_name' => 'Umi Store', 'store_address' => '']);
        $admin = \App\Models\User::where('role', 'admin')->orderBy('id')->first();

        return view('admin.orders.label', [
            'o' => $o,
            'storeName' => $s['store_name'],
            'storeAddress' => $s['store_address'] ?: 'Jl. Kenongo No.19, Krajan, Pringu, Kec. Bululawang, Kabupaten Malang, Jawa Timur 65171',
            'storePhone' => $admin?->phone,
            'weight' => (int) $o->items->sum(fn ($i) => max(1, (int) ($i->product?->weight ?: config('services.rajaongkir.default_weight', 300))) * (int) $i->quantity),
        ]);
    }

    /** "Kirim Pesanan": ready -> shipping (barang diserahkan ke kurir). Resi harus sudah dicetak. */
    public function dispatch(int $order): RedirectResponse
    {
        $o = $this->base()->findOrFail($order);

        if ($o->shipping_method !== 'delivery') {
            return back()->withErrors(['status' => 'Pesanan ambil di toko tidak dikirim. Pembeli menandainya diterima saat mengambil barang.']);
        }

        if ($o->status === 'to_pack' || ! $o->tracking_number) {
            return back()->withErrors(['status' => 'Cetak resi dulu sebelum pesanan dikirim.']);
        }

        if ($o->status !== 'ready') {
            return back()->withErrors(['status' => 'Hanya pesanan Siap Dikirim yang bisa dikirim.']);
        }

        $now = now();
        $o->forceFill(['status' => 'shipping', 'shipped_at' => $now])->save();

        return back()->with('success', "Pesanan #{$o->order_number} dikirim dengan resi {$o->tracking_number}. Pembeli kini melihat statusnya \"Dikirim\".");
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

    public function reject(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'reason' => 'required|in:' . implode(',', array_keys(self::REJECT_REASONS)),
            'note' => 'nullable|string|max:255',
        ]);

        $o = $this->base()->with('items.product')->findOrFail($order);

        if (! in_array($o->status, ['new', 'to_pack'], true)) {
            return back()->withErrors(['status' => 'Pesanan yang sudah dikirim tidak bisa dibatalkan.']);
        }

        DB::transaction(function () use ($o, $data) {
            $this->cancel($o, $data['reason'], $data['note'] ?? null);
        });

        return back()->with('success', "Pesanan #{$o->order_number} ditolak: " . self::REJECT_REASONS[$data['reason']]
            . '. Stok sudah dikembalikan. Refund dana ke pembeli perlu diproses manual lewat dashboard Midtrans.');
    }

    /** Refund dana ke pembeli sudah ditransfer admin ke rekening yang diisi pembeli: refund_pending -> refunded. */
    public function markRefunded(int $order): RedirectResponse
    {
        $result = DB::transaction(function () use ($order, $data) {
            $o = $this->base()->lockForUpdate()->findOrFail($order);

            if ($o->payment_status !== 'refund_pending') {
                return [false, $o];
            }

            $o->forceFill([
                'payment_status' => 'refunded',
                'refunded_at' => now(),
            ])->save();

            return [true, $o];
        });

        [$ok, $o] = $result;

        if (! $ok) {
            return back()->withErrors(['status' => 'Pesanan ini tidak sedang menunggu refund.']);
        }

        return back()->with('success', "Refund pesanan #{$o->order_number} ditandai selesai.");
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
            'payment_status' => $o->payment_status,
            'refund_pending' => $o->payment_status === 'refund_pending',
            'refunded' => $o->payment_status === 'refunded',
            'refund_url' => route('admin.orders.refunded', $o->id),
            'refund_bank' => $o->refund_bank_name
                ? "{$o->refund_bank_name} • {$o->refund_bank_account} a.n. {$o->refund_bank_holder}" : null,
            'refund_reference' => $o->refund_reference,
            'refunded_at_label' => $o->refunded_at ? AdminFormat::datetime($o->refunded_at) : null,
            'status' => $status, 'status_label' => $pickup && $status === 'ready' ? 'Siap Diambil' : self::STATUS[$status][0], 'status_tone' => self::STATUS[$status][1],
            'timeline' => collect($steps)->map(fn ($s) => [
                'label' => $s[0], 'time' => AdminFormat::datetime($s[1] ?? $o->updated_at),
            ])->values()->all(),
            'ship_url' => route('admin.orders.ship', $o->id),
            'reject_url' => route('admin.orders.reject', $o->id),
            'dispatch_url' => route('admin.orders.dispatch', $o->id),
            'label_url' => route('admin.orders.label', $o->id),
        ];
    }
}