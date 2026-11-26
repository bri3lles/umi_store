<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Laporan dihitung dari pesanan yang sudah dibayar dan tidak dibatalkan:
 * omzet = subtotal produk (tanpa ongkir), HPP = jumlah x harga modal produk (cost_price),
 * laba = omzet - HPP. Produk tanpa harga modal dihitung HPP 0.
 */
class ReportController extends Controller
{
    private const HOUR_SLOTS = ['06:00', '09:00', '12:00', '15:00', '18:00', '21:00'];

    public function index(Request $request)
    {
        $now = now();
        $ranges = [
            'today' => 'Hari Ini', 'week' => '7 Hari Terakhir',
            'month' => 'Bulan Ini (' . $now->copy()->locale('id')->translatedFormat('F Y') . ')',
            'year' => 'Tahun Ini',
        ];
        $range = array_key_exists((string) $request->range, $ranges) || $request->range === 'custom' ? $request->range : 'month';

        $to = $now->copy();
        $customFrom = $customTo = null;
        if ($range === 'custom') {
            $customFrom = $this->parseDate($request->from);
            $customTo = $this->parseDate($request->to);
            if (! $customFrom || ! $customTo) {
                $range = 'month';
            } else {
                if ($customFrom->gt($customTo)) {
                    [$customFrom, $customTo] = [$customTo, $customFrom];
                }
                $customTo = $customTo->gt($now) ? $now->copy()->startOfDay() : $customTo;
                $customFrom = $customFrom->gt($customTo) ? $customTo->copy() : $customFrom;
                $to = $customTo->copy()->endOfDay();
                $loc = fn (Carbon $d) => $d->copy()->locale('id')->translatedFormat('j M Y');
                $ranges['custom'] = $customFrom->isSameDay($customTo) ? $loc($customFrom) : $loc($customFrom) . ' – ' . $loc($customTo);
            }
        }

        [$from, $slots, $keyOf] = $this->slots($range, $now, $customFrom, $customTo);
        $hourly = $range === 'today' || ($range === 'custom' && $customFrom->isSameDay($customTo));

        $orders = Order::with('items.product')
            ->where('payment_status', 'paid')->where('status', '!=', 'cancelled')
            ->whereBetween('paid_at', [$from, $to->copy()->endOfDay()])
            ->get();

        $categories = [];
        $products = [];
        $totals = ['orders' => 0, 'qty' => 0, 'omzet' => 0, 'hpp' => 0, 'laba' => 0];

        foreach ($orders as $o) {
            $qty = (int) $o->items->sum('quantity');
            $hpp = (int) $o->items->sum(fn ($i) => $i->quantity * ($i->product->cost_price ?? 0));
            $omzet = (int) $o->subtotal;

            $key = $keyOf($o->paid_at);
            if (isset($slots[$key])) {
                $slots[$key]['orders']++;
                $slots[$key]['qty'] += $qty;
                $slots[$key]['omzet'] += $omzet;
                $slots[$key]['hpp'] += $hpp;
            }

            $totals['orders']++;
            $totals['qty'] += $qty;
            $totals['omzet'] += $omzet;
            $totals['hpp'] += $hpp;

            foreach ($o->items as $i) {
                $cat = $i->product->category ?? 'Lainnya';
                $categories[$cat] = ($categories[$cat] ?? 0) + $i->price * $i->quantity;
                $products[$i->product_name] = ($products[$i->product_name] ?? 0) + $i->quantity;
            }
        }
        $totals['laba'] = $totals['omzet'] - $totals['hpp'];

        $slots = collect($slots)->map(fn ($s) => $s + ['laba' => $s['omzet'] - $s['hpp']])->values();

        arsort($categories);
        $catTotal = array_sum($categories) ?: 1;
        $topCategories = collect($categories)->take(4)->map(fn ($value, $name) => [
            'name' => $name, 'percent' => (int) round($value / $catTotal * 100), 'value' => (int) $value,
        ])->values()->all();

        arsort($products);
        $topProduct = $products ? ['name' => array_key_first($products), 'sold' => (int) reset($products)] : ['name' => '-', 'sold' => 0];

        // Tabel harian: untuk "Hari Ini" cukup satu baris ringkasan, selain itu ikut slot grafik.
        $rows = $hourly
            ? collect([[
                'label' => ($range === 'custom' ? $customFrom : $now)->copy()->locale('id')->translatedFormat('j M'), 'orders' => $totals['orders'],
                'qty' => $totals['qty'], 'omzet' => $totals['omzet'], 'hpp' => $totals['hpp'], 'laba' => $totals['laba'], 'today' => $range === 'today',
            ]])
            : $slots->map(fn ($s, $i) => $s + ['today' => ! in_array($range, ['year', 'custom'], true) && $i === $slots->count() - 1]);

        $peak = $slots->sortByDesc('omzet')->first();

        return view('admin.reports.summary', [
            'ranges' => $ranges, 'range' => $range,
            'customFrom' => $customFrom?->toDateString() ?? $now->copy()->startOfMonth()->toDateString(),
            'customTo' => $customTo?->toDateString() ?? $now->toDateString(),
            'chart' => ['label' => $slots->pluck('label')->all(), 'omzet' => $slots->pluck('omzet')->all(), 'laba' => $slots->pluck('laba')->all()],
            'peak' => $peak,
            'categories' => $topCategories, 'topProduct' => $topProduct,
            'daily' => $rows->reverse()->values(),
            'totals' => $totals,
        ]);
    }

