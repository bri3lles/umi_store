<?php

namespace App\Support;

use App\Models\ReturnRequest;
use App\Models\Setting;

/** Data satu pengajuan retur untuk halaman Profil > Pesanan (tab Pengembalian). */
class ReturnView
{
    private const RESOLUTIONS = ['refund' => 'Refund dana', 'exchange' => 'Tukar barang'];
    private const COSTS = ['shop' => 'Ditanggung Toko', 'buyer' => 'Ditanggung Pembeli'];
    private const QC = [
        'ok' => 'Sesuai — kondisi mulus, tag lengkap',
        'minor' => 'Cacat ringan — masih bisa dijual ulang',
        'bad' => 'Tidak sesuai — tidak dapat dijual ulang',
    ];
    private const REJECT = [
        'evidence' => 'Bukti foto/video tidak cukup',
        'expired' => 'Melewati batas waktu pengajuan',
        'used' => 'Barang sudah dipakai / dicuci',
        'policy' => 'Tidak sesuai kebijakan retur',
    ];

    /** @return array<string,mixed> */
    public static function card(ReturnRequest $r): array
    {
        $status = in_array($r->status, ['review', 'awaiting', 'ready', 'done', 'rejected'], true) ? $r->status : 'review';
        $resolution = $r->resolution ?: 'refund';
        $qty = max(1, (int) $r->quantity);
        $amount = (int) $r->refund_amount;
        $offerPending = $status === 'review' && $r->offer_type && ! $r->offer_response;
        $offerAccepted = $r->offer_response === 'accepted';
        $shipped = (bool) $r->tracking_back;

        $offerLabel = $r->offer_type === 'discount'
            ? 'Diskon ' . (int) $r->offer_value . '%'
            : 'Voucher ' . OrderView::rp($r->offer_value);

        [$label, $tone, $headline, $text] = match (true) {
            $status === 'rejected' => ['Ditolak', 'danger', 'Pengajuan retur ditolak',
                (self::REJECT[$r->reject_reason] ?? 'Pengajuan tidak dapat diproses.') . ($r->admin_note ? ' — ' . $r->admin_note : '')],
            $status === 'done' && $offerAccepted => ['Selesai', 'success', 'Penawaran toko kamu terima',
                "{$offerLabel} dari toko disepakati. Pengajuan ditutup tanpa pengembalian barang."],
            $status === 'done' && $resolution === 'exchange' => ['Selesai', 'success', 'Barang pengganti sudah dikirim',
                'Barang pengganti' . ($r->exchange_to ? " ({$r->exchange_to})" : '') . ' dikirim ke alamat kamu' . ($r->reference ? ", resi {$r->reference}." : '.')],
            $status === 'done' => ['Selesai', 'success', 'Refund selesai diproses',
                'Dana ' . OrderView::rp($amount) . ' dikembalikan ke rekening ' . self::bank($r) . ($r->reference ? " (Ref: {$r->reference})." : '.')],
            $status === 'ready' => ['Barang Tiba', 'info', 'Barang sudah tiba di toko',
                $resolution === 'exchange' ? 'Toko sedang menyiapkan barang pengganti untuk kamu.' : 'Toko sedang memproses refund ke rekening kamu.'],
            $status === 'awaiting' && $shipped => ['Dalam Pengiriman', 'info', 'Paket retur dalam perjalanan',
                'Menunggu paket kamu tiba di toko untuk dicek kondisinya.'],
            $status === 'awaiting' => ['Disetujui', 'purple', 'Pengajuan disetujui, kirim barang ke toko',
                'Kirim barang ke alamat toko di bawah, lalu isi ekspedisi dan nomor resi.'],
            $offerPending => ['Ada Penawaran', 'warning', 'Toko memberi penawaran kompensasi',
                "Toko menawarkan {$offerLabel} sebagai alternatif retur" . ($r->admin_note ? ': ' . $r->admin_note : '.')],
            default => ['Ditinjau', 'warning', 'Pengajuan sedang ditinjau',
                $r->offer_response === 'declined'
                    ? 'Kamu menolak penawaran toko. Pengajuan retur dilanjutkan dan sedang ditinjau.'
                    : 'Tim Umi Store sedang memeriksa bukti yang kamu kirim.'],
        };

        $steps = [
            ['Pengajuan dikirim', $r->created_at],
            ['Disetujui toko', $r->approved_at],
            ['Barang tiba di toko', $r->arrived_at],
            ['Selesai', $r->completed_at],
        ];
        if ($status === 'rejected') {
            $steps = [['Pengajuan dikirim', $r->created_at], ['Ditolak', $r->rejected_at ?? $r->updated_at]];
        } elseif ($offerAccepted) {
            $steps = [['Pengajuan dikirim', $r->created_at], ['Penawaran diterima', $r->offer_responded_at ?? $r->completed_at]];
        }

        return [
            'id' => $r->id,
            'no' => $r->number(),
            'order_number' => $r->order?->order_number,
            'date' => OrderView::tgl($r->created_at, false),
            'date_sort' => $r->created_at->format('Y-m-d'),
            'status' => $status,
            'stage' => ['review' => 1, 'awaiting' => 2, 'ready' => 3, 'done' => 4, 'rejected' => 0][$status],
            'offer_accepted' => $offerAccepted,
            'label' => $label, 'tone' => $tone, 'headline' => $headline, 'text' => $text,
            'product' => $r->product?->name ?? 'Produk',
            'image' => $r->product?->image_url ?? asset('polo.jpg'),
            'category' => $r->product?->category,
            'variant' => collect([$r->color, $r->size ? 'Ukuran ' . $r->size : null])->filter()->implode(' · ') ?: 'Tanpa varian',
            'qty' => $qty,
            'amount_label' => OrderView::rp($amount),
            'reason' => ReturnRules::REASONS[$r->reason] ?? $r->reason,
            'description' => $r->description,
            'resolution' => $resolution,
            'resolution_label' => self::RESOLUTIONS[$resolution] ?? $resolution,
            'exchange_to' => $r->exchange_to,
            'method_label' => $r->return_method === 'dropoff' ? 'Drop-off ke gerai ekspedisi' : 'Penjemputan kurir',
            'bank' => $resolution === 'refund' ? self::bank($r) : null,
            'cost_label' => $r->cost_bearer ? (self::COSTS[$r->cost_bearer] ?? null) : null,
            'qc' => $r->qc_result ? (self::QC[$r->qc_result] ?? null) : null,
            'courier_back' => $r->courier_back, 'tracking_back' => $r->tracking_back,
            'photos' => $r->photoUrls(),
            'timeline' => collect($steps)->map(fn ($s) => [
                'label' => $s[0], 'time' => $s[1] ? OrderView::tgl($s[1]) : null,
            ])->all(),
            // Aksi pembeli
            'can_answer_offer' => $offerPending,
            'offer_label' => $r->offer_type ? $offerLabel : null,
            'can_ship' => $status === 'awaiting' && ! $shipped,
            'store_address' => (string) Setting::get('store_address', ''),
            'urls' => [
                'show' => route('retur.show', $r->id),
                'ship' => route('retur.ship', $r->id),
                'accept' => route('retur.offer', [$r->id, 'accept']),
                'decline' => route('retur.offer', [$r->id, 'decline']),
            ],
        ];
    }

    private static function bank(ReturnRequest $r): string
    {
        if (! $r->bank_name) {
            return 'yang kamu daftarkan';
        }

        return $r->bank_name . ' ···· ' . substr((string) $r->bank_account, -4) . ($r->bank_holder ? ' a.n. ' . $r->bank_holder : '');
    }
}
