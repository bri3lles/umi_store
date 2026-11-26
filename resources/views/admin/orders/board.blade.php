@extends('admin.layouts.app')

@section('title', 'Manajemen Pesanan')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Red+Hat+Text:wght@500;600;700&family=Spline+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin/orders-page.css') }}">
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js" defer></script>
@endpush

@section('content')
    @php
        $summary = [
            ['Perlu Diproses', $counts['to_pack'], 'material-symbols:inventory-2-outline', 'amber'],
            ['Sedang Dikirim', $counts['shipping'], 'material-symbols:local-shipping-outline', 'gray'],
            ['Pesanan Selesai', $counts['done'], 'material-symbols:task-alt', 'green'],
            ['Total Nilai Pesanan', $totalValue, 'material-symbols:payments-outline', 'blue'],
        ];
        $tones = ['new' => 'amber', 'to_pack' => 'amber', 'ready' => 'blue', 'shipping' => 'blue', 'done' => 'green', 'cancelled' => 'red'];
    @endphp

    <div class="op">
        <header>
            <h1>Manajemen Pesanan Pelanggan</h1>
            <p class="op-muted">Pantau seluruh alur pesanan dari pembayaran terverifikasi, pengemasan, pengiriman kurir, hingga pesanan diterima pelanggan dengan akurat.</p>
        </header>

        @if ($errors->any())
            <div class="alert alert--danger" role="alert">{{ $errors->first() }}</div>
        @endif

        @if ($counts['new'] > 0)
            <div class="op-notice op-tone--amber">
                {{ $counts['new'] }} pesanan baru menunggu konfirmasi.
                <a href="{{ route('admin.orders.index', ['tab' => 'new']) }}"><strong>Lihat</strong></a>
            </div>
        @endif

        <section class="op-summary" aria-label="Ringkasan status pesanan">
            @foreach ($summary as [$label, $value, $icon, $tone])
                <div class="op-stat">
                    <span class="op-stat__icon op-tone--{{ $tone }}"><iconify-icon icon="{{ $icon }}"></iconify-icon></span>
                    <div>
                        <span class="op-label">{{ $label }}</span>
                        <strong class="op-stat__num">{{ $value }}</strong>
                    </div>
                </div>
            @endforeach
        </section>

        <section class="op-card" aria-label="Daftar pesanan pelanggan">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="op-filter" role="search">
                <label class="op-search">
                    <iconify-icon icon="material-symbols:search"></iconify-icon>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari No. Pesanan, Nama, Resi..." aria-label="Cari pesanan">
                </label>
                <select name="tab" aria-label="Filter status pesanan" data-autosubmit>
                    @foreach ($tabs as $key => $label)
                        <option value="{{ $key }}" @selected($tab === $key)>{{ $key === 'all' ? 'Semua Status' : $label }} ({{ $counts[$key] }})</option>
                    @endforeach
                </select>
                <select name="courier" aria-label="Filter pengiriman" data-autosubmit>
                    <option value="">Semua Pengiriman</option>
                    <option value="jne" @selected(request('courier') === 'jne')>JNE</option>
                    <option value="pickup" @selected(request('courier') === 'pickup')>Ambil di Toko</option>
                </select>
                <select name="date" aria-label="Filter tanggal" data-autosubmit>
                    <option value="">Semua Tanggal</option>
                    @foreach ($dates as $key => $name)
                        <option value="{{ $key }}" @selected(request('date') === $key)>{{ $name }}</option>
                    @endforeach
                </select>
                <a href="{{ route('admin.orders.index') }}" class="op-btn op-btn--outline">Reset</a>
            </form>

            <div class="op-table-wrap">
                <table class="op-table">
                    <thead>
                        <tr>
                            <th>Pesanan &amp; Pembeli</th>
                            <th>Produk</th>
                            <th>Total &amp; Bayar</th>
                            <th>Pengiriman</th>
                            <th>Status</th>
                            <th class="op-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $o)
                            <tr data-order="{{ json_encode($o) }}">
                                <td>
                                    <a class="op-mono op-order" href="{{ $o['show_url'] }}">{{ $o['no'] }}</a>
                                    <strong class="op-block">{{ $o['buyer'] }}</strong>
                                    <span class="op-muted op-block">{{ $o['area'] }} • {{ $o['ago'] }}</span>
                                </td>
                                <td>
                                    <div class="op-product">
                                        <span class="op-thumb">
                                            @if ($o['image'])<img src="{{ $o['image'] }}" alt="">@else<iconify-icon icon="material-symbols:apparel"></iconify-icon>@endif
                                        </span>
                                        <div>
                                            <strong class="op-block">{{ $o['first'] }}</strong>
                                            <span class="op-muted op-block">{{ $o['first_variant'] }} • {{ $o['qty'] }} barang{{ $o['more'] ? ' (+' . $o['more'] . ' produk)' : '' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong class="op-price op-block">{{ $o['total_label'] }}</strong>
                                    <span class="op-method">{{ $o['method'] }}</span>
                                </td>
                                <td>
                                    <strong class="op-block">{{ $o['courier'] }}</strong>
                                    @if ($o['resi'])
                                        <span class="op-mono op-muted">{{ $o['resi'] }}</span>
                                    @elseif ($o['status'] === 'ready' && ! $o['pickup'])
                                        <span class="op-badge op-tone--amber">Resi belum diisi</span>
                                    @endif
                                </td>
                                <td><span class="op-badge op-badge--dot op-tone--{{ $tones[$o['status']] }}">{{ $o['status_label'] }}</span></td>
                                <td class="op-right">
                                    <div class="op-actions">
                                        @if ($o['status'] === 'new')
                                            <div class="op-row">
                                                <button type="button" class="op-btn op-btn--primary" data-order-action="accept">Terima</button>
                                                <button type="button" class="op-btn op-btn--danger" data-order-action="reject">Tolak</button>
                                            </div>
                                        @elseif ($o['status'] === 'to_pack' && $o['pickup'])
                                            <form method="POST" action="{{ $o['ship_url'] }}" onsubmit="return confirm('Tandai pesanan ini siap diambil di toko?')">
                                                @csrf
                                                <button type="submit" class="op-btn op-btn--primary">Siap Diambil</button>
                                            </form>
                                        @elseif ($o['status'] === 'to_pack')
                                            <button type="button" class="op-btn op-btn--primary" data-order-action="ship">Atur Pengiriman</button>
                                        @elseif ($o['status'] === 'ready' && ! $o['pickup'])
                                            <button type="button" class="op-btn op-btn--primary" data-order-action="dispatch">Kirim Pesanan</button>
                                        @elseif ($o['status'] === 'ready')
                                            <form method="POST" action="{{ route('admin.orders.pickedup', $o['id']) }}" onsubmit="return confirm('Barang sudah diserahkan ke pembeli? Pesanan Selesai tidak bisa diubah lagi.')">
                                                @csrf
                                                <button type="submit" class="op-btn op-btn--primary">Sudah Diambil</button>
                                            </form>
                                        @endif
                                        <div class="op-row">
                                            <a class="op-icon-btn" href="{{ $o['show_url'] }}" title="Lihat detail" aria-label="Lihat detail {{ $o['no'] }}"><iconify-icon icon="material-symbols:visibility-outline"></iconify-icon></a>
                                            @if (in_array($o['status'], ['ready', 'shipping'], true) && ! $o['pickup'])
                                                <button type="button" class="op-icon-btn" data-order-action="print" title="Cetak resi" aria-label="Cetak resi {{ $o['no'] }}"><iconify-icon icon="material-symbols:print-outline"></iconify-icon></button>
                                            @endif
                                            @if (! in_array($o['status'], ['new', 'done', 'cancelled'], true))
                                                <button type="button" class="op-icon-btn" data-order-action="status" title="Ubah status pesanan" aria-label="Ubah status {{ $o['no'] }}"><iconify-icon icon="material-symbols:edit-outline"></iconify-icon></button>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="op-empty">{{ $counts['all'] === 0 ? 'Belum ada pesanan yang masuk.' : 'Tidak ada pesanan yang cocok. Ubah kata kunci atau filter pencarian.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-admin.pagination :paginator="$orders" />
        </section>
    </div>

    {{-- Modal atur pengiriman --}}
    <div class="modal" data-modal="ship" role="dialog" aria-modal="true" aria-labelledby="ship-title">
        <div class="modal__dialog">
            <h2 class="modal__title" id="ship-title">Atur Pengiriman</h2>
            <p class="modal__text">Pesanan <strong data-sh-order></strong> untuk <strong data-sh-buyer></strong> akan ditandai <strong>Siap Dikirim</strong>.</p>
            <form method="POST" action="#" class="form-fill" data-sh-form>
                @csrf
                <div class="field adj-note" data-sh-locked>
                    <label class="field__label" for="sh-courier-name">Ekspedisi <small class="text-muted">(dipilih sistem saat checkout)</small></label>
                    <input type="text" id="sh-courier-name" class="input" data-sh-courier readonly>
                </div>
                <div class="field adj-note" data-sh-choose hidden>
                    <label class="field__label" for="sh-courier">Ekspedisi <i>*</i></label>
                    <select id="sh-courier" name="courier" class="select" disabled required>
                        <option value="" disabled>Pilih ekspedisi</option>
                        @foreach ($couriers as $key => $name)<option value="{{ $key }}">{{ $name }}</option>@endforeach
                    </select>
                </div>
                <div class="modal__actions">
                    <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn--primary">Simpan &amp; Siap Dikirim</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal kirim pesanan (serahkan ke kurir + isi resi) --}}
    <div class="modal" data-modal="dispatch" role="dialog" aria-modal="true" aria-labelledby="dp-title">
        <div class="modal__dialog">
            <h2 class="modal__title" id="dp-title">Kirim Pesanan</h2>
            <p class="modal__text">Pesanan <strong data-dp-order></strong> untuk <strong data-dp-buyer></strong> via <strong data-dp-courier></strong>. Setelah disimpan, status berubah menjadi <strong>Dikirim</strong> dan pembeli bisa melihat nomor resinya.</p>
            <form method="POST" action="#" class="form-fill" data-dp-form>
                @csrf
                <div class="field adj-note">
                    <label class="field__label" for="dp-resi">Nomor resi dari kurir <i>*</i></label>
                    <div class="resi-input">
                        <input type="text" id="dp-resi" name="resi" class="input" maxlength="40" required placeholder="Contoh: JNE1234567890" autocomplete="off">
                    </div>
                    <small class="field__hint">Ketik nomor resi sesuai struk dari agen kurir.</small>
                </div>
                <div class="modal__actions">
                    <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn--primary">Simpan &amp; Kirim</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal terima pesanan --}}
    <div class="modal" data-modal="accept" role="dialog" aria-modal="true" aria-labelledby="ac-title">
        <div class="modal__dialog">
            <h2 class="modal__title" id="ac-title">Terima pesanan?</h2>
            <p class="modal__text">Pesanan <strong data-ac-order></strong> dari <strong data-ac-buyer></strong> akan diterima dan dipindahkan ke status <strong>Perlu Dikemas</strong>.</p>
            <div class="modal__actions">
                <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                <form method="POST" action="#" data-ac-form>@csrf<button type="submit" class="btn btn--success">Ya, Terima Pesanan</button></form>
            </div>
        </div>
    </div>

    {{-- Modal tolak pesanan --}}
    <div class="modal" data-modal="reject" role="dialog" aria-modal="true" aria-labelledby="rj-title">
        <div class="modal__dialog">
            <h2 class="modal__title" id="rj-title">Tolak pesanan?</h2>
            <p class="modal__text">Pesanan <strong data-rj-order></strong> dari <strong data-rj-buyer></strong> akan dibatalkan. Pastikan dana dikembalikan ke pembeli secara manual.</p>
            <form method="POST" action="#" class="form-fill" data-rj-form>
                @csrf
                <div class="field adj-note">
                    <label class="field__label" for="rj-reason">Alasan penolakan <i>*</i></label>
                    <select id="rj-reason" name="reason" class="select" required>
                        @foreach ($rejectReasons as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="field adj-note">
                    <label class="field__label" for="rj-note">Catatan untuk pembeli <small class="text-muted">(opsional)</small></label>
                    <textarea id="rj-note" name="note" rows="2" maxlength="255" class="input textarea" placeholder="Contoh: stok habis, dana akan dikembalikan"></textarea>
                </div>
                <div class="modal__actions">
                    <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn--danger">Tolak Pesanan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal ubah status manual --}}
    <div class="modal" data-modal="status" role="dialog" aria-modal="true" aria-labelledby="st-title">
        <div class="modal__dialog">
            <h2 class="modal__title" id="st-title">Ubah Status Pesanan</h2>
            <p class="modal__text">Ubah status pesanan <strong data-st-order></strong> untuk <strong data-st-buyer></strong> secara manual. Gunakan ini untuk mengoreksi status, bukan alur normal sehari-hari.</p>
            <form method="POST" action="#" class="form-fill" data-st-form>
                @csrf
                <div class="field adj-note">
                    <label class="field__label" for="st-status">Status pesanan <i>*</i></label>
                    <select id="st-status" name="status" class="select" required>
                        @foreach ($statusOptions as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="modal__actions">
                    <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn--primary">Simpan Status</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/orders.js') }}" defer></script>
@endpush