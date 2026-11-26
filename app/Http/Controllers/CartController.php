<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Keranjang belanja milik akun yang login (tabel cart_items).
 * Semua route memakai middleware 'auth'.
 */
class CartController extends Controller
{
    private function items(Request $request)
    {
        return CartItem::where('user_id', $request->user()->id)
            ->with(['product.productVariants'])
            ->orderByDesc('id')
            ->get();
    }

    private function state(Request $request): JsonResponse
    {
        $items = $this->items($request)->map->toPayload()->values();

        return response()->json(['items' => $items, 'count' => $items->sum('qty')]);
    }

public function index(Request $request)
    {
        \App\Models\Order::releaseStaleFor($request->user()->id);

        $items = $this->items($request)->map->toPayload()->values();

        return view('keranjang', compact('items'));
    }

    /** Dipanggil halaman detail produk (Tambah ke Keranjang / Beli Sekarang). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product' => 'required|string|exists:products,slug',
            'size' => 'nullable|string|max:40',
            'color' => 'nullable|string|max:80',
            'quantity' => 'required|integer|min:1|max:999',
            'buy_now' => 'sometimes|boolean',
        ]);

        $product = Product::where('slug', $data['product'])->where('active', true)->with('productVariants')->first();
        if (! $product) {
            return response()->json(['message' => 'Produk tidak tersedia.'], 422);
        }

        $size = (string) ($data['size'] ?? '');
        $color = (string) ($data['color'] ?? '');
        $uid = $request->user()->id;

        $item = CartItem::firstOrNew(
            ['user_id' => $uid, 'product_id' => $product->id, 'size' => $size, 'color' => $color],
            ['quantity' => 0]
        );
        $item->setRelation('product', $product);

        if ($product->variants_enabled && $product->productVariants->isNotEmpty() && ! $item->variant()) {
            return response()->json(['message' => 'Pilih ukuran dan warna terlebih dahulu.'], 422);
        }

        $stock = $item->availableStock();
        $newQty = (int) $item->quantity + (int) $data['quantity'];

        if ($stock < 1) {
            return response()->json(['message' => 'Stok produk habis.'], 422);
        }
        if ($newQty > $stock) {
            return response()->json(['message' => 'Jumlah melebihi stok tersedia (' . $stock . ').'], 422);
        }

        $item->quantity = $newQty;
        $item->selected = true;
        $item->save();

        // "Beli Sekarang": hanya item ini yang dibawa ke checkout.
        if ($request->boolean('buy_now')) {
            CartItem::where('user_id', $uid)->where('id', '!=', $item->id)->update(['selected' => false]);
        }

        return $this->state($request);
    }

    public function update(Request $request, CartItem $item): JsonResponse
    {
        abort_unless($item->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'quantity' => 'sometimes|integer|min:1|max:999',
            'selected' => 'sometimes|boolean',
        ]);

        if (isset($data['quantity'])) {
            $item->load('product.productVariants');
            $stock = $item->availableStock();

            if ($data['quantity'] > $stock) {
                return response()->json(['message' => 'Jumlah melebihi stok tersedia (' . $stock . ').'], 422);
            }
        }

        $item->update($data);

        return $this->state($request);
    }

    public function destroy(Request $request, CartItem $item): JsonResponse
    {
        abort_unless($item->user_id === $request->user()->id, 404);
        $item->delete();

        return $this->state($request);
    }

    public function selectAll(Request $request): JsonResponse
    {
        $data = $request->validate(['selected' => ['required', 'boolean']]);
        CartItem::where('user_id', $request->user()->id)->update(['selected' => (bool) $data['selected']]);

        return $this->state($request);
    }

    /** Hapus semua item yang tercentang (tombol "Hapus Terpilih" & setelah checkout berhasil). */
    public function destroySelected(Request $request): JsonResponse
    {
        // Hanya item yang benar-benar bisa dibeli; item stok habis tidak ikut terhapus.
        $this->items($request)->where('selected', true)->filter->isAvailable()->each->delete();

        return $this->state($request);
    }

    public function toWishlist(Request $request, CartItem $item): JsonResponse
    {
        abort_unless($item->user_id === $request->user()->id, 404);
        Wishlist::firstOrCreate(['user_id' => $request->user()->id, 'product_id' => $item->product_id]);
        $item->delete();

        return $this->state($request);
    }
}
