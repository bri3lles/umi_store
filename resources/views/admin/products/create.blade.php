@extends('admin.layouts.app')

@section('title', 'Tambah Produk Baru — Umi Store Admin')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Text:wght@500;600;700&family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
@endpush

@section('content')
    <div class="studio-page">
        <header class="studio-page__head">
            <div>
                <h1 class="studio-page__title">Tambah Produk Baru</h1>
                <p class="studio-page__subtitle">Atur detail busana per langkah sambil memantau pratinjau kartu katalog pelanggan.</p>
            </div>
            <a href="{{ route('admin.products.index') }}" class="studio-btn-back">
                <span>Kembali</span>
            </a>
        </header>

        @include('admin.products._form')
    </div>
@endsection

@push('scripts')
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js" defer></script>
    <script src="{{ asset('js/admin/products.js') }}" defer></script>
@endpush