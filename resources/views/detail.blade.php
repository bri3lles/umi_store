@extends('layouts.app')

@section('title', 'Detail Produk - ' . $product->name)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/detail-produk.css') }}">
@endpush

@section('content')
@php
    // Foto: URL penuh, aset publik (images/...), atau file di storage publik (products/...)
    $photoUrl = function ($path) {
        if (! $path) return asset('polo.jpg');
        if (filter_var($path, FILTER_VALIDATE_URL)) return $path;
        return \Illuminate\Support\Str::startsWith($path, ['images/', 'uploads/']) ? asset($path) : asset('storage/'.$path);
    };

    $details   = $product->details ?? [];
    $photos    = $product->productPhotos;
    $variants  = $product->productVariants;
    $colors    = collect($product->colors ?? []);
    $sizes     = collect($product->sizes ?? []);
    $mainPhoto = $photoUrl($photos->first()?->path ?? $product->image);

    // Harga: tampilkan coret hanya kalau promo benar-benar lebih murah
    $hasPromo   = $product->promo_price && $product->promo_price < $product->price;
    $priceNow   = $hasPromo ? $product->promo_price : $product->price;
    $discount   = $hasPromo ? (int) round(($product->price - $product->promo_price) / $product->price * 100) : 0;

    // Ringkasan ulasan
    $reviewCount = $reviews->count();
    $avgRating   = $reviewCount ? round($reviews->avg('rating'), 1) : 0;
    $ratingCount = $reviews->countBy('rating');
    $satisfied   = $reviewCount ? (int) round($reviews->where('rating', '>=', 4)->count() / $reviewCount * 100) : 0;
    $sold        = (int) ($details['sold'] ?? 0);
    $stars       = fn (int $n) => str_repeat('★', $n).str_repeat('☆', 5 - $n);

    // Stok per ukuran / per warna (varian)
    $sizeStock = fn ($size) => $variants->isEmpty() ? $product->stock : $variants->where('size', $size)->sum('stock');
