@extends('layouts.app')

@section('title', 'Retur ' . $r['no'] . ' - UMI STORE')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/orders.css') }}">
<style>
    .ret-note { margin-top: 12px; padding: 12px 14px; background: #f5f7fa; border-radius: 10px; font-size: 14px; line-height: 1.6; color: var(--color-text-body); }
    .ret-addr { white-space: pre-line; }
    .ret-photos { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
    .ret-photos img { width: 84px; height: 84px; object-fit: cover; border-radius: 10px; border: 1px solid var(--color-border); }
    .ret-form { display: grid; gap: 10px; margin-top: 14px; }
    .ret-form input { padding: 11px 14px; border: 1px solid var(--color-border); border-radius: 10px; font: inherit; font-size: 14px; }
    .ret-form input:focus { outline: 0; border-color: var(--color-primary); }
    .ret-error { display: none; margin-top: 10px; color: #b42318; font-size: 13px; }
    .chip--warn { background: #fef3c7; color: #92400e; }
</style>
@endpush

@use('App\Support\OrderView', 'V')

@section('content')
@php
    $chip = ['warning' => 'wait', 'purple' => 'go', 'info' => 'go', 'success' => 'done', 'danger' => 'off'][$r['tone']] ?? 'go';
    $steps = ['Diajukan', 'Disetujui', 'Barang Tiba', 'Selesai'];
    $rejected = $r['status'] === 'rejected';
    $stage = $r['stage'];
@endphp

<div class="ord">
    <nav class="ord-crumb">
        <a href="{{ route('profile.pesanan', ['tab' => 'pengembalian']) }}">Pengembalian</a><span>/</span>{{ $r['no'] }}
    </nav>

    <div class="ord-head">
        <div>
            <h1 class="ord-title">Retur {{ $r['no'] }}</h1>
            <p class="ord-sub">
                Diajukan {{ $r['date'] }} · Pesanan
                <a href="{{ route('orders.show', $r['order_number']) }}" style="text-decoration:underline">#{{ $r['order_number'] }}</a>
            </p>
        </div>
        <span class="chip chip--{{ $chip }}">{{ $r['label'] }}</span>
    </div>

    @if (session('success'))
        <div class="ord-flash">{{ session('success') }}</div>
    @endif

    {{-- Pesan status utama --}}
    <div class="ord-notice {{ $rejected || $r['status'] === 'done' ? 'ord-notice--off' : '' }}">
        <div>
            <strong>{{ $r['headline'] }}</strong>
            <p>{{ $r['text'] }}</p>
        </div>
        @if ($r['can_answer_offer'])
            <div class="actions actions--row">
                <button type="button" class="btn btn--ghost" data-offer="decline">Tolak Penawaran</button>
                <button type="button" class="btn btn--primary" data-offer="accept">Terima {{ $r['offer_label'] }}</button>
            </div>
        @endif
    </div>

    @unless ($rejected)
        <ol class="steps">
            @foreach ($steps as $i => $name)
                @php $n = $i + 1; @endphp
                <li class="step {{ $stage === 4 || $n < $stage ? 'is-done' : ($n === $stage ? 'is-current' : '') }}" data-n="{{ $n }}">{{ $name }}</li>
            @endforeach
        </ol>
    @endunless

    <div class="ord-grid">
        <div>
            <section class="card">
                <h2>Produk yang dikembalikan</h2>
                <div class="line">
                    <img src="{{ $r['image'] }}" alt="{{ $r['product'] }}">
                    <div class="line-body">
                        <div class="line-name">{{ $r['product'] }}</div>
                        <div class="line-meta">{{ $r['variant'] }}</div>
                    </div>
                    <div class="line-price">
                        {{ $r['amount_label'] }}
                        <small>{{ $r['qty'] }} item</small>
                    </div>
                </div>
            </section>

            @if ($r['status'] === 'awaiting')
                <section class="card">
                    <h2>Kirim barang ke toko</h2>
                    <div class="addr ret-addr">{{ $r['store_address'] ?: 'Alamat toko belum diatur. Hubungi toko.' }}</div>
                    <div style="margin-top:14px">
                        <div class="kv"><span>Metode</span><span>{{ $r['method_label'] }}</span></div>
                        @if ($r['cost_label'])
                            <div class="kv"><span>Ongkir kirim balik</span><span>{{ $r['cost_label'] }}</span></div>
                        @endif
                        @if ($r['tracking_back'])
                            <div class="kv"><span>Ekspedisi</span><span>{{ $r['courier_back'] }}</span></div>
                            <div class="kv"><span>Nomor resi</span><span>{{ $r['tracking_back'] }}</span></div>
                        @endif
                    </div>

                    @if ($r['can_ship'])
                        <form class="ret-form" id="shipForm">
                            <input type="text" name="courier" maxlength="60" placeholder="Ekspedisi (mis. JNE, J&T)" required>
                            <input type="text" name="tracking" minlength="5" maxlength="60" placeholder="Nomor resi" required>
                            <button type="submit" class="btn btn--primary">Simpan Resi</button>
                            <div class="ret-error" id="shipError"></div>
                        </form>
                    @endif
                </section>
            @elseif ($r['tracking_back'])
                <section class="card">
                    <h2>Pengiriman balik</h2>
                    <div class="kv"><span>Ekspedisi</span><span>{{ $r['courier_back'] }}</span></div>
                    <div class="kv"><span>Nomor resi</span><span>{{ $r['tracking_back'] }}</span></div>
                    @if ($r['qc'])
                        <div class="kv"><span>Hasil pengecekan</span><span>{{ $r['qc'] }}</span></div>
                    @endif
                </section>
            @endif

            <section class="card">
                <h2>Alasan &amp; bukti</h2>
                <div class="kv"><span>Alasan</span><span>{{ $r['reason'] }}</span></div>
                @if ($r['description'])
                    <div class="ret-note">“{{ $r['description'] }}”</div>
                @endif
                @if (count($r['photos']))
                    <div class="ret-photos">
                        @foreach ($r['photos'] as $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="Bukti retur"></a>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card">
                <h2>Riwayat retur</h2>
                <ul class="hist">
                    @foreach ($r['timeline'] as $t)
                        <li><b>{{ $t['label'] }}</b>@if ($t['time'])<small>{{ $t['time'] }}</small>@endif</li>
                    @endforeach
                </ul>
            </section>
        </div>

        <aside class="ord-side">
            <section class="card">
                <h2>Ringkasan pengembalian dana</h2>
                <div class="kv"><span>Jumlah barang</span><span>{{ $r['qty'] }} item</span></div>
                <div class="kv"><span>Penyelesaian</span><span>{{ $r['resolution_label'] }}</span></div>
                <div class="kv kv--total"><span>Nilai refund</span><span>{{ $r['amount_label'] }}</span></div>

                <div style="margin-top:18px;padding-top:14px;border-top:1px solid var(--color-border)">
                    @if ($r['bank'])
                        <div class="kv"><span>Rekening</span><span>{{ $r['bank'] }}</span></div>
                    @endif
                    <div class="kv"><span>Pengiriman balik</span><span>{{ $r['method_label'] }}</span></div>
                    <div class="kv"><span>Status</span><span>{{ $r['label'] }}</span></div>
                </div>

                <div class="actions">
                    <a class="btn btn--ghost btn--block" href="{{ route('orders.show', $r['order_number']) }}">Lihat Pesanan</a>
                    <a class="btn btn--primary btn--block" href="{{ route('profile.pesanan', ['tab' => 'pengembalian']) }}">Semua Pengembalian</a>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const urls = @json($r['urls']);
    const csrf = @json(csrf_token());

    function post(url, payload) {
        return fetch(url, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(payload || {})
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                if (!res.ok) {
                    const first = data.errors ? Object.values(data.errors)[0][0] : null;
                    throw new Error(first || data.message || 'Terjadi kesalahan. Coba lagi.');
                }
                return data;
            });
        });
    }

    document.querySelectorAll('[data-offer]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const accept = btn.dataset.offer === 'accept';
            const msg = accept
                ? 'Terima penawaran toko? Retur ditutup dan barang tidak dikembalikan.'
                : 'Tolak penawaran dan lanjutkan pengajuan retur?';
            if (!confirm(msg)) return;
            post(accept ? urls.accept : urls.decline).then(function () { window.location.reload(); })
                .catch(function (e) { alert(e.message); });
        });
    });

    const form = document.getElementById('shipForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const err = document.getElementById('shipError');
            err.style.display = 'none';
            post(urls.ship, { courier: form.courier.value, tracking: form.tracking.value })
                .then(function () { window.location.reload(); })
                .catch(function (ex) { err.textContent = ex.message; err.style.display = 'block'; });
        });
    }
})();
</script>
@endpush
