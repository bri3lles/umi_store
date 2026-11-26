<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * DATA DUMMY untuk halaman detail produk: foto per warna + konten detail
 * (paragraf pembuka, spesifikasi, keunggulan, perawatan, size chart, jumlah terjual)
 * untuk SEMUA produk yang ada di database.
 *
 *   php artisan db:seed --class=ProductDetailSeeder
 *
 * Aman dijalankan berulang. Foto yang diunggah admin (bukan placeholder) tidak ditimpa.
 */
class ProductDetailSeeder extends Seeder
{
    // Label foto placeholder bawaan ProductSeeder; foto dengan label ini boleh diganti.
    private const PLACEHOLDER_LABELS = ['Tampak Depan', 'Tampak Belakang', 'Detail Serat Kain'];

    public function run(): void
    {
        Storage::disk('public')->makeDirectory('products');

        $this->fixInvalidPromo();

        Product::with(['productPhotos', 'productVariants'])->get()->each(function (Product $product) {
            $this->fillDetails($product);
            $this->fillPhotos($product);
        });
    }

    // Data lama: promo_price tidak boleh >= price (mis. Gamis Zafira 245.000 vs 225.000).
    // Jika terbalik, harga ditukar; jika sama, promo dikosongkan.
    private function fixInvalidPromo(): void
    {
        Product::whereNotNull('promo_price')->whereColumn('promo_price', '>', 'price')->get()->each(
            fn (Product $p) => $p->update(['price' => $p->promo_price, 'promo_price' => $p->price])
        );

        Product::whereNotNull('promo_price')->whereColumn('promo_price', '=', 'price')->update(['promo_price' => null]);
    }

    /* ---------------------------------------------------------------- Detail */

    private function fillDetails(Product $product): void
    {
        $preset = $this->preset($product->category);
        $name = $product->name;

        $details = [
            'lead' => str_replace('{name}', $name, $preset['lead']),
            'specs' => [
                ['label' => 'Bahan Utama', 'value' => $product->material ?: $preset['material']],
                ['label' => 'Potongan', 'value' => $preset['fit']],
                ['label' => 'Ketebalan', 'value' => $preset['thickness']],
            ],
            'advantages' => $preset['advantages'],
            'care' => $preset['care'],
            'size_chart' => $preset['size_chart'],
            'sold' => 80 + (($product->id * 137) % 420),
        ];

        $data = ['details' => $details];
        if (blank($product->description)) {
            $data['description'] = $details['lead'];
        }

        $product->update($data);
    }

