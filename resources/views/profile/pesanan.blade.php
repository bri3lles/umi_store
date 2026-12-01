@extends('profile.index')

@section('profile-content')

<link rel="stylesheet" href="{{ asset('css/pesanan.css') }}">

<div class="orders-page">

    @if (session('success'))
        <div class="orders-flash orders-flash--ok">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="orders-flash orders-flash--err">{{ session('error') }}</div>
    @endif

    <div class="order-toolbar">



    {{-- FILTER STATUS - TENGAH --}}
    <div class="filter-pills">

        <button type="button" class="filter-pill active" data-filter="all" id="pillAll">
            Semua Status ({{ $cards->count() + $returns->count() }})
        </button>

        <button type="button" class="filter-pill" data-filter="diproses">
            Diproses
        </button>

        <button type="button" class="filter-pill" data-filter="dikirim">
            Dikirim
        </button>

        <button type="button" class="filter-pill" data-filter="selesai">
            Selesai
        </button>

        <button type="button" class="filter-pill" data-filter="pengembalian">
            Pengembalian
        </button>

    </div>


    {{-- SEARCH - PALING KANAN --}}
    <div class="order-search">

        <i class="fa-solid fa-magnifying-glass"></i>

        <input
            type="text"
            id="orderSearch"
            placeholder="Cari nomor pesanan atau nama produk..."
        >

    </div>

</div>

    </div>


    <!-- ==================== PESANAN ==================== -->
    <div class="orders-grid" id="ordersGrid">


        {{-- Pesanan asli dari database (sudah dibayar); status mengikuti papan pesanan admin. --}}
        <div id="orderCards" style="display: contents">
            @foreach ($cards as $c)
                @include('profile._order-card', ['c' => $c])
            @endforeach
        </div>

        {{-- Pengajuan retur / refund asli dari database. --}}
        <div id="returnCards" style="display: contents">
            @foreach ($returns as $r)
                @include('profile._return-card', ['r' => $r])
            @endforeach
        </div>

    </div>


    <!-- EMPTY -->
    <div
        class="empty-state"
        id="emptyOrders"
        style="display:none;background:none;border:0;padding:64px 20px;">


        <h3 style="color:#002D72;margin-bottom:7px;">Pesanan tidak ditemukan</h3>

        <p>Belum ada pesanan yang sesuai dengan pencarian kamu.</p>

        <a href="{{ route('katalog') }}" style="display:inline-flex;margin-top:18px;padding:11px 18px;border-radius:10px;background:#002D72;color:#fff;text-decoration:none;font-weight:600;">Lihat Katalog</a>

    </div>

</div>


<!-- =====================================================
     MODAL : BATALKAN
===================================================== -->

