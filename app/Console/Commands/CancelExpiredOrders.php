<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class CancelExpiredOrders extends Command
{
    protected $signature = 'orders:cancel-expired';
    protected $description = 'Batalkan pesanan yang belum dibayar lewat 24 jam dan kembalikan stoknya';

    public function handle(): int
    {
        // Pembeli menutup popup tanpa memilih metode bayar: lepas stoknya setelah 30 menit.
        Order::where('payment_status', 'pending')->where('status', 'new')
            ->whereNull('payment_method')
            ->where('created_at', '<', now()->subMinutes(30))
            ->get()->each->abandonIfUnpaid();

        $orders = Order::where('payment_status', 'pending')
            ->where('status', 'new')
            ->where('created_at', '<', now()->subHours(24)->subMinutes(5))
            ->get();

        foreach ($orders as $order) {
            $order->cancelAndRestock('cancelled', 'Pembayaran kedaluwarsa');
        }

        $this->info($orders->count() . ' pesanan dibatalkan.');

        return self::SUCCESS;
    }
}