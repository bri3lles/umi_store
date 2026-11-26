@extends('layouts.app')

@section('title', 'Ajukan Retur - Umi Store')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/retur.css') }}">
@endpush

@section('content')

<main class="return-page">
    <div class="return-container">

        <div class="return-header">
            <div class="return-title">
                <a href="{{ route('profile.pesanan') }}" class="return-back" aria-label="Kembali ke pesanan">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>

                <div>
                    <h1>Ajukan Retur</h1>
                    <p>Lengkapi formulir di bawah ini untuk mengajukan pengembalian produk atau dana.</p>
                </div>
            </div>

            <div class="return-order-info">
                <div>
                    <span>Nomor Pesanan</span>
                    <strong>#{{ $order->order_number }}</strong>
                </div>

                <div class="return-info-divider"></div>

                <div>
                    <span>Waktu Diterima</span>
                    <strong>{{ \App\Support\OrderView::tgl($receivedAt) }}</strong>
                </div>

                <div class="return-info-divider"></div>

                <div class="return-deadline">
                    <i class="fa-regular fa-clock"></i>
                    Batas pengajuan sampai {{ \App\Support\OrderView::tgl($deadline) }}
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="return-alert" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div>
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('retur.store') }}" enctype="multipart/form-data" id="return-form" novalidate>
        @csrf
        <input type="hidden" name="order" value="{{ $order->order_number }}">

        <div class="return-layout">

            <div class="return-main">

                <section class="return-card">
                    <div class="return-card-title">
                        <div class="step-number">1</div>
                        <div>
                            <h2>Produk yang Akan Diretur</h2>
                            <p>Produk berikut akan diproses dalam pengajuan retur ini</p>
                        </div>
                    </div>

                    <div class="return-products">
                        @foreach ($items as $item)
                            <label class="return-product return-product--pick" data-price="{{ $item->price }}" data-name="{{ $item->product_name }}" data-max="{{ $remaining[$item->id] }}">
                                <input type="radio" name="order_item_id" value="{{ $item->id }}" @checked((int) old('order_item_id', $items->first()->id) === $item->id) data-product="{{ $item->product_id }}">
                                <img src="{{ $item->product?->image_url ?? asset('polo.jpg') }}" alt="{{ $item->product_name }}">
                                <div class="return-product-info">
                                    @if ($item->product?->category)
                                        <span class="product-label">{{ $item->product->category }}</span>
                                    @endif
                                    <h3>{{ $item->product_name }}</h3>
                                    <p>{{ collect([$item->size ? 'Ukuran: ' . $item->size : null, $item->color ? 'Warna: ' . $item->color : null])->filter()->implode(' · ') ?: 'Tanpa varian' }}</p>
                                    <div class="return-product-bottom">
                                        <span>Dibeli: {{ $item->quantity }}x · bisa diretur: {{ $remaining[$item->id] }}x</span>
                                        <strong>Rp {{ number_format($item->price, 0, ',', '.') }}</strong>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <div class="form-group" style="margin-top:16px">
                        <label for="return-qty">Jumlah yang diretur <span>*</span></label>
                        <select id="return-qty" name="quantity"></select>
                    </div>
                </section>

                <section class="return-card">
                    <div class="return-card-title">
                        <div class="step-number">2</div>
                        <div>
                            <h2>Alasan Pengembalian Barang</h2>
                            <p>Pilih alasan utama pengembalian.</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="return-reason">Kategori Alasan Retur <span>*</span></label>
                        <select id="return-reason" name="reason" required>
                            <option value="">Pilih alasan pengembalian</option>
                            @foreach ($reasons as $key => $label)
                                <option value="{{ $key }}" @selected(old('reason') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <div class="label-row">
                            <label for="return-description">Penjelasan Tambahan <span>*</span></label>
                            <small>Minimal 15 karakter</small>
                        </div>

                        <textarea
                            id="return-description"
                            name="description"
                            rows="5"
                            maxlength="500"
                            placeholder="Jelaskan kendala produk...">{{ old('description') }}</textarea>

                        <div class="textarea-counter">
                            <span>Jelaskan secara detail agar proses verifikasi lebih cepat.</span>
                            <span id="description-count">0 / 500</span>
                        </div>
                    </div>
                </section>

                <section class="return-card">
                    <div class="return-card-title">
                        <div class="step-number">3</div>
                        <div>
                            <h2>Upload Bukti Foto Produk</h2>
                            <p>Upload foto barang yang bermasalah.</p>
                        </div>
                    </div>

                    <div class="upload-grid" id="upload-preview">
                        <label class="upload-box">
                            <input
                                type="file"
                                id="return-images"
                                name="photos[]"
                                accept="image/jpeg,image/png"
                                multiple
                                hidden>

                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <strong>Tambah Foto</strong>
                            <span>JPG, PNG · Maks. 5MB · Maks. 5 foto</span>
                        </label>
                    </div>

                    <div class="return-tip">
                        <i class="fa-solid fa-lightbulb"></i>
                        <p>
                            <strong>Tips Bukti Valid:</strong>
                            Ambil foto dengan pencahayaan terang dan tunjukkan bagian produk yang bermasalah.
                        </p>
                    </div>
                </section>

                <section class="return-card">
                    <div class="return-card-title">
                        <div class="step-number">4</div>
                        <div>
                            <h2>Pengembalian Dana (Refund)</h2>
                            <p>Barang dikembalikan ke toko, lalu dana dikembalikan ke rekening kamu setelah barang dicek.</p>
                        </div>
                    </div>

                    <input type="hidden" name="resolution" value="refund">

                    <div id="refund-fields" class="form-grid" style="margin-top:16px">
                        <div class="form-group">
                            <label for="bank-name">Nama Bank <span>*</span></label>
                            <select id="bank-name" name="bank_name">
                                @foreach (['BCA', 'Bank Mandiri', 'BNI', 'BRI', 'BSI', 'CIMB Niaga', 'GoPay', 'ShopeePay', 'DANA', 'OVO'] as $bank)
                                    <option @selected(old('bank_name') === $bank)>{{ $bank }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="account-number">Nomor Rekening / E-wallet <span>*</span></label>
                            <input type="text" id="account-number" name="bank_account" inputmode="numeric" value="{{ old('bank_account') }}" placeholder="Hanya angka">
                        </div>

                        <div class="form-group full">
                            <label for="account-holder">Nama Pemilik Rekening</label>
                            <input type="text" id="account-holder" value="{{ auth()->user()?->name }}" readonly>
                        </div>
                    </div>

                    <div class="shipping-method">
                        <label>Metode Pengiriman Barang Retur</label>

                        <div class="shipping-options">
                            <label class="shipping-option">
                                <input type="radio" name="return_method" value="pickup" @checked(old('return_method', 'pickup') === 'pickup')>
                                <div>
                                    <strong>Penjemputan Kurir</strong>
                                    <p>Kamu isi nomor resi setelah retur disetujui.</p>
                                </div>
                            </label>

                            <label class="shipping-option">
                                <input type="radio" name="return_method" value="dropoff" @checked(old('return_method') === 'dropoff')>
                                <div>
                                    <strong>Drop-Off</strong>
                                    <p>Antar paket ke gerai ekspedisi.</p>
                                </div>
                            </label>
                        </div>
                    </div>
                </section>

            </div>

            <aside class="return-sidebar">

                <section class="summary-card">
                    <div class="summary-header">
                        <h3>Ringkasan Pengajuan</h3>
                        <span></span>
                    </div>

                    <div id="selected-items-mini" class="selected-items">
                        <p class="empty-summary">Belum ada produk.</p>
                    </div>

                    <div class="summary-detail">
                        <div>
                            <span>Subtotal Produk</span>
                            <strong id="summary-subtotal">Rp 0</strong>
                        </div>

                        <div>
                            <span>Biaya Retur</span>
                            <strong class="free-text">GRATIS</strong>
                        </div>

                        <div>
                            <span>Metode Refund</span>
                            <strong>Diproses setelah verifikasi</strong>
                        </div>
                    </div>

                    <div class="refund-total">
                        <span>Estimasi Nilai Refund</span>
                        <strong id="summary-total-refund">Rp 0</strong>
                    </div>

                    <label class="agreement">
                        <input type="checkbox" id="agreement" name="agreement" value="1">
                        <span>
                            Saya menyatakan bahwa data yang saya masukkan benar dan produk masih memenuhi ketentuan retur.
                        </span>
                    </label>

                    <button type="submit" id="btn-submit-return" class="btn-submit-return" disabled>
                        <i class="fa-solid fa-paper-plane"></i>
                        Submit Pengajuan Retur
                    </button>

                    <a href="{{ route('profile.pesanan') }}" class="btn-cancel">Batal & Kembali</a>
                </section>

                <section class="process-card">
                    <h3>
                        <i class="fa-solid fa-diagram-project"></i>
                        Tahapan Setelah Mengajukan
                    </h3>

                    <div class="process-step">
                        <span>1</span>
                        <div>
                            <strong>Peninjauan Toko</strong>
                            <p>Admin memverifikasi pengajuan retur.</p>
                        </div>
                    </div>

                    <div class="process-step">
                        <span>2</span>
                        <div>
                            <strong>Kirim Barang</strong>
                            <p>Setelah disetujui, kirim barang &amp; isi nomor resi.</p>
                        </div>
                    </div>

                    <div class="process-step">
                        <span>3</span>
                        <div>
                            <strong>Refund / Barang Pengganti</strong>
                            <p>Diproses setelah barang dicek di toko.</p>
                        </div>
                    </div>
                </section>

            </aside>
        </div>
        </form>
    </div>
</main>

@endsection

@php
    $returnConfig = ['oldQty' => (int) old('quantity', 1)];
@endphp

@push('scripts')
<script>
    window.umiReturn = @json($returnConfig);
</script>
<script src="{{ asset('js/retur.js') }}"></script>
@endpush
