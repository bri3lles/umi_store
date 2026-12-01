<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'user_id', 'product_id', 'order_id', 'rating', 'comment', 'visible',
        'admin_reply', 'replied_at', 'reported', 'photos',
    ];

    protected function casts(): array
    {
        return [
            'visible' => 'boolean',
            'reported' => 'boolean',
            'photos' => 'array',
            'replied_at' => 'datetime',
        ];
    }

    /**
     * Ringkasan rating untuk halaman publik (Tentang). Sama dengan yang dilihat pembeli di halaman produk:
     * hanya ulasan yang tidak disembunyikan admin (visible = true).
     */
    public static function publicSummary(): array
    {
        $q = static::where('visible', true);
        $total = (clone $q)->count();

        return [
            'avg' => $total ? round((float) (clone $q)->avg('rating'), 1) : 0.0,
            'total' => $total,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}