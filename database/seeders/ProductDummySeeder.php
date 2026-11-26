<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * DATA DUMMY PRODUK: 14 produk (7 kategori x 2 produk), lengkap dengan varian, foto, dan detail.
 *
 *   php artisan db:seed --class=ProductDummySeeder
 *
 * - Data produk ada di database/seeders/data/dummy_products.php.
 * - Foto produk (sesuai nama & warna) ada di database/seeders/dummy-images/products/ dan
 *   disalin ke storage publik (storage/app/public/products). Pastikan `php artisan storage:link` sudah dijalankan.
 * - "Koleksi Terbaru" di beranda menampilkan 4 produk terbaru; di data ini 4 produk bertanda 'newest'
 *   dibuat paling akhir (created_at paling baru).
 * - Aman dijalankan berulang: produk dicari berdasarkan SKU, varian & foto dibuat ulang.
 * - Ulasan dibuat oleh ReviewDummySeeder (jalankan setelah seeder ini).
 */
class ProductDummySeeder extends Seeder
{
    // name => hex (sama dengan ProductController / ProductSeeder).
    private const COLORS = [
        'Dusty Pink' => '#D98A9A', 'Sage Green' => '#8FA98A', 'Mocca Warm' => '#8B6B5A', 'Navy' => '#1E2A78',
        'Hitam Jetblack' => '#111827', 'Maroon' => '#7A1F2B', 'Olive' => '#6B7A3A', 'Cream' => '#E8D9B5',
    ];

    public function run(): void
    {
        $this->copyImages();

        $products = require __DIR__.'/data/dummy_products.php';
        $olderIndex = 0;
        $newestIndex = 0;

        foreach ($products as $data) {
            // Produk 'newest' paling baru (17-20 hari lalu); sisanya lebih lama (35 hari lalu ke belakang).
            $createdAt = ! empty($data['newest'])
                ? now()->subDays(17 + $newestIndex++)
                : now()->subDays(35 + 4 * $olderIndex++);

            $product = Product::firstOrNew(['sku' => $data['sku']]);
            $product->fill([
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'category' => $data['category'],
                'material' => $data['material'],
                'label' => $data['label'] ?? null,
                'description' => $data['description'],
                'details' => $this->details($data),
                'colors' => collect($data['colors'])->map(fn ($c) => ['name' => $c, 'hex' => self::COLORS[$c]])->all(),
                'sizes' => $data['sizes'],
                'variants_enabled' => true,
                'cost_price' => (int) round($data['price'] * 0.55, -3),
                'price' => $data['price'],
                'promo_price' => $data['promo_price'] ?? null,
                'stock' => 0, // dihitung dari varian di bawah
                'stock_alert' => 5,
                'readiness' => $data['readiness'] ?? 'ready',
                'weight' => $data['weight'],
                'length' => 30,
                'width' => 22,
                'height' => 5,
                'couriers' => ['reguler', 'cargo'],
                'active' => true,
                'featured' => $data['featured'] ?? false,
            ]);
            $product->timestamps = false; // supaya created_at manual di bawah tidak ditimpa
            $product->created_at = $createdAt;
            $product->updated_at = $createdAt;
            $product->save();

            $this->variants($product, $data);
            $this->photos($product, $data);
        }

        $this->command?->info(count($products).' produk dummy siap. 4 produk terbaru tampil di "Koleksi Terbaru".');
    }

    /** Salin foto dari database/seeders/dummy-images ke storage publik. */
    private function copyImages(): void
    {
        $disk = Storage::disk('public');
        foreach (['products', 'reviews'] as $dir) {
            $disk->makeDirectory($dir);
            foreach (File::files(__DIR__.'/dummy-images/'.$dir) as $file) {
                $disk->put($dir.'/'.$file->getFilename(), File::get($file->getPathname()));
            }
        }
    }

    private function variants(Product $product, array $data): void
    {
        $product->productVariants()->delete();

        $total = 0;
        $n = 0;
        foreach ($data['colors'] as $color) {
            foreach ($data['sizes'] as $size) {
                $stock = 8 + (($product->id * 7 + $n * 5) % 28); // 8 - 35, deterministik
                $n++;
                $total += $stock;

                $product->productVariants()->create([
                    'color' => $color,
                    'size' => $size,
                    'sku' => $data['sku'].'-'.strtoupper(substr(str_replace(' ', '', $color), 0, 3)).'-'.strtoupper(str_replace(' ', '', $size)),
                    'extra_price' => 0,
                    'stock' => $stock,
                ]);
            }
        }

        $product->timestamps = false;
        $product->update(['stock' => $total]);
    }

