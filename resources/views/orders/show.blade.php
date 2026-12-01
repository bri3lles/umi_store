@extends('layouts.app')

@section('title', 'Pesanan ' . $order->order_number . ' - UMI STORE')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/orders.css') }}">
@endpush

@use('App\Support\OrderView', 'V')

@section('content')
@php
    [$label, $tone, $stage] = V::status($order);
    $pickup = $order->shipping_method === 'pickup';
    $cancelled = $order->status === 'cancelled';
    $paid = in_array($order->payment_status, \App\Models\Order::PAID_STATES, true);
    $pending = ! $paid && ! $cancelled;
    $steps = ['Dibayar', 'Diproses', $pickup ? 'Siap Diambil' : 'Dikirim', 'Selesai'];
    $deadline = $order->created_at->copy()->addHours(24);
    $receivable = $paid && ($order->status === 'shipping' || ($pickup && $order->status === 'ready'));
    $history = collect([
        ['Pesanan dibuat', $order->created_at],
        ['Pembayaran diterima', $paid ? $order->paid_at : null],
        ['Dikonfirmasi toko', $order->confirmed_at],
        [$pickup ? 'Siap diambil di toko' : 'Dikemas, siap dikirim', $order->ready_at],
        ['Diserahkan ke kurir', $pickup ? null : $order->shipped_at],
        ['Pesanan diterima', $order->completed_at],
        ['Pesanan dibatalkan', $order->cancelled_at],
    ])->filter(fn ($h) => $h[1]);
@endphp

<div class="ord">
    <nav class="ord-crumb">
        <a href="{{ route('profile.pesanan') }}">Riwayat Pesanan</a><span>/</span>{{ $order->order_number }}
    </nav>

    <div class="ord-head">
        <div>
            <h1 class="ord-title">Pesanan {{ $order->order_number }}</h1>
            <p class="ord-sub">Dipesan pada {{ V::tgl($order->created_at) }}</p>
        </div>
        <span class="chip chip--{{ $tone }}" id="payStatus">{{ $label }}</span>
    </div>

    @if(session('success'))
        <div class="ord-flash">{{ session('success') }}</div>
    @endif

    @if($pending)
        <div class="ord-notice">
            <div>
                <strong>Selesaikan pembayaran sebelum {{ V::tgl($deadline) }}</strong>
                <p>Setelah batas waktu, pesanan dibatalkan otomatis dan stok dikembalikan.</p>
            </div>
            @if($order->snap_token)
                <button type="button" class="btn btn--primary" id="payButton">Bayar Sekarang</button>
            @endif
        </div>
    @elseif($cancelled)
        <div class="ord-notice ord-notice--off">
            <div>
                <strong>{{ $paid ? 'Pesanan ini dibatalkan' : 'Pesanan ini tidak jadi dibayar' }}</strong>
                <p>{{ $paid ? ($order->reject_reason === 'request' ? 'Pesanan dibatalkan sesuai permintaanmu. Dana akan dikembalikan oleh toko.' : 'Hubungi toko untuk informasi pengembalian dana.') : 'Stok sudah dikembalikan. Anda bisa memesan kembali kapan saja.' }}</p>
            </div>
            <a href="{{ route('katalog') }}" class="btn btn--ghost">Belanja Lagi</a>
        </div>
    @else
        <ol class="steps">
            @foreach($steps as $i => $name)
                @php $n = $i + 1; @endphp
                <li class="step {{ $stage === 4 || $n < $stage ? 'is-done' : ($n === $stage ? 'is-current' : '') }}" data-n="{{ $n }}">{{ $name }}</li>
            @endforeach
        </ol>
    @endif

    <div class="ord-grid">
        <div>
            <section class="card">
                <h2>Produk dipesan</h2>
                @foreach($order->items as $item)
                    <div class="line">
                        <img src="{{ $item->product?->image_url ?? asset('polo.jpg') }}" alt="{{ $item->product_name }}">
                        <div class="line-body">
                            <div class="line-name">{{ $item->product_name }}</div>
                            <div class="line-meta">
                                {{ collect([$item->color, $item->size ? 'Ukuran ' . $item->size : null])->filter()->implode(' · ') ?: 'Tanpa varian' }}
                            </div>
                        </div>
                        <div class="line-price">
                            {{ V::rp($item->price * $item->quantity) }}
                            <small>{{ $item->quantity }} × {{ V::rp($item->price) }}</small>
                        </div>
                    </div>
                @endforeach
            </section>

            <section class="card">
                <h2>{{ $pickup ? 'Pengambilan' : 'Pengiriman' }}</h2>
                <div class="addr">
                    @if($pickup)
                        <b>Ambil di toko</b><br>
                        {{ $order->area ?: 'Umi Store' }}
                    @else
                        <b>{{ $order->receiver_name }}</b>@if($order->phone) · {{ $order->phone }}@endif<br>
                        {{ $order->address }}<br>
                        {{ $order->area }}
                    @endif
                </div>
                @unless($pickup)
                    <div style="margin-top:14px">
                        <div class="kv"><span>Kurir</span><span>{{ $order->courier ?: '-' }}</span></div>
                        <div class="kv"><span>Estimasi tiba</span><span>{{ $order->shipping_etd ?: '-' }}</span></div>
                        @if($order->tracking_number)
                            <div class="kv"><span>Nomor resi</span><span>{{ $order->tracking_number }}</span></div>
                        @endif
                    </div>
                @endunless
            </section>

            <section class="card">
                <h2>Riwayat pesanan</h2>
                <ul class="hist">
                    @foreach($history as $h)
                        <li><b>{{ $h[0] }}</b><small>{{ V::tgl($h[1]) }}</small></li>
                    @endforeach
                </ul>
            </section>
        </div>

        <aside class="ord-side">
            <section class="card">
                <h2>Ringkasan pembayaran</h2>
                <div class="kv"><span>Subtotal produk</span><span>{{ V::rp($order->subtotal) }}</span></div>
                <div class="kv"><span>Ongkos kirim</span><span>{{ $order->shipping_cost > 0 ? V::rp($order->shipping_cost) : 'Gratis' }}</span></div>
                <div class="kv kv--total"><span>Total</span><span>{{ V::rp($order->total) }}</span></div>

                <div style="margin-top:18px;padding-top:14px;border-top:1px solid var(--color-border)">
                    <div class="kv"><span>Metode</span><span>{{ V::metode($order->payment_method) }}</span></div>
                    <div class="kv">
                        <span>Status</span>
                        <span>{{ $paid ? 'Lunas' . ($order->paid_at ? ' · ' . V::tgl($order->paid_at, false) : '') : ($cancelled ? 'Tidak dibayar' : 'Belum dibayar') }}</span>
                    </div>
                </div>

                <div class="actions">
                    @if($receivable)
                        <button type="button" class="btn btn--primary btn--block" id="receiveButton">{{ $pickup ? 'Sudah Saya Ambil' : 'Pesanan Diterima' }}</button>
                    @endif
                    @if($pending)
                        <button type="button" class="btn btn--ghost btn--block" id="checkButton">Cek Status Pembayaran</button>
                    @endif
                    <a class="btn btn--ghost btn--block" href="{{ route('profile.pesanan') }}">Semua Pesanan</a>
                    <a class="btn btn--primary btn--block" href="{{ route('katalog') }}">Lanjut Belanja</a>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
