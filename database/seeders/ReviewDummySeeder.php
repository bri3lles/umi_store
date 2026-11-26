<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * DATA DUMMY ulasan produk untuk halaman detail.
 *
 *   php artisan db:seed --class=ReviewDummySeeder   (jalankan setelah ProductDummySeeder)
 *
 * Setiap produk dummy mendapat TEPAT 3 ulasan: 1 ulasan dengan foto, 2 ulasan tanpa foto
 * (komentar & foto ada di database/seeders/data/dummy_products.php, foto di dummy-images/reviews).
 *
 * Tabel reviews mewajibkan user_id + order_id, jadi seeder ini membuat 8 pelanggan contoh
 * (password: password123) dan pesanan berstatus "done" (midtrans_order_id diawali UMI-DEMO-REVIEW-).
 * Aman dijalankan berulang: pesanan & ulasan dummy lama dihapus lalu dibuat ulang.
 * Pesanan contoh ikut terhitung di laporan admin; hapus yang berawalan UMI-DEMO-REVIEW- bila tidak diperlukan.
 */
class ReviewDummySeeder extends Seeder
{
    public function run(): void
    {
        $catalog = require __DIR__.'/data/dummy_products.php';
        $products = Product::whereIn('sku', array_column($catalog, 'sku'))->with('productVariants')->get()->keyBy('sku');

        if ($products->count() < count($catalog)) {
            $this->command?->warn('Produk dummy belum ada. Jalankan dulu: php artisan db:seed --class=ProductDummySeeder');

            return;
        }

        // Hapus pesanan dummy lama (order_items & reviews ikut terhapus lewat cascade).
        Order::where('midtrans_order_id', 'like', 'UMI-DEMO-REVIEW-%')->get()->each->delete();

        $customers = collect([
            ['Anindya Putri', 'anindya@example.test', '0812-1000-0001', 'Jl. Merdeka No. 12, Bandung, Jawa Barat 40111', 'Coblong, Kota Bandung'],
            ['Rian Pratama', 'rian@example.test', '0812-1000-0002', 'Jl. Pemuda No. 45, Semarang, Jawa Tengah 50132', 'Semarang Tengah, Semarang'],
            ['Budi Santoso', 'budi@example.test', '0812-1000-0003', 'Jl. Diponegoro No. 8, Surabaya, Jawa Timur 60241', 'Tegalsari, Surabaya'],
            ['Siti Maya', 'maya.s@example.test', '0812-1000-0004', 'Jl. Sudirman No. 21, Jakarta Pusat 10220', 'Tanah Abang, Jakarta Pusat'],
            ['Nadia Rahmawati', 'nadia@example.test', '0812-1000-0005', 'Jl. Kaliurang Km 5, Sleman, DI Yogyakarta 55281', 'Depok, Sleman'],
            ['Fitri Handayani', 'fitri@example.test', '0812-1000-0006', 'Jl. Ahmad Yani No. 77, Malang, Jawa Timur 65125', 'Klojen, Malang'],
            ['Laila Zahra', 'laila@example.test', '0812-1000-0007', 'Jl. Gatot Subroto No. 3, Medan, Sumatera Utara 20112', 'Medan Petisah, Medan'],
            ['Dewi Kartika', 'dewi@example.test', '0812-1000-0008', 'Jl. Veteran No. 15, Makassar, Sulawesi Selatan 90113', 'Ujung Pandang, Makassar'],
        ])->map(fn ($c) => [
            'user' => User::updateOrCreate(['email' => $c[1]], [
                'name' => $c[0], 'password' => 'password123', 'role' => 'customer', 'phone' => $c[2], 'address' => $c[3],
            ]),
            'area' => $c[4],
        ])->values();

        // Tiap produk dinilai 3 pelanggan berbeda (rotasi); dikelompokkan per pelanggan => 1 pesanan per pelanggan.
        $perCustomer = [];
        foreach ($catalog as $i => $data) {
            foreach ($data['reviews'] as $j => [$rating, $comment, $withPhoto]) {
                $ci = ($i + [0, 3, 5][$j]) % $customers->count();
                $perCustomer[$ci][] = ['data' => $data, 'product' => $products[$data['sku']], 'seed' => $i * 3 + $j, 'slot' => $j,
                    'rating' => $rating, 'comment' => $comment, 'photo' => $withPhoto];
            }
        }
        ksort($perCustomer);

        foreach ($perCustomer as $ci => $lines) {
            $user = $customers[$ci]['user'];
            $created = now()->subDays(14 - $ci)->subHours($ci);

            $order = new Order();
            $order->forceFill([
                'user_id' => $user->id,
                'order_number' => 'UMI-'.$created->format('YmdHis').'-'.strtoupper(Str::random(4)),
                'subtotal' => 0, 'shipping_cost' => 15000, 'total' => 15000,
                'shipping_method' => 'delivery', 'address' => $user->address, 'phone' => $user->phone,
                'receiver_name' => $user->name, 'area' => $customers[$ci]['area'],
                'payment_status' => 'paid', 'payment_method' => 'qris', 'status' => 'done',
                'midtrans_order_id' => 'UMI-DEMO-REVIEW-'.Str::uuid(),
                'paid_at' => $created->copy()->addMinutes(5),
                'confirmed_at' => $created->copy()->addMinutes(30),
                'ready_at' => $created->copy()->addHours(2),
                'shipped_at' => $created->copy()->addHours(5),
                'completed_at' => $created->copy()->addDays(3),
                'received_at' => $created->copy()->addDays(3),
                'courier' => 'jnt', 'tracking_number' => 'JT'.random_int(700000000, 799999999),
                'created_at' => $created, 'updated_at' => $created,
            ])->save();

            $subtotal = 0;
            foreach ($lines as $line) {
                $product = $line['product'];
                $variants = $product->productVariants;
                $variant = $variants->isNotEmpty() ? $variants[$line['seed'] % $variants->count()] : null;
                $price = ($product->promo_price && $product->promo_price < $product->price) ? $product->promo_price : $product->price;

                OrderItem::create([
                    'order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
                    'size' => $variant?->size, 'color' => $variant?->color, 'price' => $price, 'quantity' => 1,
                ]);
                $subtotal += $price;
            }
            $order->forceFill(['subtotal' => $subtotal, 'total' => $subtotal + 15000])->save();

            foreach ($lines as $line) {
                $at = $created->copy()->addDays(4 + $line['slot'])->addHours($line['seed'] % 9);

                $review = new Review();
                $review->forceFill([
                    'user_id' => $user->id, 'product_id' => $line['product']->id, 'order_id' => $order->id,
                    'rating' => $line['rating'], 'comment' => $line['comment'], 'visible' => true,
                    // Foto ulasan: foto produk yang sama (URL Pexels, atau foto lokal bila photo_url kosong).
                    'photos' => $line['photo'] ? [$line['data']['photo_url'] ?? 'reviews/'.Str::slug($line['data']['sku']).'-ulasan.jpg'] : null,
                    'created_at' => $at, 'updated_at' => $at,
                ])->save();
            }
        }

        $this->command?->info('Ulasan dummy siap: '.count($catalog).' produk x 3 ulasan (1 berfoto, 2 tanpa foto).');
    }
}
