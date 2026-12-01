{{-- Kartu satu pesanan di Profil > Pesanan. $c = App\Support\OrderView::profile($order) --}}
@php
    $badge = [
        'processing' => ['status-info', 'fa-hourglass-half'],
        'shipping'   => ['status-shipping', 'fa-truck'],
        'done'       => ['status-success', 'fa-circle-check status-icon'],
        'reviewed'   => ['status-success', 'fa-circle-check status-icon'],
        'cancelled'  => ['status-danger', 'fa-circle-xmark'],
    ][$c['kind']];
    $first = $c['first'];
@endphp

<article
    class="order-card"
    data-status="{{ $c['tab'] }}"
    data-order="{{ $c['number'] }}"
    data-product="{{ $c['names'] }}"
    data-date="{{ $c['date_sort'] }}"
    data-total="{{ $c['total'] }}">

    <div class="order-card-header">
        <div class="order-heading">
            <i class="fa-solid fa-receipt"></i>
            <strong>#{{ $c['number'] }}</strong>
            <span class="order-date">· {{ $c['date'] }}</span>
        </div>

        <span class="status-badge {{ $badge[0] }}">
            <i class="fa-solid {{ $badge[1] }}"></i>
            {{ $c['label'] }}
        </span>
    </div>

    @if ($first)
        <div class="order-product">
            <img src="{{ $first['image'] }}" alt="{{ $first['name'] }}">

            <div class="order-product-info">
                @if ($first['category'])
                    <span class="product-category">{{ $first['category'] }}</span>
                @endif

                <h2>{{ $first['name'] }}</h2>

                <p>
                    {{ $first['variant'] }} · {{ $c['qty'] }} item
                    @if ($c['more'] > 0)
                        · +{{ $c['more'] }} produk lainnya
                    @endif
                </p>

                <strong>{{ $c['total_label'] }}</strong>
            </div>
        </div>
    @endif

    @if ($c['kind'] === 'processing')
        <div class="order-info-box">
            <div>
                <i class="fa-solid fa-store"></i>
                {{ $c['note'] }}
            </div>
        </div>
    @elseif ($c['kind'] === 'shipping')
        <div class="order-info-box shipping-info">
            <div>
                <i class="fa-solid {{ $c['pickup'] ? 'fa-store' : 'fa-truck' }} status-icon"></i>
                @if ($c['pickup'])
                    Pesanan siap diambil di toko
                @else
                    Sedang Dikirim{{ $c['courier'] ? ' · ' . $c['courier'] : '' }}
                @endif
            </div>
            @if ($c['resi'] && ! $c['pickup'])
                <p>Resi: {{ $c['resi'] }}</p>
            @endif
            @if ($c['etd'])
                <small>Estimasi tiba: {{ $c['etd'] }}</small>
            @endif
        </div>
    @elseif ($c['kind'] === 'done')
        <div class="order-info-box success-info">
            <div>
                <i class="fa-solid fa-shield-halved"></i>
                Diterima oleh {{ $c['receiver'] ?: $user->name }}
            </div>
            <p>Ditunggu ulasan kamu!</p>
        </div>
    @elseif ($c['kind'] === 'reviewed')
        <div class="order-info-box review-info">
            <div class="review-stars">{{ str_repeat('★', (int) round($c['avg_rating'] ?? 5)) }}</div>
            <p>Ulasan telah diberikan ({{ rtrim(rtrim(number_format($c['avg_rating'] ?? 5, 1), '0'), '.') }} Bintang) · Terima kasih!</p>
            @if (collect($c['items'])->contains(fn ($i) => ! empty($i['review']['reply'])))
                <p><i class="fa-solid fa-reply"></i> Penjual membalas ulasan kamu</p>
            @endif
        </div>
    @elseif ($c['kind'] === 'cancelled')
        <div class="order-info-box">
            <div>
                <i class="fa-solid fa-circle-info"></i>
                @if ($c['cancelled_by_request'])
                    Pesanan dibatalkan sesuai permintaanmu. Dana akan dikembalikan oleh toko.
                @else
                    Pesanan dibatalkan oleh toko. Hubungi toko untuk informasi pengembalian dana.
                @endif
            </div>
        </div>
    @endif

    <div class="order-footer">
        <div class="order-total">
            <span>{{ $c['kind'] === 'done' ? 'Total Transaksi' : 'Total Pembayaran' }}</span>
            <strong>{{ $c['total_label'] }}</strong>
        </div>

        <div class="order-actions">
            <a href="{{ route('orders.show', $c['number']) }}" class="btn btn-secondary">Lihat Detail</a>

            @if ($c['can_cancel'])
                <button type="button" class="btn btn-outline" onclick="openCancelModal('{{ $c['number'] }}')">
                    <i class="fa-solid fa-xmark"></i>
                    Batalkan Pesanan
                </button>
            @endif

            @if ($c['kind'] === 'shipping')
                <button type="button" class="btn btn-primary" onclick="receiveOrder('{{ $c['number'] }}')">
                    <i class="fa-solid fa-box-open"></i>
                    {{ $c['pickup'] ? 'Sudah Saya Ambil' : 'Pesanan Diterima' }}
                </button>
            @elseif ($c['kind'] === 'done')
                @if ($c['can_return'])
                    <a href="{{ $c['return_url'] }}" class="btn btn-outline" title="Batas pengajuan {{ $c['return_deadline'] }}">
                        <i class="fa-solid fa-rotate-left"></i>
                        Ajukan Pengembalian
                    </a>
                @endif

                <button type="button" class="btn btn-primary" onclick="openReviewModal('{{ $c['number'] }}')">
                    <i class="fa-solid fa-star"></i>
                    Beri Penilaian{{ $c['more'] > 0 && $c['pending_review'] > 0 ? ' (' . $c['pending_review'] . ' produk)' : '' }}
                </button>
            @elseif ($c['kind'] === 'reviewed')
                @if ($c['can_return'])
                    <a href="{{ $c['return_url'] }}" class="btn btn-outline" title="Batas pengajuan {{ $c['return_deadline'] }}">
                        <i class="fa-solid fa-rotate-left"></i>
                        Ajukan Pengembalian
                    </a>
                @endif

                <button type="button" class="btn btn-outline" onclick="openViewReviewModal('{{ $c['number'] }}')">
                    <i class="fa-regular fa-eye"></i>
                    Lihat Ulasan
                </button>
            @endif
        </div>
    </div>
</article>