<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Keranjang Belanja - UMI STORE</title>
  
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <!-- Hubungkan CSS Utama & CSS Khusus Keranjang -->
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('css/keranjang.css') }}">
</head>
<body>

  <!-- ================= NAVBAR ================= -->
  @include('partials.navbar')

  <!-- ================= KONTEN UTAMA KERANJANG ================= -->
  <main>
    <div class="cart-layout">
      
      <!-- SISI KIRI: DAFTAR PRODUK -->
      <div class="cart-items-section">
        <div class="cart-header-row">
          <h1 class="page-main-title">Keranjang Belanja Saya</h1>
        </div>

        <!-- Bar Pilih Semua -->
<div class="select-all-box">
  <div class="checkbox-wrapper">
    <input type="checkbox" id="selectAll" checked>
    <label for="selectAll">Pilih Semua (<span id="selectAllCount"></span> Item)</label>
  </div>
  <button type="button" class="btn-delete-selected"><i class="fa-regular fa-trash-can"></i> Hapus Terpilih</button>
</div>

        <!-- Daftar item: dirender JS dari data keranjang akun (database) -->
        <div id="cartList"></div>
        <div id="cartEmptyState" style="display:none;text-align:center;padding:64px 20px;color:#64748b">
          <i class="fa-solid fa-bag-shopping" style="font-size:40px;color:#002D72;margin-bottom:14px"></i>
          <h3 style="color:#002D72;margin-bottom:7px">Keranjang masih kosong</h3>
          <p>Tambahkan produk dari katalog untuk mulai berbelanja.</p>
          <a href="{{ route('katalog') }}" style="display:inline-flex;margin-top:18px;padding:11px 18px;border-radius:10px;background:#002D72;color:#fff;text-decoration:none;font-weight:600">Lihat Katalog</a>
        </div>

      </div>

      <!-- SISI KANAN: RINGKASAN PESANAN -->
      <aside>
        <div class="card summary-card">
          <div class="summary-header-row">
            <h2>Ringkasan Pesanan</h2>
            <span class="summary-item-badge">0 Item</span>
          </div>

          <div class="price-row">
            <span>Subtotal Produk</span>
            <span style="font-weight: 600; color: var(--text-main);">Rp 0</span>
          </div>
          <div class="price-row">
            <span>Estimasi Pajak & Biaya <i class="fa-regular fa-circle-question"></i></span>
            <span style="font-weight: 600; color: var(--text-main);">Termasuk</span>
          </div>

          <div class="total-row">
            <div>
              <div class="total-label">TOTAL TAGIHAN</div>
              <div class="total-price">Rp 0</div>
              <div class="total-tax-note">Termasuk semua pajak</div>
            </div>
          </div>

          <!-- Tombol Lanjut ke Pembayaran Memunculkan Pop-up -->
          <button type="button" class="btn-next" id="btnOpenPopup">
            Lanjut ke Pembayaran 
            <svg viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
          </button>

          <div class="security-benefits">
            <div class="benefit-item"><i class="fa-solid fa-shield-halved"></i> 100% Pembayaran Aman & Terenkripsi</div>
            <div class="benefit-item"><i class="fa-solid fa-rotate-left"></i> Jaminan Garansi Retur 7 Hari Bebas Repot</div>
            <div class="benefit-item"><i class="fa-solid fa-truck-fast"></i> Pengiriman Cepat Kurir Terpercaya</div>
          </div>

          <div class="payment-logos-text">
            <span>BCA</span> • <span>Mandiri</span> • <span>QRIS</span> • <span>GoPay / OVO</span>
          </div>
        </div>
      </aside>

    </div>
  </main>


  <!-- ================= MODAL KONFIRMASI HAPUS ================= -->
<div class="modal-overlay" id="deleteConfirmModal">
  <div class="modal-card" style="max-width: 450px; text-align: center;">
    <div style="font-size: 40px; color: var(--accent-red); margin-bottom: 15px;">
      <i class="fa-solid fa-triangle-exclamation"></i>
    </div>
    <h3 class="modal-title" style="font-size: 18px; margin-bottom: 10px;">Hapus Produk dari Keranjang?</h3>
    <p class="modal-opt-desc" style="margin-bottom: 24px;">Produk yang dipilih akan dihapus dari daftar keranjang belanja Anda.</p>
    
    <div class="modal-bottom-actions" style="justify-content: center; gap: 15px;">
      <button type="button" class="modal-btn-back" id="btnCloseDeleteModal" style="border: 1px solid var(--border); padding: 10px 20px; border-radius: 30px;">
        Batal
      </button>
      <button type="button" class="modal-btn-submit" id="btnConfirmDelete" style="background: var(--accent-red);">
        Ya, Hapus
      </button>
    </div>
  </div>
</div>

  <!-- ================= FOOTER ================= -->
  @include('partials.footer')

  <!-- JavaScript Eksternal -->
  <script>
    // Menyediakan route Laravel secara aman ke JS
    window.routeDiantar = "{{ route('diantar') }}";
    window.routePembayaran = "{{ route('diantar') }}";
    window.umiCartConfig = {
      items: @json($items),
      csrf: @json(csrf_token()),
      urls: {
        base: @json(url('/keranjang')),
        selectAll: @json(route('cart.select-all')),
        destroySelected: @json(route('cart.destroy-selected'))
      }
    };
  </script>
  <script src="{{ asset('js/keranjang.js') }}"></script>
</body>
</html>