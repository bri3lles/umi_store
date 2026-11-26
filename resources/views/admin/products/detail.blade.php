@extends('admin.layouts.app')

@section('title', 'Detail Produk')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Text:wght@500;600;700&family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin/product-detail.css') }}">
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js" defer></script>
@endpush

@section('content')
    @php
        $rp = fn ($n) => \App\Support\AdminFormat::rp($n);
        $statusKey = $product->status_key;
        $details = $product->details ?? [];
        $specs = collect($details['specs'] ?? [])->pluck('value', 'label');
        $fit = collect([$specs['Potongan'] ?? null, $specs['Ketebalan'] ?? null])->filter()->implode(' • ');
        $advantages = $details['advantages'] ?? [];
        $care = $details['care'] ?? [];
        $chart = $details['size_chart'] ?? null;
        $photos = $product->photos;
        $cover = $product->cover_url;
        $profit = $product->final_price - ($product->cost_price ?? 0);
        $courierNames = collect($product->couriers)->map(fn ($c) => $couriers[$c][0] ?? $c)->implode(', ');
        $dimension = collect([$product->length, $product->width, $product->height])->filter()->implode(' × ');
    @endphp

    <div class="pd">
        <div class="pd-head">
            <div>
                <h1>Detail Produk</h1>
                <p class="pd-muted">Informasi lengkap produk seperti yang tampil di katalog.</p>
            </div>
            <div class="pd-actions">
                <a href="{{ route('admin.products.index') }}" class="pd-btn pd-btn--secondary">
                    <iconify-icon icon="material-symbols:arrow-back"></iconify-icon> Kembali
                </a>
                <a href="{{ route('admin.products.edit', $product->id) }}" class="pd-btn pd-btn--primary">
                    <iconify-icon icon="material-symbols:edit-outline"></iconify-icon> Edit
                </a>
                <button type="button" class="pd-btn pd-btn--danger" data-modal-open="delete"
                        data-action="{{ route('admin.products.destroy', $product->id) }}" data-name="{{ $product->name }}">
                    <iconify-icon icon="material-symbols:delete-outline"></iconify-icon> Hapus
                </button>
            </div>
        </div>

        <div class="pd-layout">
            {{-- Galeri foto --}}
            <section class="pd-gallery" aria-label="Galeri foto produk">
                <div class="pd-photo">
                    @if ($cover)
                        <img id="pd-main-image" src="{{ $cover }}" alt="{{ $product->name }}">
                    @else
                        <iconify-icon icon="material-symbols:image-outline" class="pd-noimage"></iconify-icon>
                    @endif
                </div>
                @if (count($photos) > 1)
                    <div class="pd-thumbs">
                        @foreach ($photos as $photo)
                            <button type="button" class="pd-thumb {{ $loop->first ? 'is-active' : '' }}" title="{{ $photo['label'] }}">
                                <img src="{{ $photo['src'] }}" alt="{{ $photo['label'] }}">
                            </button>
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="pd-content">
                {{-- Ringkasan --}}
                <section class="pd-card pd-card--pad">
                    <div class="pd-chips">
                        <span class="pd-chip">{{ $product->category }}</span>
                        <span class="pd-badge pd-badge--{{ $statusKey === 'active' ? 'ok' : ($statusKey === 'out' ? 'out' : 'off') }}">{{ $statuses[$statusKey] }}</span>
                        <span class="pd-chip pd-chip--blue">{{ $product->readiness === 'po' ? 'Pre-Order (PO)' : 'Ready Stock' }}</span>
                        @if ($product->featured)<span class="pd-chip">Rekomendasi Beranda</span>@endif
                    </div>

                    <div>
                        <h2 class="pd-name">{{ $product->name }}</h2>
                        <p class="pd-mono pd-muted">SKU: {{ $product->sku }}</p>
                    </div>

                    <div class="pd-prices">
                        <div>
                            <span class="pd-label">Harga Jual</span>
                            <strong class="pd-price-main">{{ $rp($product->final_price) }}</strong>
                            @if ($product->on_promo)<s class="pd-muted">{{ $rp($product->price) }}</s>@endif
                        </div>
                        <div><span class="pd-label">Harga Modal</span><strong>{{ $rp($product->cost_price) }}</strong></div>
                        <div>
                            <span class="pd-label">Estimasi Laba</span>
                            <strong class="{{ $profit >= 0 ? 'pd-success' : 'pd-danger' }}">{{ $profit >= 0 ? '+' : '-' }}{{ $rp(abs($profit)) }}</strong>
                        </div>
                    </div>

                    <dl class="pd-grid pd-divider">
                        <div><dt class="pd-label">Bahan / Material</dt><dd>{{ $product->material ?: '-' }}</dd></div>
                        <div><dt class="pd-label">Potongan &amp; Ketebalan</dt><dd>{{ $fit ?: '-' }}</dd></div>
                        <div><dt class="pd-label">Label / Koleksi</dt><dd>{{ $product->label ?: '-' }}</dd></div>
                        <div>
                            <dt class="pd-label">Pilihan Warna</dt>
                            <dd class="pd-chips">
                                @forelse ($product->colors ?? [] as $color)
                                    <span class="pd-chip pd-chip--color"><i style="background: {{ $color['hex'] ?? '#94A3B8' }}"></i>{{ $color['name'] }}</span>
                                @empty
                                    -
                                @endforelse
                            </dd>
                        </div>
                        <div>
                            <dt class="pd-label">Total Stok</dt>
                            <dd><span class="pd-badge pd-badge--{{ $product->stock_level }}">{{ $product->stock }} pcs</span></dd>
                        </div>
                        <div><dt class="pd-label">Batas Stok Menipis</dt><dd>{{ $product->stock_alert }} pcs</dd></div>
                        <div><dt class="pd-label">Berat Paket</dt><dd>{{ $product->weight }} gram</dd></div>
                        <div><dt class="pd-label">Dimensi Paket</dt><dd>{{ $dimension ? $dimension . ' cm' : '-' }}</dd></div>
                        <div><dt class="pd-label">Ekspedisi Aktif</dt><dd>{{ $courierNames ?: '-' }}</dd></div>
                        <div><dt class="pd-label">Ditambahkan</dt><dd>{{ $product->created_at?->locale('id')->translatedFormat('d F Y') ?? '-' }}</dd></div>
                    </dl>
                </section>

                {{-- Deskripsi --}}
                <section class="pd-card pd-card--pad">
                    <h2>Deskripsi &amp; Detail Produk</h2>
                    <p class="pd-desc pd-muted">{{ $product->description }}</p>

                    @if ($advantages || $care)
                        <div class="pd-grid pd-divider">
                            @if ($advantages)
                                <div>
                                    <h3>Keunggulan Produk</h3>
                                    <ul class="pd-list">
                                        @foreach ($advantages as $item)
                                            <li><iconify-icon class="pd-success" icon="material-symbols:check-circle-outline"></iconify-icon><span>{{ $item }}</span></li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @if ($care)
                                <div>
                                    <h3>Instruksi Perawatan</h3>
                                    <ul class="pd-list">
                                        @foreach ($care as $item)
                                            <li><iconify-icon class="pd-primary" icon="material-symbols:local-laundry-service-outline"></iconify-icon><span>{{ $item }}</span></li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    @endif
                </section>

                {{-- Panduan ukuran --}}
                @if (! empty($chart['rows']))
                    <section class="pd-card">
                        <header class="pd-card__head"><h2>Panduan Ukuran</h2></header>
                        <div class="pd-table-wrap">
                            <table class="pd-table">
                                <thead>
                                    <tr>@foreach ($chart['headers'] as $header)<th>{{ $header }}</th>@endforeach</tr>
                                </thead>
                                <tbody>
                                    @foreach ($chart['rows'] as $row)
                                        <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif

                {{-- Varian --}}
                <section class="pd-card">
                    <header class="pd-card__head">
                        <h2>Varian Produk</h2>
                        <span class="pd-chip pd-chip--blue">{{ count($product->variants) }} Varian</span>
                    </header>
                    <div class="pd-table-wrap">
                        <table class="pd-table pd-table--variants">
                            <thead><tr><th>Varian</th><th>SKU Varian</th><th>Harga Tambahan</th><th>Stok</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse ($product->variants as $variant)
                                    @php
                                        $level = $variant['stock'] <= 0 ? 'out' : ($variant['stock'] <= $product->stock_alert ? 'low' : 'ok');
                                    @endphp
                                    <tr>
                                        <td><strong>{{ collect([$variant['color'], $variant['size']])->filter()->implode(' - ') }}</strong></td>
                                        <td class="pd-mono pd-muted">{{ $variant['sku'] ?: '-' }}</td>
                                        <td>+{{ $rp($variant['extra']) }}</td>
                                        <td><strong class="{{ $level === 'low' ? 'pd-warning' : '' }}">{{ $variant['stock'] }} pcs</strong></td>
                                        <td><span class="pd-badge pd-badge--{{ $level }}">{{ ['ok' => 'Tersedia', 'low' => 'Menipis', 'out' => 'Habis'][$level] }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="pd-muted">Belum ada varian.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </div>

    @include('admin.products._delete-confirm')
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.pd-thumb').forEach((thumb, _, all) => {
            thumb.addEventListener('click', () => {
                const main = document.getElementById('pd-main-image');
                const img = thumb.querySelector('img');
                main.src = img.src;
                main.alt = img.alt;
                all.forEach((other) => other.classList.toggle('is-active', other === thumb));
            });
        });
    </script>
@endpush