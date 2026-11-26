<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use App\Support\AdminFormat;
use App\Support\Inventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Ulasan dibuat pembeli setelah pesanan Selesai (sisi pembeli). Admin bisa membalas,
 * menyembunyikan dari halaman produk tanpa menghapus datanya (kolom visible), atau menghapus.
 */
class ReviewController extends Controller
{
    private const TABS = ['all' => 'Semua Status', 'unreplied' => 'Belum Dibalas', 'replied' => 'Sudah Dibalas', 'reported' => 'Dilaporkan', 'hidden' => 'Disembunyikan'];

    public function index(Request $request)
    {
        $counts = [
            'all' => Review::count(),
            'unreplied' => Review::whereNull('admin_reply')->where('visible', true)->count(),
            'replied' => Review::whereNotNull('admin_reply')->count(),
            'reported' => Review::where('reported', true)->count(),
            'hidden' => Review::where('visible', false)->count(),
        ];

        $byStar = Review::selectRaw('rating, count(*) as c')->groupBy('rating')->pluck('c', 'rating');
        $summary = [
            'avg' => round((float) Review::avg('rating'), 1),
            'total' => $counts['all'],
            'positive' => $counts['all'] ? (int) round(Review::where('rating', '>=', 4)->count() / $counts['all'] * 100) : 0,
            'stars' => collect(range(5, 1))->map(fn ($s) => ['star' => $s, 'count' => (int) ($byStar[$s] ?? 0)]),
        ];

        $tab = array_key_exists((string) $request->tab, self::TABS) ? $request->tab : 'all';
        $q = trim((string) $request->query('q'));

        $paged = Review::with(['user', 'product.productPhotos', 'order.items'])
            ->when($tab === 'unreplied', fn ($query) => $query->whereNull('admin_reply')->where('visible', true))
            ->when($tab === 'replied', fn ($query) => $query->whereNotNull('admin_reply'))
            ->when($tab === 'reported', fn ($query) => $query->where('reported', true))
            ->when($tab === 'hidden', fn ($query) => $query->where('visible', false))
            ->when($request->rating, fn ($query, $r) => $query->where('rating', (int) $r))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('comment', 'like', "%{$q}%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"));
            }))
            ->latest()
            ->paginate(6)
            ->withQueryString()
            ->through(fn (Review $r) => $this->row($r));

        return view('admin.reviews.list', ['tabs' => self::TABS] + compact('paged', 'counts', 'tab', 'summary'));
    }

    public function reply(Request $request, int $review): RedirectResponse
    {
        $data = $request->validate(['message' => 'required|string|max:500']);
        $r = Review::with(['user', 'product'])->findOrFail($review);

        $r->update(['admin_reply' => $data['message'], 'replied_at' => now()]);

        return back()->with('success', "Balasan untuk ulasan {$r->user->name} pada {$r->product->name} berhasil dikirim.");
    }

    public function toggleVisibility(int $review): RedirectResponse
    {
        $r = Review::with(['user', 'product'])->findOrFail($review);
        $r->update(['visible' => ! $r->visible]);

        $action = $r->visible ? 'ditampilkan kembali' : 'disembunyikan';

        return back()->with('success', "Ulasan {$r->user->name} pada {$r->product->name} berhasil {$action}.");
    }

    public function destroy(int $review): RedirectResponse
    {
        $r = Review::with(['user', 'product'])->findOrFail($review);
        $r->delete();

        return back()->with('success', "Ulasan {$r->user->name} pada {$r->product->name} berhasil dihapus.");
    }

    private function row(Review $r): array
    {
        $item = $r->order?->items->firstWhere('product_id', $r->product_id);

        return [
            'id' => $r->id,
            'product' => $r->product->name ?? '-',
            'product_url' => $r->product ? route('admin.products.show', $r->product_id) : null,
            'image' => $this->productImage($r, $item?->color),
            'variant' => $item ? (implode(', ', array_filter([$item->size, $item->color])) ?: '-') : '-',
            'color' => $r->product ? Inventory::colorHex($r->product, $item?->color) : '#94A3B8',
            'customer' => $r->user->name ?? 'Pembeli',
            'order' => '#' . ($r->order->order_number ?? '-'),
            'rating' => (int) $r->rating,
            'comment' => (string) $r->comment,
            'photos' => collect($r->photos ?? [])->map(fn ($path) => $this->reviewPhotoUrl($path))->all(),
            'time' => AdminFormat::ago($r->created_at),
            'reply' => $r->admin_reply,
            'reported' => (bool) $r->reported,
            'hidden' => ! $r->visible,
            'reply_url' => route('admin.reviews.reply', $r->id),
            'visibility_url' => route('admin.reviews.visibility', $r->id),
            'delete_url' => route('admin.reviews.destroy', $r->id),
        ];
    }

    /** Foto produk sesuai warna yang dibeli; kalau tidak ada, pakai foto sampul produk. */
    private function productImage(Review $r, ?string $color): ?string
    {
        $photos = $r->product?->productPhotos;
        $match = $photos?->first(fn ($p) => $color && strcasecmp((string) $p->label, $color) === 0);

        return $match ? Product::photoUrl($match->path) : $r->product?->cover_url;
    }

    /** Foto ulasan pembeli: URL penuh, aset publik (images/, uploads/), atau storage publik. */
    private function reviewPhotoUrl(?string $path): string
    {
        if (! $path) {
            return asset('polo.jpg');
        }
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        return Str::startsWith($path, ['images/', 'uploads/']) ? asset($path) : asset('storage/' . $path);
    }
}
