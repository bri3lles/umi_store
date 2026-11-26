<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Format tampilan yang dipakai berulang di panel admin. */
class AdminFormat
{
    public static function rp(int|float|null $n): string
    {
        return 'Rp ' . number_format((int) round($n ?? 0), 0, ',', '.');
    }

    public static function datetime(?CarbonInterface $d): string
    {
        return $d ? $d->copy()->locale('id')->translatedFormat('d M Y, H:i') : '-';
    }

    public static function ago(?CarbonInterface $d): string
    {
        return $d ? $d->copy()->locale('id')->diffForHumans() : '-';
    }

    public static function when(?CarbonInterface $d): string
    {
        if (! $d) {
            return '-';
        }

        $d = $d->copy()->locale('id');

        if ($d->isToday()) {
            return 'Hari ini, ' . $d->format('H:i');
        }
        if ($d->isYesterday()) {
            return 'Kemarin, ' . $d->format('H:i');
        }

        return $d->translatedFormat('d M Y, H:i');
    }

    public static function growth(float $current, float $previous, string $suffix): string
    {
        if ($previous <= 0) {
            return $current > 0 ? 'Belum ada pembanding' : '0% ' . $suffix;
        }

        $pct = ($current - $previous) / $previous * 100;

        return ($pct >= 0 ? '+' : '-') . number_format(abs($pct), 1, ',', '.') . '% ' . $suffix;
    }

    /** Label metode pembayaran dari payment_type Midtrans. */
    public static function paymentLabel(?string $type): string
    {
        return match ($type) {
            null, '' => 'Midtrans',
            'qris' => 'QRIS',
            'bank_transfer' => 'Transfer Bank / VA',
            'echannel' => 'Mandiri VA',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'credit_card' => 'Kartu Kredit',
            'cstore' => 'Minimarket',
            default => ucwords(str_replace('_', ' ', $type)),
        };
    }
}
