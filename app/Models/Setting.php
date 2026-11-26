<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Penyimpanan key-value sederhana untuk pengaturan toko (jam buka, alamat, dll). */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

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
}
