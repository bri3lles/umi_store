<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    // Kategori resmi toko (urutan tampil di beranda/katalog). Nama file ikon beranda:
    // public/images/icon-{nama huruf kecil}.png
    public const CATEGORIES = ['Kaos', 'Kemeja', 'Celana', 'Rok', 'Dress', 'Sweater', 'Hoodie'];

    protected $fillable = [
        'name', 'slug', 'category', 'material', 'sku', 'label', 'description', 'details', 'image',
        'colors', 'sizes', 'variants_enabled',
        'cost_price', 'price', 'promo_price',
        'stock', 'stock_alert', 'readiness',
        'weight', 'length', 'width', 'height', 'couriers',
        'active', 'featured',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'colors' => 'array',
            'sizes' => 'array',
            'couriers' => 'array',
            'variants_enabled' => 'boolean',
            'active' => 'boolean',
            'featured' => 'boolean',
            'cost_price' => 'integer',
            'price' => 'integer',
            'promo_price' => 'integer',
            'stock' => 'integer',
            'stock_alert' => 'integer',
            'weight' => 'integer',
            'length' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /* ---------- Relasi ---------- */

    public function productVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function productPhotos(): HasMany
    {
        return $this->hasMany(ProductPhoto::class)->orderBy('sort_order');
    }

    /* ---------- Accessor: bentuk data disesuaikan dengan view yang sudah ada ---------- */

    // Dipakai di _form.blade & detail.blade: array assoc [color, size, extra, stock, sku]
    protected function variants(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->productVariants->map(fn ($v) => [
                'color' => $v->color,
                'size' => $v->size,
                'extra' => $v->extra_price,
                'stock' => $v->stock,
                'sku' => $v->sku,
            ])->all(),
        );
    }

    // Dipakai di admin/products/detail.blade: array assoc [id, label, color, src]
    protected function photos(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->productPhotos->map(fn ($p) => [
                'id' => $p->id,
                'label' => $p->label,
                'color' => $this->color,
                'src' => static::photoUrl($p->path),
            ])->all(),
        );
    }

    // Warna utama untuk thumbnail (x-admin.product-thumb)
    protected function color(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->colors[0]['hex'] ?? '#94A3B8',
        );
    }

    // Path foto -> URL: URL penuh dipakai apa adanya, "images/..." = aset publik, selain itu storage publik.
    public static function photoUrl(?string $path): string
    {
        if (! $path) {
            return asset('polo.jpg');
        }
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        return str_starts_with($path, 'images/') ? asset($path) : asset('storage/'.$path);
    }

    // URL foto utama untuk card/katalog (URL penuh, aset publik, atau storage publik)
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => static::photoUrl($this->image),
        );
    }

    // Sampul = foto pertama yang diunggah (urutan sort_order); null jika produk belum punya foto.
    // Dipakai di tabel Manajemen Produk (admin). Eager load `productPhotos` agar tidak N+1.
    protected function coverUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                $path = $this->productPhotos->first()?->path ?? $this->image;

                return $path ? static::photoUrl($path) : null;
            },
        );
    }

    // Promo hanya berlaku kalau lebih murah dari harga normal
    protected function onPromo(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->promo_price && $this->promo_price < $this->price,
        );
    }

    // Harga yang dibayar pembeli (promo bila berlaku)
    protected function finalPrice(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->on_promo ? $this->promo_price : $this->price,
        );
    }

    // out / low / ok, dipakai untuk class "pill--{stock_level}"
    protected function stockLevel(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->stock === 0 ? 'out' : ($this->stock <= $this->stock_alert ? 'low' : 'ok'),
        );
    }

    protected function stockLabel(): Attribute
    {
        return Attribute::make(
            get: function () {
                $level = $this->stock_level;
                $suffix = $level === 'low' ? ' (Menipis)' : ($level === 'out' ? ' (Habis)' : '');

                return $this->stock.' pcs'.$suffix;
            },
        );
    }

    // active / out / off, dipakai untuk badge status & filter status
    protected function statusKey(): Attribute
    {
        return Attribute::make(
            get: fn () => ! $this->active ? 'off' : ($this->stock === 0 ? 'out' : 'active'),
        );
    }
}
