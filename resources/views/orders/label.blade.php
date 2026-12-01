<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resi {{ $o->tracking_number }}</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>
    <style>
        @page { size: 100mm 150mm; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e5e7eb; font: 12px/1.4 Arial, Helvetica, sans-serif; color: #000; }
        .bar { display: flex; gap: 8px; justify-content: center; padding: 12px; }
        .bar button { padding: 8px 16px; border: 0; border-radius: 6px; background: #065f46; color: #fff; font-size: 14px; cursor: pointer; }
        .label { width: 100mm; min-height: 150mm; margin: 0 auto 16px; padding: 4mm; background: #fff; border: 1.5px solid #000; }
        .row { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .head { border-bottom: 1.5px solid #000; padding-bottom: 6px; margin-bottom: 6px; }
        .courier { font-size: 20px; font-weight: 800; }
        .code { text-align: center; padding: 6px 0; border-bottom: 1.5px solid #000; margin-bottom: 6px; }
        .code svg { max-width: 100%; height: 56px; }
        .resi { font: 700 16px/1.2 "Courier New", monospace; letter-spacing: 1px; }
        .box { padding: 6px 0; border-bottom: 1px dashed #000; }
        .box small { display: block; font-size: 10px; text-transform: uppercase; color: #444; }
        .box strong { font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        td { padding: 2px 0; vertical-align: top; }
        td:last-child { text-align: right; white-space: nowrap; }
        @media print { body { background: #fff; } .bar { display: none; } .label { margin: 0; border: 0; } }
    </style>
</head>
<body>
    <div class="bar">
        <button type="button" onclick="window.print()">Cetak Resi</button>
        <button type="button" onclick="window.close()" style="background:#475569">Tutup</button>
    </div>

    <div class="label">
        <div class="row head">
            <span class="courier">{{ $o->courier ?: 'KURIR' }}</span>
            <span>{{ $o->created_at->timezone('Asia/Jakarta')->format('d/m/Y') }}</span>
        </div>

        <div class="code">
            <svg id="barcode"></svg>
            <div class="resi">{{ $o->tracking_number }}</div>
        </div>

        <div class="box">
            <small>Penerima</small>
            <strong>{{ $o->receiver_name ?: ($o->user->name ?? '-') }}</strong> &middot; {{ $o->phone ?: ($o->user->phone ?? '-') }}<br>
            {{ $o->address }}<br>{{ $o->area }}
        </div>

        <div class="box">
            <small>Pengirim</small>
            <strong>{{ $storeName }}</strong>@if ($storePhone) &middot; {{ $storePhone }}@endif<br>
            {{ $storeAddress }}
        </div>

        <div class="box">
            <div class="row">
                <span><small>Berat</small><strong>{{ number_format($weight / 1000, 2, ',', '.') }} kg</strong></span>
                <span><small>No. Pesanan</small><strong>{{ $o->order_number }}</strong></span>
            </div>
        </div>

        <table>
            @foreach ($o->items as $i)
                <tr>
                    <td>{{ $i->product_name }}{{ $i->color || $i->size ? ' (' . implode(', ', array_filter([$i->color, $i->size])) . ')' : '' }}</td>
                    <td>x{{ $i->quantity }}</td>
                </tr>
            @endforeach
        </table>
    </div>

    <script>
        try { JsBarcode('#barcode', @json($o->tracking_number), { format: 'CODE128', displayValue: false, height: 56, margin: 0 }); } catch (e) {}
        window.addEventListener('load', () => setTimeout(() => window.print(), 400));
    </script>
</body>
</html>