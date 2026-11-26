<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Setting;
use App\Support\AdminFormat;
use App\Support\Inventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Alur status retur:
 * review -> (approve) awaiting -> (arrive) ready -> (complete) done, atau review -> (reject) rejected.
 * "arrive" menambah stok kembali bila kondisi barang layak jual; "complete" mencatat refund / kirim pengganti.
 * Status 'pending' (default tabel) dianggap sama dengan 'review'.
 */
class ReturnController extends Controller
{
    private const TABS = [
        'review' => 'Menunggu Review', 'awaiting' => 'Menunggu Barang Sampai', 'ready' => 'Siap Refund / Ganti',
        'done' => 'Selesai', 'rejected' => 'Ditolak',
    ];
    private const STATUS = [
        'review' => ['Menunggu Review', 'red'], 'awaiting' => ['Menunggu Barang Sampai', 'amber'],
        'ready' => ['Barang Tiba di Toko', 'blue'], 'done' => ['Selesai', 'green'], 'rejected' => ['Ditolak', 'gray'],
    ];
    private const REASONS = [
        'defect' => 'Cacat Jahitan / Bahan', 'size' => 'Tukar Ukuran', 'wrong_item' => 'Salah Kirim Barang / Warna',
        'not_as_described' => 'Tidak Sesuai Deskripsi / Foto', 'shipping_damage' => 'Rusak Saat Pengiriman',
    ];
    private const REJECT_REASONS = [
        'evidence' => 'Bukti foto/video tidak cukup', 'expired' => 'Melewati batas waktu pengajuan',
        'used' => 'Barang sudah dipakai / dicuci', 'policy' => 'Tidak sesuai kebijakan retur',
    ];
    private const RESOLUTIONS = ['exchange' => 'Kirim barang pengganti', 'refund' => 'Refund dana'];
    private const COSTS = ['shop' => 'Ditanggung Toko', 'buyer' => 'Ditanggung Pembeli'];
    private const QC = [
        'ok' => 'Sesuai — kondisi mulus, tag lengkap',
        'minor' => 'Cacat ringan — masih bisa dijual ulang',
        'bad' => 'Tidak sesuai — tidak dapat dijual ulang',
    ];

    public function index(Request $request)
    {
        $all = ReturnRequest::with(['user', 'order.items', 'product.productPhotos'])->latest()->get()
            ->map(fn (ReturnRequest $r) => $this->row($r));

        $counts = [];
        foreach (array_keys(self::TABS) as $key) {
            $counts[$key] = $all->where('status', $key)->count();
        }

        // Semua pengajuan dikirim ke view; pencarian & filter dikerjakan di browser (returns-page.js).
        $tab = array_key_exists((string) $request->tab, self::TABS) ? $request->tab : 'all';
        $cases = $all->values();

        return view('admin.returns.cases', [
            'tabs' => self::TABS, 'reasons' => self::REASONS,
            'config' => [
                'store_address' => Setting::get('store_address', 'Alamat toko belum diatur (Pengaturan → Operasional & Alamat Toko)'),
                'reject_reasons' => self::REJECT_REASONS,
                'resolutions' => ['refund' => self::RESOLUTIONS['refund']],
                'costs' => self::COSTS,
                'offer_types' => ['discount' => 'Diskon (%)', 'voucher' => 'Voucher (Rp)'],
                'qc' => self::QC,
            ],
        ] + compact('cases', 'counts', 'tab'));
    }

