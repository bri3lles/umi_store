<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami - Umi Store</title>
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- CSS Utama & CSS Khusus About -->
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/about.css') }}">
</head>
<body>

    <!-- ================= NAVBAR ================= -->
    @include('partials.navbar')

    <!-- ================= HERO SECTION FULL WIDTH ================= -->
    <section class="about-hero-full">
        <div class="about-hero-inner">
            <span class="hero-badge-pill">Umi Store Official</span>
            <h1>Pusat Busana Berkualitas di Bululawang</h1>
            <p>
                Pusat perbelanjaan pakaian pria dan wanita terlengkap di Bululawang, Malang. Kami hadir untuk memenuhi kebutuhan busana harian keluarga Anda dengan produk berkualitas tinggi, nyaman, dan harga yang bersahabat.
            </p>
            <div class="hero-cta-group">
                <a href="#lokasi-toko" class="btn-hero-primary"><i class="fa-solid fa-location-dot"></i> Kunjungi Toko Kami</a>
                <a href="/katalog" class="btn-hero-secondary"><i class="fa-solid fa-shirt"></i> Lihat Katalog</a>
            </div>
        </div>
    </section>

    <!-- ================= KONTEN TANPA CARD (FLAT STYLE) ================= -->
    <main class="about-main-content" id="lokasi-toko">
        <div class="about-container">
            
            <!-- Grid Utama: Info Toko & Google Maps (Tanpa Pembungkus Card) -->
            <div class="flat-content-grid">
                
                <!-- Kolom Kiri: Informasi Toko -->
                <div class="flat-info-side">
                    
                    <h2 class="section-heading">Toko Pakaian Pria & Wanita Bu Umi</h2>
                    <p class="section-desc">
                        Datang dan temukan berbagai koleksi fashion harian terbaik langsung di toko offline kami. Dilayani oleh staf yang ramah dengan suasana toko yang nyaman.
                    </p>

                    <div class="flat-info-list">
                        <div class="flat-info-item">
                            <div class="icon-box"><i class="fa-solid fa-map-location-dot"></i></div>
                            <div>
                                <strong>Alamat Lengkap:</strong>
                                <p>{{ $storeAddress }}</p>
                            </div>
                        </div>

                        <div class="flat-info-item">
                            <div class="icon-box"><i class="fa-solid fa-clock"></i></div>
                            <div>
                                <strong>Jam Layanan:</strong>
                                <p>Senin – Minggu: <strong>{{ $openTime }} - {{ $closeTime }} WIB</strong></p>
                            </div>
                        </div>

                        <div class="flat-info-item">
                            <div class="icon-box" style="background: #fef3c7; color: #d97706;"><i class="fa-solid fa-star"></i></div>
                            <div>
                                <strong>Reputasi & Ulasan:</strong>
                                <p>Rating 4.0 / 5.0 dari ratusan pelanggan di Google Maps</p>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Navigasi / Chat -->
                    <div class="flat-action-buttons">
                        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($storeAddress) }}" target="_blank" rel="noopener" class="btn-flat-route">
                            <i class="fa-solid fa-diamond-turn-right"></i> Buka Rute Google Maps
                        </a>
                    </div>
                </div>

                <!-- Kolom Kanan: Peta Google Maps (Clean tanpa card putih) -->
                <div class="flat-map-side">
                    <div class="map-wrapper-clean">
                        <iframe 
                            src="https://maps.google.com/maps?q={{ urlencode($storeAddress) }}&output=embed" 
                            allowfullscreen="" 
                            loading="lazy" 
                            referrerpolicy="no-referrer-when-downgrade"
                            title="Lokasi {{ $storeName }}">
                        </iframe>
                    </div>
                </div>

            </div>

            <!-- Tambahan Section: Keunggulan Toko (Biar tidak sepi) -->
            <div class="store-features-section">
                <div class="feature-box">
                    <i class="fa-solid fa-tags"></i>
                    <div>
                        <h4>Harga Terjangkau</h4>
                        <p>Kualitas pakaian premium dengan harga grosir yang ramah di kantong.</p>
                    </div>
                </div>
                <div class="feature-box">
                    <i class="fa-solid fa-shirt"></i>
                    <div>
                        <h4>Bahan Nyaman</h4>
                        <p>Dipilih dari material katun dan linen pilihan yang adem dipakai harian.</p>
                    </div>
                </div>
                <div class="feature-box">
                    <i class="fa-solid fa-handshake-simple"></i>
                    <div>
                        <h4>Pelayanan Ramah</h4>
                        <p>Siap membantu Anda memilih ukuran dan model pakaian terbaik.</p>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- ================= FOOTER ================= -->
    @include('partials.footer')

    <script src="{{ asset('js/about.js') }}"></script>
</body>
</html>