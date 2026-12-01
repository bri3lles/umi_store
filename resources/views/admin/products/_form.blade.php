@php
    $isEdit = ! is_null($product);
    $val = fn ($key, $default = '') => old($key, $product?->{$key} ?? $default);
    $money = function ($key) use ($product) {
        $old = old($key);
        if ($old !== null) return $old;
        $n = $product?->{$key} ?? null;
        return $n === null ? '' : number_format($n, 0, ',', '.');
    };
    $allSizes = ['S', 'M', 'L', 'XL', 'XXL', 'All Size'];
    $couriersSel = old('couriers', $product->couriers ?? array_keys($couriers));

    $details = $product->details ?? [];
    $spec = fn ($label) => collect($details['specs'] ?? [])->firstWhere('label', $label)['value'] ?? '';

    $colorNames = collect($product->colors ?? [])->pluck('name')->all();
    $allPhotos = $isEdit ? $product->productPhotos : collect();
    $galleryCfg = [
        'coverId' => $allPhotos->first()?->id,
        'hasPhotos' => $allPhotos->isNotEmpty(),
        'items' => $allPhotos
            ->reject(fn ($p) => in_array($p->label, $colorNames, true))
            ->map(fn ($p) => ['id' => $p->id, 'src' => \App\Models\Product::photoUrl($p->path), 'label' => $p->label])
            ->values()->all(),
    ];
    $colorPhotoByName = $allPhotos->filter(fn ($p) => in_array($p->label, $colorNames, true))->keyBy('label');
    $variantCfg = [
        'colors' => collect($product->colors ?? [])->map(fn ($c) => $c + [
            'photo' => ($ph = $colorPhotoByName->get($c['name'])) ? \App\Models\Product::photoUrl($ph->path) : null,
        ])->all(),
        'sizes' => $product->sizes ?? [],
        'rows' => $product->variants ?? [],
        'palette' => $colorPalette,
    ];

    $sizeChartCfg = old('size_chart', $details['size_chart'] ?? null) ?: [];
    $sizeChartCfg = [
        'headers' => $sizeChartCfg['headers'] ?? ['Ukuran', 'Lingkar Dada (cm)', 'Panjang Baju (cm)', 'Rekomendasi BB'],
        'rows' => $sizeChartCfg['rows'] ?? [],
    ];

    $pointLists = [
        'advantages' => ['Keunggulan Produk', 'Bahan adem dan jatuh.'],
        'care' => ['Instruksi Perawatan', 'Cuci dengan air dingin.'],
    ];
@endphp