    /** Foto produk: URL Pexels ('photo_url') bila ada, kalau tidak ilustrasi lokal. */
    private function photos(Product $product, array $data): void
    {
        $product->productPhotos()->delete();

        // Foto asli (URL Pexels) bila ada: dipakai sebagai foto utama, tanpa file lokal.
        if (! empty($data['photo_url'])) {
            $product->productPhotos()->create(['path' => $data['photo_url'], 'label' => $data['colors'][0], 'sort_order' => 0]);
            $product->timestamps = false;
            $product->update(['image' => $data['photo_url']]);

            return;
        }

        // Cadangan: ilustrasi lokal (satu per warna + tampak belakang).
        $base = Str::slug($data['sku']);
        $order = 0;
        foreach ($data['colors'] as $color) {
            $product->productPhotos()->create([
                'path' => 'products/'.$base.'-'.Str::slug($color).'.jpg',
                'label' => $color,
                'sort_order' => $order++,
            ]);
        }
        $product->productPhotos()->create([
            'path' => 'products/'.$base.'-tampak-belakang.jpg',
            'label' => 'Tampak Belakang',
            'sort_order' => $order,
        ]);

        $product->timestamps = false;
        $product->update(['image' => 'products/'.$base.'-'.Str::slug($data['colors'][0]).'.jpg']);
    }

    private function details(array $data): array
    {
        $category = $data['category'];
        $topChart = fn (array $rows) => [
            'headers' => ['Ukuran', 'Lingkar Dada', 'Panjang Baju', 'Rekomendasi BB'],
            'rows' => array_values(array_filter($rows, fn ($r) => in_array($r[0], $data['sizes'], true))),
        ];
        $topRows = [
            ['S', '96 cm', '68 cm', '45 - 55 kg'], ['M', '102 cm', '70 cm', '55 - 65 kg'],
            ['L', '108 cm', '72 cm', '65 - 75 kg'], ['XL', '114 cm', '74 cm', '75 - 85 kg'],
        ];

        [$sizeChart, $care] = match ($category) {
            'Celana' => [[
                'headers' => ['Ukuran', 'Lingkar Pinggang', 'Panjang', 'Rekomendasi BB'],
                'rows' => $data['sizes'] === ['All Size']
                    ? [['All Size', '68 - 100 cm (karet)', '95 - 98 cm', '45 - 70 kg']]
                    : array_values(array_filter([
                        ['M', '72 - 90 cm (karet + tali)', '96 cm', '50 - 62 kg'],
                        ['L', '78 - 96 cm (karet + tali)', '98 cm', '62 - 72 kg'],
                        ['XL', '84 - 102 cm (karet + tali)', '100 cm', '72 - 85 kg'],
                    ], fn ($r) => in_array($r[0], $data['sizes'], true))),
            ], ['Cuci dengan air dingin dan balik bagian dalam.', 'Hindari penggunaan pemutih.', 'Setrika suhu sedang bila diperlukan.']],
            'Rok' => [[
                'headers' => ['Ukuran', 'Lingkar Pinggang', 'Panjang Rok', 'Rekomendasi BB'],
                'rows' => [['All Size', '66 - 98 cm (karet)', '90 - 95 cm', '45 - 68 kg']],
            ], ['Cuci tangan dengan air dingin, jangan diperas.', 'Jemur dengan digantung agar bentuk tetap rapi.', 'Setrika suhu rendah, lapisi dengan kain tipis.']],
            'Dress' => [[
                'headers' => ['Ukuran', 'Lingkar Dada', 'Panjang Baju', 'Rekomendasi BB'],
                'rows' => array_values(array_filter([
                    ['S', '92 cm', '125 cm', '40 - 50 kg'], ['M', '98 cm', '128 cm', '50 - 58 kg'],
                    ['L', '104 cm', '130 cm', '58 - 66 kg'], ['XL', '110 cm', '132 cm', '66 - 76 kg'],
                ], fn ($r) => in_array($r[0], $data['sizes'], true))),
            ], ['Cuci dengan air dingin dan warna yang sejenis.', 'Gunakan deterjen lembut dan hindari pemutih.', 'Setrika suhu rendah dari bagian dalam kain.']],
            'Sweater' => [$topChart($topRows), ['Cuci tangan dengan air dingin.', 'Keringkan dengan diratakan, jangan digantung.', 'Hindari setrika langsung pada rajutan.']],
            'Hoodie' => [$topChart($topRows), ['Cuci dengan air dingin, balik bagian dalam.', 'Jangan menggunakan pemutih.', 'Jemur di tempat teduh.']],
            default => [$topChart($topRows), ['Cuci dengan air dingin dan warna yang sejenis.', 'Gunakan deterjen lembut dan hindari pemutih.', 'Setrika suhu sedang dari bagian dalam kain.']],
        };

        return [
            'lead' => Str::before($data['description'], "\n\n"),
            'specs' => [
                ['label' => 'Bahan Utama', 'value' => $data['material']],
                ['label' => 'Potongan', 'value' => $data['fit']],
                ['label' => 'Ketebalan', 'value' => $data['thickness']],
            ],
            'advantages' => $data['advantages'],
            'care' => $care,
            'size_chart' => $sizeChart,
            'sold' => $data['sold'],
        ];
    }
}
