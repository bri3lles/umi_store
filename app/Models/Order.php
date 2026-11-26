<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\Inventory;
use Illuminate\Support\Facades\DB;
use Midtrans\Config;
use Midtrans\Transaction;
use Throwable;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'order_number',
        'subtotal',
        'shipping_cost',
        'total',
        'shipping_method',
        'shipping_etd',
        'courier',
        'address',
        'phone',
        'receiver_name',
        'area',
        'payment_method',
        'payment_status',
        'status',
        'midtrans_order_id',
        'snap_token',
        'paid_at',
        'received_at',
        'confirmed_at',
        'ready_at',
        'shipped_at',
        'completed_at',
        'cancelled_at',
        'reject_reason',
        'reject_note',
        'tracking_number',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'received_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'ready_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'order_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ReturnRequest::class, 'order_id');
    }

    /** Tandai lunas. Aman dipanggil berulang (Midtrans bisa mengirim notifikasi lebih dari sekali). */
    public function markPaid(): void
    {
        if ($this->payment_status === 'paid') {
            return;
        }

        $this->update(['payment_status' => 'paid', 'paid_at' => now()]);

        // Produk baru keluar dari keranjang setelah benar-benar dibayar.
        $this->clearCartItems();
    }

    /** Batalkan pesanan yang belum dibayar dan kembalikan stok. Tidak berbuat apa-apa bila sudah lunas/dibatalkan. */
    public function cancelAndRestock(string $paymentStatus, string $note): void
    {
        DB::transaction(function () use ($paymentStatus, $note) {
            $order = self::lockForUpdate()->with('items.product')->find($this->id);

            if (! $order || $order->status === 'cancelled' || $order->payment_status === 'paid') {
                return;
            }

            foreach ($order->items as $item) {
                if ($item->product) {
                    Inventory::change(
                        $item->product, $item->size, $item->color, (int) $item->quantity,
                        'order_cancel', '#' . $order->order_number
                    );
                }
            }

            $order->update([
                'status' => 'cancelled',
                'payment_status' => $paymentStatus,
                'reject_reason' => 'other',
                'reject_note' => $note,
                'cancelled_at' => now(),
            ]);
        });
    }

    /** Terapkan status transaksi dari Midtrans. Idempoten. */
    public function applyMidtransStatus(string $transaction, ?string $fraud = null, ?string $paymentType = null): void
    {
        // Catat metode bayar saat Midtrans pertama kali menghubungi.
        if ($paymentType && ! $this->payment_method) {
            $this->update(['payment_method' => $paymentType]);
        }

        $paid = $transaction === 'settlement' || ($transaction === 'capture' && in_array($fraud, [null, 'accept'], true));

        if ($paid) {
            $this->markPaid();
        } elseif (in_array($transaction, ['expire', 'cancel', 'deny', 'failure'], true)) {
            $this->cancelAndRestock('cancelled', 'Pembayaran ' . $transaction . ' (Midtrans)');
        }
    }

    /** Buang item keranjang pembeli yang sudah menjadi pesanan ini. */
    public function clearCartItems(): void
    {
        foreach ($this->items as $i) {
            CartItem::where('user_id', $this->user_id)
                ->where('product_id', $i->product_id)
                ->where('size', (string) $i->size)
                ->where('color', (string) $i->color)
                ->where('selected', true)
                ->delete();
        }
    }

    /**
     * Pembeli menutup popup / keluar halaman sebelum membayar: pesanan dibatalkan (transaksi Midtrans
     * ikut dibatalkan bila sudah terbit, mis. QRIS/VA) dan stok dikembalikan. Produk tidak pernah
     * dihapus dari keranjang sebelum lunas, jadi otomatis "kembali" ke keranjang.
     * Bila ternyata sudah dibayar, pesanan dibiarkan dan statusnya diperbarui jadi lunas.
     *
     * @return bool true bila pesanan dibatalkan
     */
    public function abandonIfUnpaid(): bool
    {
        if ($this->payment_status !== 'pending' || $this->status === 'cancelled') {
            return $this->status === 'cancelled';
        }

        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');

        $status = $this->fetchMidtransStatus();

        if ($status === false) {
            return false; // gangguan jaringan: jangan membatalkan, coba lagi nanti
        }

        if ($status === null) {
            // 404: belum ada transaksi di Midtrans (metode bayar belum dipilih).
            $this->cancelAndRestock('cancelled', 'Pembayaran dibatalkan pembeli');

            return true;
        }

        // Transaksi sudah ada. Kalau belum lunas, batalkan di Midtrans supaya tidak bisa dibayar belakangan.
        $paid = ($status->transaction_status ?? '') === 'settlement'
            || (($status->transaction_status ?? '') === 'capture' && in_array($status->fraud_status ?? null, [null, 'accept'], true));

        if (! $paid) {
            try {
                Transaction::cancel($this->midtrans_order_id);
            } catch (Throwable $e) {
                // Gagal membatalkan (mis. baru saja dibayar): status dicek ulang di bawah.
            }

            $status = $this->fetchMidtransStatus() ?: $status;
        }

        $this->applyMidtransStatus(
            (string) ($status->transaction_status ?? ''),
            $status->fraud_status ?? null,
            $status->payment_type ?? null,
        );

        return $this->fresh()->status === 'cancelled';
    }

    /** @return object|null|false status transaksi; null = 404 (belum ada transaksi); false = gagal menghubungi Midtrans */
    private function fetchMidtransStatus(): object|null|false
    {
        try {
            return (object) Transaction::status($this->midtrans_order_id);
        } catch (Throwable $e) {
            if ((int) $e->getCode() === 404 || str_contains($e->getMessage(), '404')) {
                return null;
            }

            return false;
        }
    }

    /** Lepas stok pesanan milik pembeli yang ditinggalkan (belum lunas dan sudah lewat beberapa menit). */
    public static function releaseStaleFor(int $userId, int $minutes = 5): void
    {
        self::where('user_id', $userId)
            ->where('payment_status', 'pending')
            ->where('status', 'new')
            ->where('created_at', '<', now()->subMinutes($minutes))
            ->get()
            ->each->abandonIfUnpaid();
    }
}
