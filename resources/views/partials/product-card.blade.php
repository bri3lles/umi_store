@php
    $avg = (float) ($product->reviews_avg_rating ?? 0);
@endphp
<div class="product-card"
     data-product-id="{{ $product->slug }}"
     data-name="{{ $product->name }}"
     data-price="{{ $product->final_price }}"
     data-image="{{ $product->image_url }}"
     data-category="{{ $product->category }}"
     data-url="{{ route('detail', $product->slug) }}">
  <div class="product-image-container">
    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="product-image">
    @if ($product->label)
      <span class="badge-best">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::limit($product->label, 18)) }}</span>
    @endif
    <button type="button" class="btn-wishlist" aria-label="Tambah Wishlist">
      <i class="fa-regular fa-heart"></i>
    </button>
  </div>
  <div class="product-info">
    <div class="rating">
      @for ($i = 1; $i <= 5; $i++)
        @if ($avg >= $i)
          <i class="fa-solid fa-star"></i>
        @elseif ($avg >= $i - 0.5)
          <i class="fa-solid fa-star-half-stroke"></i>
        @else
          <i class="fa-regular fa-star"></i>
        @endif
      @endfor
      <span class="rating-count">({{ $product->reviews_count ?? 0 }})</span>
    </div>
    <h3 class="product-title">{{ $product->name }}</h3>
    <p class="product-subtitle">{{ $product->category }}</p>
    <div class="product-bottom">
      <span class="product-price">Rp {{ number_format($product->final_price, 0, ',', '.') }}</span>
      <a href="{{ route('detail', $product->slug) }}" class="btn-detail">Lihat Detail</a>
    </div>
  </div>
</div>
