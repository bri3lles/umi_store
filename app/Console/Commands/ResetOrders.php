<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\Inventory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus SEMUA data pesanan (untuk membuang data uji coba).
 *
 * Yang ikut terhapus: orders, order_items, returns, dan reviews (ulasan terikat ke pesanan lewat foreign key).
 * Stok yang tadinya terpotong / kembali karena pesanan dikembalikan ke angka semula, lalu riwayat
 * stok bertipe order / order_cancel / return dihapus. Produk, varian, user, dan keranjang tidak disentuh.
 */
class ResetOrders extends Command
{
    protected $signature = 'orders:reset {--force : Lewati konfirmasi}';
    protected $description = 'Hapus semua data pesanan (beserta retur & ulasan terkait) dan kembalikan stok ke angka sebelum pesanan';

    public function handle(): int
    {
        $count = DB::table('orders')->count();
        $reviews = DB::table('reviews')->count();
        $returns = DB::table('returns')->count();

        $this->line("Akan menghapus {$count} pesanan, {$returns} retur, dan {$reviews} ulasan (ulasan ikut terhapus karena terikat ke pesanan).");

        if (! $this->option('force') && ! $this->confirm('Lanjutkan? Tindakan ini tidak bisa dibatalkan.')) {
            $this->warn('Dibatalkan.');

            return self::FAILURE;
        }

        $reasons = ['order', 'order_cancel', 'return'];
        $touched = [];

        DB::transaction(function () use ($reasons, &$touched) {
            // Kembalikan stok: balikkan jumlah bersih semua pergerakan stok yang berasal dari pesanan.
            $moves = DB::table('stock_movements')->whereIn('reason', $reasons)
                ->selectRaw('product_id, product_variant_id, SUM(delta) as net')
                ->groupBy('product_id', 'product_variant_id')->get();

            foreach ($moves as $m) {
                $net = (int) $m->net;
                if ($net === 0) {
                    continue;
                }

                if ($m->product_variant_id) {
                    DB::table('product_variants')->where('id', $m->product_variant_id)
                        ->update(['stock' => DB::raw('GREATEST(0, stock - (' . $net . '))')]);
                } else {
                    DB::table('products')->where('id', $m->product_id)
                        ->update(['stock' => DB::raw('GREATEST(0, stock - (' . $net . '))')]);
                }
                $touched[$m->product_id] = true;
            }

            DB::table('stock_movements')->whereIn('reason', $reasons)->delete();

            // reviews, returns, order_items ikut terhapus lewat ON DELETE CASCADE.
            DB::table('orders')->delete();

            // Stok produk = jumlah stok semua variannya.
            foreach (Product::whereIn('id', array_keys($touched))->get() as $product) {
                Inventory::syncProductStock($product);
            }
        });

        if (DB::getDriverName() === 'mysql') {
            foreach (['orders', 'order_items', 'returns', 'reviews'] as $table) {
                DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
            }
        }

        $this->info('Selesai. Semua data pesanan sudah dihapus dan stok dikembalikan.');

        return self::SUCCESS;
    }
}
