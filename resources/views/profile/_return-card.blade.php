{{-- Kartu satu pengajuan retur di Profil > Pesanan > Pengembalian. $r = App\Support\ReturnView::card($retur) --}}
@php
    $badgeIcon = [
        'warning' => 'fa-hourglass-half', 'purple' => 'fa-circle-check', 'info' => 'fa-truck',
        'success' => 'fa-circle-check', 'danger' => 'fa-circle-xmark',
    ][$r['tone']] ?? 'fa-circle-info';
@endphp

<article
    class="order-card"
    data-status="pengembalian"
    data-order="{{ $r['order_number'] }}"
    data-product="{{ $r['product'] }}"
    data-date="{{ $r['date_sort'] }}"
    data-total="{{ preg_replace('/\D/', '', $r['amount_label']) }}">

    <div class="order-card-header">
        <div class="order-heading">
            <i class="fa-solid fa-rotate-left"></i>
            <strong>{{ $r['no'] }}</strong>
            <span class="order-date">· Pesanan #{{ $r['order_number'] }} · {{ $r['date'] }}</span>
        </div>

        <span class="status-badge status-{{ $r['tone'] }}">
            <i class="fa-solid {{ $badgeIcon }}"></i>
            {{ $r['label'] }}
        </span>
    </div>

    <div class="order-product">
        <img src="{{ $r['image'] }}" alt="{{ $r['product'] }}">
        <div class="order-product-info">
            @if ($r['category'])
                <span class="product-category">{{ $r['category'] }}</span>
            @endif
            <h2>{{ $r['product'] }}</h2>
            <p>{{ $r['variant'] }} · {{ $r['qty'] }} item · {{ $r['resolution_label'] }}</p>
            <strong>{{ $r['amount_label'] }}</strong>
        </div>
    </div>

    <div class="order-info-box return-info">
        <div><i class="fa-solid fa-rotate-left"></i> {{ $r['headline'] }}</div>
        <p>{{ $r['text'] }}</p>
    </div>

    <div class="order-footer">
        <div class="order-total">
            <span>Nilai Pengembalian</span>
            <strong class="purple-text">{{ $r['amount_label'] }}</strong>
        </div>

        <div class="order-actions">
            @if ($r['can_answer_offer'])
                <button type="button" class="btn btn-outline" onclick="answerReturnOffer({{ $r['id'] }}, 'decline')">Tolak Penawaran</button>
                <button type="button" class="btn btn-primary" onclick="answerReturnOffer({{ $r['id'] }}, 'accept')">Terima {{ $r['offer_label'] }}</button>
            @elseif ($r['can_ship'])
                <a href="{{ $r['urls']['show'] }}" class="btn btn-primary">
                    <i class="fa-solid fa-truck-fast"></i> Isi Resi Pengiriman
                </a>
            @endif
            <a href="{{ $r['urls']['show'] }}" class="btn btn-purple">
                <i class="fa-solid fa-arrows-rotate"></i>
                Detail Retur
            </a>
        </div>
    </div>
</article>
