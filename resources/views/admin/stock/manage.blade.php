@extends('admin.layouts.app')

@section('title', 'Manajemen Stok')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Text:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin/stock-page.css') }}">
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js" defer></script>
@endpush

@section('content')
    @php
        $status = (string) request('status');
        $options = ['' => 'Semua (' . $counts['all'] . ')', 'ok' => 'Aman', 'low' => 'Stok Menipis', 'out' => 'Stok Habis'];

        // Nomor halaman ringkas: 1 2 3 4 ... 13
        $current = $items->currentPage();
        $last = $items->lastPage();
        $pages = collect([1, $last, $current - 1, $current, $current + 1])
            ->merge($current <= 3 ? [2, 3, 4] : [])
            ->merge($current >= $last - 2 ? [$last - 3, $last - 2, $last - 1] : [])
            ->filter(fn ($p) => $p >= 1 && $p <= $last)
            ->unique()->sort()->values();
    @endphp

    <div class="sk">
        <header>
            <h1>Manajemen &amp; Pembaruan Stok</h1>
            <p class="sk-muted">Pantau stok persediaan barang dan ubah jumlah stok dengan cepat tanpa ribet.</p>
        </header>

        @if ($errors->any())
            <div class="alert alert--danger" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="sk-card" aria-label="Daftar stok produk dan variasi">
            <form method="GET" action="{{ route('admin.stock.index') }}" class="sk-filter" role="search">
                <label class="sk-search">
                    <iconify-icon icon="material-symbols:search"></iconify-icon>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk atau variasi ukuran (S, M, L, XL)..." aria-label="Cari produk">
                </label>
                <select name="status" class="sk-select" aria-label="Filter status stok" data-autosubmit>
                    @foreach ($options as $key => $label)
                        <option value="{{ $key }}" @selected($status === (string) $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <a href="{{ route('admin.stock.index') }}" class="sk-reset">Reset Filter</a>
            </form>

            <div class="sk-table-wrap">
                <table class="sk-table">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama Produk &amp; Variasi</th>
                            <th>Kategori</th>
                            <th>Stok Saat Ini</th>
                            <th>Status Indikator</th>
                            <th>Update Cepat Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr data-stock-row data-current="{{ $item->stock }}" data-name="{{ $item->name }}" data-variant="{{ $item->variant }}"
                                data-action="{{ route('admin.stock.adjust', $item->id) }}" data-history="{{ json_encode($item->history) }}">
                                <td>
                                    <span class="sk-photo">
                                        @if ($item->photo)
                                            <img src="{{ $item->photo }}" alt="{{ $item->name }}" loading="lazy">
                                        @else
                                            <iconify-icon icon="material-symbols:apparel"></iconify-icon>
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    <strong class="sk-name">{{ $item->name }}</strong>
                                    <span class="sk-muted">{{ $item->variant }}</span>
                                </td>
                                <td><span class="sk-chip">{{ $item->category }}</span></td>
                                <td><strong class="sk-stock">{{ $item->stock }} pcs</strong></td>
                                <td><span class="sk-badge sk-badge--{{ $item->level }}">{{ ['ok' => 'Aman', 'low' => 'Menipis', 'out' => 'Habis'][$item->level] }}</span></td>
                                <td>
                                    <div class="sk-quick">
                                        <div class="sk-stepper">
                                            <button type="button" data-step="-1" aria-label="Kurangi stok"><iconify-icon icon="material-symbols:remove"></iconify-icon></button>
                                            <input type="number" min="0" value="{{ $item->stock }}" data-qty aria-label="Jumlah stok {{ $item->name }}">
                                            <button type="button" data-step="1" aria-label="Tambah stok"><iconify-icon icon="material-symbols:add"></iconify-icon></button>
                                        </div>
                                        <button type="button" class="sk-save" data-save title="Simpan stok">
                                            <span data-ico="save"><iconify-icon icon="material-symbols:check"></iconify-icon></span>
                                            <span data-ico="restock" hidden><iconify-icon icon="material-symbols:add-box-outline"></iconify-icon></span>
                                            <span data-label class="sr-only">Simpan</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="sk-empty">Tidak ada stok yang cocok. Ubah kata kunci atau filter status.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($items->total())
                <footer class="sk-footer">
                    <span class="sk-muted">Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} data</span>
                    @if ($items->hasPages())
                        <nav class="sk-pager" aria-label="Navigasi halaman stok">
                            @if (! $items->onFirstPage())
                                <a href="{{ $items->previousPageUrl() }}" aria-label="Halaman sebelumnya"><iconify-icon icon="material-symbols:chevron-left"></iconify-icon></a>
                            @endif
                            @foreach ($pages as $page)
                                @if (! $loop->first && $page - $pages[$loop->index - 1] > 1)
                                    <span>...</span>
                                @endif
                                <a href="{{ $items->url($page) }}" @class(['is-active' => $page === $current]) @if ($page === $current) aria-current="page" @endif>{{ $page }}</a>
                            @endforeach
                            @if ($items->hasMorePages())
                                <a href="{{ $items->nextPageUrl() }}" aria-label="Halaman berikutnya"><iconify-icon icon="material-symbols:chevron-right"></iconify-icon></a>
                            @endif
                        </nav>
                    @endif
                </footer>
            @endif
        </section>
    </div>

    {{-- Modal ubah stok --}}
    <div class="modal" data-modal="adjust" role="dialog" aria-modal="true" aria-labelledby="adj-title">
        <div class="modal__dialog">
            <h2 class="modal__title" id="adj-title">Ubah Stok</h2>
            <p class="modal__text"><strong data-adj-name></strong><br><span data-adj-variant></span></p>
            <form method="POST" action="#" class="form-fill" data-adj-form>
                @csrf
                <div class="adj-grid">
                    <div class="field">
                        <label class="field__label" for="adj-current">Stok saat ini</label>
                        <input type="text" id="adj-current" class="input" readonly data-adj-current>
                    </div>
                    <div class="field">
                        <label class="field__label" for="adj-qty">Stok baru <i>*</i></label>
                        <input type="number" id="adj-qty" name="quantity" min="0" class="input" required data-adj-qty>
                    </div>
                </div>
                <p class="diff" data-adj-diff></p>
                <div class="field">
                    <label class="field__label" for="adj-reason">Alasan perubahan <i>*</i></label>
                    <select id="adj-reason" name="reason" class="select" required>
                        @foreach ($reasons as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field adj-note">
                    <label class="field__label" for="adj-note">Catatan <small class="text-muted">(opsional)</small></label>
                    <textarea id="adj-note" name="note" rows="2" maxlength="255" class="input textarea" placeholder="Contoh: barang datang dari konveksi Bu Sari"></textarea>
                </div>
                <div class="modal__actions">
                    <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn--primary" data-adj-submit disabled>Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal riwayat stok --}}
    <div class="modal" data-modal="history" role="dialog" aria-modal="true" aria-labelledby="hist-title">
        <div class="modal__dialog modal__dialog--wide">
            <h2 class="modal__title" id="hist-title">Riwayat Stok</h2>
            <p class="modal__text"><strong data-hist-name></strong><br><span data-hist-variant></span></p>
            <div class="table-wrap history-wrap">
                <table class="table history-table">
                    <thead><tr><th>Tanggal</th><th>Perubahan</th><th>Stok Akhir</th><th>Keterangan</th><th>Oleh</th></tr></thead>
                    <tbody data-hist-body></tbody>
                </table>
            </div>
            <div class="modal__actions"><button type="button" class="btn btn--secondary" data-modal-close>Tutup</button></div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/stock.js') }}" defer></script>
@endpush