    public function act(Request $request, int $retur, string $action): RedirectResponse
    {
        $r = ReturnRequest::with(['order.items', 'product'])->findOrFail($retur);
        $status = $this->statusOf($r);
        $no = $this->number($r);
        $note = 'nullable|string|max:255';

        // Tiap aksi hanya valid dari status tertentu.
        $allowedFrom = ['reject' => 'review', 'offer' => 'review', 'approve' => 'review', 'arrive' => 'awaiting', 'complete' => 'ready'];
        if ($status !== $allowedFrom[$action]) {
            return back()->withErrors(['status' => "Aksi ini tidak bisa dilakukan pada retur {$no} dengan status \"" . self::STATUS[$status][0] . '".']);
        }

        $data = $request->validate(match ($action) {
            'reject' => ['reason' => 'required|in:' . implode(',', array_keys(self::REJECT_REASONS)), 'note' => $note],
            'offer' => [
                'type' => 'required|in:discount,voucher',
                'value' => ['required', 'integer', 'min:1', $request->input('type') === 'discount' ? 'max:100' : 'max:10000000'],
                'note' => $note,
            ],
            'approve' => ['resolution' => 'required|in:refund', 'cost' => 'required|in:shop,buyer', 'note' => $note],
            'arrive' => ['qc' => 'required|in:ok,minor,bad', 'note' => $note],
            'complete' => ['reference' => 'nullable|string|max:60'],
        });

        DB::transaction(function () use ($action, $r, $data) {
            match ($action) {
                'reject' => $r->update([
                    'status' => 'rejected', 'reject_reason' => $data['reason'], 'admin_note' => $data['note'] ?? null,
                    'rejected_at' => now(),
                ]),
                'offer' => $r->update([
                    'offer_type' => $data['type'], 'offer_value' => $data['value'], 'admin_note' => $data['note'] ?? null,
                    'offer_response' => null, 'offer_responded_at' => null,
                ]),
                'approve' => $r->update([
                    'status' => 'awaiting', 'resolution' => $data['resolution'], 'cost_bearer' => $data['cost'],
                    'admin_note' => $data['note'] ?? null, 'approved_at' => now(),
                ]),
                'arrive' => $this->arrive($r, $data),
                'complete' => $this->complete($r, $data),
            };
        });

        $message = match ($action) {
            'reject' => "Pengajuan {$no} ditolak.",
            'offer' => "Penawaran diskon/voucher untuk {$no} dikirim ke pembeli.",
            'approve' => "Retur {$no} disetujui. Alamat pengembalian dikirim ke pembeli.",
            'arrive' => "Barang retur {$no} ditandai sudah tiba di toko.",
            'complete' => "Retur {$no} ditandai selesai.",
        };

        return back()->with('success', $message);
    }

    /** Barang tiba: simpan hasil QC, dan masukkan kembali ke stok bila layak jual. */
    private function arrive(ReturnRequest $r, array $data): void
    {
        $r->update([
            'status' => 'ready', 'qc_result' => $data['qc'], 'admin_note' => $data['note'] ?? $r->admin_note,
            'arrived_at' => now(),
        ]);

        if (in_array($data['qc'], ['ok', 'minor'], true) && $r->product) {
            Inventory::change(
                $r->product, $r->size, $r->color, max(1, (int) $r->quantity),
                'return', $this->number($r), auth()->id()
            );
        }
    }

    /** Selesai: catat refund (nominal & referensi) atau kurangi stok untuk barang pengganti. */
    private function complete(ReturnRequest $r, array $data): void
    {
        $updates = ['status' => 'done', 'reference' => $data['reference'] ?? null, 'completed_at' => now()];

        if (($r->resolution ?? 'refund') === 'refund') {
            $updates['refund_amount'] = $this->price($r);
        } elseif ($r->exchange_to && $r->product) {
            $variant = $r->product->productVariants()
                ->where(fn ($q) => $q->where('size', $r->exchange_to)->orWhere('color', $r->exchange_to))
                ->first();

            Inventory::change(
                $r->product, $variant?->size ?? $r->size, $variant?->color ?? $r->color, -max(1, (int) $r->quantity),
                'exchange', $this->number($r), auth()->id()
            );
        }

        $r->update($updates);
    }

    private function statusOf(ReturnRequest $r): string
    {
        return array_key_exists($r->status, self::STATUS) ? $r->status : 'review';
    }

