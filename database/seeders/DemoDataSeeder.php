<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReturnRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * OPSIONAL — hanya untuk mencoba panel admin. Membuat 4 pelanggan contoh (password: password123),
 * 10 pesanan dengan berbagai status, beberapa ulasan, dan 2 pengajuan retur.
 * Aman dijalankan sekali; kalau data demo sudah ada, seeder ini tidak menambah lagi.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::with('productVariants')->get();

        if ($products->isEmpty()) {
            $this->command?->warn('Belum ada produk. Jalankan: php artisan db:seed --class=ProductSeeder');

            return;
        }
        if (Order::where('midtrans_order_id', 'like', 'UMI-DEMO-%')->exists()) {
            $this->command?->info('Data demo sudah ada, dilewati.');

            return;
        }

        $customers = collect([
            ['Siti Aisyah', 'siti@example.test', '0812-3456-7801', 'Jl. Dago No. 10, Coblong, Kota Bandung, Jawa Barat 40135', 'Coblong, Kota Bandung'],
            ['Dian Pratiwi', 'dian@example.test', '0857-6600-1122', 'Jl. Keputih Tegal No. 5, Sukolilo, Surabaya, Jawa Timur 60111', 'Sukolilo, Surabaya'],
            ['Nurul Hasanah', 'nurul@example.test', '0813-2200-3344', 'Jl. Senopati No. 18, Kebayoran Baru, Jakarta Selatan 12190', 'Kebayoran Baru, Jakarta Selatan'],
            ['Maya Anggraini', 'maya@example.test', '0857-3300-5566', 'Jl. Setiabudi No. 55, Banyumanik, Semarang 50264', 'Banyumanik, Semarang'],
        ])->map(fn ($c) => User::updateOrCreate(['email' => $c[1]], [
            'name' => $c[0], 'password' => 'password123', 'role' => 'customer', 'phone' => $c[2], 'address' => $c[3],
        ]))->values();
        $areas = ['Coblong, Kota Bandung', 'Sukolilo, Surabaya', 'Kebayoran Baru, Jakarta Selatan', 'Banyumanik, Semarang'];

        // [pelanggan, status, payment, hari lalu, jam lalu, pengiriman, kurir, resi, payment_type]
        $plan = [
            [0, 'new', 'paid', 0, 1, 'delivery', null, null, 'qris'],
            [1, 'new', 'paid', 0, 2, 'delivery', null, null, 'bank_transfer'],
            [2, 'to_pack', 'paid', 0, 5, 'delivery', null, null, 'gopay'],
            [3, 'ready', 'paid', 1, 3, 'delivery', 'jnt', 'JT771230984', 'qris'],
            [0, 'shipping', 'paid', 2, 4, 'delivery', 'sicepat', '00412891203', 'bank_transfer'],
            [1, 'done', 'paid', 4, 2, 'delivery', 'jnt', 'JT700122987', 'qris'],
            [2, 'done', 'paid', 6, 6, 'pickup', null, null, 'qris'],
            [3, 'done', 'paid', 9, 1, 'delivery', 'gosend', 'GS-99081231', 'echannel'],
            [0, 'cancelled', 'paid', 3, 2, 'delivery', null, null, 'qris'],
            [1, 'new', 'pending', 0, 0, 'delivery', null, null, null],
        ];

        $orders = [];
        foreach ($plan as $n => [$ci, $status, $pay, $days, $hours, $method, $courier, $resi, $payType]) {
            $c = $customers[$ci];
            $created = now()->subDays($days)->subHours($hours);
            $picked = collect([$products[$n % $products->count()], $products[($n + 3) % $products->count()]])->unique('id')->take($n % 2 + 1);
            $lines = $picked->map(function (Product $p) use ($n) {
                $v = $p->productVariants->isNotEmpty() ? $p->productVariants[$n % $p->productVariants->count()] : null;

                return ['product' => $p, 'size' => $v?->size, 'color' => $v?->color, 'qty' => $n % 3 + 1];
            });

            $subtotal = $lines->sum(fn ($l) => $l['product']->price * $l['qty']);
            $shipping = $method === 'delivery' ? 15000 : 0;
            $isPaid = $pay === 'paid';
            $done = in_array($status, ['to_pack', 'ready', 'shipping', 'done'], true);

            $order = new Order();
            $order->forceFill([
                'user_id' => $c->id,
                'order_number' => 'UMI-' . $created->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                'subtotal' => $subtotal, 'shipping_cost' => $shipping, 'total' => $subtotal + $shipping,
                'shipping_method' => $method, 'address' => $method === 'delivery' ? $c->address : null,
                'phone' => $c->phone, 'receiver_name' => $c->name, 'area' => $areas[$ci],
                'payment_status' => $pay, 'payment_method' => $payType, 'status' => $status,
                'midtrans_order_id' => 'UMI-DEMO-' . Str::uuid(),
                'paid_at' => $isPaid ? $created->copy()->addMinutes(5) : null,
                'confirmed_at' => $done ? $created->copy()->addMinutes(30) : null,
                'ready_at' => in_array($status, ['ready', 'shipping', 'done'], true) ? $created->copy()->addHours(2) : null,
                'shipped_at' => in_array($status, ['shipping', 'done'], true) ? $created->copy()->addHours(5) : null,
                'completed_at' => $status === 'done' ? $created->copy()->addDays(2) : null,
                'received_at' => $status === 'done' ? $created->copy()->addDays(2) : null,
                'cancelled_at' => $status === 'cancelled' ? $created->copy()->addHour() : null,
                'reject_reason' => $status === 'cancelled' ? 'stock' : null,
                'courier' => $courier, 'tracking_number' => $resi,
                'created_at' => $created, 'updated_at' => $created,
            ])->save();

            foreach ($lines as $l) {
                OrderItem::create([
                    'order_id' => $order->id, 'product_id' => $l['product']->id, 'product_name' => $l['product']->name,
                    'size' => $l['size'], 'color' => $l['color'], 'price' => $l['product']->price, 'quantity' => $l['qty'],
                ]);
            }

            $orders[$n] = $order->load('items');
        }

        // Ulasan untuk pesanan yang sudah selesai.
        $comments = [
            5 => [5, 'Bahannya adem banget dan jatuhnya bagus, cocok buat acara formal. Pengiriman juga cepat!', 'Terima kasih banyak Kak! Ditunggu order selanjutnya 🤍'],
            6 => [4, 'Warnanya sedikit beda tipis dari foto, tapi bahannya nyaman dipakai.', null],
            7 => [3, 'Lumayan, tapi pengiriman agak lebih lama dari perkiraan. Produk sesuai deskripsi.', null],
        ];
        foreach ($comments as $n => [$rating, $text, $reply]) {
            $o = $orders[$n];
            Review::create([
                'user_id' => $o->user_id, 'product_id' => $o->items->first()->product_id, 'order_id' => $o->id,
                'rating' => $rating, 'comment' => $text, 'visible' => true,
                'admin_reply' => $reply, 'replied_at' => $reply ? now()->subDay() : null,
            ]);
        }

        // Dua pengajuan retur contoh.
        $i = $orders[5]->items->first();
        ReturnRequest::create([
            'user_id' => $orders[5]->user_id, 'order_id' => $orders[5]->id, 'product_id' => $i->product_id,
            'reason' => 'defect', 'description' => 'Ada robekan kecil di bagian keliman saat pertama kali dibuka.',
            'status' => 'pending', 'size' => $i->size, 'color' => $i->color, 'quantity' => 1, 'resolution' => 'refund',
        ]);

        $i = $orders[7]->items->first();
        ReturnRequest::create([
            'user_id' => $orders[7]->user_id, 'order_id' => $orders[7]->id, 'product_id' => $i->product_id,
            'reason' => 'size', 'description' => 'Ukurannya kekecilan, ingin tukar ke ukuran lebih besar.',
            'status' => 'awaiting', 'size' => $i->size, 'color' => $i->color, 'quantity' => 1,
            'resolution' => 'exchange', 'exchange_to' => 'XL', 'cost_bearer' => 'buyer',
            'courier_back' => 'J&T Express Regular', 'tracking_back' => '90123774', 'approved_at' => now()->subHours(20),
        ]);
    }
}
