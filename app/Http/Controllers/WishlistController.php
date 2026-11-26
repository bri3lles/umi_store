<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Wishlist milik akun yang login (tabel wishlists). */
class WishlistController extends Controller
{
    /** Tambah bila belum ada, hapus bila sudah ada. */
    public function toggle(Request $request, Product $product): JsonResponse
    {
        $where = ['user_id' => $request->user()->id, 'product_id' => $product->id];
        $existing = Wishlist::where($where)->first();

        if ($existing) {
            $existing->delete();
            $active = false;
        } else {
            Wishlist::create($where);
            $active = true;
        }

        return response()->json(['active' => $active]);
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        Wishlist::where(['user_id' => $request->user()->id, 'product_id' => $product->id])->delete();

        return response()->json(['active' => false]);
    }
}
