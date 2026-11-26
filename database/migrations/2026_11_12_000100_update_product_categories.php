<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    // Kategori toko disederhanakan menjadi: Kaos, Kemeja, Celana, Rok, Dress, Sweater, Hoodie.
    // - Produk kategori Hijab dihapus (yang sudah pernah dipesan/diretur hanya dinonaktifkan,
    //   karena order_items/returns menahan penghapusan produk).
    // - Kategori lama dipetakan ke kategori baru.
    public function up(): void
    {
        $hijabIds = DB::table('products')->where('category', 'like', '%hijab%')->pluck('id');

        foreach ($hijabIds as $id) {
            $used = DB::table('order_items')->where('product_id', $id)->exists()
                || DB::table('returns')->where('product_id', $id)->exists();

            if ($used) {
                DB::table('products')->where('id', $id)->update(['active' => false]);

                continue;
            }

            foreach (DB::table('product_photos')->where('product_id', $id)->pluck('path') as $path) {
                Storage::disk('public')->delete($path);
            }
            DB::table('products')->where('id', $id)->delete();
        }

        foreach (['Gamis' => 'Dress', 'Outer & Tunik' => 'Dress', 'Blouse' => 'Kemeja'] as $old => $new) {
            DB::table('products')->where('category', $old)->update(['category' => $new]);
        }

        DB::table('products')->where('category', 'Celana & Rok')->where('name', 'like', '%Rok%')->update(['category' => 'Rok']);
        DB::table('products')->where('category', 'Celana & Rok')->update(['category' => 'Celana']);
    }

    public function down(): void
    {
        // Penghapusan produk dan pemetaan kategori tidak bisa dikembalikan.
    }
};
