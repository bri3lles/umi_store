@extends('admin.layouts.app')

@section('title', 'Manajemen Retur')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Text:wght@500;600;700&family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin/returns-page.css') }}">
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js" defer></script>
@endpush

@section('content')
    @php
        $summary = [
            ['review', 'Menunggu Review', 'material-symbols:rate-review-outline', 'red'],
            ['awaiting', 'Menunggu Barang', 'material-symbols:local-shipping-outline', 'amber'],
            ['ready', 'Siap Refund / Ganti', 'material-symbols:fact-check-outline', 'blue'],
            ['done', 'Selesai', 'material-symbols:task-alt', 'green'],
        ];
        $short = ['review' => 'Review', 'awaiting' => 'Menunggu Barang', 'ready' => 'Siap Refund', 'done' => 'Selesai', 'rejected' => 'Ditolak'];
    @endphp

    <div class="rt" data-returns-config="{{ json_encode($config) }}">
        <header>
            <h1>Manajemen Retur &amp; Komplain</h1>
            <p class="rt-muted">Tinjau pengajuan pengembalian barang, bukti unboxing, verifikasi QC, hingga proses refund atau ganti barang.</p>
        </header>

        @if ($errors->any())
            <div class="alert alert--danger" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="rt-summary" aria-label="Ringkasan pengajuan retur">
            @foreach ($summary as [$key, $label, $icon, $tone])
                <div class="rt-stat">
                    <span class="rt-stat__icon rt-tone--{{ $tone }}"><iconify-icon icon="{{ $icon }}"></iconify-icon></span>
                    <div>
                        <span class="rt-label">{{ $label }}</span>
                        <strong class="rt-stat__num">{{ $counts[$key] }}</strong>
                    </div>
                </div>
            @endforeach
        </section>

        <div class="rt-layout">
            {{-- Daftar pengajuan --}}
            <section class="rt-card" aria-label="Daftar pengajuan retur">
                <div class="rt-filter" role="search">
                    <label class="rt-search">
                        <iconify-icon icon="material-symbols:search"></iconify-icon>
                        <input type="search" data-rt-search value="{{ request('q') }}" placeholder="Cari No. retur, order, atau pembeli..." aria-label="Cari retur">
                    </label>
                    <div class="rt-selects">
                        <select data-rt-status aria-label="Filter status retur">
                            <option value="all">Semua Status ({{ count($cases) }})</option>
                            @foreach ($tabs as $key => $label)
                                <option value="{{ $key }}" @selected($tab === $key)>{{ $label }} ({{ $counts[$key] }})</option>
                            @endforeach
                        </select>
                        <select data-rt-reason aria-label="Filter alasan retur">
                            <option value="all">Semua Alasan</option>
                            @foreach ($reasons as $key => $label)
                                <option value="{{ $key }}" @selected(request('reason') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="rt-queue">
                    @foreach ($cases as $r)
                        <button type="button" class="rt-item" data-rt-item="{{ $r['id'] }}" data-status="{{ $r['status'] }}" data-reason="{{ $r['reason_key'] }}"
                                data-search="{{ strtolower($r['no'] . ' ' . $r['order'] . ' ' . $r['customer'] . ' ' . $r['product']) }}">
                            <span class="rt-thumb">
                                @if ($r['image'])<img src="{{ $r['image'] }}" alt="">@else<iconify-icon icon="material-symbols:apparel"></iconify-icon>@endif
                            </span>
                            <span class="rt-item__body">
                                <span class="rt-row">
                                    <span class="rt-mono">{{ $r['no'] }}</span>
                                    <span class="rt-badge rt-tone--{{ $r['tone'] }}">{{ $short[$r['status']] }}</span>
                                </span>
                                <strong class="rt-item__title">{{ $r['product'] }}</strong>
                                <span class="rt-row rt-muted">
                                    <span class="rt-cut">{{ $r['customer'] }} • {{ $r['price_label'] }}</span>
                                    <span class="rt-nowrap">{{ $r['ago'] }}</span>
                                </span>
                            </span>
                        </button>
                    @endforeach
                </div>

                <footer class="rt-queue__foot">
                    <span class="rt-muted" data-rt-count></span>
                    <button type="button" class="rt-link" data-rt-reset>Reset Filter</button>
                </footer>
            </section>

            {{-- Detail pengajuan --}}
            <div class="rt-detail-col">
                <div class="rt-card rt-empty" data-rt-empty hidden>Tidak ada pengajuan yang cocok.</div>

                @foreach ($cases as $r)
                    <article class="rt-card rt-detail" data-rt-detail="{{ $r['id'] }}" data-return="{{ json_encode($r) }}" hidden>
                        <header class="rt-detail__head">
                            <div>
                                <div class="rt-chips">
                                    <h2 class="rt-detail__no">{{ $r['no'] }}</h2>
                                    <span class="rt-badge rt-tone--{{ $r['tone'] }}">{{ $r['status_label'] }}</span>
                                </div>
                                <div class="rt-chips rt-muted">
                                    <span class="rt-mono">Order: {{ $r['order'] }}</span>
                                    <span aria-hidden="true">•</span>
                                    <span>{{ $r['arrived'] && $r['status'] === 'ready' ? $r['arrived'] : $r['submitted'] }}</span>
                                </div>
                            </div>
                            <div class="rt-chips">
                                <button type="button" class="rt-btn rt-btn--outline" data-return-action="detail">
                                    <iconify-icon icon="material-symbols:history"></iconify-icon> Riwayat
                                </button>
                                @if (Route::has('admin.orders.index'))
                                    <a class="rt-btn rt-btn--outline" href="{{ route('admin.orders.index', ['q' => $r['order']]) }}">
                                        <iconify-icon icon="material-symbols:receipt-long-outline"></iconify-icon> Lihat Order
                                    </a>
                                @endif
                            </div>
                        </header>

                        <div class="rt-info">
                            <div class="rt-box">
                                <span class="rt-avatar">{{ collect(explode(' ', $r['customer']))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
                                <div>
                                    <span class="rt-label">Pembeli</span>
                                    <strong class="rt-strong">{{ $r['customer'] }}</strong>
                                    <span class="rt-mono rt-muted">{{ $r['phone'] }}</span>
                                    <span class="rt-muted">{{ $r['area'] }}</span>
                                </div>
                            </div>
                            <div class="rt-box">
                                <span class="rt-thumb">
                                    @if ($r['image'])<img src="{{ $r['image'] }}" alt="{{ $r['product'] }}">@else<iconify-icon icon="material-symbols:apparel"></iconify-icon>@endif
                                </span>
                                <div>
                                    <span class="rt-label">Produk &amp; Alasan</span>
                                    <strong class="rt-strong">{{ $r['product'] }}</strong>
                                    <span class="rt-muted">{{ $r['variant_line'] }}</span>
                                    <span class="rt-reason">Alasan: {{ $r['reason'] }}</span>
                                </div>
                            </div>
                        </div>

                        @if ($r['status'] === 'review')
                            <div>
                                <h3 class="rt-section">Bukti Media Unboxing &amp; Catatan Pembeli</h3>
                                <div class="rt-evidence">
                                    <div class="rt-medias">
                                        @forelse ($r['media'] as $i => $m)
                                            <button type="button" class="rt-media" data-media="{{ $i }}" aria-label="Lihat {{ $m['label'] }}">
                                                <img src="{{ $m['url'] }}" alt="{{ $m['label'] }}">
                                                <span>{{ $m['label'] }}</span>
                                            </button>
                                        @empty
                                            <span class="rt-muted">Tidak ada bukti foto.</span>
                                        @endforelse
                                    </div>
                                    <div class="rt-note">
                                        <span class="rt-section">Catatan Pembeli</span>
                                        <p>{{ $r['note'] ? '"' . $r['note'] . '"' : 'Pembeli tidak menulis catatan.' }}</p>
                                    </div>
                                </div>
                            </div>
                        @elseif ($r['status'] === 'awaiting')
                            <div>
                                <h3 class="rt-section">Logistik Pengembalian</h3>
                                <dl class="rt-logistic">
                                    <div><dt>Ekspedisi</dt><dd>{{ $r['courier'] ?: 'Belum diisi pembeli' }}</dd></div>
                                    <div><dt>No. Resi Balik</dt><dd class="rt-mono">{{ $r['resi_back'] ?: '-' }}</dd></div>
                                    <div><dt>Ongkir Balik</dt><dd><span class="rt-badge rt-tone--amber">{{ $r['cost_label'] ?: '-' }}</span></dd></div>
                                </dl>
                            </div>
                            <div class="rt-callout rt-tone--blue">
                                <iconify-icon icon="material-symbols:inventory-2-outline"></iconify-icon>
                                <span>Menunggu paket tiba di toko. Setelah tiba, cek kondisi fisik barang (QC) lalu tandai barang sudah diterima.</span>
                            </div>
                        @elseif ($r['status'] === 'ready')
                            <div>
                                <h3 class="rt-section">Hasil Pemeriksaan Fisik (QC)</h3>
                                <div class="rt-callout rt-tone--blue">
                                    <iconify-icon icon="material-symbols:verified-outline"></iconify-icon>
                                    <span>{{ $r['qc'] ?: 'Barang sudah diterima di toko.' }}</span>
                                </div>
                            </div>
                        @else
                            <div>
                                <h3 class="rt-section">{{ $r['status'] === 'done' ? 'Hasil Penyelesaian' : 'Alasan Penolakan' }}</h3>
                                <div class="rt-callout rt-tone--{{ $r['status'] === 'done' ? 'green' : 'gray' }}">
                                    <iconify-icon icon="material-symbols:{{ $r['status'] === 'done' ? 'check-circle-outline' : 'cancel-outline' }}"></iconify-icon>
                                    <span>{{ $r['decision'] }}</span>
                                </div>
                            </div>
                        @endif

                        @if (in_array($r['status'], ['review', 'awaiting', 'ready'], true))
                            <footer class="rt-actions">
                                @if ($r['status'] === 'review')
                                    <button type="button" class="rt-btn rt-btn--danger" data-return-action="reject">Tolak Pengajuan</button>
                                    <button type="button" class="rt-btn rt-btn--outline" data-return-action="offer">Tawarkan Diskon / Voucher</button>
                                    <button type="button" class="rt-btn rt-btn--primary" data-return-action="approve">Setujui &amp; Kirim Alamat Balik</button>
                                @elseif ($r['status'] === 'awaiting')
                                    <button type="button" class="rt-btn rt-btn--primary" data-return-action="arrive">Tandai Barang Tiba</button>
                                @elseif ($r['resolution'] === 'exchange')
                                    <button type="button" class="rt-btn rt-btn--outline" data-return-action="print">Cetak Label Pengganti</button>
                                    <button type="button" class="rt-btn rt-btn--primary" data-return-action="complete">Kirim Produk Pengganti{{ $r['exchange_to'] ? ' (' . $r['exchange_to'] . ')' : '' }}</button>
                                @else
                                    <button type="button" class="rt-btn rt-btn--primary" data-return-action="complete">Proses Refund {{ $r['price_label'] }}</button>
                                @endif
                            </footer>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Modal aksi (isi form diatur oleh JS sesuai aksi) --}}
    <div class="modal" data-modal="act" role="dialog" aria-modal="true" aria-labelledby="act-title">
        <div class="modal__dialog">
            <h2 class="modal__title" id="act-title" data-act-title></h2>
            <p class="modal__text" data-act-text></p>
            <form method="POST" action="#" class="form-fill" data-act-form>
                @csrf
                <div data-act-fields></div>
                <div class="modal__actions">
                    <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn--primary" data-act-submit>Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal detail --}}
    <div class="modal" data-modal="detail" role="dialog" aria-modal="true" aria-labelledby="rd-title">
        <div class="modal__dialog modal__dialog--xl">
            <div class="od-head">
                <h2 class="modal__title" id="rd-title">Detail Retur <span data-rd-no></span></h2>
                <span class="rchip" data-rd-status></span>
            </div>
            <div class="od-grid" data-rd-body></div>
            <div class="modal__actions"><button type="button" class="btn btn--secondary" data-modal-close>Tutup</button></div>
        </div>
    </div>

    {{-- Modal pratinjau media --}}
    <div class="modal" data-modal="media" role="dialog" aria-modal="true" aria-label="Pratinjau bukti">
        <div class="modal__dialog modal__dialog--xl">
            <div class="media media--lg" data-media-view></div>
            <div class="modal__actions"><button type="button" class="btn btn--secondary" data-modal-close>Tutup</button></div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/returns.js') }}" defer></script>
    <script src="{{ asset('js/admin/returns-page.js') }}" defer></script>
@endpush