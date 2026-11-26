@extends('admin.layouts.app')

@section('title', 'Manajemen Produk')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Text:wght@500;600;700&family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin/product-list.css') }}">
@endpush

@section('content')
<div class="pl-page">

    {{-- Judul halaman + tombol tambah --}}
    <header class="pl-head">
        <div class="pl-head__text">
            <h1 class="pl-title">Manajemen Produk</h1>
            <p class="pl-subtitle">Kelola katalog pakaian, foto, kategori, dan harga produk toko Anda.</p>
        </div>

        <a href="{{ route('admin.products.create') }}" class="pl-btn pl-btn--primary">
            <x-admin.icon name="plus" :size="16" />
            <span>Tambah Produk Baru</span>
        </a>
    </header>

    <section class="pl-card" aria-label="Daftar katalog produk">

        {{-- Pencarian & filter --}}
        <form method="GET" action="{{ route('admin.products.index') }}" class="pl-toolbar" role="search">
            <label class="pl-search">
                <x-admin.icon name="search" :size="20" />
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari nama produk, SKU, atau kategori..."
                    aria-label="Cari nama produk, SKU, atau kategori"
                    autocomplete="off"
                    data-pl-search
                >
            </label>

            <div class="pl-toolbar__filters">
                <select name="category" class="pl-filter" aria-label="Filter berdasarkan kategori" data-autosubmit>
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>

                <select name="status" class="pl-filter" aria-label="Filter berdasarkan status produk" data-autosubmit>
                    <option value="">Status Produk</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>

                <a href="{{ route('admin.products.index') }}" class="pl-reset">
                    <x-admin.icon name="return" :size="18" />
                    <span>Reset Filter</span>
                </a>
            </div>
        </form>

        {{-- Tabel produk --}}
        <div class="pl-table-wrap">
            <table class="pl-table">
                <thead>
                    <tr>
                        <th scope="col">Foto</th>
                        <th scope="col">Nama Produk &amp; SKU</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Harga Jual</th>
                        <th scope="col">Stok</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="pl-table__actions">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($products as $product)
                        @php
                            $isOn  = (bool) $product->active;
                            $state = $product->status_key; // active | off | out
                        @endphp

                        <tr class="{{ $state === 'off' ? 'is-off' : '' }}">
                            {{-- Foto --}}
                            <td>
                                <a href="{{ route('admin.products.show', $product->id) }}" tabindex="-1" aria-hidden="true" class="pl-thumb-link">
                                    <x-admin.product-thumb :color="$product->color" :src="$product->cover_url" :size="44" />
                                </a>
                            </td>

                            {{-- Nama & SKU --}}
                            <td>
                                <div class="pl-name-cell">
                                    <a href="{{ route('admin.products.show', $product->id) }}" class="pl-name">{{ $product->name }}</a>
                                    <span class="pl-sku">SKU: {{ $product->sku }}</span>
                                </div>
                            </td>

                            {{-- Kategori --}}
                            <td><span class="pl-chip">{{ $product->category }}</span></td>

                            {{-- Harga --}}
                            <td><span class="pl-price">Rp {{ number_format($product->price, 0, ',', '.') }}</span></td>

                            {{-- Stok --}}
                            <td>
                                <span class="pl-stock pl-stock--{{ $product->stock_level }}">
                                    <span class="pl-dot" aria-hidden="true"></span>
                                    <span>{{ $product->stock_label }}</span>
                                </span>
                            </td>

                            {{-- Status + saklar aktif/nonaktif --}}
                            <td>
                                <div class="pl-status-cell">
                                    <span class="pl-badge pl-badge--{{ $state }}">
                                        <span class="pl-dot" aria-hidden="true"></span>
                                        <span>{{ $statuses[$state] }}</span>
                                    </span>

                                    <form method="POST" action="{{ route('admin.products.status', $product->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <label class="pl-switch" title="{{ $isOn ? 'Nonaktifkan produk' : 'Aktifkan produk' }}">
                                            <input type="checkbox" data-autosubmit @checked($isOn)>
                                            <span class="pl-switch__track"></span>
                                            <span class="pl-sr">Status aktif {{ $product->name }}</span>
                                        </label>
                                    </form>
                                </div>
                            </td>

                            {{-- Aksi --}}
                            <td class="pl-table__actions">
                                <div class="pl-row-actions">
                                    <a href="{{ route('admin.products.show', $product->id) }}"
                                       class="pl-icon-btn" title="Lihat detail"
                                       aria-label="Lihat detail {{ $product->name }}">
                                        <x-admin.icon name="eye" :size="18" />
                                    </a>

                                    <a href="{{ route('admin.products.edit', $product->id) }}"
                                       class="pl-icon-btn" title="Edit produk"
                                       aria-label="Edit {{ $product->name }}">
                                        <x-admin.icon name="pencil" :size="18" />
                                    </a>

                                    <button type="button"
                                            class="pl-icon-btn pl-icon-btn--danger"
                                            title="Hapus produk"
                                            aria-label="Hapus {{ $product->name }}"
                                            data-modal-open="delete"
                                            data-action="{{ route('admin.products.destroy', $product->id) }}"
                                            data-name="{{ $product->name }}">
                                        <x-admin.icon name="trash" :size="18" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="pl-empty">Tidak ada produk yang cocok</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer: jumlah data + pagination --}}
        <x-admin.pagination :paginator="$products" />
    </section>
</div>

@include('admin.products._delete-confirm')
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/products.js') }}" defer></script>
    <script>
        // Pencarian otomatis saat mengetik (jeda 400 ms), seperti pada desain.
        (() => {
            const input = document.querySelector('[data-pl-search]');
            if (!input) return;
            let timer;
            input.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => input.form.submit(), 400);
            });
            if (input.value) {
                input.focus();
                input.setSelectionRange(input.value.length, input.value.length);
            }
        })();
    </script>
@endpush