    private function preset(?string $category): array
    {
        $key = Str::lower((string) $category);

        $topChart = [
            'headers' => ['Ukuran', 'Lingkar Dada', 'Panjang Baju', 'Rekomendasi BB'],
            'rows' => [
                ['S', '96 cm', '68 cm', '45 - 55 kg'],
                ['M', '102 cm', '70 cm', '55 - 65 kg'],
                ['L', '108 cm', '72 cm', '65 - 75 kg'],
                ['XL', '114 cm', '74 cm', '75 - 85 kg'],
            ],
        ];

        $care = [
            'Cuci dengan air dingin dan warna yang sejenis.',
            'Gunakan deterjen lembut dan hindari pemutih.',
            'Setrika suhu sedang dari bagian dalam kain.',
        ];

        if (Str::contains($key, 'dress')) {
            return [
                'lead' => 'Tampil anggun dan nyaman sepanjang hari dengan {name}. Potongan jatuh dan bahan lembut membuatnya cocok untuk pengajian, silaturahmi keluarga, hingga acara formal.',
                'material' => 'Katun Rayon', 'fit' => 'Longgar (A-line)', 'thickness' => 'Sedang, tidak menerawang',
                'stitch' => 'Jahitan rapi dengan obras dalam',
                'advantages' => [
                    'Bahan lembut, adem, dan tidak mudah kusut.',
                    'Jatuh anggun dan nyaman untuk dipakai seharian.',
                    'Cocok untuk acara santai maupun formal.',
                ],
                'care' => $care,
                'size_chart' => [
                    'headers' => ['Ukuran', 'Lingkar Dada', 'Panjang Baju', 'Rekomendasi BB'],
                    'rows' => [
                        ['S', '92 cm', '125 cm', '40 - 50 kg'],
                        ['M', '98 cm', '128 cm', '50 - 58 kg'],
                        ['L', '104 cm', '130 cm', '58 - 66 kg'],
                        ['XL', '110 cm', '132 cm', '66 - 76 kg'],
                    ],
                ],
            ];
        }

        if (Str::contains($key, 'kemeja')) {
            return [
                'lead' => 'Atasan kekinian {name} dengan bahan ringan yang nyaman dipakai untuk kerja maupun santai. Mudah dipadukan dengan rok atau celana favoritmu.',
                'material' => 'Katun Linen', 'fit' => 'Regular loose fit', 'thickness' => 'Tipis, ringan, tidak menerawang',
                'stitch' => 'Jahitan rantai, kerah dan lengan rapi',
                'advantages' => [
                    'Bahan adem dan tidak perlu disetrika berlebihan.',
                    'Model longgar yang nyaman bergerak.',
                    'Mudah dipadukan untuk gaya formal maupun kasual.',
                ],
                'care' => [
                    'Cuci tangan atau mesin dengan mode lembut.',
                    'Jangan diperas terlalu kuat agar tekstur tetap terjaga.',
                    'Jemur di tempat teduh, hindari sinar matahari langsung.',
                ],
                'size_chart' => $topChart,
            ];
        }

        if (Str::contains($key, 'celana')) {
            return [
                'lead' => 'Padukan gaya santai maupun formal dengan {name}. Bahan jatuh dan pinggang yang nyaman membuatnya mudah dipakai untuk aktivitas harian.',
                'material' => 'Scuba Premium', 'fit' => 'Highwaist, jatuh lurus', 'thickness' => 'Sedang, tidak transparan',
                'stitch' => 'Jahitan rapi, pinggang karet penuh',
                'advantages' => [
                    'Bahan jatuh dan tidak mudah kusut.',
                    'Pinggang karet nyaman, tidak menekan perut.',
                    'Mudah dipadukan dengan berbagai atasan.',
                ],
                'care' => [
                    'Cuci dengan air dingin dan balik bagian dalam.',
                    'Hindari penggunaan pemutih.',
                    'Setrika suhu sedang bila diperlukan.',
                ],
                'size_chart' => [
                    'headers' => ['Ukuran', 'Lingkar Pinggang', 'Panjang', 'Rekomendasi BB'],
                    'rows' => [
                        ['All Size', '68 - 100 cm (karet)', '95 - 98 cm', '45 - 70 kg'],
                    ],
                ],
            ];
        }

        if (Str::contains($key, 'rok')) {
            return [
                'lead' => 'Tampil rapi dan feminin dengan {name}. Lipitan yang jatuh dan bahan ringan membuatnya nyaman untuk kegiatan harian maupun acara formal.',
                'material' => 'Voal Ultrafine', 'fit' => 'A-line, jatuh lurus', 'thickness' => 'Tipis, ringan, tidak menerawang',
                'stitch' => 'Lipit rapi, pinggang karet belakang',
                'advantages' => [
                    'Lipitan tidak mudah kusut dan awet setelah dicuci.',
                    'Bahan ringan dan adem.',
                    'Pinggang nyaman dan mudah dipadukan.',
                ],
                'care' => [
                    'Cuci tangan dengan air dingin, jangan diperas.',
                    'Jemur dengan digantung agar lipitan tetap rapi.',
                    'Setrika suhu rendah, lapisi dengan kain tipis.',
                ],
                'size_chart' => [
                    'headers' => ['Ukuran', 'Lingkar Pinggang', 'Panjang Rok', 'Rekomendasi BB'],
                    'rows' => [
                        ['All Size', '66 - 98 cm (karet)', '90 - 95 cm', '45 - 68 kg'],
                    ],
                ],
            ];
        }

        if (Str::contains($key, 'kaos')) {
            return [
                'lead' => 'Sempurnakan gaya kasual harianmu dengan {name}. Dirancang dari katun bermutu tinggi untuk kenyamanan sepanjang hari.',
                'material' => 'Cotton Combed 30s', 'fit' => 'Oversized fit modern', 'thickness' => 'Sedang (150 - 160 gsm)',
                'stitch' => 'Jahitan rantai standar distro',
                'advantages' => [
                    'Tekstur kain halus, dingin, dan menyerap keringat.',
                    'Warna tidak mudah pudar meskipun sering dicuci.',
                    'Cocok untuk harian maupun layering outfit.',
                ],
                'care' => $care,
                'size_chart' => $topChart,
            ];
        }

        if (Str::contains($key, 'sweater')) {
            return [
                'lead' => 'Tetap hangat dan stylish dengan {name}. Bahan rajut lembut yang nyaman di kulit dan mudah dipadukan.',
                'material' => 'Rajut Premium', 'fit' => 'Regular fit', 'thickness' => 'Tebal, hangat',
                'stitch' => 'Rajutan rapat, bagian rib kuat',
                'advantages' => [
                    'Hangat tetapi tetap bernapas.',
                    'Rajutan halus dan tidak mudah berbulu.',
                    'Cocok untuk ruangan ber-AC maupun cuaca sejuk.',
                ],
                'care' => [
                    'Cuci tangan dengan air dingin.',
                    'Keringkan dengan diratakan, jangan digantung.',
                    'Hindari setrika langsung pada rajutan.',
                ],
                'size_chart' => $topChart,
            ];
        }

        if (Str::contains($key, 'hoodie')) {
            return [
                'lead' => 'Nyaman dan santai dengan {name}. Bahan fleece tebal dengan tudung yang rapi untuk aktivitas harian.',
                'material' => 'Cotton Fleece', 'fit' => 'Oversized fit', 'thickness' => 'Tebal (280 - 320 gsm)',
                'stitch' => 'Jahitan ganda, kantong kanguru',
                'advantages' => [
                    'Bagian dalam lembut dan hangat.',
                    'Jahitan kuat dan tahan lama.',
                    'Cocok untuk santai maupun bepergian.',
                ],
                'care' => [
                    'Cuci dengan air dingin, balik bagian dalam.',
                    'Jangan menggunakan pemutih.',
                    'Jemur di tempat teduh.',
                ],
                'size_chart' => $topChart,
            ];
        }

        return [
            'lead' => 'Sempurnakan gaya harianmu dengan {name}. Dirancang dari bahan pilihan agar nyaman dipakai dan tetap terlihat rapi sepanjang hari.',
            'material' => 'Katun Premium', 'fit' => 'Regular fit', 'thickness' => 'Sedang',
            'stitch' => 'Jahitan rapi standar butik',
            'advantages' => [
                'Bahan nyaman dan menyerap keringat dengan baik.',
                'Warna tidak mudah pudar setelah dicuci.',
                'Cocok dipakai sehari-hari maupun acara santai.',
            ],
            'care' => $care,
            'size_chart' => $topChart,
        ];
    }

