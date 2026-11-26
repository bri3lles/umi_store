<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    // Opsi tampilan (filter, dropdown, palet warna) — bukan data yang disimpan di DB.
    private const CATEGORIES = Product::CATEGORIES;
    private const STATUSES = ['active' => 'Aktif', 'off' => 'Nonaktif', 'out' => 'Stok Habis'];
    private const SORTS = [
        'newest' => 'Terbaru', 'name' => 'Nama A–Z', 'price_asc' => 'Harga Terendah',
        'price_desc' => 'Harga Tertinggi', 'stock_asc' => 'Stok Tersedikit',
    ];
    private const COLORS = [
        'Dusty Pink' => '#D98A9A', 'Sage Green' => '#8FA98A', 'Mocca Warm' => '#8B6B5A', 'Navy' => '#1E2A78',
        'Hitam Jetblack' => '#111827', 'Maroon' => '#7A1F2B', 'Olive' => '#6B7A3A', 'Cream' => '#E8D9B5',
    ];
    private const COURIERS = [
        'reguler' => ['J&T Express & JNE Reguler', 'truck'],
        'cargo' => ['SiCepat Cargo & Kargo Reguler', 'zap'],
        'instant' => ['Instant GoSend / Grab (Khusus Area Toko)', 'bike'],
    ];

    public function index(Request $request): View
    {
        $products = Product::query()
            ->with('productPhotos')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = $request->q;
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%")
                        ->orWhere('category', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('category'), fn ($query) => $query->where('category', $request->category))
            ->when($request->filled('status'), function ($query) use ($request) {
                match ($request->status) {
                    'off' => $query->where('active', false),
                    'out' => $query->where('active', true)->where('stock', 0),
                    'active' => $query->where('active', true)->where('stock', '>', 0),
                    default => null,
                };
            });

        match ($request->sort) {
            'name' => $products->orderBy('name'),
            'price_asc' => $products->orderBy('price'),
            'price_desc' => $products->orderByDesc('price'),
            'stock_asc' => $products->orderBy('stock'),
            default => $products->orderByDesc('id'),
        };

        $products = $products->paginate(6)->withQueryString();

        return view('admin.products.list', $this->lookups() + compact('products'));
    }

    public function create(): View
    {
        return view('admin.products.create', $this->lookups() + ['product' => null]);
    }

    public function show(Product $product): View
    {
        $product->load('productVariants', 'productPhotos');

        return view('admin.products.detail', $this->lookups() + compact('product'));
    }

    public function edit(Product $product): View
    {
        $product->load('productVariants', 'productPhotos');

        return view('admin.products.edit', $this->lookups() + compact('product'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $data = $this->mapToColumns($validated, $request);
        $data['slug'] = $this->uniqueSlug($validated['name']);
        $data['active'] = true; // produk baru langsung tayang; ubah status lewat saklar di tabel Manajemen Produk

        $product = Product::create($data);

        $this->syncVariants($product, $validated['variants'] ?? []);
        $this->syncPhotos($product, $request, []);
        $this->recalculateStock($product);

        return $this->done('Produk baru berhasil diterbitkan.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate($this->rules($product->id));

        // Nama warna sebelum diubah: dipakai untuk membedakan foto warna dari foto galeri.
        $oldColorNames = collect($product->colors ?? [])->pluck('name')->all();

        $data = $this->mapToColumns($validated, $request, $product->details);
        if ($validated['name'] !== $product->name) {
            $data['slug'] = $this->uniqueSlug($validated['name'], $product->id);
        }

        $product->update($data);

        $this->syncVariants($product, $validated['variants'] ?? []);
        $this->syncPhotos($product, $request, $oldColorNames);
        $this->recalculateStock($product);

        return $this->done('Perubahan produk berhasil disimpan.');
    }

    // Saklar Aktif/Nonaktif di tabel Manajemen Produk. Nonaktif = disembunyikan dari katalog toko.
    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->update(['active' => ! $product->active]);

        return redirect()->back()->with('success', $product->active
            ? "Produk \"{$product->name}\" diaktifkan dan tampil di katalog."
            : "Produk \"{$product->name}\" dinonaktifkan dan disembunyikan dari katalog.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        // order_items.product_id memakai restrictOnDelete, jadi produk yang pernah dipesan tidak bisa dihapus.
        if (OrderItem::where('product_id', $product->id)->exists()) {
            return redirect()->route('admin.products.index')
                ->with('error', 'Produk ini sudah pernah dipesan sehingga tidak bisa dihapus. Nonaktifkan saja produknya agar tidak tampil di katalog.');
        }

        foreach ($product->productPhotos as $photo) {
            Storage::disk('public')->delete($photo->path);
        }

        $product->delete(); // varian & foto ikut terhapus lewat cascadeOnDelete di migration

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil dihapus.');
    }

    /* ---------- Helper ---------- */

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('admin.products.index')->with('success', $message);
    }

    private function lookups(): array
    {
        return [
            'categories' => self::CATEGORIES, 'statuses' => self::STATUSES, 'sorts' => self::SORTS,
            'colorPalette' => self::COLORS, 'couriers' => self::COURIERS,
        ];
    }

    private function rules(?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', Rule::in(self::CATEGORIES)],
            'material' => ['nullable', 'string', 'max:100'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'label' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string'],

            'cost_price' => ['nullable', 'string'],
            'price' => ['required', 'string'],
            'promo_price' => ['nullable', 'string'],

            'stock' => ['nullable', 'integer', 'min:0'],
            'stock_alert' => ['nullable', 'integer', 'min:0'],
            'readiness' => ['required', Rule::in(['ready', 'po'])],

            'weight' => ['required', 'integer', 'min:1'],
            'length' => ['nullable', 'integer', 'min:0'],
            'width' => ['nullable', 'integer', 'min:0'],
            'height' => ['nullable', 'integer', 'min:0'],
            'couriers' => ['nullable', 'array'],
            'couriers.*' => [Rule::in(array_keys(self::COURIERS))],

            // Detail & deskripsi produk (tampil di halaman detail toko)
            'fit' => ['nullable', 'string', 'max:100'],
            'thickness' => ['nullable', 'string', 'max:100'],
            'advantages' => ['nullable', 'array', 'max:12'],
            'advantages.*' => ['nullable', 'string', 'max:200'],
            'care' => ['nullable', 'array', 'max:12'],
            'care.*' => ['nullable', 'string', 'max:200'],

            // Panduan ukuran
            'size_chart' => ['nullable', 'array'],
            'size_chart.headers' => ['nullable', 'array', 'max:8'],
            'size_chart.headers.*' => ['nullable', 'string', 'max:40'],
            'size_chart.rows' => ['nullable', 'array', 'max:30'],
            'size_chart.rows.*' => ['nullable', 'array', 'max:8'],
            'size_chart.rows.*.*' => ['nullable', 'string', 'max:60'],

            // Warna + foto per warna
            'colors' => ['nullable', 'array', 'max:20'],
            'colors.*.name' => ['required', 'string', 'max:30'],
            'colors.*.hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'colors.*.keep_photo' => ['nullable'],
            'colors.*.photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],

            'variants' => ['nullable', 'array'],
            'variants.*.color' => ['nullable', 'string', 'max:30'],
            'variants.*.size' => ['nullable', 'string', 'max:20'],
            'variants.*.sku' => ['nullable', 'string', 'max:80'],
            'variants.*.extra_price' => ['nullable', 'string'],
            'variants.*.stock' => ['nullable', 'integer', 'min:0'],

            // Foto galeri: jumlahnya tidak dibatasi. remove_photos = id foto lama yang dibuang.
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpeg,png,webp', 'max:5120'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],

        ];
    }

    private function mapToColumns(array $validated, Request $request, ?array $existingDetails = null): array
    {
        $colors = $this->colorDefs($validated);

        return [
            'name' => $validated['name'],
            'category' => $validated['category'],
            'material' => $validated['material'] ?? null,
            'sku' => $validated['sku'],
            'label' => $validated['label'] ?? null,
            'description' => $validated['description'],
            'details' => $this->buildDetails($validated, $existingDetails),

            'colors' => $colors ?: $this->colorsFromVariants($validated['variants'] ?? []),
            'sizes' => $this->sizesFromVariants($validated['variants'] ?? []),
            'variants_enabled' => true, // varian selalu aktif

            'cost_price' => $this->toInt($validated['cost_price'] ?? null),
            'price' => $this->toInt($validated['price']) ?? 0,
            'promo_price' => $this->toInt($validated['promo_price'] ?? null),

            'stock' => $validated['stock'] ?? 0,
            'stock_alert' => $validated['stock_alert'] ?? 5,
            'readiness' => $validated['readiness'],

            'weight' => $validated['weight'],
            'length' => $validated['length'] ?? null,
            'width' => $validated['width'] ?? null,
            'height' => $validated['height'] ?? null,
            'couriers' => $validated['couriers'] ?? [],

        ];
    }

    // Ubah "225.000" (format id-ID dari data-money) jadi integer 225000.
    private function toInt(?string $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);

        return $digits === '' ? null : (int) $digits;
    }

    // Daftar warna dari form (nama + hex). Hex dipakai untuk swatch jika warna belum punya foto.
    private function colorDefs(array $validated): array
    {
        $seen = [];
        $out = [];

        foreach ($validated['colors'] ?? [] as $c) {
            $name = trim((string) ($c['name'] ?? ''));
            if ($name === '' || in_array($name, $seen, true)) {
                continue;
            }
            $seen[] = $name;
            $out[] = ['name' => $name, 'hex' => $c['hex'] ?? (self::COLORS[$name] ?? '#94A3B8')];
        }

        return $out;
    }

    // Konten halaman detail produk: paragraf pembuka, kartu spesifikasi, keunggulan, perawatan, panduan ukuran.
    // Key lain yang sudah ada di kolom details (mis. "sold") dipertahankan.
    private function buildDetails(array $validated, ?array $existing): array
    {
        $clean = fn ($list) => collect($list ?? [])
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->values()
            ->all();

        $specs = collect([
            ['Bahan Utama', $validated['material'] ?? null],
            ['Potongan', $validated['fit'] ?? null],
            ['Ketebalan', $validated['thickness'] ?? null],
        ])
            ->filter(fn ($row) => filled($row[1]))
            ->map(fn ($row) => ['label' => $row[0], 'value' => trim($row[1])])
            ->values()
            ->all();

        return array_merge($existing ?? [], [
            'lead' => trim($validated['description']),
            'specs' => $specs,
            'advantages' => $clean($validated['advantages'] ?? []),
            'care' => $clean($validated['care'] ?? []),
            'size_chart' => $this->buildSizeChart($validated['size_chart'] ?? []),
        ]);
    }

    // Baris yang semua selnya kosong dibuang; kalau tidak ada baris sama sekali, panduan ukuran dianggap kosong.
    private function buildSizeChart(array $input): ?array
    {
        $headers = collect($input['headers'] ?? [])
            ->values()
            ->map(fn ($h, $i) => trim((string) $h) !== '' ? trim((string) $h) : 'Kolom '.($i + 1))
            ->all();

        if (! $headers) {
            return null;
        }

        $width = count($headers);
        $rows = collect($input['rows'] ?? [])
            ->map(fn ($row) => array_map(
                fn ($cell) => trim((string) $cell),
                array_pad(array_slice(array_values((array) $row), 0, $width), $width, '')
            ))
            ->filter(fn ($row) => collect($row)->contains(fn ($cell) => $cell !== ''))
            ->values()
            ->all();

        return $rows ? ['headers' => $headers, 'rows' => $rows] : null;
    }

    // Cadangan: jika form tidak mengirim daftar warna, warna diambil dari nama warna di baris varian;
    // hex dicocokkan ke palet toko, jatuh ke abu-abu jika warna kustom.
    private function colorsFromVariants(array $variants): array
    {
        return collect($variants)
            ->pluck('color')
            ->filter()
            ->unique()
            ->map(fn ($name) => ['name' => $name, 'hex' => self::COLORS[$name] ?? '#94A3B8'])
            ->values()
            ->all();
    }

    private function sizesFromVariants(array $variants): array
    {
        return collect($variants)->pluck('size')->filter()->unique()->values()->all();
    }

    // slug wajib unik di tabel products (dipakai katalog toko), form admin tidak punya field ini.
    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;
        $i = 2;

        while (
            Product::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function syncVariants(Product $product, array $variants): void
    {
        $product->productVariants()->delete();

        foreach ($variants as $row) {
            if (empty($row['color']) && empty($row['size'])) {
                continue;
            }

            $product->productVariants()->create([
                'color' => $row['color'] ?? null,
                'size' => $row['size'] ?? null,
                'sku' => $row['sku'] ?? null,
                'extra_price' => $this->toInt($row['extra_price'] ?? null) ?? 0,
                'stock' => (int) ($row['stock'] ?? 0),
            ]);
        }
    }

    // Sinkronisasi foto: hapus foto galeri yang dibuang, simpan foto galeri baru (tanpa batas jumlah),
    // lalu simpan/ganti/hapus foto per warna. Foto warna disimpan dengan label = nama warna,
    // sehingga otomatis tampil di chip "Pilihan Warna" dan di bawah foto besar halaman detail toko.
    private function syncPhotos(Product $product, Request $request, array $oldColorNames): void
    {
        $deleted = [];

        // 1. Foto galeri lama yang dihapus admin (foto warna tidak bisa dihapus lewat jalur ini)
        $removeIds = array_map('intval', (array) $request->input('remove_photos', []));
        if ($removeIds) {
            $deleted = $product->productPhotos()->whereIn('id', $removeIds)->get()
                ->reject(fn (ProductPhoto $p) => in_array($p->label, $oldColorNames, true))
                ->map(fn (ProductPhoto $p) => $this->deletePhoto($p))
                ->all();
        }

        $next = (int) $product->productPhotos()->max('sort_order') + 1;

        // 2. Foto galeri baru
        foreach ((array) $request->file('photos', []) as $file) {
            $this->storePhoto($product, $file, Str::of($file->getClientOriginalName())->beforeLast('.')->toString(), $next++);
        }

        // 3. Foto per warna
        $newColors = [];
        foreach ((array) $request->input('colors', []) as $i => $c) {
            $name = trim((string) ($c['name'] ?? ''));
            if ($name === '' || in_array($name, $newColors, true)) {
                continue;
            }
            $newColors[] = $name;

            $file = $request->file("colors.$i.photo");
            $keep = filter_var($c['keep_photo'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($file || ! $keep) {
                foreach ($this->colorPhotos($product, $name, $oldColorNames) as $old) {
                    $deleted[] = $this->deletePhoto($old);
                }
            }
            if ($file) {
                $this->storePhoto($product, $file, $name, $next++);
            }
        }

        // 4. Warna yang dihapus dari produk: fotonya ikut dihapus
        foreach (array_diff($oldColorNames, $newColors) as $gone) {
            foreach ($this->colorPhotos($product, $gone, $oldColorNames) as $old) {
                $deleted[] = $this->deletePhoto($old);
            }
        }

        // 5. Sampul = foto pertama (urutan sort_order). Kolom `image` dipakai katalog/beranda toko.
        $first = $product->productPhotos()->first();
        if ($first) {
            if ($product->image !== $first->path) {
                $product->update(['image' => $first->path]);
            }
        } elseif ($product->image && in_array($product->image, $deleted, true)) {
            $product->update(['image' => null]);
        }
    }

    private function colorPhotos(Product $product, string $colorName, array $oldColorNames)
    {
        if (! in_array($colorName, $oldColorNames, true)) {
            return collect();
        }

        return $product->productPhotos()->where('label', $colorName)->get();
    }

    private function storePhoto(Product $product, UploadedFile $file, string $label, int $order): void
    {
        $product->productPhotos()->create([
            'path' => $file->store('products', 'public'),
            'label' => $label,
            'sort_order' => $order,
        ]);
    }

    // Hapus file + record foto, kembalikan path-nya.
    private function deletePhoto(ProductPhoto $photo): string
    {
        $path = $photo->path;
        Storage::disk('public')->delete($path);
        $photo->delete();

        return $path;
    }

    // Jika varian aktif, total stok = jumlah stok semua varian (konsisten dengan perilaku form di sisi klien).
    private function recalculateStock(Product $product): void
    {
        if ($product->variants_enabled && $product->productVariants()->exists()) {
            $product->update(['stock' => (int) $product->productVariants()->sum('stock')]);
        }
    }
}
