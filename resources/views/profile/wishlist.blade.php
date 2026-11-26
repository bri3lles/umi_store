@extends('profile.index')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/wishlist.css') }}">
@endpush

@section('profile-content')
<div class="wishlist-page">
    <div class="wishlist-product-grid" id="wishlistGrid">
        @foreach ($wishlist as $product)
        <div class="wishlist-product-card">
            <div class="wishlist-image-container">
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="wishlist-product-image" onerror="this.style.visibility='hidden'">
                <button type="button" class="wishlist-btn active" data-id="{{ $product->slug }}" aria-label="Hapus dari Wishlist"><i class="fa-solid fa-heart"></i></button>
            </div>
            <div class="wishlist-product-info">
                <h3 class="wishlist-product-title">{{ $product->name }}</h3>
                <p class="wishlist-product-subtitle">{{ $product->category }}</p>
                <div class="wishlist-product-bottom">
                    <span class="wishlist-product-price">Rp {{ number_format($product->final_price, 0, ',', '.') }}</span>
                    <a href="{{ route('detail', $product->slug) }}" class="wishlist-detail-btn">Lihat Detail</a>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div id="wishlistEmpty" style="display:{{ $wishlist->isEmpty() ? 'block' : 'none' }};text-align:center;padding:64px 20px;color:#64748b;">
        <i class="fa-regular fa-heart" style="font-size:42px;color:#002D72;margin-bottom:14px;"></i>
        <h3 style="color:#002D72;margin-bottom:7px;">Wishlist masih kosong</h3>
        <p>Tambahkan produk yang kamu suka dari halaman katalog.</p>
        <a href="{{ route('katalog') }}" style="display:inline-flex;margin-top:18px;padding:11px 18px;border-radius:10px;background:#002D72;color:#fff;text-decoration:none;font-weight:600;">Lihat Katalog</a>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/wishlist.js') }}"></script>
@endpush
