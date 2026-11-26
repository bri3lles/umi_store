<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnRequest extends Model
{
    protected $table = 'returns';

    protected $fillable = [
        'user_id', 'order_id', 'product_id', 'reason', 'description', 'photo', 'status', 'refund_amount',
        'size', 'color', 'quantity', 'resolution', 'cost_bearer', 'exchange_to', 'courier_back', 'tracking_back',
        'reject_reason', 'admin_note', 'qc_result', 'reference', 'offer_type', 'offer_value',
        'approved_at', 'arrived_at', 'completed_at', 'rejected_at',
        'photos', 'return_method', 'bank_name', 'bank_account', 'bank_holder', 'offer_response', 'offer_responded_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'arrived_at' => 'datetime',
            'completed_at' => 'datetime',
            'rejected_at' => 'datetime',
            'offer_responded_at' => 'datetime',
            'photos' => 'array',
        ];
    }

    /** Nomor tampilan, sama dengan yang dipakai di panel admin. */
    public function number(): string
    {
        return '#RET-' . ($this->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    /** Semua foto bukti (kolom `photo` lama + `photos` baru) sebagai URL publik. */
    public function photoUrls(): array
    {
        $paths = collect($this->photos ?? [])->when($this->photo, fn ($c) => $c->prepend($this->photo))->unique()->values();

        return $paths->map(fn ($p) => str_starts_with($p, 'http') ? $p
            : (str_starts_with($p, 'uploads/') ? asset($p) : asset('storage/' . $p)))->all();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