@endphp
<div class="shop-container">

    {{-- Top Section: Showcase & Main Info --}}
    <section class="product-main-grid">

       {{-- GALERI FOTO (KIRI) --}}
       <div class="gallery-wrapper">
           <div class="featured-image-card">
               <img id="mainImage" src="{{ $mainPhoto }}" alt="{{ $product->name }}">
           </div>

           <div class="thumb-grid">
               @forelse ($photos as $photo)
                   @php $colorMatch = $colors->firstWhere('name', $photo->label); @endphp
                   <img src="{{ $photoUrl($photo->path) }}"
                        class="thumb-card {{ $loop->first ? 'active' : '' }}"
                        alt="{{ $photo->label ?? $product->name }}"
                        @if ($colorMatch)
                            data-color-id="{{ \Illuminate\Support\Str::slug($colorMatch['name']) }}"
                            data-color-name="{{ $colorMatch['name'] }}"
                        @endif
                        onclick="switchImage(this)">
               @empty
                   <img src="{{ $mainPhoto }}" class="thumb-card active" alt="{{ $product->name }}" onclick="switchImage(this)">
               @endforelse
           </div>
       </div>

        {{-- Details Right --}}
        <div class="summary-wrapper">
            <span class="badge-tag">{{ $product->label ?: 'Koleksi '.$product->category }}</span>
            <h1 class="item-title">{{ $product->name }}</h1>

            <div class="rating-inline">
                @if ($reviewCount)
                    <div class="stars">{{ $stars((int) round($avgRating)) }}</div>
                    <span class="score">{{ number_format($avgRating, 1) }}</span>
                    <span class="count">({{ $reviewCount }} Ulasan)</span>
                @else
                    <span class="count">Belum ada ulasan</span>
                @endif
                @if ($sold > 0)
                    <span class="dot">•</span>
                    <span class="sold">Terjual {{ number_format($sold, 0, ',', '.') }} pcs</span>
                @endif
            </div>

            <div class="price-container">
                <span class="price-active">Rp {{ number_format($priceNow, 0, ',', '.') }}</span>
                @if ($hasPromo)
                    <span class="price-strike">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                    <span class="price-badge">{{ $discount }}% OFF</span>
                @endif
            </div>

            {{-- VARIAN WARNA --}}
            @if ($colors->isNotEmpty())
            <div class="variant-box">
                <div class="variant-label">Warna: <span id="colorName">Pilih warna</span></div>
                <div class="chip-group">
                    @foreach ($colors as $color)
                        @php $colorPhoto = $photos->firstWhere('label', $color['name']); @endphp
                        <button type="button" class="chip-btn has-thumb"
                                data-color-id="{{ \Illuminate\Support\Str::slug($color['name']) }}"
                                data-color-name="{{ $color['name'] }}"
                                onclick="selectColor(this)">
                            @if ($colorPhoto)
                                <img src="{{ $photoUrl($colorPhoto->path) }}" class="color-thumb" alt="{{ $color['name'] }}">
                            @else
                                <span class="color-thumb" style="background: {{ $color['hex'] ?? '#94A3B8' }}; width: 40px; height: 40px; padding: 0;"></span>
                            @endif
                            <span>{{ $color['name'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Size Selection --}}
            @if ($sizes->isNotEmpty())
            <div class="variant-box">
                <div class="variant-header">
                    <span class="variant-label">Ukuran: <strong id="selectedSizeLabel">Pilih ukuran</strong></span>
                    @if (! empty($details['size_chart']['rows']))
                        <button type="button" class="btn-link-modal" onclick="toggleModal(true)">Panduan Ukuran</button>
                    @endif
                </div>

                <div class="chip-group size-chip-group">
                    @foreach ($sizes as $size)
                        @if ($sizeStock($size) > 0)
                            <button type="button" class="chip-btn" data-size="{{ $size }}" onclick="selectSize(this)">{{ $size }}</button>
                        @else
                            <button type="button" class="chip-btn disabled" data-size="{{ $size }}" disabled>{{ $size }}</button>
                        @endif
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Actions --}}
            <div class="cart-action-group"
                 data-product-id="{{ $product->id }}"
                 data-product-slug="{{ $product->slug }}"
                 data-stock="{{ $product->stock }}"
                 data-image="{{ $mainPhoto }}">
                <div class="stepper">
                    <button type="button" onclick="adjustQty(-1)">-</button>
                    <input type="number" id="quantity" value="1" readonly>
                    <button type="button" onclick="adjustQty(1)">+</button>
                </div>
                <button type="button" class="btn-outline-action" id="btnAddToCart" @disabled($product->stock < 1)>Masukkan Keranjang</button>
                <button type="button" class="btn-solid-action" id="btnBuyNow" @disabled($product->stock < 1)>{{ $product->stock < 1 ? 'Stok Habis' : 'Beli Sekarang' }}</button>
            </div>

        </div>
    </section>

    {{-- Detail & Description --}}
    @php
        // "Gaya Jahitan" sudah tidak dipakai: disembunyikan juga untuk data lama yang masih menyimpannya.
        $specs = collect($details['specs'] ?? ($product->material ? [['label' => 'Bahan Utama', 'value' => $product->material]] : []))
            ->reject(fn ($spec) => ($spec['label'] ?? '') === 'Gaya Jahitan')
            ->values()
            ->all();
        $advantages = $details['advantages'] ?? [];
        $care = $details['care'] ?? [];
    @endphp
    <section class="description-section">
    <h2 class="section-title">Deskripsi & Detail Produk</h2>

    <div class="read-more-wrapper" id="descWrapper">
        <div class="description-content">
            <p class="lead-text">
                @if (! empty($details['lead']))
                    {{ $details['lead'] }}
                @else
                    {!! nl2br(e($product->description ?: 'Belum ada deskripsi untuk produk ini.')) !!}
                @endif
            </p>

            @if (count($specs))
            <div class="specs-grid">
                @foreach ($specs as $spec)
                <div class="spec-card">
                    <span class="spec-label">{{ $spec['label'] }}</span>
                    <span class="spec-value">{{ $spec['value'] }}</span>
                </div>
                @endforeach
            </div>
            @endif

            @if (count($advantages))
            <div class="info-block">
                <h4>Keunggulan Produk:</h4>
                <ul>
                    @foreach ($advantages as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if (count($care))
            <div class="info-block">
                <h4>Instruksi Perawatan:</h4>
                <ul>
                    @foreach ($care as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>

        <!-- Gradasi fade bawah yang halus -->
        <div class="read-more-fade" id="descFade"></div>
    </div>

    <!-- Tombol Baca Selengkapnya -->
    <div class="read-more-action">
        <button type="button" class="btn-read-more" id="btnReadMore" onclick="toggleReadMore()">
            <span>Baca Selengkapnya</span>
            <i class="fa-solid fa-chevron-down" id="iconReadMore"></i>
        </button>
    </div>
</section>

    {{-- Ulasan Pembeli --}}
    <section class="section-block">
        <h2 class="block-title">Ulasan Pembeli</h2>

        @if ($reviewCount === 0)
            <p class="stat-subtitle">Belum ada ulasan untuk produk ini.</p>
        @else
        <div class="reviews-3col-wrapper">
            <div class="rating-stat-card">
                <div class="score-display">
                    <span class="num">{{ number_format($avgRating, 1) }}</span>
                    <span class="scale">/ 5.0</span>
                </div>
                <div class="stars-large">{{ $stars((int) round($avgRating)) }}</div>
                <p class="stat-subtitle">{{ $satisfied }}% Pembeli Merasa Puas</p>

                <div class="bars-stack">
                    @foreach ([5, 4, 3, 2, 1] as $star)
                        @php $n = $ratingCount[$star] ?? 0; @endphp
                        @if ($star >= 3 || $n > 0)
                        <div class="bar-row"><span>{{ $star }}★</span><div class="track"><div class="fill" style="width: {{ round($n / $reviewCount * 100) }}%;"></div></div><span>{{ $n }}</span></div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="reviews-feed">
                <div class="feed-grid" id="reviewsGrid">
                    @foreach ($reviews as $review)
                        @php $line = $review->order?->items->firstWhere('product_id', $product->id); @endphp
                        <div class="review-post {{ $loop->index >= 2 ? 'extra-review is-hidden' : '' }}">
                            <div class="post-header">
                                <img src="{{ asset('images/user.png') }}" class="avatar" alt="{{ $review->user?->name }}">
                                <div>
                                    <h4 class="username">{{ $review->user?->name ?? 'Pembeli' }}</h4>
                                    <div class="stars-small">{{ $stars((int) $review->rating) }}</div>
                                </div>
                            </div>
                            @if ($review->comment)
                                <p class="comment">{{ $review->comment }}</p>
                            @endif
                            @if (! empty($review->photos))
                                <div class="photo-attach">
                                    @foreach ($review->photos as $reviewPhoto)
                                        <img src="{{ $photoUrl($reviewPhoto) }}" alt="Foto ulasan">
                                    @endforeach
                                </div>
                            @endif
                            @if (filled($review->admin_reply))
                                <div class="admin-reply">
                                    <div class="admin-reply__head">
                                        <i class="fa-solid fa-store"></i>
                                        <strong>Balasan Penjual</strong>
                                        @if ($review->replied_at)
                                            <small>{{ $review->replied_at->timezone('Asia/Jakarta')->translatedFormat('j M Y') }}</small>
                                        @endif
                                    </div>
                                    <p>{{ $review->admin_reply }}</p>
                                </div>
                            @endif
                            @if ($line && ($line->size || $line->color))
                                <span class="meta-info">Varian: {{ collect([$line->size, $line->color])->filter()->implode(', ') }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if ($reviewCount > 2)
                <div class="reviews-expand-action">
                    <button type="button" class="btn-text-expand" id="btnToggleReviews" onclick="toggleReviews()">
                        <span>Lihat Semua Ulasan</span>
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>
                </div>
                @endif
            </div>
        </div>
        @endif
    </section>

    <!-- Section Produk Serupa (Tanpa wrapper .container internal) -->
    @if ($related->isNotEmpty())
    <section class="section-block" id="produk-serupa">
        <h2 class="block-title">Produk Serupa</h2>

        <div class="product-grid">
          @foreach ($related as $item)
          @php
              $itemAvg = (float) ($item->reviews_avg_rating ?? 0);
              $itemNow = ($item->promo_price && $item->promo_price < $item->price) ? $item->promo_price : $item->price;
          @endphp
          <div class="product-card">
            <div class="product-image-container">
              <img src="{{ $photoUrl($item->productPhotos->first()?->path ?? $item->image) }}" alt="{{ $item->name }}" class="product-image">
              @if ($item->label)
                <span class="badge-best">{{ \Illuminate\Support\Str::upper($item->label) }}</span>
              @endif
              <button type="button" class="btn-wishlist" aria-label="Tambah Wishlist">
                <i class="fa-regular fa-heart"></i>
              </button>
            </div>
            <div class="product-info">
              <div class="rating">
                @for ($i = 1; $i <= 5; $i++)
                  @if ($itemAvg >= $i)
                    <i class="fa-solid fa-star"></i>
                  @elseif ($itemAvg >= $i - 0.5)
                    <i class="fa-solid fa-star-half-stroke"></i>
                  @else
                    <i class="fa-regular fa-star"></i>
                  @endif
                @endfor
                <span class="rating-count">({{ $item->reviews_count }})</span>
              </div>
              <h3 class="product-title">{{ $item->name }}</h3>
              <p class="product-subtitle">{{ $item->category }}</p>
              <div class="product-bottom">
                <span class="product-price">Rp {{ number_format($itemNow, 0, ',', '.') }}</span>
                <a href="{{ route('detail', $item->slug) }}" class="btn-detail">Lihat Detail</a>
              </div>
            </div>
          </div>
          @endforeach
        </div>
    </section>
    @endif

</div>

{{-- Size Chart Modal --}}
@if (! empty($details['size_chart']['rows']))
<div id="sizeModal" class="modal-backdrop">
    <div class="modal-card">
        <div class="modal-head">
            <h3>Panduan Ukuran (Size Chart)</h3>
            <button type="button" class="btn-close" onclick="toggleModal(false)">&times;</button>
        </div>
        <div class="modal-body">
            <table class="size-table">
                <thead>
                    <tr>
                        @foreach ($details['size_chart']['headers'] as $header)
                            <th>{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($details['size_chart']['rows'] as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
    <script>window.umiRoutes={cart:@json(route('keranjang')),shipping:@json(route('diantar')),cartStore:@json(route('cart.store'))};</script>
    <script src="{{ asset('js/detail-produk.js') }}"></script>
@endpush