    /** Siapkan slot grafik (kunci => data kosong), batas awal, dan fungsi pemetaan waktu -> kunci slot. */
    private function parseDate(?string $value): ?Carbon
    {
        if (! $value || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function slots(string $range, Carbon $now, ?Carbon $customFrom = null, ?Carbon $customTo = null): array
    {
        $blank = ['orders' => 0, 'qty' => 0, 'omzet' => 0, 'hpp' => 0];
        $slots = [];

        if ($range === 'custom') {
            if ($customFrom->isSameDay($customTo)) {
                foreach (self::HOUR_SLOTS as $i => $label) {
                    $slots[$i] = ['label' => $label] + $blank;
                }

                return [$customFrom->copy(), $slots, fn (Carbon $d) => min(5, max(0, intdiv($d->hour - 6, 3)))];
            }

            // Rentang panjang (> 92 hari) dikelompokkan per bulan agar grafik tetap terbaca.
            if ($customFrom->diffInDays($customTo) > 92) {
                for ($d = $customFrom->copy()->startOfMonth(); $d->lte($customTo); $d = $d->copy()->addMonth()) {
                    $slots[$d->format('Y-m')] = ['label' => $d->copy()->locale('id')->translatedFormat('M y')] + $blank;
                }

                return [$customFrom->copy(), $slots, fn (Carbon $d) => $d->format('Y-m')];
            }

            for ($d = $customFrom->copy(); $d->lte($customTo); $d = $d->copy()->addDay()) {
                $slots[$d->toDateString()] = ['label' => $d->copy()->locale('id')->translatedFormat('j M')] + $blank;
            }

            return [$customFrom->copy(), $slots, fn (Carbon $d) => $d->toDateString()];
        }

        if ($range === 'today') {
            foreach (self::HOUR_SLOTS as $i => $label) {
                $slots[$i] = ['label' => $label] + $blank;
            }

            return [$now->copy()->startOfDay(), $slots, fn (Carbon $d) => min(5, max(0, intdiv($d->hour - 6, 3)))];
        }

        if ($range === 'year') {
            for ($m = 1; $m <= $now->month; $m++) {
                $slots[$m] = ['label' => Carbon::create($now->year, $m, 1)->locale('id')->translatedFormat('M')] + $blank;
            }

            return [$now->copy()->startOfYear(), $slots, fn (Carbon $d) => $d->month];
        }

        $from = $range === 'week' ? $now->copy()->subDays(6)->startOfDay() : $now->copy()->startOfMonth();
        for ($d = $from->copy(); $d->lte($now); $d = $d->copy()->addDay()) {
            $slots[$d->toDateString()] = ['label' => $d->copy()->locale('id')->translatedFormat('j M')] + $blank;
        }

        return [$from, $slots, fn (Carbon $d) => $d->toDateString()];
    }
}