<form method="POST" enctype="multipart/form-data" novalidate data-product-form
      action="{{ $isEdit ? route('admin.products.update', $product->id) : route('admin.products.store') }}"
      class="form-fill studio-form">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="product-wizard" data-product-wizard>
        <nav aria-label="Tahapan pengisian produk" class="studio-steps">
            <button type="button" data-wizard-step="1" class="studio-step-tab is-active">
                <span>1. Info &amp; Foto</span>
            </button>
            <button type="button" data-wizard-step="2" class="studio-step-tab">
                <span>2. Varian &amp; Stok</span>
            </button>
            <button type="button" data-wizard-step="3" class="studio-step-tab">
                <span>3. Detail &amp; Ukuran</span>
            </button>
            <button type="button" data-wizard-step="4" class="studio-step-tab">
                <span>4. Harga &amp; Kirim</span>
            </button>
        </nav>

        <div class="studio-grid">
            {{-- ================= KOLOM KIRI ================= --}}
            <div class="studio-main">

                {{-- STEP 1: Informasi Dasar --}}
                <section aria-labelledby="section-basic-info" data-wizard-panel="1" class="studio-card wizard-visible">
                    <header class="studio-card__head">
                        <h2 id="section-basic-info" class="studio-card__title">Informasi Dasar Produk</h2>
                    </header>

                    <div class="studio-stack">
                        <div class="studio-field">
                            <div class="studio-field__top">
                                <label for="name" class="studio-label">
                                    Nama Produk Busana <span class="studio-req">*</span>
                                </label>
                                <span id="name-char-count" data-name-count class="studio-counter">0 / 100</span>
                            </div>
                            <input type="text" id="name" name="name" maxlength="100" required
                                   value="{{ $val('name') }}" placeholder="Contoh: Gamis Silk Motif Floral Ayana Series"
                                   class="studio-control @error('name') is-invalid @enderror">
                            @error('name')<span class="studio-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="studio-row-3">
                            <div class="studio-field">
                                <label for="category" class="studio-label">
                                    Kategori Utama <span class="studio-req">*</span>
                                </label>
                                <select id="category" name="category" required
                                        class="studio-select @error('category') is-invalid @enderror">
                                    <option value="" disabled @selected(! $val('category'))>Pilih kategori</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat }}" @selected($val('category') === $cat)>{{ $cat }}</option>
                                    @endforeach
                                </select>
                                @error('category')<span class="studio-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="studio-field">
                                <label for="label" class="studio-label">Label / Koleksi</label>
                                <input type="text" id="label" name="label" value="{{ $val('label') }}"
                                       placeholder="Contoh: Koleksi Terbaru" class="studio-control">
                            </div>

                            <div class="studio-field">
                                <label for="sku" class="studio-label">
                                    SKU Toko <span class="studio-req">*</span>
                                </label>
                                <div class="studio-sku-group">
                                    <input type="text" id="sku" name="sku" required value="{{ $val('sku') }}"
                                           placeholder="UMI-GMS-01"
                                           class="studio-control studio-control--mono @error('sku') is-invalid @enderror">
                                    <button id="btn-generate-sku" type="button" data-sku-auto
                                            title="Buat SKU otomatis" aria-label="Buat SKU otomatis"
                                            class="studio-icon-btn">
                                        <iconify-icon icon="lucide:refresh-cw" width="16" height="16" aria-hidden="true"></iconify-icon>
                                    </button>
                                </div>
                                @error('sku')<span class="studio-error">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>
                </section>

                {{-- STEP 1: Foto & Galeri --}}
                <section aria-labelledby="section-gallery" data-gallery data-initial="{{ json_encode($galleryCfg) }}"
                         data-wizard-panel="1" class="studio-card wizard-visible">
                    <header class="studio-card__head">
                        <h2 id="section-gallery" class="studio-card__title">Foto &amp; Galeri Produk</h2>
                        <span id="photo-count-badge" data-gallery-count class="studio-pill-muted">0 Foto Terpasang</span>
                    </header>

                    <label class="studio-dropzone" data-dropzone>
                        <div class="studio-dropzone__icon">
                            <iconify-icon icon="lucide:image-plus" width="22" height="22" aria-hidden="true"></iconify-icon>
                        </div>
                        <div class="studio-dropzone__text">
                            <span class="studio-dropzone__title">Tarik &amp; letakkan foto di sini, atau klik untuk memilih file</span>
                            <span class="studio-dropzone__hint">
                                Format JPG, PNG, WEBP (maks. 5MB). Resolusi ideal 1200 × 1200 piksel (1:1). Foto pertama menjadi sampul katalog.
                            </span>
                        </div>
                        <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
                    </label>

                    <span class="studio-error" data-gallery-error></span>
                    <div id="photo-preview-grid" data-gallery-grid class="studio-thumbs is-hidden"></div>
                    <div data-removed-photos></div>
                </section>

                {{-- STEP 2: Varian & Stok --}}
                <section aria-labelledby="section-variants" data-wizard-panel="2" class="studio-card">
                    <header class="studio-card__head">
                        <h2 id="section-variants" class="studio-card__title">Varian Produk (Warna &amp; Ukuran)</h2>
                    </header>

                    <div data-variants-panel data-initial="{{ json_encode($variantCfg) }}" class="studio-stack">
                        <div class="studio-field">
                            <div class="studio-color-head">
                                <span class="studio-label">1. Pilihan Warna Busana</span>
                                <button id="btn-add-color" type="button" data-add-color class="studio-btn-outline-sm">
                                    <span>+ Tambah Warna</span>
                                </button>
                            </div>

                            <div id="custom-color-form" data-color-form class="studio-custom-color is-hidden">
                                <input id="custom-color-picker" type="color" data-color-hex value="#6B4F4B"
                                       aria-label="Pilih warna" class="studio-color-picker">
                                <input id="custom-color-name" type="text" data-color-name maxlength="30"
                                       placeholder="Nama warna baru (mis. Olive)" class="studio-control">
                                <button id="btn-save-color" type="button" data-color-submit class="studio-btn-primary-sm">
                                    Simpan
                                </button>
                            </div>

                            <div class="studio-chip-row" data-color-suggest></div>
                            <div id="color-chips-container" data-colors class="studio-color-row"></div>
                            <span class="studio-error" data-color-error></span>
                            <span class="studio-error" data-color-photo-error></span>
                        </div>

                        <div class="studio-field">
                            <span class="studio-label">2. Pilihan Ukuran (Size)</span>
                            <div class="studio-chip-row">
                                @foreach ($allSizes as $size)
                                    <button type="button" data-size="{{ $size }}" aria-pressed="false" class="studio-size-chip">
                                        {{ $size }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="studio-table-box">
                            <table class="studio-table">
                                <thead>
                                    <tr>
                                        <th>Kombinasi Variasi</th>
                                        <th>Harga Tambahan</th>
                                        <th>Stok Awal</th>
                                        <th>SKU Variant</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="variant-matrix-body" data-variant-body>
                                    <tr>
                                        <td colspan="5" class="studio-table__empty">
                                            Pilih warna dan ukuran untuk membuat kombinasi varian.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                {{-- STEP 3: Deskripsi & Detail Produk --}}
                <section aria-labelledby="section-description" data-wizard-panel="3" class="studio-card">
                    <header class="studio-card__head">
                        <h2 id="section-description" class="studio-card__title">Deskripsi &amp; Detail Produk</h2>
                    </header>

                    <div class="studio-stack">
                        <div class="studio-field">
                            <label for="description" class="studio-label">
                                Deskripsi Singkat Busana <span class="studio-req">*</span>
                            </label>
                            <textarea id="description" name="description" rows="3" required
                                      placeholder="Contoh: Kemeja oversize berbahan katun linen yang ringan dan jatuh."
                                      class="studio-textarea @error('description') is-invalid @enderror">{{ $val('description') }}</textarea>
                            @error('description')<span class="studio-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="studio-row-3">
                            <div class="studio-field">
                                <label for="material" class="studio-label">Bahan Utama</label>
                                <input type="text" id="material" name="material" maxlength="100"
                                       value="{{ $val('material') }}" placeholder="Katun Linen" class="studio-control">
                            </div>
                            <div class="studio-field">
                                <label for="fit" class="studio-label">Potongan</label>
                                <input type="text" id="fit" name="fit" maxlength="100"
                                       value="{{ old('fit', $spec('Potongan')) }}" placeholder="Oversize loose fit" class="studio-control">
                            </div>
                            <div class="studio-field">
                                <label for="thickness" class="studio-label">Ketebalan</label>
                                <input type="text" id="thickness" name="thickness" maxlength="100"
                                       value="{{ old('thickness', $spec('Ketebalan')) }}" placeholder="Ringan, tidak menerawang" class="studio-control">
                            </div>
                        </div>

                        <div class="studio-row-2">
                            @foreach ($pointLists as $listKey => [$listTitle, $listHint])
                                @php
                                    $items = old($listKey, $details[$listKey] ?? []);
                                    if (! count($items)) $items = [''];
                                @endphp
                                <div class="studio-field" data-list="{{ $listKey }}">
                                    <div class="studio-color-head">
                                        <span class="studio-label">{{ $listTitle }}</span>
                                        <button type="button" data-list-add class="studio-btn-outline-sm">
                                            <span>+ Tambah</span>
                                        </button>
                                    </div>
                                    <div class="studio-stack" data-list-rows>
                                        @foreach ($items as $item)
                                            <div class="studio-list-row">
                                                <input type="text" name="{{ $listKey }}[]" maxlength="200" value="{{ $item }}"
                                                       placeholder="{{ $listHint }}" class="studio-control">
                                                <button type="button" aria-label="Hapus poin" data-list-rm class="studio-del-btn">
                                                    <iconify-icon icon="lucide:trash-2" width="16" height="16" aria-hidden="true"></iconify-icon>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                    <template data-list-tpl>
                                        <div class="studio-list-row">
                                            <input type="text" name="{{ $listKey }}[]" maxlength="200"
                                                   placeholder="{{ $listHint }}" class="studio-control">
                                            <button type="button" aria-label="Hapus poin" data-list-rm class="studio-del-btn">
                                                <iconify-icon icon="lucide:trash-2" width="16" height="16" aria-hidden="true"></iconify-icon>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                {{-- STEP 3: Panduan Ukuran --}}
                <section aria-labelledby="section-size-chart" data-sizechart data-initial="{{ json_encode($sizeChartCfg) }}"
                         data-wizard-panel="3" class="studio-card">
                    <header class="studio-card__head">
                        <div class="studio-card__head-left">
                            <h2 id="section-size-chart" class="studio-card__title">Panduan Ukuran</h2>
                            <span class="studio-pill-muted">Opsional</span>
                        </div>
                        <div class="studio-chip-row">
                            <button id="btn-add-chart-row" type="button" data-sc-add-row class="studio-btn-outline-sm">
                                <span>+ Tambah Baris</span>
                            </button>
                            <button id="btn-add-chart-col" type="button" data-sc-add-col class="studio-btn-outline-sm">
                                <span>+ Tambah Kolom</span>
                            </button>
                            <button id="btn-fill-from-sizes" type="button" data-sc-fill class="studio-btn-outline-sm">
                                <span>Isi dari Ukuran Terpilih</span>
                            </button>
                        </div>
                    </header>

                    <div class="studio-table-box">
                        <table class="studio-table">
                            <thead data-sc-head></thead>
                            <tbody id="size-chart-body" data-sc-body></tbody>
                        </table>
                    </div>
                </section>

                {{-- STEP 4: Harga, Stok & Kesiapan --}}
                <section aria-labelledby="section-pricing" data-wizard-panel="4" class="studio-card">
                    <header class="studio-card__head">
                        <h2 id="section-pricing" class="studio-card__title">Harga, Stok &amp; Kesiapan</h2>
                    </header>

                    <div class="studio-row-2">
                        <div class="studio-field">
                            <label for="cost_price" class="studio-label">Harga Modal / HPP</label>
                            <div class="studio-affix">
                                <span class="studio-affix__prefix">Rp</span>
                                <input id="cost_price" name="cost_price" type="text" inputmode="numeric" data-money
                                       value="{{ $money('cost_price') }}" placeholder="0"
                                       class="studio-control studio-control--mono studio-control--has-prefix">
                            </div>
                        </div>

                        <div class="studio-field">
                            <label for="price" class="studio-label">
                                Harga Jual Normal <span class="studio-req">*</span>
                            </label>
                            <div class="studio-affix">
                                <span class="studio-affix__prefix">Rp</span>
                                <input id="price" name="price" type="text" inputmode="numeric" data-money required
                                       value="{{ $money('price') }}" placeholder="0"
                                       class="studio-control studio-control--mono studio-control--has-prefix @error('price') is-invalid @enderror">
                            </div>
                            @error('price')<span class="studio-error">{{ $message }}</span>@enderror
                            <span class="studio-margin" data-margin></span>
                        </div>
                    </div>

                    <div class="studio-row-2">
                        <div class="studio-field">
                            <label for="stock" class="studio-label">Total Stok Terhitung</label>
                            <div class="studio-affix">
                                <input id="stock" name="stock" type="number" min="0" data-stock-total
                                       value="{{ $val('stock', 0) }}"
                                       class="studio-control studio-control--mono studio-control--has-suffix">
                                <span class="studio-affix__suffix">Pcs</span>
                            </div>
                            <span class="sr-only" data-stock-mode>Otomatis dari varian</span>
                        </div>

                        <div class="studio-field">
                            <label for="stock_alert" class="studio-label">Alarm Stok Menipis</label>
                            <div class="studio-affix">
                                <input id="stock_alert" name="stock_alert" type="number" min="0"
                                       value="{{ $val('stock_alert', 5) }}"
                                       class="studio-control studio-control--mono studio-control--has-suffix">
                                <span class="studio-affix__suffix">Pcs</span>
                            </div>
                        </div>
                    </div>

                    <div class="studio-field">
                        <span class="studio-label">Status Kesiapan Produk</span>
                        <label class="studio-ready-card">
                            <input type="radio" name="readiness" value="ready" @checked($val('readiness', 'ready') === 'ready') class="sr-only">
                            <span class="studio-ready-card__title">Ready Stock</span>
                            <span class="studio-ready-card__sub">Siap Kirim</span>
                        </label>
                    </div>
                </section>

                {{-- STEP 4: Berat & Ekspedisi --}}
                <section aria-labelledby="section-shipping" data-wizard-panel="4" class="studio-card">
                    <header class="studio-card__head">
                        <h2 id="section-shipping" class="studio-card__title">Berat &amp; Ekspedisi</h2>
                    </header>

                    <div class="studio-row-2">
                        <div class="studio-field">
                            <label for="weight" class="studio-label">
                                Berat Paket Busana <span class="studio-req">*</span>
                            </label>
                            <div class="studio-affix">
                                <input id="weight" name="weight" type="number" min="0" required
                                       value="{{ $val('weight', 0) }}"
                                       class="studio-control studio-control--mono studio-control--has-suffix @error('weight') is-invalid @enderror">
                                <span class="studio-affix__suffix">Gram</span>
                            </div>
                            @error('weight')<span class="studio-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="studio-field">
                            <span class="studio-label">Dimensi Paket (cm)</span>
                            <div class="studio-dims">
                                <input type="number" min="0" name="length" value="{{ $val('length') }}" aria-label="Panjang" placeholder="P"
                                       class="studio-control studio-control--mono">
                                <input type="number" min="0" name="width" value="{{ $val('width') }}" aria-label="Lebar" placeholder="L"
                                       class="studio-control studio-control--mono">
                                <input type="number" min="0" name="height" value="{{ $val('height') }}" aria-label="Tinggi" placeholder="T"
                                       class="studio-control studio-control--mono">
                            </div>
                        </div>
                    </div>

                    <div class="studio-couriers">
                        @foreach ($couriers as $key => [$label, $icon])
                            <label class="studio-courier-opt">
                                <input type="checkbox" name="couriers[]" value="{{ $key }}" @checked(in_array($key, $couriersSel))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- ================= KOLOM KANAN: PRATINJAU & NAVIGASI ================= --}}
            <aside class="studio-aside" data-catalog-preview>
                <section aria-labelledby="section-live-preview" class="studio-card">
                    <header class="studio-card__head">
                        <h2 id="section-live-preview" class="studio-card__title">Pratinjau Katalog</h2>
                    </header>

                    <div class="studio-preview-box">
                        <div id="preview-cover-box" data-preview-cover class="studio-preview-cover">
                            <iconify-icon icon="lucide:shirt" width="28" height="28" aria-hidden="true"></iconify-icon>
                            <span>Sampul Produk (1:1)</span>
                        </div>
                        <div class="studio-preview-body">
                            <span id="preview-category" data-preview-category class="studio-preview-cat">Kategori</span>
                            <p id="preview-name" data-preview-name class="studio-preview-name">
                                Gamis Silk Motif Floral Ayana Series
                            </p>
                            <div id="preview-price" data-preview-price class="studio-preview-price">Rp 0</div>
                            <div id="preview-colors" data-preview-colors class="studio-preview-colors">
                                <span>Belum ada warna dipilih</span>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="studio-nav-actions">
                    <button id="btn-prev-step" type="button" data-wizard-prev class="studio-btn-prev is-hidden" disabled>
                        <span>Sebelumnya</span>
                    </button>

                    <button id="btn-next-step" type="button" data-wizard-next class="studio-btn-next">
                        <span id="btn-next-label">Lanjut: Varian &amp; Stok</span>
                    </button>

                    <button type="submit" data-wizard-submit class="studio-btn-next is-hidden">
                        <span>{{ $isEdit ? 'Simpan Perubahan' : 'Terbitkan Produk' }}</span>
                    </button>
                </div>
            </aside>
        </div>
    </div>
</form>