    private function number(ReturnRequest $r): string
    {
        return '#RET-' . ($r->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad((string) $r->id, 3, '0', STR_PAD_LEFT);
    }

    private function price(ReturnRequest $r): int
    {
        if ($r->refund_amount > 0) {
            return (int) $r->refund_amount;
        }

        $item = $r->order?->items->firstWhere('product_id', $r->product_id);

        return (int) (($item->price ?? $r->product->price ?? 0) * max(1, (int) $r->quantity));
    }

    private function row(ReturnRequest $r): array
    {
        $status = $this->statusOf($r);
        $resolution = $r->resolution ?: 'refund';
        $price = $this->price($r);
        $variant = implode(' / ', array_filter([$r->size, $r->color])) ?: 'Standar';
        $order = $r->order;
        $customer = $r->user->name ?? 'Pembeli';
        $reasonLabel = self::REASONS[$r->reason] ?? $r->reason;

        $variantLine = $resolution === 'exchange' && $r->exchange_to
            ? "Varian Asal: {$variant} • Minta Ganti: {$r->exchange_to}"
            : "Varian: {$variant} (" . max(1, (int) $r->quantity) . ' Pcs) • ' . AdminFormat::rp($price);

        $decision = match (true) {
            $status === 'done' && $r->offer_response === 'accepted' => 'Pembeli menerima penawaran '
                . ($r->offer_type === 'discount' ? "diskon {$r->offer_value}%" : 'voucher ' . AdminFormat::rp($r->offer_value))
                . ' — retur ditutup tanpa pengembalian barang.',
            $status === 'done' && $resolution === 'refund' => 'Refund dana ' . AdminFormat::rp($price) . ' ditransfer ke rekening pembeli'
                . ($r->reference ? " (Ref: {$r->reference})." : '.'),
            $status === 'done' => "Barang pengganti {$r->exchange_to} sudah dikirim" . ($r->reference ? " (resi {$r->reference})." : '.'),
            $status === 'rejected' => (self::REJECT_REASONS[$r->reject_reason] ?? 'Pengajuan ditolak.') . ($r->admin_note ? ' — ' . $r->admin_note : ''),
            default => null,
        };

        $qc = $status === 'ready' || $status === 'done'
            ? ($r->qc_result ? self::QC[$r->qc_result] . ($r->admin_note ? ' — ' . $r->admin_note : '') : null)
            : null;

        $steps = [
            ['Pengajuan diterima', $r->created_at],
            ['Retur disetujui', $r->approved_at],
            ['Barang tiba di toko', $r->arrived_at],
            ['Selesai', $r->completed_at],
        ];
        $reached = ['review' => 1, 'awaiting' => 2, 'ready' => 3, 'done' => 4];
        $steps = $status === 'rejected'
            ? [['Pengajuan diterima', $r->created_at], ['Pengajuan ditolak', $r->rejected_at ?? $r->updated_at]]
            : array_slice($steps, 0, $reached[$status]);

        [$statusLabel, $tone] = self::STATUS[$status];

        return [
            'id' => $r->id, 'no' => $this->number($r), 'order' => '#' . ($order->order_number ?? '-'),
            'status' => $status, 'submitted' => 'Diajukan ' . AdminFormat::ago($r->created_at),
            'customer' => $customer, 'phone' => $order->phone ?? ($r->user->phone ?? '-'),
            'area' => $order->area ?? '-', 'address' => $order->address ?? '-',
            'product' => $r->product->name ?? '-', 'color' => $r->product ? Inventory::colorHex($r->product, $r->color) : '#94A3B8',
            'variant_line' => $variantLine,
            'reason_key' => $r->reason, 'reason' => $reasonLabel,
            'resolution' => $resolution, 'resolution_label' => self::RESOLUTIONS[$resolution],
            'price' => $price, 'price_label' => AdminFormat::rp($price),
            'media' => collect($r->photoUrls())->map(fn ($url, $i) => [
                'type' => 'photo', 'label' => 'Bukti Foto ' . ($i + 1), 'color' => '#94A3B8', 'url' => $url,
            ])->all(),
            'bank' => $r->bank_name ? "{$r->bank_name} • {$r->bank_account} a.n. {$r->bank_holder}" : null,
            'return_method' => $r->return_method === 'dropoff' ? 'Drop-off ke gerai ekspedisi' : ($r->return_method ? 'Penjemputan kurir' : null),
            'note' => $r->description,
            'courier' => $r->courier_back, 'resi_back' => $r->tracking_back,
            'cost' => $r->cost_bearer, 'cost_label' => $r->cost_bearer ? self::COSTS[$r->cost_bearer] : null,
            'exchange_to' => $r->exchange_to,
            'arrived' => $r->arrived_at ? 'Paket diterima ' . AdminFormat::when($r->arrived_at) : null,
            'shipped' => $r->tracking_back ? "Dikirim balik, resi {$r->tracking_back}" : null,
            'qc' => $qc, 'decision' => $decision,
            'status_label' => $statusLabel, 'tone' => $tone,
            'image' => $this->productImage($r),
            'ago' => AdminFormat::ago($r->created_at),
            'timeline' => collect($steps)->map(fn ($s) => [
                'label' => $s[0], 'time' => AdminFormat::datetime($s[1] ?? $r->updated_at),
            ])->all(),
            'act_url' => preg_replace('#/reject$#', '', route('admin.returns.act', [$r->id, 'reject'])),
        ];
    }

    /** Foto sesuai warna yang diretur; kalau tidak ada, pakai foto sampul produk. */
    private function productImage(ReturnRequest $r): ?string
    {
        $match = $r->product?->productPhotos->first(fn ($p) => $r->color && strcasecmp((string) $p->label, $r->color) === 0);

        return $match ? Product::photoUrl($match->path) : $r->product?->cover_url;
    }
}