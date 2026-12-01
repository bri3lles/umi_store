<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data awal: hanya akun admin. Produk diunggah sendiri lewat panel admin (Produk > Tambah Produk).
     * Data contoh (opsional, jangan dipakai di toko asli), jalankan manual bila perlu:
     *   php artisan db:seed --class=ProductDummySeeder   (14 produk dummy)
     *   php artisan db:seed --class=DemoDataSeeder       (pesanan/ulasan/retur contoh)
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
        ]);
    }
}