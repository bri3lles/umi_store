<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Support\Inventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** Stok per varian (atau per produk bila tanpa varian). Setiap perubahan tercatat di stock_movements. */
class StockController extends Controller
{
    private const REASONS = [
        'restock' => 'Restock / barang masuk',
        'damaged' => 'Barang rusak',
        'lost' => 'Barang hilang',
        'correction' => 'Koreksi hasil cek fisik',
    ];

    // Label untuk alasan yang dicatat otomatis oleh sistem.
    private const SYSTEM_REASONS = [
        'order' => 'Pesanan', 'order_cancel' => 'Pesanan dibatalkan', 'return' => 'Retur diterima',
        'exchange' => 'Barang pengganti retur', 'initial' => 'Stok awal',
    ];

    public function index(Request $request)
    {
        $all = Inventory::items();
        $counts = [
            'all' => $all->count(),
            'low' => $all->where('level', 'low')->count(),
            'out' => $all->where('level', 'out')->count(),
        ];

        $filtered = $all
            ->when($request->q, fn ($c, $q) => $c->filter(
                fn ($i) => str_contains(strtolower($i->name . ' ' . $i->variant . ' ' . $i->category . ' ' . $i->sku), strtolower($q))
            ))
            ->when(in_array($request->status, ['ok', 'low', 'out'], true), fn ($c) => $c->where('level', $request->status))
            ->values();

        $perPage = 6;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $items = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(), $filtered->count(), $perPage, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        // Riwayat hanya dimuat untuk baris yang tampil di halaman ini.
        $items->getCollection()->each(fn ($i) => $i->history = $this->history($i));

        return view('admin.stock.manage', ['reasons' => self::REASONS] + compact('items', 'counts'));
    }

    /** $item = "v{id varian}" atau "p{id produk}" (produk tanpa varian). */
    public function adjust(Request $request, string $item): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:0',
            'reason' => 'required|in:' . implode(',', array_keys(self::REASONS)),
            'note' => 'nullable|string|max:255',
        ]);

        $kind = substr($item, 0, 1);
        $id = (int) substr($item, 1);
        abort_unless(in_array($kind, ['v', 'p'], true) && $id > 0, 404);

        if ($kind === 'v') {
            $variant = ProductVariant::with('product')->findOrFail($id);
            $product = $variant->product;
            $label = $product->name . ' (' . implode(' / ', array_filter([$variant->color, $variant->size])) . ')';
        } else {
            $variant = null;
            $product = Product::findOrFail($id);
            $label = $product->name;
        }

        Inventory::set($product, $variant, (int) $data['quantity'], $data['reason'], $data['note'] ?? null, auth()->id());

        return back()->with('success', "Stok {$label} diubah menjadi {$data['quantity']} pcs.");
    }

    private function history(object $item): array
    {
        return StockMovement::with('user')
            ->where('product_id', $item->product_id)
            ->when($item->variant_id, fn ($q, $v) => $q->where('product_variant_id', $v), fn ($q) => $q->whereNull('product_variant_id'))
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(function ($m) {
                $label = (self::REASONS[$m->reason] ?? self::SYSTEM_REASONS[$m->reason] ?? $m->reason)
                    . ($m->reference ? ' ' . $m->reference : '')
                    . ($m->note ? ' — ' . $m->note : '');

                return [
                    'date' => \App\Support\AdminFormat::datetime($m->created_at),
                    'qty' => $m->delta, 'after' => $m->stock_after, 'reason' => $label,
                    'by' => $m->user->name ?? 'Sistem',
                ];
            })->all();
    }
}