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

    <div class="op" data-sync-url="{{ route('admin.orders.sync') }}" data-sync-version="{{ $syncVersion }}">
        <header>
            <h1>Manajemen Pesanan Pelanggan</h1>
            <p class="op-muted">Pantau seluruh alur pesanan dari pembayaran terverifikasi, pengemasan, pengiriman kurir, hingga pesanan diterima pelanggan dengan akurat.</p>
        </header>

        {{-- Pesan hasil aksi (diisi AJAX); pesan error validasi dari reload biasa tetap ditampilkan --}}
        <div id="op-flash">
            @if ($errors->any())
                <div class="alert alert--danger" role="alert">{{ $errors->first() }}</div>
            @endif
        </div>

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

            <div id="op-list">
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
                                    @endif
                                </td>
                                <td>
                                    <span class="op-badge op-badge--dot op-tone--{{ $tones[$o['status']] }}">{{ $o['status_label'] }}</span>
                                    @if ($o['refund_pending'])
                                        <span class="op-badge op-tone--amber">Menunggu Refund</span>
                                    @elseif ($o['refunded'])
                                        <span class="op-badge op-tone--gray">Sudah Direfund</span>
                                        @if ($o['refund_reference'])<span class="op-mono op-muted op-block">Ref: {{ $o['refund_reference'] }}</span>@endif
                                    @endif
                                </td>
                                <td class="op-right">
                                    <div class="op-actions">
                                        @if ($o['status'] === 'to_pack' && $o['pickup'])
                                            <form method="POST" action="{{ $o['ship_url'] }}" onsubmit="return confirm('Tandai pesanan ini siap diambil di toko?')">
                                                @csrf
                                                <button type="submit" class="op-btn op-btn--primary">Siap Diambil</button>
                                            </form>
                                        @elseif ($o['status'] === 'to_pack' && ! $o['pickup'])
                                            <div class="op-row">
                                                <form method="POST" action="{{ $o['label_url'] }}" target="_blank">
                                                    @csrf
                                                    <button type="submit" class="op-btn op-btn--primary">Cetak Resi</button>
                                                </form>
                                                <button type="button" class="op-btn op-btn--danger" data-order-action="reject">Batalkan</button>
                                            </div>
                                        @elseif ($o['status'] === 'ready' && ! $o['pickup'])
                                            <div class="op-row">
                                                <button type="button" class="op-btn op-btn--primary" data-order-action="dispatch">Kirim Pesanan</button>
                                                <form method="POST" action="{{ $o['label_url'] }}" target="_blank">
                                                    @csrf
                                                    <button type="submit" class="op-btn op-btn--outline" title="Cetak ulang resi">Cetak Ulang</button>
                                                </form>
                                            </div>
                                        @elseif ($o['status'] === 'ready')
                                            <form method="POST" action="{{ route('admin.orders.pickedup', $o['id']) }}" onsubmit="return confirm('Barang sudah diserahkan ke pembeli? Pesanan Selesai tidak bisa diubah lagi.')">
                                                @csrf
                                                <button type="submit" class="op-btn op-btn--primary">Sudah Diambil</button>
                                            </form>
                                        @elseif ($o['refund_pending'])
                                            <button type="button" class="op-btn op-btn--primary" data-order-action="refund">Tandai Refund Selesai</button>
                                        @endif
                                        <div class="op-row">
                                            <a class="op-icon-btn" href="{{ $o['show_url'] }}" title="Lihat detail" aria-label="Lihat detail {{ $o['no'] }}"><iconify-icon icon="material-symbols:visibility-outline"></iconify-icon></a>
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
            </div>{{-- /#op-list --}}
        </section>
    </div>

    {{-- Modal kirim pesanan: resi sudah dibuat saat Cetak Resi, di sini admin hanya mengonfirmasi barang diserahkan ke kurir --}}
    <div class="modal" data-modal="dispatch" role="dialog" aria-modal="true" aria-labelledby="dp-title">
        <div class="modal__dialog">
            <h2 class="modal__title" id="dp-title">Kirim Pesanan?</h2>
            <p class="modal__text">Pesanan <strong data-dp-order></strong> untuk <strong data-dp-buyer></strong> via <strong data-dp-courier></strong> dengan resi <strong data-dp-resi></strong> akan berstatus <strong>Dikirim</strong>. Pastikan paket sudah diserahkan ke kurir.</p>
            <form method="POST" action="#" class="form-fill" data-dp-form>
                @csrf
                <div class="modal__actions">
                    <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn--primary">Ya, Kirim Pesanan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal refund selesai (pesanan dibatalkan pembeli) --}}
    <div class="modal" data-modal="refund" role="dialog" aria-modal="true" aria-labelledby="rf-title">
        <div class="modal__dialog">
            <h2 class="modal__title" id="rf-title">Tandai refund selesai?</h2>
            <p class="modal__text">Dana pesanan <strong data-rf-order></strong> sebesar <strong data-rf-total></strong> harus sudah ditransfer ke <strong data-rf-buyer></strong> sebelum ditandai selesai.</p>
            <p class="modal__text">Rekening tujuan: <strong data-rf-bank></strong></p>
            <form method="POST" action="#" class="form-fill" data-rf-form>
                @csrf
                <div class="modal__actions">
                    <button type="button" class="btn btn--secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn--primary">Ya, Refund Selesai</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal tolak pesanan --}}
    <div class="modal" data-modal="reject" role="dialog" aria-modal="true" aria-labelledby="rj-title">
        <div class="modal__dialog">
            <h2 class="modal__title" id="rj-title">Batalkan pesanan?</h2>
            <p class="modal__text">Pesanan <strong data-rj-order></strong> dari <strong data-rj-buyer></strong> akan dibatalkan. Pastikan dana dikembalikan ke pembeli secara manual.</p>
            <form method="POST" action="#" class="form-fill" data-rj-form>
                @csrf
                <div class="field adj-note">
                    <label class="field__label" for="rj-reason">Alasan pembatalan <i>*</i></label>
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
                    <button type="submit" class="btn btn--danger">Batalkan Pesanan</button>
                </div>
            </form>
        </div>
    </div>

@endsection

@push('scripts')
    <script src="{{ asset('js/admin/orders.js') }}" defer></script>
@endpush