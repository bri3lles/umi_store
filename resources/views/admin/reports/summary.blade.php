@extends('admin.layouts.app')

@section('title', 'Rekap Penjualan')

@section('content')
    @php
        $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
        $rangeLabels = ['today' => 'Hari Ini', 'week' => '7 Hari', 'month' => 'Bulan Ini', 'year' => 'Tahun Ini'];
        $totalLabel = $rangeLabels[$range] ?? 'Rentang Kustom';
        $hasZeroRows = $daily->contains(fn ($row) => $row['orders'] === 0);
    @endphp

    <div class="rk-page">
        <div class="rk-head">
            <div>
                <h1 class="rk-head__title">Rekap Penjualan &amp; Laba Bersih</h1>
                <p class="rk-head__sub">Arus pemasukan, harga pokok penjualan (HPP), dan laba bersih riil &middot; {{ $ranges[$range] }}.</p>
            </div>
        </div>

        {{-- Ringkasan keuangan --}}
        <section class="rk-summary" aria-label="Ringkasan keuangan periode ini">
            <div class="rk-metric">
                <span class="rk-metric__icon rk-metric__icon--primary"><x-admin.icon name="credit-card" :size="20" /></span>
                <div class="rk-metric__body">
                    <span class="rk-metric__label">Total Omzet</span>
                    <strong class="rk-metric__value">{{ $rp($totals['omzet']) }}</strong>
                </div>
            </div>
            <div class="rk-metric">
                <span class="rk-metric__icon rk-metric__icon--neutral"><x-admin.icon name="receipt" :size="20" /></span>
                <div class="rk-metric__body">
                    <span class="rk-metric__label">Modal (HPP)</span>
                    <strong class="rk-metric__value">{{ $rp($totals['hpp']) }}</strong>
                </div>
            </div>
            <div class="rk-metric">
                <span class="rk-metric__icon rk-metric__icon--success"><x-admin.icon name="trending-up" :size="20" /></span>
                <div class="rk-metric__body">
                    <span class="rk-metric__label">Laba Bersih</span>
                    <strong class="rk-metric__value rk-metric__value--success">{{ $rp($totals['laba']) }}</strong>
                </div>
            </div>
            <div class="rk-metric">
                <span class="rk-metric__icon rk-metric__icon--primary"><x-admin.icon name="package" :size="20" /></span>
                <div class="rk-metric__body">
                    <span class="rk-metric__label">Produk Terjual</span>
                    <strong class="rk-metric__value">{{ $totals['qty'] }} Pcs</strong>
                </div>
            </div>
        </section>

        {{-- Rentang tanggal kustom --}}
        <form method="GET" action="{{ route('admin.reports.index') }}" id="rk-custom" class="rk-custom {{ $range === 'custom' ? 'is-open' : '' }}" data-custom-bar>
            <input type="hidden" name="range" value="custom">
            <label>Dari <input type="date" name="from" value="{{ $customFrom }}" max="{{ now()->toDateString() }}" required class="input"></label>
            <label>Sampai <input type="date" name="to" value="{{ $customTo }}" max="{{ now()->toDateString() }}" required class="input"></label>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        {{-- Grafik tren --}}
        <section class="rk-card" data-report-chart="{{ json_encode($chart) }}">
            <header class="rk-card__head">
                <h2 class="rk-card__title">Tren Penjualan &amp; Laba</h2>
                <div class="rk-card__tools">
                    <div class="rk-legend">
                        <span><i class="rk-legend__dot rk-legend__dot--omzet"></i> Total Omzet</span>
                        <span><i class="rk-legend__dot rk-legend__dot--laba"></i> Laba Bersih</span>
                    </div>
                    <form method="GET" action="{{ route('admin.reports.index') }}" class="rk-tabs" role="group" aria-label="Pilih rentang waktu grafik">
                        @foreach ($rangeLabels as $key => $label)
                            <button type="submit" name="range" value="{{ $key }}" class="{{ $range === $key ? 'is-active' : '' }}">{{ $label }}</button>
                        @endforeach
                        <button type="button" class="{{ $range === 'custom' ? 'is-active' : '' }}" data-custom-toggle aria-controls="rk-custom"><x-admin.icon name="calendar" :size="14" /> Rentang Kustom</button>
                    </form>
                </div>
            </header>
            <div class="chart chart--dual">
                <div class="chart__plot" data-chart-plot></div>
                <div class="chart__labels" data-chart-labels></div>
            </div>
        </section>

        {{-- Tabel rekap --}}
        <section class="rk-card">
            <header class="rk-card__head">
                <h2 class="rk-card__title">Rekap Penjualan</h2>
                <div class="rk-card__tools">
                    @if ($hasZeroRows)
                        <button type="button" class="rk-toggle" data-zero-toggle aria-pressed="false">Tampilkan hari tanpa transaksi</button>
                    @endif
                    <form method="GET" action="{{ route('admin.reports.index') }}" class="rk-tabs" role="group" aria-label="Pilih rentang waktu rekap">
                        @foreach ($rangeLabels as $key => $label)
                            <button type="submit" name="range" value="{{ $key }}" class="{{ $range === $key ? 'is-active' : '' }}">{{ $label }}</button>
                        @endforeach
                        <button type="button" class="{{ $range === 'custom' ? 'is-active' : '' }}" data-custom-toggle aria-controls="rk-custom"><x-admin.icon name="calendar" :size="14" /> Rentang Kustom</button>
                    </form>
                </div>
            </header>

            <div class="rk-table-wrap">
                <table class="rk-table">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Transaksi</th>
                            <th scope="col">Terjual</th>
                            <th scope="col">Omzet</th>
                            <th scope="col">HPP</th>
                            <th scope="col">Laba Bersih</th>
                            <th scope="col" class="rk-table__end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daily as $row)
                            @php $empty = $row['orders'] === 0; @endphp
                            <tr @class(['is-zero' => $empty])>
                                <td>
                                    <b>{{ $row['label'] }}</b>
                                    @if ($row['today'])<span class="rk-table__today">(Hari ini)</span>@endif
                                </td>
                                <td @class(['is-muted' => $empty])>{{ $row['orders'] }} Pesanan</td>
                                <td @class(['is-muted' => $empty])>{{ $row['qty'] }} Pcs</td>
                                <td @class(['is-muted' => $empty, 'rk-table__strong' => ! $empty])>{{ $rp($row['omzet']) }}</td>
                                <td class="is-muted">{{ $rp($row['hpp']) }}</td>
                                <td @class(['is-muted' => $empty, 'rk-table__profit' => ! $empty])>+{{ $rp($row['laba']) }}</td>
                                <td class="rk-table__end"><span class="rk-chip {{ $empty ? 'rk-chip--gray' : 'rk-chip--green' }}">Tercatat</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total {{ $totalLabel }}</td>
                            <td>{{ $totals['orders'] }} Transaksi</td>
                            <td>{{ $totals['qty'] }} Pcs</td>
                            <td class="rk-table__total">{{ $rp($totals['omzet']) }}</td>
                            <td class="is-muted">{{ $rp($totals['hpp']) }}</td>
                            <td class="rk-table__profit">+{{ $rp($totals['laba']) }}</td>
                            <td class="rk-table__end"><span class="rk-chip rk-chip--blue">Balance Valid</span></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/reports.js') }}" defer></script>
@endpush