<div class="profile-modal-overlay" id="cancelModal">

    <div class="profile-modal profile-modal-small">

        <div class="profile-modal-header">

            <div class="modal-title-group danger-title">

                <i class="fa-solid fa-triangle-exclamation"></i>

                <h3>Batalkan Pesanan?</h3>

            </div>

            <button
                type="button"
                class="modal-close"
                onclick="closeAllModals()">
                ×
            </button>

        </div>


        <div class="profile-modal-body">

            <p>
                Apakah kamu yakin ingin membatalkan pesanan
                <strong id="cancelOrderTarget">#ORD-98305</strong>?
            </p>

            <div class="modal-notice warning-notice">

                <i class="fa-solid fa-circle-info"></i>

                <span>
                    Dana pesanan akan dikembalikan oleh toko ke rekening
                    yang kamu isi di bawah setelah pesanan dibatalkan.
                </span>

            </div>

            <label class="form-label">
                Alasan Pembatalan
            </label>

            <div class="radio-list">

                <label>
                    <input type="radio" name="cancel_reason" value="alamat" checked>
                    Ingin mengubah alamat pengiriman
                </label>

                <label>
                    <input type="radio" name="cancel_reason" value="varian">
                    Ingin mengubah warna / ukuran
                </label>

                <label>
                    <input type="radio" name="cancel_reason" value="promo">
                    Menemukan promo yang lebih hemat
                </label>

                <label>
                    <input type="radio" name="cancel_reason" value="metode">
                    Ingin mengganti metode pembayaran
                </label>

                <label>
                    <input type="radio" name="cancel_reason" value="lainnya">
                    Lainnya / perubahan rencana
                </label>

            </div>

            <div class="form-group">
                <label class="form-label" for="cancelBankName">Bank / E-wallet Tujuan Refund</label>
                <select id="cancelBankName" class="form-input">
                    @foreach (\App\Models\Order::REFUND_BANKS as $bank)
                        <option>{{ $bank }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="cancelBankAccount">Nomor Rekening / E-wallet</label>
                <input type="text" id="cancelBankAccount" class="form-input" inputmode="numeric" maxlength="20" placeholder="Hanya angka" autocomplete="off">
            </div>

            <div class="form-group">
                <label class="form-label" for="cancelBankHolder">Nama Pemilik Rekening</label>
                <input type="text" id="cancelBankHolder" class="form-input" maxlength="60" value="{{ $user->name }}" autocomplete="off">
            </div>

        </div>


        <div class="profile-modal-footer">

            <button
                type="button"
                class="btn btn-secondary"
                onclick="closeAllModals()">
                Kembali
            </button>

            <button
                type="button"
                class="btn btn-danger"
                onclick="submitCancelModal()">
                Ya, Batalkan
            </button>

        </div>

    </div>

</div>


<!-- =====================================================
     MODAL : DETAIL PESANAN
===================================================== -->

<div class="profile-modal-overlay" id="orderDetailModal">

    <div class="profile-modal profile-modal-large">

        <div class="profile-modal-header">

            <div class="modal-title-group">

                <span class="modal-icon">
                    <i class="fa-solid fa-receipt"></i>
                </span>

                <div>
                    <h3 id="detailModalTitle">
                        Detail Pesanan
                    </h3>

                    <p id="detailModalSubtitle">
                        Informasi pesanan
                    </p>
                </div>

            </div>

            <button
                type="button"
                class="modal-close"
                onclick="closeAllModals()">
                ×
            </button>

        </div>


        <div class="profile-modal-body">
            <div class="modal-info-card">
                <div class="modal-card-heading">
                    <i class="fa-solid fa-location-dot"></i>
                    <h4 id="detailAddressHeading">Alamat Pengiriman</h4>
                </div>
                <strong id="detailReceiver"></strong>
                <p id="detailPhone"></p>
                <p id="detailAddress" style="white-space:pre-line"></p>
            </div>

            <div class="modal-info-card" id="detailShippingCard">
                <div class="modal-card-heading">
                    <i class="fa-solid fa-truck"></i>
                    <h4>Pengiriman</h4>
                </div>
                <div class="return-info-row"><span>Kurir</span><strong id="detailCourier">-</strong></div>
                <div class="return-info-row"><span>Estimasi tiba</span><strong id="detailEtd">-</strong></div>
                <div class="return-info-row" id="detailResiRow"><span>Nomor resi</span><strong id="detailResi">-</strong></div>
            </div>

            <div class="modal-info-card">
                <div class="modal-card-heading">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <h4>Rincian Produk</h4>
                </div>
                <div id="detailItems"></div>
            </div>

            <div class="price-summary">
                <div>
                    <span>Subtotal Produk</span>
                    <strong id="detailSubtotal">Rp 0</strong>
                </div>
                <div>
                    <span>Ongkos Kirim</span>
                    <strong id="detailShipping">Rp 0</strong>
                </div>
                <div>
                    <span>Metode Pembayaran</span>
                    <strong id="detailMethod">-</strong>
                </div>
                <div class="total">
                    <span>Total Pembayaran</span>
                    <strong id="detailTotal">Rp 0</strong>
                </div>
            </div>
        </div>


        <div class="profile-modal-footer">

            <button
                type="button"
                class="btn btn-secondary"
                onclick="closeAllModals()">
                Tutup
            </button>

        </div>

    </div>

</div>


<!-- =====================================================
     MODAL : PEMBAYARAN
===================================================== -->

<div class="profile-modal-overlay" id="paymentModal">

    <div class="profile-modal profile-modal-small">

        <div class="profile-modal-header">

            <div class="modal-title-group">

                <span class="modal-icon">
                    <i class="fa-solid fa-money-bill-wave"></i>
                </span>

                <h3>Konfirmasi Pembayaran</h3>

            </div>

            <button
                type="button"
                class="modal-close"
                onclick="closeAllModals()">
                ×
            </button>

        </div>


        <div class="profile-modal-body">

            <div class="payment-order">

                <span>Nomor Pesanan</span>
                <strong id="paymentOrderTarget">
                    #ORD-98305
                </strong>

            </div>

            <div class="payment-total">

                <span>Total yang harus dibayar</span>

                <strong id="paymentTotal">
                    Rp 389.000
                </strong>

            </div>


            <label class="form-label">
                Metode Pembayaran
            </label>

            <select class="form-input">
                <option>Transfer Virtual Account BCA</option>
                <option>Transfer Virtual Account BNI</option>
                <option>Transfer Virtual Account BRI</option>
                <option>QRIS</option>
            </select>

        </div>


        <div class="profile-modal-footer">

            <button
                type="button"
                class="btn btn-secondary"
                onclick="closeAllModals()">
                Batal
            </button>

            <button
                type="button"
                class="btn btn-primary"
                onclick="submitPaymentModal()">
                Lanjut Pembayaran
            </button>

        </div>

    </div>

</div>


<!-- =====================================================
     MODAL : BERI PENILAIAN
===================================================== -->

<div class="profile-modal-overlay" id="reviewModal">

    <div class="profile-modal profile-modal-review">

        <div class="profile-modal-header">

            <div class="modal-title-group">

                <i class="fa-solid fa-star"></i>

                <h3>Beri Penilaian Produk</h3>

            </div>

            <button
                type="button"
                class="modal-close"
                onclick="closeAllModals()">
                ×
            </button>

        </div>


        <div class="profile-modal-body">

            <div class="review-product">
                <img id="reviewProductImg" src="" alt="Produk">
                <div>
                    <strong id="reviewProductName">Produk</strong>
                    <p id="reviewProductMeta"></p>
                </div>
            </div>


            <div class="rating-box">

                <p>
                    Bagaimana kualitas produk ini?
                </p>

                <div
                    class="rating-stars"
                    id="ratingStarContainer">

                    @for ($i = 1; $i <= 5; $i++)
                        <button
                            type="button"
                            onclick="setStarRating({{ $i }})"
                            data-rating="{{ $i }}">
                            ★
                        </button>
                    @endfor

                </div>

                <strong id="starRatingText">
                    5 Bintang · Sangat Memuaskan
                </strong>

            </div>


            <div class="form-group">

                <label class="form-label">
                    Tulis Ulasan
                </label>

                <textarea
                    id="reviewText"
                    class="form-textarea"
                    rows="4"
                    placeholder="Ceritakan kualitas bahan, kerapian jahitan, dan kenyamanan saat dipakai..."></textarea>

            </div>


            <!-- UPLOAD FOTO / VIDEO -->
            <div class="form-group">

                <label class="form-label">
                    Foto Produk
                    <span class="optional-label">
                        Opsional
                    </span>
                </label>

                <input
                    type="file"
                    id="reviewMedia"
                    accept="image/*"
                    multiple
                    hidden>

                <button
                    type="button"
                    class="upload-media-button"
                    onclick="document.getElementById('reviewMedia').click()">

                    <i class="fa-solid fa-camera"></i>

                    <span>
                        Tambah Foto
                    </span>

                    <small>
                        Maksimal 5 foto (maks. 4 MB per foto)
                    </small>

                </button>


                <div
                    class="media-preview"
                    id="reviewMediaPreview">
                </div>

            </div>

        </div>


        <div class="profile-modal-footer">

            <button
                type="button"
                class="btn btn-secondary"
                onclick="closeAllModals()">
                Batal
            </button>

            <button
                type="button"
                class="btn btn-primary"
                onclick="submitReviewModal()">
                Kirim Ulasan
            </button>

        </div>

    </div>

</div>


<!-- =====================================================
     MODAL : LIHAT ULASAN
===================================================== -->

<div class="profile-modal-overlay" id="viewReviewModal">

    <div class="profile-modal profile-modal-review">

        <div class="profile-modal-header">

            <div class="modal-title-group">

                <span class="modal-icon star-icon">
                    <i class="fa-solid fa-comment-dots"></i>
                </span>

                <h3>Rincian Ulasan</h3>

            </div>

            <button
                type="button"
                class="modal-close"
                onclick="closeAllModals()">
                ×
            </button>

        </div>


        <div class="profile-modal-body">
            <div id="viewReviewBody"></div>
        </div>


        <div class="profile-modal-footer">

            <button
                type="button"
                class="btn btn-secondary"
                onclick="closeAllModals()">
                Tutup
            </button>

        </div>

    </div>

</div>

<script>
    window.umiOrders = @json($cards->keyBy('number'));
    window.umiReturns = @json($returns->keyBy('id'));
    window.umiOrderConfig = {
        csrfToken: @json(csrf_token()),
        syncUrl: @json(route('profile.pesanan.sync')),
        syncVersion: @json($syncVersion),
    };
</script>
<script src="{{ asset('js/pesanan.js') }}"></script>

@endsection