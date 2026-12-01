@extends('admin.layouts.app')

@section('title', 'Detail Pesanan')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin/orders-page.css') }}">
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js" defer></script>
@endpush

@section('content')
    @php
        $tones = ['new' => 'amber', 'to_pack' => 'amber', 'ready' => 'blue', 'shipping' => 'blue', 'done' => 'green', 'cancelled' => 'red'];
    @endphp

    <div class="op op--detail">
        <header class="op-head">
            <div>
                <div class="op-row">
                    <h1>Detail Pesanan</h1>
                    <span class="op-badge op-badge--dot op-tone--{{ $tones[$o['status']] }}">{{ $o['status_label'] }}</span>
                    @if ($o['refund_pending'])
                        <span class="op-badge op-tone--amber">Menunggu Refund</span>
                    @elseif ($o['refunded'])
                        <span class="op-badge op-tone--gray">Sudah Direfund</span>
                    @endif
                </div>
                <p class="op-order">{{ $o['no'] }}</p>
            </div>
            <div class="op-row">
                <a href="{{ route('admin.orders.index') }}" class="op-btn op-btn--outline">
                    <iconify-icon icon="material-symbols:arrow-back"></iconify-icon> Kembali
                </a>
                @if (! $o['pickup'] && in_array($o['status'], ['to_pack', 'ready', 'shipping'], true))
                    <form method="POST" action="{{ route('admin.orders.label', $o['id']) }}" target="_blank">
                        @csrf
                        <button type="submit" class="op-btn op-btn--primary">
                            <iconify-icon icon="material-symbols:print-outline"></iconify-icon> {{ $o['resi'] ? 'Cetak Ulang Resi' : 'Cetak Resi' }}
                        </button>
                    </form>
                @endif
                @if ($o['resi'])
                    <button type="button" class="op-btn op-btn--outline" data-copy-resi="{{ $o['resi'] }}">
                        <iconify-icon icon="material-symbols:content-copy-outline"></iconify-icon> Salin No. Resi
                    </button>
                @endif
            </div>
        </header>

        <div class="op-notice op-tone--green" role="status" data-copy-feedback hidden></div>

        @if ($errors->any())
            <div class="alert alert--danger" role="alert">{{ $errors->first() }}</div>
        @endif

        @if ($rejectReason)
            <div class="op-notice op-tone--red">Alasan pembatalan: {{ $rejectReason }}</div>
        @endif

        <div class="op-columns">
            <div class="op-column">
                <section class="op-card op-card--pad" aria-label="Informasi pembeli dan pengiriman">
                    <div>
                        <h2 class="op-section">Pembeli &amp; Alamat</h2>
                        <p><strong class="op-title">{{ $o['buyer'] }}</strong> <span class="op-muted">• {{ $o['phone'] }}</span></p>
                        <p class="op-muted">{{ $o['address'] }}</p>
                        @if (! $o['pickup'] && $o['area'] !== '-')<p class="op-muted">{{ $o['area'] }}</p>@endif
                    </div>
                    <div class="op-divider">
                        <h2 class="op-section">Pengiriman</h2>
                        <div class="op-soft">
                            <div>
                                <strong class="op-title op-block">{{ $o['courier'] }}</strong>
                                <span class="op-muted">
                                    {{ $o['pickup'] ? 'Diambil langsung di toko' : ($o['resi'] ? 'No. resi: ' . $o['resi'] : 'Nomor resi belum tersedia') }}
                                </span>
                            </div>
                            <iconify-icon class="op-big-icon" icon="material-symbols:{{ $o['pickup'] ? 'storefront-outline' : 'local-shipping-outline' }}"></iconify-icon>
                        </div>
                    </div>
                </section>

                <section class="op-card op-card--pad">
                    <h2 class="op-section">Riwayat Pesanan</h2>
                    <ol class="op-timeline">
                        @foreach (array_reverse($o['timeline']) as $step)
                            <li>
                                <strong class="op-block">{{ $step['label'] }}</strong>
                                <span class="op-muted">{{ $step['time'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>

            <div class="op-column">
                <section class="op-card op-card--pad">
                    <h2 class="op-section">Produk Dipesan</h2>
                    @foreach ($o['items'] as $item)
                        <div class="op-soft">
                            <div class="op-product">
                                <span class="op-thumb op-thumb--lg">
                                    @if ($item['image'])<img src="{{ $item['image'] }}" alt="{{ $item['name'] }}">@else<iconify-icon icon="material-symbols:apparel"></iconify-icon>@endif
                                </span>
                                <div>
                                    @if ($item['product_url'])
                                        <a class="op-title op-link" href="{{ $item['product_url'] }}">{{ $item['name'] }}</a>
                                    @else
                                        <strong class="op-title">{{ $item['name'] }}</strong>
                                    @endif
                                    <span class="op-muted op-block">Varian: {{ $item['variant'] }} • {{ $item['qty'] }} pcs</span>
                                </div>
                            </div>
                            <strong class="op-title op-nowrap">{{ $item['price_label'] }}</strong>
                        </div>
                    @endforeach

                    <dl class="op-sum op-divider">
                        <div><dt class="op-muted">Subtotal</dt><dd>{{ $o['subtotal_label'] }}</dd></div>
                        <div><dt class="op-muted">Ongkos kirim</dt><dd>{{ $o['shipping_label'] }}</dd></div>
                        <div class="op-sum__total"><dt>Total bayar</dt><dd>{{ $o['total_label'] }}</dd></div>
                    </dl>

                    <div class="op-divider">
                        <h2 class="op-section">Pembayaran</h2>
                        <div class="op-spread">
                            <span>{{ $o['method'] }}</span>
                            <span class="op-badge op-badge--dot op-tone--{{ $o['verified'] ? 'green' : 'red' }}">{{ $o['verified'] ? 'Terverifikasi' : 'Dibatalkan' }}</span>
                        </div>

                        @if ($o['refund_pending'])
                            <form method="POST" action="{{ $o['refund_url'] }}" class="op-soft" style="display:block;margin-top:12px" onsubmit="return confirm('Pastikan dana {{ $o['total_label'] }} sudah dikembalikan ke pembeli. Tandai refund selesai?')">
                                @csrf
                                <strong class="op-title op-block">Refund {{ $o['total_label'] }} belum diproses</strong>
                                <span class="op-muted op-block" style="margin-bottom:8px">Rekening tujuan: <strong>{{ $o['refund_bank'] ?? 'Pembeli belum mengisi rekening (pesanan lama). Hubungi pembeli.' }}</strong><br>Transfer dana ke rekening tersebut, lalu tandai selesai.</span>
                                <button type="submit" class="op-btn op-btn--primary" style="margin-top:8px">Tandai Refund Selesai</button>
                            </form>
                        @elseif ($o['refunded'])
                            <p class="op-muted" style="margin-top:12px">Refund selesai{{ $o['refunded_at_label'] ? ' pada ' . $o['refunded_at_label'] : '' }}{{ $o['refund_reference'] ? ' · Ref: ' . $o['refund_reference'] : '' }}{{ $o['refund_bank'] ? ' · Ke: ' . $o['refund_bank'] : '' }}</p>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelector('[data-copy-resi]')?.addEventListener('click', async (e) => {
            const resi = e.currentTarget.dataset.copyResi;
            const box = document.querySelector('[data-copy-feedback]');
            try {
                await navigator.clipboard.writeText(resi);
                box.textContent = `Nomor resi ${resi} disalin ke papan klip.`;
            } catch (err) {
                box.textContent = `Tidak bisa menyalin otomatis. Salin manual: ${resi}`;
            }
            box.hidden = false;
        });
    </script>
@endpush