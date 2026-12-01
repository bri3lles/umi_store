<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Support\AdminFormat;
use App\Support\Inventory;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public function index()
    {
        $now = now();

        // Omzet = nilai produk (subtotal) dari pesanan yang sudah dibayar dan tidak dibatalkan.
        /** @var Collection $rows */
        $rows = Order::query()
            ->where('payment_status', 'paid')->where('status', '!=', 'cancelled')
            ->whereNotNull('paid_at')
            ->get(['subtotal', 'paid_at']);

        $totalRevenue = (int) $rows->sum('subtotal');
        $sum = fn (Carbon $from, Carbon $to): int => (int) $rows
            ->filter(fn ($o) => $o->paid_at->between($from, $to))->sum('subtotal');

        $chart = [
            'day' => $this->dayPoints($now, $sum),
            'week' => $this->weekPoints($now, $sum),
            'month' => $this->monthPoints($now, $sum),
            'year' => $this->yearPoints($now, $sum),
            'all' => $this->allPoints($now, $rows, $sum),
        ];

        $paid = Order::query()->where('payment_status', 'paid');
        $lowStock = Inventory::items()->where('level', '!=', 'ok');

        return view('admin.dashboard', [
            'todayLabel' => $now->copy()->locale('id')->translatedFormat('j F Y'),
            'monthLabel' => $now->copy()->locale('id')->translatedFormat('M Y'),
            'stats' => [
                ['label' => 'Total Omzet', 'sub' => 'Keseluruhan', 'value' => AdminFormat::rp($totalRevenue),
                    'tone' => 'blue', 'icon' => 'credit-card', 'route' => 'admin.reports.index'],
                ['label' => 'Perlu Diproses', 'sub' => 'Siap dikemas & dikirim', 'value' => (clone $paid)->where('status', 'to_pack')->count(),
                    'tone' => 'blue', 'icon' => 'bag', 'route' => 'admin.orders.index'],
                ['label' => 'Stok Menipis', 'sub' => 'Batas aman katalog', 'value' => $lowStock->count(),
                    'tone' => 'amber', 'icon' => 'archive', 'route' => 'admin.stock.index'],
                ['label' => 'Pengajuan Retur', 'sub' => 'Keluhan pelanggan', 'value' => ReturnRequest::whereIn('status', ['pending', 'review'])->count(),
                    'tone' => 'red', 'icon' => 'return', 'route' => 'admin.returns.index'],
            ],
            'chart' => $chart,
            'totalRevenue' => $totalRevenue,
            'categories' => $this->categories($now),
            'orders' => (clone $paid)->with(['user', 'items'])
                ->whereDate('created_at', $now->toDateString())
                ->latest()->limit(10)->get()
                ->map(fn (Order $o) => $this->row($o))->all(),
        ]);
    }

    /** Hari ini: 8 blok x 3 jam. */
    private function dayPoints(Carbon $now, \Closure $sum): array
    {
        $start = $now->copy()->startOfDay();
        $pts = [];
        for ($k = 0; $k < 8; $k++) {
            $from = $start->copy()->addHours($k * 3);
            $pts[] = ['l' => $from->format('H') . ':00', 'v' => $sum($from, $from->copy()->addHours(3)->subSecond())];
        }

        return ['points' => $pts];
    }

    /** Minggu ini: 7 hari terakhir. */
    private function weekPoints(Carbon $now, \Closure $sum): array
    {
        $days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $today = $now->copy()->startOfDay();
        $pts = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $pts[] = ['l' => $days[$d->dayOfWeek], 'v' => $sum($d, $d->copy()->endOfDay())];
        }

        return ['points' => $pts];
    }

    /** Bulan ini: 4 blok x 7 hari (28 hari terakhir). */
    private function monthPoints(Carbon $now, \Closure $sum): array
    {
        $today = $now->copy()->startOfDay();
        $pts = [];
        for ($k = 0; $k < 4; $k++) {
            $from = $today->copy()->subDays(27 - $k * 7);
            $pts[] = ['l' => 'Mgg ' . ($k + 1), 'v' => $sum($from, $from->copy()->addDays(6)->endOfDay())];
        }

        return ['points' => $pts];
    }

    /** Tahun ini: Januari - Desember. */
    private function yearPoints(Carbon $now, \Closure $sum): array
    {
        $pts = [];
        for ($m = 1; $m <= 12; $m++) {
            $from = Carbon::create($now->year, $m, 1)->startOfMonth();
            $pts[] = ['l' => self::MONTHS[$m - 1], 'v' => $sum($from, $from->copy()->endOfMonth())];
        }

        return ['points' => $pts];
    }

    /** Semua: per bulan (maks. 12 bulan), atau per tahun bila toko sudah lebih dari setahun. */
    private function allPoints(Carbon $now, Collection $rows, \Closure $sum): array
    {
        $first = $rows->min('paid_at');
        if (! $first) {
            return ['points' => [['l' => self::MONTHS[$now->month - 1], 'v' => 0]]];
        }

        $first = Carbon::parse($first);
        $months = $first->copy()->startOfMonth()->diffInMonths($now->copy()->startOfMonth()) + 1;
        $pts = [];

        if ($months <= 12) {
            for ($i = 0; $i < $months; $i++) {
                $from = $first->copy()->startOfMonth()->addMonths($i);
                $pts[] = ['l' => self::MONTHS[$from->month - 1], 'v' => $sum($from, $from->copy()->endOfMonth())];
            }
        } else {
            for ($y = $first->year; $y <= $now->year; $y++) {
                $from = Carbon::create($y, 1, 1)->startOfYear();
                $pts[] = ['l' => (string) $y, 'v' => $sum($from, $from->copy()->endOfYear())];
            }
        }

        return ['points' => $pts];
    }

    /** Kontribusi omzet per kategori produk pada bulan berjalan. */
    private function categories(Carbon $now): array
    {
        $rows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.payment_status', 'paid')->where('orders.status', '!=', 'cancelled')
            ->whereBetween('orders.paid_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->groupBy('products.category')
            ->selectRaw('products.category as name, SUM(order_items.price * order_items.quantity) as total')
            ->orderByDesc('total')->limit(5)->get();

        $grand = (int) $rows->sum('total');

        return $rows->map(fn ($r) => [
            'name' => $r->name,
            'total' => (int) $r->total,
            'percent' => $grand > 0 ? (int) round($r->total / $grand * 100) : 0,
        ])->all();
    }

    private function row(Order $o): array
    {
        [$label, $status] = [
            'new' => ['Menunggu Konfirmasi', 'wait'],
            'to_pack' => ['Perlu Dikemas', 'paid'],
            'ready' => ['Siap Dikirim', 'paid'],
            'shipping' => ['Sedang Dikirim', 'ship'],
            'done' => ['Selesai Diterima', 'done'],
            'cancelled' => ['Dibatalkan', 'cancel'],
        ][$o->status] ?? ['Menunggu Konfirmasi', 'wait'];

        $first = $o->items->first();

        return [
            'no' => '#' . $o->order_number,
            'buyer' => $o->receiver_name ?: ($o->user->name ?? 'Pembeli'),
            'city' => $o->area ?: ($o->shipping_method === 'pickup' ? 'Ambil di toko' : '-'),
            'product' => $first?->product_name ?? '-',
            'qty' => (int) $o->items->sum('quantity'),
            'total' => (int) $o->total,
            'status' => $status, 'status_label' => $label,
            'time' => AdminFormat::when($o->created_at),
        ];
    }
}