    /* ----------------------------------------------------------------- Foto */

    private function fillPhotos(Product $product): void
    {
        // Jangan timpa foto asli unggahan admin.
        $hasRealPhoto = $product->productPhotos->contains(
            fn ($p) => ! in_array($p->label, self::PLACEHOLDER_LABELS, true)
                && ! Str::startsWith($p->path, 'products/dummy-')
                && ! $this->isColorPlaceholder($product, $p->label)
        );
        if ($hasRealPhoto) {
            return;
        }

        foreach ($product->productPhotos as $old) {
            Storage::disk('public')->delete($old->path);
            $old->delete();
        }

        $colors = collect($product->colors ?? []);
        if ($colors->isEmpty()) {
            $colors = collect([['name' => 'Utama', 'hex' => '#94A3B8']]);
        }

        $order = 0;
        $slug = Str::slug($product->sku ?: $product->slug);

        // Satu foto per warna (label = nama warna, dipakai untuk menautkan chip warna).
        foreach ($colors as $color) {
            $path = $this->makePhoto("{$slug}-".Str::slug($color['name']), $color['hex'] ?? '#94A3B8', $product->name, $color['name']);
            $product->productPhotos()->create(['path' => $path, 'label' => $color['name'], 'sort_order' => $order++]);
        }

        // Foto tambahan memakai warna pertama.
        $mainHex = $colors->first()['hex'] ?? '#94A3B8';
        foreach (['Tampak Belakang', 'Detail Serat Kain'] as $label) {
            $path = $this->makePhoto("{$slug}-".Str::slug($label), $mainHex, $product->name, $label);
            $product->productPhotos()->create(['path' => $path, 'label' => $label, 'sort_order' => $order++]);
        }

        $product->update(['image' => $product->productPhotos()->orderBy('sort_order')->value('path')]);
    }

    private function isColorPlaceholder(Product $product, ?string $label): bool
    {
        return $label !== null && collect($product->colors ?? [])->contains('name', $label);
    }

    // Foto placeholder JPG (gradasi warna produk + teks). Tidak ada aset foto asli.
    private function makePhoto(string $file, string $hex, string $title, string $subtitle): string
    {
        $width = 800;
        $height = 800;
        $image = imagecreatetruecolor($width, $height);

        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        for ($y = 0; $y < $height; $y++) {
            $shade = 1 - 0.3 * ($y / $height);
            $line = imagecolorallocate($image, (int) ($r * $shade), (int) ($g * $shade), (int) ($b * $shade));
            imageline($image, 0, $y, $width, $y, $line);
        }

        imagealphablending($image, true);
        $soft = imagecolorallocatealpha($image, 255, 255, 255, 105);
        imagefilledellipse($image, 600, 200, 420, 420, $soft);
        imagefilledellipse($image, 170, 650, 300, 300, $soft);

        $luma = 0.299 * $r + 0.587 * $g + 0.114 * $b;
        $text = $luma > 170 ? imagecolorallocate($image, 51, 51, 51) : imagecolorallocate($image, 255, 255, 255);
        $font = 5;

        foreach ([[$title, 360], [$subtitle, 400]] as [$line, $y]) {
            $textWidth = imagefontwidth($font) * strlen($line);
            imagestring($image, $font, (int) max(10, ($width - $textWidth) / 2), $y, $line, $text);
        }

        ob_start();
        imagejpeg($image, null, 82);
        $contents = ob_get_clean();
        imagedestroy($image);

        $path = 'products/dummy-'.$file.'.jpg';
        Storage::disk('public')->put($path, $contents);

        return $path;
    }
}
