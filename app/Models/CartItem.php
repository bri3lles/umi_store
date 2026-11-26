<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['user_id', 'product_id', 'size', 'color', 'quantity', 'selected'];

    protected $casts = [
        'selected' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /** Varian (warna + ukuran) yang cocok dengan item ini, bila produk memakai varian. */
    public function variant(): ?ProductVariant
    {
        // Sama dengan Inventory::findVariant: varian hanya dipakai bila diaktifkan di produk.
        if (! $this->product->variants_enabled) {
            return null;
        }

        return $this->product->productVariants
            ->first(fn ($v) => (string) $v->color === (string) $this->color && (string) $v->size === (string) $this->size);
    }

    /** Stok yang tersedia untuk item ini (stok varian bila ada, selain itu stok produk). */
    public function availableStock(): int
    {
        return (int) ($this->variant()?->stock ?? $this->product->stock);
    }

    /** Harga satuan: harga akhir produk (promo bila berlaku) + tambahan harga varian. */
    public function unitPrice(): int
    {
        return (int) $this->product->final_price + (int) ($this->variant()?->extra_price ?? 0);
    }

    public function isAvailable(): bool
    {
        return $this->product->active && $this->availableStock() > 0;
    }

    /** Bentuk data untuk halaman keranjang & checkout. */
    public function toPayload(): array
    {
        $stock = $this->availableStock();

        return [
            'id' => $this->id,
            'productId' => $this->product->slug,
            'name' => $this->product->name,
            'url' => route('detail', $this->product->slug),
            'image' => $this->product->image_url,
            'size' => $this->size,
            'color' => $this->color,
            'colorHex' => collect($this->product->colors ?? [])->firstWhere('name', $this->color)['hex'] ?? null,
            'price' => $this->unitPrice(),
            'qty' => $this->quantity,
            'stock' => $stock,
            'available' => $this->isAvailable(),
            'selected' => $this->selected,
        ];
    }
}
