@extends('layouts.app')

@section('title', 'Riwayat Pesanan - UMI STORE')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/orders.css') }}">
@endpush

@section('content')
@use('App\Support\OrderView', 'V')

<div class="ord">
    <div class="ord-head">
        <div>
            <h1 class="ord-title">Riwayat Pesanan</h1>
            <p class="ord-sub">{{ $orders->count() ? $orders->count() . ' pesanan' : 'Semua pesanan Anda tampil di sini.' }}</p>
        </div>
    </div>

    @forelse($orders as $order)
        @if($loop->first)<div class="olist">@endif
        @php
            [$label, $tone] = V::status($order);
            $first = $order->items->first();
            $more = $order->items->count() - 1;
        @endphp
        <a class="orow" href="{{ route('orders.show', $order->order_number) }}">
            <img src="{{ $first?->product?->image_url ?? asset('polo.jpg') }}" alt="{{ $first?->product_name }}">
            <div>
                <div class="orow-no">{{ $order->order_number }}</div>
                <div class="orow-date">{{ V::tgl($order->created_at) }}</div>
                <div class="orow-items">
                    {{ $first?->product_name }}@if($more > 0) <span style="color:var(--color-text-muted)">dan {{ $more }} produk lainnya</span>@endif
                </div>
            </div>
            <div class="orow-end">
                <span class="chip chip--{{ $tone }}">{{ $label }}</span>
                <div class="orow-total">{{ V::rp($order->total) }}</div>
            </div>
        </a>
        @if($loop->last)</div>@endif
    @empty
        <div class="empty">
            <p>Belum ada pesanan.</p>
            <a href="{{ route('katalog') }}" class="btn btn--primary">Mulai Belanja</a>
        </div>
    @endforelse
</div>
@endsection
