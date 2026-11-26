<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Carbon;

/** Aturan pengajuan retur: batas waktu dan sisa jumlah yang masih boleh diretur per baris pesanan. */
class ReturnRules
{
    public const WINDOW_DAYS = 3;

    public const REASONS = [
        'defect' => 'Barang rusak / jahitan cacat / sobek',
        'size' => 'Salah ukuran / tidak sesuai size chart',
        'wrong_item' => 'Salah kirim barang / warna keliru',
        'not_as_described' => 'Produk tidak sesuai deskripsi / foto',
        'shipping_damage' => 'Rusak saat pengiriman',
    ];

    public static function receivedAt(Order $o): ?Carbon
    {
        return $o->received_at ?? $o->completed_at;
    }

    public static function deadline(Order $o): ?Carbon
    {
        return self::receivedAt($o)?->copy()->addDays(self::WINDOW_DAYS);
    }

    public static function isFinished(Order $o): bool
    {
        return $o->payment_status === 'paid' && $o->status === 'done';
    }

    public static function withinWindow(Order $o): bool
    {
        $deadline = self::deadline($o);

        return $deadline !== null && now()->lessThanOrEqualTo($deadline);
    }

    /**
     * Sisa jumlah yang boleh diretur per id baris pesanan (pengajuan yang ditolak tidak dihitung).
     *
     * @return array<int,int>
     */
    public static function remaining(Order $o): array
    {
        $returns = $o->relationLoaded('returns') ? $o->returns : $o->returns()->get();
        $out = [];

        foreach ($o->items as $i) {
            $used = $returns
                ->where('product_id', $i->product_id)
                ->where('size', $i->size)
                ->where('color', $i->color)
                ->where('status', '!=', 'rejected')
                ->sum('quantity');
            $out[$i->id] = max(0, (int) $i->quantity - (int) $used);
        }

        return $out;
    }

    public static function canReturn(Order $o): bool
    {
        return self::isFinished($o) && self::withinWindow($o) && array_sum(self::remaining($o)) > 0;
    }
}
