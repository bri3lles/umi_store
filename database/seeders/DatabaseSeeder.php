<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data awal: akun admin + 14 produk dummy (foto & detail). Tanpa pesanan/ulasan dummy.
     * Data contoh pesanan/ulasan/retur (opsional, untuk mencoba panel admin):
     *   php artisan db:seed --class=DemoDataSeeder
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            ProductDummySeeder::class, // 14 produk (7 kategori x 2) + varian + foto + detail
            // ReviewDummySeeder dimatikan: seeder ini membuat pesanan dummy (UMI-DEMO-REVIEW-*) supaya ada ulasan.
            // Jalankan manual bila perlu: php artisan db:seed --class=ReviewDummySeeder
        ]);
    }
}
