<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Penyimpanan key-value sederhana untuk pengaturan toko (jam buka, alamat, dll). */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULT_ADDRESS = 'Jl. Kenongo No.19, Krajan, Pringu, Kec. Bululawang, Kabupaten Malang, Jawa Timur 65171';

    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::where('key', $key)->first();

        return $row ? $row->value : $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** Ambil banyak key sekaligus; key yang belum tersimpan memakai nilai default. */
    public static function many(array $defaults): array
    {
        $stored = static::whereIn('key', array_keys($defaults))->pluck('value', 'key')->all();

        return array_merge($defaults, $stored);
    }

    /**
     * Apakah toko buka SEKARANG (WIB)? Buka hanya jika saklar "Toko Buka" di admin aktif
     * DAN jam sekarang berada di dalam jam layanan. Saklar "Toko Tutup" selalu menang
     * (mis. libur/stok kosong). Jam layanan yang melewati tengah malam (22:00-02:00) didukung.
     */
    public static function isOpenNow(?array $s = null): bool
    {
        $s ??= static::many(['is_open' => '1', 'open_time' => '08:00', 'close_time' => '17:00']);

        if (($s['is_open'] ?? '1') !== '1') {
            return false;
        }

        $now = now('Asia/Jakarta')->format('H:i');
        $open = $s['open_time'];
        $close = $s['close_time'];

        if ($open === $close) {
            return true; // jam buka = jam tutup dianggap buka sepanjang hari
        }

        return $open < $close
            ? ($now >= $open && $now < $close)
            : ($now >= $open || $now < $close);
    }

    /**
     * Data toko untuk halaman user (Tentang, Diantar/Ambil di Toko).
     * Sumbernya sama dengan form admin "Operasional & Alamat Toko".
     */
    public static function storeInfo(): array
    {
        $s = static::many([
            'store_name' => 'Umi Store',
            'is_open' => '1',
            'open_time' => '08:00',
            'close_time' => '17:00',
            'store_address' => '',
            'store_lat' => '',
            'store_lng' => '',
        ]);

        $hasPoint = is_numeric($s['store_lat']) && is_numeric($s['store_lng']);
        $address = filled($s['store_address']) ? $s['store_address'] : self::DEFAULT_ADDRESS;

        return [
            'storeName' => $s['store_name'],
            'storeAddress' => $address,
            // Dipakai untuk peta & tombol rute: koordinat (titik pin admin) lebih akurat daripada teks alamat.
            'mapQuery' => $hasPoint ? $s['store_lat'].','.$s['store_lng'] : $address,
            'openTime' => str_replace(':', '.', $s['open_time']),
            'closeTime' => str_replace(':', '.', $s['close_time']),
            'isOpen' => static::isOpenNow($s), // saklar admin + jam layanan saat ini
        ];
    }
}