// AJAX: bila admin mengubah status pesanan ini (dikemas / dikirim / selesai) atau pembayaran masuk,
// halaman otomatis menampilkan status terbaru tanpa pembeli perlu memuat ulang manual.
(function () {
    let version = @json($order->syncVersion());
    const url = @json(route('orders.status', $order->order_number));

    setInterval(async function () {
        if (document.hidden) return;
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const data = await res.json();
            if (data.version !== version) window.location.reload();
        } catch (e) { /* coba lagi di siklus berikutnya */ }
    }, 8000);
})();
</script>
@if($receivable)
<script>
document.getElementById('receiveButton')?.addEventListener('click', async function () {
    if (!confirm('Konfirmasi bahwa pesanan sudah kamu terima?')) return;
    try {
        const res = await fetch(@json(route('profile.pesanan.receive', $order)), {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) }
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) { alert(data.message || 'Gagal mengonfirmasi pesanan.'); return; }
        window.location.reload();
    } catch (e) { alert('Koneksi bermasalah. Silakan coba lagi.'); }
});
</script>
@endif
@if($pending)
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
(function () {
    const syncUrl = @json(route('checkout.sync', $order));
    const token = @json($order->snap_token);

    // Minta server mengecek status ke Midtrans (cadangan bila webhook belum sampai), lalu muat ulang.
    async function syncAndReload() {
        try { await fetch(syncUrl, { headers: { 'Accept': 'application/json' } }); } catch (e) {}
        window.location.reload();
    }

    document.getElementById('checkButton')?.addEventListener('click', syncAndReload);

    document.getElementById('payButton')?.addEventListener('click', function () {
        if (!window.snap) { alert('Midtrans Snap belum termuat. Muat ulang halaman.'); return; }
        window.snap.pay(token, {
            onSuccess: syncAndReload,
            onPending: syncAndReload,
            onError: function () { alert('Pembayaran gagal. Silakan coba lagi.'); },
            onClose: function () {}
        });
    });
})();
</script>
@endif
@endpush