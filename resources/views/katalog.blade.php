@extends('layouts.app')

@section('title', 'Katalog Produk - UMI STORE')

{{-- Memanggil CSS Khusus Halaman Katalog --}}
@push('styles')
  <link rel="stylesheet" href="{{ asset('css/katalog.css') }}">
@endpush

@section('content')
  <!-- Hero Section Katalog -->
  <section class="katalog-hero">
    <div class="container">
      <div class="katalog-hero-content">
        <span class="hero-badge">KOLEKSI EKSKLUSIF</span>
        <h1 class="katalog-hero-title">Temukan Koleksi <span>Terbaik Anda</span></h1>
        <p class="katalog-hero-desc">
          Jelajahi pilihan busana berkualitas tinggi mulai dari atasan, bawahan, hingga setelan elegan untuk menyempurnakan gaya harianmu.
        </p>

        <!-- Form Pencarian -->
        <form action="{{ route('katalog') }}" method="GET" class="search-box-wrapper">
          <div class="search-input-group">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            @if (request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
            @if (request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
            <input type="text" id="searchInput" name="q" value="{{ request('q') }}" placeholder="Cari kaos, kemeja, celana, dress..." autocomplete="off">
            <button type="submit" class="btn-search">Cari</button>
          </div>
        </form>
      </div>
    </div>
  </section>

  <!-- Section Main Katalog -->
  <section class="section katalog-main-section">
    <div class="container">

      <!-- Filter Bar -->
      @php
        $activeCategory = request('category', 'all');
        $activeSort = request('sort', 'featured');
        $pillUrl = fn ($category) => route('katalog', array_filter(['q' => request('q'), 'sort' => request('sort'), 'category' => $category === 'all' ? null : $category]));
      @endphp
      <div class="katalog-filter-bar">
        <div class="category-pills" id="categoryPills">
            <a href="{{ $pillUrl('all') }}" class="pill-btn {{ $activeCategory === 'all' ? 'active' : '' }}">Semua Produk</a>
            @foreach ($categories as $category)
              <a href="{{ $pillUrl($category) }}" class="pill-btn {{ $activeCategory === $category ? 'active' : '' }}">{{ $category }}</a>
            @endforeach
        </div>

        <div class="katalog-sort">
          <select class="sort-select" id="sortSelect">
            <option value="featured" @selected($activeSort === 'featured')>Urutkan: Unggulan</option>
            <option value="lowest" @selected($activeSort === 'lowest')>Harga: Terendah</option>
            <option value="highest" @selected($activeSort === 'highest')>Harga: Tertinggi</option>
            <option value="newest" @selected($activeSort === 'newest')>Terbaru</option>
          </select>
        </div>
      </div>

      <!-- Grid Produk (dari database) -->
      <div class="product-grid" id="katalogGrid">
        @forelse ($products as $product)
          @include('partials.product-card', ['product' => $product])
        @empty
          <div class="katalog-empty">
            <i class="fa-solid fa-box-open"></i>
            <h3>Produk tidak ditemukan</h3>
            <p>Coba ubah kata kunci atau kategori pencarian.</p>
          </div>
        @endforelse
      </div>

      @if ($products->hasPages())
      <div class="pagination-wrapper">
        @if ($products->onFirstPage())
          <span class="page-btn page-arrow disabled">&lsaquo;</span>
        @else
          <a class="page-btn page-arrow" href="{{ $products->previousPageUrl() }}">&lsaquo;</a>
        @endif

        @foreach ($products->getUrlRange(1, $products->lastPage()) as $page => $url)
          <a class="page-btn {{ $page === $products->currentPage() ? 'active' : '' }}" href="{{ $url }}">{{ $page }}</a>
        @endforeach

        @if ($products->hasMorePages())
          <a class="page-btn page-arrow" href="{{ $products->nextPageUrl() }}">&rsaquo;</a>
        @else
          <span class="page-btn page-arrow disabled">&rsaquo;</span>
        @endif
      </div>
      @endif

    </div>
  </section>
@endsection

{{-- Memanggil JS Khusus Halaman Katalog --}}
@push('scripts')
  <script src="{{ asset('js/katalog.js') }}"></script>
@endpush