@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php $link = fn ($name) => Route::has($name) ? route($name) : '#'; @endphp

    <div class="page-head">
        <div>
            <h1 class="page-title">Ringkasan Operasional</h1>
            <p class="page-subtitle">Pantau pesanan masuk, kesehatan stok, dan performa omzet Umi Store hari ini, {{ $todayLabel }}.</p>
        </div>
    </div>

    {{-- 4 kartu indikator utama --}}
    <section class="dx-kpis" aria-label="Indikator utama toko">
        @foreach ($stats as $stat)
            <a href="{{ $link($stat['route']) }}" class="dx-kpi">
                <div class="dx-kpi__head">
                    <div>
                        <h2>{{ $stat['label'] }}</h2>
                        <p>{{ $stat['sub'] }}</p>
                    </div>
                    <span class="dx-kpi__icon tone--{{ $stat['tone'] }}"><x-admin.icon :name="$stat['icon']" :size="20" /></span>
                </div>
                <strong class="dx-kpi__value">{{ $stat['value'] }}</strong>
            </a>
        @endforeach
    </section>

    {{-- Tren penjualan + kategori terlaris --}}
    <div class="dx-row">
        <section class="card card--pad dx-chart" data-chart="{{ json_encode($chart) }}" aria-label="Tren penjualan toko">
            <div class="dx-chart__head">
                <div>
                    <span class="dx-eyebrow">Tren Penjualan Toko</span>
                    <strong class="dx-chart__total" data-chart-total>Rp {{ number_format($totalRevenue, 0, ',', '.') }}</strong>
                </div>
                <div class="dx-tabs" role="tablist" aria-label="Rentang tren penjualan">
                    <button type="button" role="tab" aria-selected="false" data-chart-tab="day">Hari Ini</button>
                    <button type="button" role="tab" aria-selected="true" class="is-active" data-chart-tab="week">Minggu Ini</button>
                    <button type="button" role="tab" aria-selected="false" data-chart-tab="month">Bulan Ini</button>
                    <button type="button" role="tab" aria-selected="false" data-chart-tab="year">Tahun Ini</button>
                    <button type="button" role="tab" aria-selected="false" data-chart-tab="all">Semua</button>
                </div>
            </div>
            <div class="chart">
                <div class="chart__plot" data-chart-plot></div>
                <div class="chart__labels" data-chart-labels></div>
            </div>
        </section>

        <section class="card card--pad dx-cats" aria-label="Kategori terlaris">
            <div class="dx-cats__head">
                <div>
                    <h2>Kategori Terlaris</h2>
                    <p>Kontribusi omzet katalog</p>
                </div>
                <span class="dx-chip">{{ $monthLabel }}</span>
            </div>
            <div class="dx-cats__list">
                @forelse ($categories as $cat)
                    <div class="dx-cat">
                        <div class="dx-cat__top">
                            <span class="dx-cat__name"><i class="dx-dot dx-dot--{{ $loop->index % 5 }}"></i>{{ $cat['name'] }}</span>
                            <span class="dx-cat__val">{{ $cat['percent'] }}% · Rp {{ number_format($cat['total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="dx-bar"><span class="dx-bar__fill dx-dot--{{ $loop->index % 5 }}" style="width: {{ $cat['percent'] }}%"></span></div>
                    </div>
                @empty
                    <p class="dx-empty">Belum ada penjualan pada bulan ini.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Pesanan terbaru hari ini --}}
    <section class="card card--clip" aria-label="Pesanan terbaru hari ini">
        <div class="section-head">
            <h2>Pesanan Terbaru Hari Ini</h2>
            <div class="dx-tools">
                <form class="dx-search" role="search" onsubmit="return false;">
                    <x-admin.icon name="search" :size="18" />
                    <input id="order-search" type="search" placeholder="Cari no. pesanan, pembeli..." aria-label="Cari no. pesanan, pembeli, produk" autocomplete="off">
                </form>
                <a href="{{ $link('admin.orders.index') }}" class="btn btn--soft btn--sm">Semua Pesanan</a>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table table--soft">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Pembeli</th>
                        <th>Produk</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-right">Waktu</th>
                    </tr>
                </thead>
                <tbody id="orders-tbody">
                    @forelse ($orders as $order)
                        <tr class="order-row">
                            <td><b class="order-no">{{ $order['no'] }}</b></td>
                            <td>
                                <div class="user-cell">
                                    <x-admin.avatar :name="$order['buyer']" :size="34" />
                                    <div><b>{{ $order['buyer'] }}</b><small class="cell-sub">{{ $order['city'] }}</small></div>
                                </div>
                            </td>
                            <td><span class="prod-cell">{{ $order['product'] }}<em class="qty">×{{ $order['qty'] }}</em></span></td>
                            <td class="price">Rp {{ number_format($order['total'], 0, ',', '.') }}</td>
                            <td><span class="status status--{{ $order['status'] }}">{{ $order['status_label'] }}</span></td>
                            <td class="text-right text-muted">{{ $order['time'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="dx-empty">Belum ada pesanan masuk hari ini.</td></tr>
                    @endforelse
                    <tr class="dx-noresult" hidden><td colspan="6" class="dx-empty">Tidak ada pesanan yang cocok.</td></tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/dashboard.js') }}" defer></script>
@endpush