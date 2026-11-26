@extends('layouts.app')

@section('title', 'Beranda - UMI STORE')

@section('content')
  <main class="hero-main">
    <div class="container">
      <div class="hero-grid">

        <div class="hero-copy">
          <h1 class="hero-title">Sentuhan Kemewahan untuk Momen Istimewa</h1>

          <p class="hero-desc">
            Paduan sempurna material katun sutra bernafas dan linen alami bermutu tinggi. Dirancang presisi untuk busana wanita dan pria yang mendambakan kenyamanan sejati dan keanggunan modern sepanjang hari.
          </p>

          <div class="hero-buttons">
            <a class="btn-primary" href="#katalog">
              <span>Beli Koleksi Terbaru</span>
              <svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" viewBox="0 0 24 24">
                <line x1="5" x2="19" y1="12" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
              </svg>
            </a>

            <a class="btn-secondary" href="#kategori">
              <span>Lihat Kategori</span>
            </a>
          </div>

          <div class="hero-stats">
            <div>
              <div class="stat-value">15.000+</div>
              <div class="stat-label">Pelanggan Puas</div>
            </div>
            <div>
              <div class="stat-value">100%</div>
              <div class="stat-label">Serat Alami</div>
            </div>
            <div>
              <div class="stat-value">4.9 / 5.0</div>
              <div class="stat-label">Rating Butik</div>
            </div>
          </div>
        </div>

        <!-- Kolom Kanan: Display Banner Gambar -->
        <div class="hero-image-wrapper">
          <img src="{{ asset('images/bghero.jpg') }}" alt="Hero image" class="hero-image">
        </div>

      </div>
    </div>
  </main>

  <!-- Section Kategori Populer -->
<section class="section category-section" id="kategori">
  <div class="container">
    
    <!-- Header & Tombol Navigasi Slider -->
    <div class="category-header-wrapper">
      <div class="section-header">
        <h2 class="section-title">Kategori</h2>
      </div>
    </div>

    <!-- Category Slider -->
    <div class="category-slider" id="categorySlider">

      @foreach ($categories as $category)
      <a href="{{ route('katalog', ['category' => $category]) }}" class="category-card">
        <div class="category-icon-box">
          <img src="{{ asset('images/icon-'.\Illuminate\Support\Str::lower($category).'.png') }}" alt="{{ $category }}" class="category-icon-img">
        </div>
        <p>{{ $category }}</p>
      </a>
      @endforeach

    </div>
  </div>
</section>

  <!-- Koleksi Terbaru Section (dari database) -->
  <section class="section" id="katalog">
    <div class="container">
      <h2 class="section-title">Koleksi Terbaru</h2>

      <div class="product-grid">
        @forelse ($products as $product)
          @include('partials.product-card', ['product' => $product])
        @empty
          <p>Belum ada produk.</p>
        @endforelse
      </div>
    </div>
  </section>

  <!-- CTA Register & Shop Section -->
  <section class="cta-section">
    <div class="container">
      <div class="cta-card">
        
        <!-- Hiasan Lingkaran Latar Belakang (Glow Effects) -->
        <div class="cta-glow glow-1"></div>
        <div class="cta-glow glow-2"></div>

        <div class="cta-content">
          
          {{-- KONDISI 1: JIKA PENGUNJUNG BELUM LOGIN (GUEST) --}}
          @guest
            
            <h2 class="cta-title">Bergabung Sekarang Dan Nikmati Promo Spesial</h2>
            <p class="cta-desc">
              Buat akun UMI STORE kamu sekarang! Dapatkan voucher diskon khusus pembelian pertama, akses promo eksklusif, serta kemudahan melacak pesananmu.
            </p>

            <div class="cta-buttons">
              <a href="{{ url('/register') }}" class="btn-cta-primary">
                <i class="fa-solid fa-user-plus"></i>
                <span>Daftar Akun Sekarang</span>
              </a>

              <a href="#katalog" class="btn-cta-secondary">
                <span>Mulai Belanja</span>
                <i class="fa-solid fa-arrow-right"></i>
              </a>
            </div>

            <div class="cta-features">
              <div class="feature-item">
                <i class="fa-solid fa-check-circle"></i>
                <span>Pendaftaran Gratis</span>
              </div>
              <div class="feature-item">
                <i class="fa-solid fa-tags"></i>
                <span>Voucher Diskon</span>
              </div>
              <div class="feature-item">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Transaksi Aman</span>
              </div>
            </div>
          @endguest

          {{-- KONDISI 2: JIKA PENGUNJUNG SUDAH LOGIN (MEMBER) --}}
          @auth
            
            <h2 class="cta-title">Siap untuk Menambah Koleksi Busana Anda?</h2>
            <p class="cta-desc">
              Selamat datang kembali! Gunakan penawaran spesial member hari ini dan jelajahi koleksi busana terbaru yang siap melengkapi gaya harianmu.
            </p>

            <div class="cta-buttons">
              <a href="#katalog" class="btn-cta-primary">
                <i class="fa-solid fa-bag-shopping"></i>
                <span>Mulai Belanja Sekarang</span>
              </a>

              <a href="{{ url('profile/pesanan') }}" class="btn-cta-secondary">
                <span>Cek Pesanan Saya</span>
                <i class="fa-solid fa-arrow-right"></i>
              </a>
            </div>

            <div class="cta-features">
              <div class="feature-item">
                <i class="fa-solid fa-shield-heart"></i>
                <span>Garansi Kualitas 100%</span>
              </div>
              <div class="feature-item">
                <i class="fa-solid fa-bolt"></i>
                <span>Pengiriman Ekspres</span>
              </div>
              <div class="feature-item">
                <i class="fa-solid fa-headset"></i>
                <span>Dukungan Layanan Member</span>
              </div>
            </div>
          @endauth

        </div>

      </div>
    </div>
  </section>
@endsection