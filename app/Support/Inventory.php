<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya tempat stok diubah. Setiap perubahan dicatat ke stock_movements,
 * dan stok produk selalu = jumlah stok seluruh varian (bila produk memakai varian).
 */
class Inventory
{
    public static function findVariant(Product $product, ?string $size, ?string $color): ?ProductVariant
    {
        if (! $product->variants_enabled || ! $product->productVariants()->exists()) {
            return null;
        }

        return $product->productVariants()
            ->where(fn ($q) => $size === null || $size === '' ? $q->whereNull('size') : $q->where('size', $size))
            ->where(fn ($q) => $color === null || $color === '' ? $q->whereNull('color') : $q->where('color', $color))
            ->first();
    }

    /** Tambah/kurangi stok (delta positif = masuk, negatif = keluar). Stok tidak pernah di bawah 0. */
    public static function change(
        Product $product, ?string $size, ?string $color, int $delta,
        string $reason, ?string $reference = null, ?int $userId = null, ?string $note = null
    ): void {
        DB::transaction(function () use ($product, $size, $color, $delta, $reason, $reference, $userId, $note) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $variant = self::findVariant($product, $size, $color);

            if ($variant) {
                $variant = ProductVariant::lockForUpdate()->findOrFail($variant->id);
                $before = (int) $variant->stock;
                $after = max(0, $before + $delta);
                $variant->update(['stock' => $after]);
                self::syncProductStock($product);
            } else {
                $before = (int) $product->stock;
                $after = max(0, $before + $delta);
                $product->update(['stock' => $after]);
            }

            self::log($product, $variant, $after - $before, $after, $reason, $reference, $userId, $note);
        });
    }

    /** Set stok ke angka tertentu (penyesuaian manual dari halaman Stok). */
    public static function set(
        Product $product, ?ProductVariant $variant, int $quantity,
        string $reason, ?string $note = null, ?int $userId = null
    ): void {
        DB::transaction(function () use ($product, $variant, $quantity, $reason, $note, $userId) {
            $quantity = max(0, $quantity);

            if ($variant) {
                $before = (int) $variant->stock;
                $variant->update(['stock' => $quantity]);
                self::syncProductStock($product);
            } else {
                $before = (int) $product->stock;
                $product->update(['stock' => $quantity]);
            }

            self::log($product, $variant, $quantity - $before, $quantity, $reason, null, $userId, $note);
        });
    }

    public static function syncProductStock(Product $product): void
    {
        if ($product->variants_enabled && $product->productVariants()->exists()) {
            $product->update(['stock' => (int) $product->productVariants()->sum('stock')]);
        }
    }

    private static function log(
        Product $product, ?ProductVariant $variant, int $delta, int $after,
        string $reason, ?string $reference, ?int $userId, ?string $note
    ): void {
        StockMovement::create([
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'user_id' => $userId,
            'delta' => $delta,
            'stock_after' => $after,
            'reason' => $reason,
            'reference' => $reference,
            'note' => $note,
        ]);
    }

    /** Warna (hex) sebuah varian untuk thumbnail; jatuh ke warna utama produk. */
    public static function colorHex(Product $product, ?string $colorName): string
    {
        $match = collect($product->colors ?? [])
            ->first(fn ($c) => is_array($c) && ($c['name'] ?? null) === $colorName);

        return $match['hex'] ?? $product->color;
    }

    /**
     * Daftar baris stok: satu baris per varian, atau per produk bila tidak memakai varian.
     * Dipakai halaman Stok dan kartu "Stok Menipis" di dashboard.
     */
    public static function items(): Collection
    {
        $rows = collect();

        foreach (Product::with(['productVariants', 'productPhotos'])->orderBy('name')->get() as $p) {
            $alert = (int) ($p->stock_alert ?? 5);

            if ($p->variants_enabled && $p->productVariants->isNotEmpty()) {
                foreach ($p->productVariants as $v) {
                    $rows->push(self::row($p, $v, $alert));
                }
            } else {
                $rows->push(self::row($p, null, $alert));
            }
        }

        return $rows;
    }

    private static function row(Product $p, ?ProductVariant $v, int $alert): object
    {
        $stock = (int) ($v ? $v->stock : $p->stock);

        $parts = [];
        if ($v?->color) {
            $parts[] = 'Warna: ' . $v->color;
        }
        if ($v?->size) {
            $parts[] = 'Ukuran: ' . $v->size;
        }

        // Foto: foto warna yang diunggah di Manajemen Produk (label = nama warna);
        // varian tanpa foto warna memakai warnanya saja (kotak berwarna). Produk tanpa varian memakai sampulnya.
        $photoPath = null;
        if ($v?->color) {
            $photoPath = $p->productPhotos->first(fn ($ph) => strcasecmp((string) $ph->label, $v->color) === 0)?->path;
        } elseif (! $v) {
            $photoPath = $p->productPhotos->first()?->path ?? $p->image;
        }

        return (object) [
            'photo' => $photoPath ? Product::photoUrl($photoPath) : null,
            'id' => $v ? 'v' . $v->id : 'p' . $p->id,
            'product_id' => $p->id,
            'variant_id' => $v?->id,
            'name' => $p->name,
            'variant' => $parts ? implode(' • ', $parts) : 'Tanpa varian',
            'category' => $p->category,
            'sku' => ($v?->sku) ?: $p->sku,
            'stock' => $stock,
            'color' => self::colorHex($p, $v?->color),
            'level' => $stock === 0 ? 'out' : ($stock <= $alert ? 'low' : 'ok'),
            'updated' => AdminFormat::ago(($v ?? $p)->updated_at),
        ];
    }
}
