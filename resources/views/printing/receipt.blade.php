<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $sale->invoice_number }}</title>
    <style>
        @page { size: {{ $paperSize === 'a4' ? 'A4 portrait' : $paperWidth.'mm auto' }}; margin: {{ $paperSize === 'a4' ? '10mm' : '2mm' }}; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #171717; background: #f4f4f5; font: 12px/1.45 Arial, sans-serif; }
        .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 8px; padding: 16px; }
        .toolbar a, .toolbar button { min-height: 44px; border: 1px solid #a1a1aa; border-radius: 8px; padding: 10px 14px; color: #18181b; background: #fff; font: inherit; text-decoration: none; cursor: pointer; }
        .toolbar .active { border-color: #a16207; background: #fefce8; }
        .receipt { width: {{ $paperSize === 'a4' ? '190mm' : ($paperWidth - 4).'mm' }}; max-width: calc(100vw - 24px); margin: 0 auto 24px; padding: 6mm; background: #fff; }
        .receipt-header { text-align: center; }
        .logo { display: block; max-width: 34mm; max-height: 18mm; margin: 0 auto 3mm; object-fit: contain; }
        h1 { margin: 0; font-size: 17px; line-height: 1.2; }
        p { margin: 2px 0; }
        .muted { color: #52525b; }
        .rule { margin: 3mm 0; border: 0; border-top: 1px dashed #71717a; }
        .cancelled { margin: 3mm 0; border: 2px solid #be123c; padding: 2mm; color: #9f1239; text-align: center; font-size: 16px; font-weight: 700; letter-spacing: .08em; }
        .meta, .totals { display: grid; gap: 2px; }
        .meta-row, .total-row { display: flex; justify-content: space-between; gap: 8px; }
        .meta-row span:first-child, .total-row span:first-child { min-width: 0; }
        .items { width: 100%; border-collapse: collapse; }
        .items th, .items td { padding: 2mm 0; text-align: left; vertical-align: top; }
        .items th:first-child { width: 1%; white-space: nowrap; padding-right: 2mm; }
        .items td:first-child { white-space: nowrap; padding-right: 2mm; }
        .items th:last-child, .items td:last-child { white-space: nowrap; }
        .item-name { font-weight: 700; overflow-wrap: anywhere; }
        .item-meta { display: block; color: #52525b; font-size: 10px; }
        .grand-total { border-top: 1px solid #27272a; padding-top: 2mm; font-size: 15px; font-weight: 700; }
        .footer { margin-top: 4mm; text-align: center; white-space: pre-line; }
        @media print {
            body { background: #fff; font-size: {{ $paperSize === 'a4' ? '12px' : '10px' }}; }
            .screen-only { display: none !important; }
            .receipt { width: 100%; max-width: none; margin: 0; padding: 0; }
            .items th, .items td { padding: 1.5mm 0; }
        }
        @media screen and (min-width: 600px) {
            .receipt { margin-top: 8px; box-shadow: 0 8px 24px rgb(24 24 27 / 10%); }
        }
    </style>
</head>
<body>
    <nav class="toolbar screen-only" aria-label="Pilihan cetak nota">
        <a href="{{ route('sales.receipt', ['sale' => $sale->id, 'size' => '58']) }}" @class(['active' => $paperSize === '58'])>58 mm</a>
        <a href="{{ route('sales.receipt', ['sale' => $sale->id, 'size' => '80']) }}" @class(['active' => $paperSize === '80'])>80 mm</a>
        <a href="{{ route('sales.receipt', ['sale' => $sale->id, 'size' => 'a4']) }}" @class(['active' => $paperSize === 'a4'])>A4</a>
        <button type="button" onclick="window.print()">Cetak nota</button>
    </nav>

    <main class="receipt">
        @if ($sale->status === \App\Enums\SaleStatus::Cancelled)
            <div class="cancelled">TRANSAKSI DIBATALKAN</div>
        @endif

        <header class="receipt-header">
            @if ($logoUrl)
                <img class="logo" src="{{ $logoUrl }}" alt="Logo {{ $settings->store_name }}">
            @endif
            <h1>{{ $settings->store_name }}</h1>
            @if ($settings->address)<p>{{ $settings->address }}</p>@endif
            @if ($settings->phone)<p>{{ $settings->phone }}</p>@endif
        </header>

        <hr class="rule">
        <section class="meta" aria-label="Informasi transaksi">
            <div class="meta-row"><span>Invoice</span><strong>{{ $sale->invoice_number }}</strong></div>
            <div class="meta-row"><span>Tanggal</span><span>{{ $sale->transaction_date?->setTimezone($settings->timezone)->format('d/m/Y H:i') }}</span></div>
            <div class="meta-row"><span>Kasir</span><span>{{ $sale->cashier->name }}</span></div>
            @if ($sale->customer_name_snapshot)
                <div class="meta-row"><span>Pelanggan</span><span>{{ $sale->customer_name_snapshot }}</span></div>
            @endif
        </section>

        <hr class="rule">
        <table class="items">
            <caption class="screen-only">Rincian barang pada nota</caption>
            <thead><tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th><th scope="col" class="text-left">Barang</th><th scope="col" class="text-left">Harga</th></tr></thead>
            <tbody>
                @foreach ($sale->items as $item)
                    <tr><td class="px-4 py-3 text-left">{{ 1 + $loop->index }}</td>
                        <td>
                            <span class="item-name">{{ $item->item_name_snapshot }}</span>
                            <span class="item-meta">{{ $item->sku_snapshot }} · {{ $item->gold_purity_snapshot }} · {{ number_format((float) $item->weight_grams_snapshot, 3, ',', '.') }} g</span>
                            @if ($item->pricing_type_snapshot === 'per_gram' && $item->making_fee_snapshot > 0)
                                <span class="item-meta">Ongkos: Rp{{ number_format($item->making_fee_snapshot, 0, ',', '.') }}</span>
                            @endif
                            @if ($item->discount_amount > 0)
                                <span class="item-meta">Diskon barang: −Rp{{ number_format($item->discount_amount, 0, ',', '.') }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="item-meta">Harga</span>
                            <span>Rp{{ number_format($item->unit_price, 0, ',', '.') }}</span>
                            @if ($item->discount_amount > 0)
                                <span class="item-meta">Diskon −Rp{{ number_format($item->discount_amount, 0, ',', '.') }}</span>
                            @endif
                            <strong class="item-meta">Total Rp{{ number_format($item->subtotal, 0, ',', '.') }}</strong>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <hr class="rule">
        <section class="totals" aria-label="Ringkasan pembayaran">
            <div class="total-row"><span>Subtotal</span><span>Rp{{ number_format($sale->subtotal, 0, ',', '.') }}</span></div>
            @php($itemDiscountTotal = $sale->discount_amount - $sale->order_discount_amount)
            @if ($itemDiscountTotal > 0)
                <div class="total-row"><span>Diskon barang</span><span>−Rp{{ number_format($itemDiscountTotal, 0, ',', '.') }}</span></div>
            @endif
            @if ($sale->order_discount_amount > 0)
                <div class="total-row"><span>Diskon transaksi</span><span>−Rp{{ number_format($sale->order_discount_amount, 0, ',', '.') }}</span></div>
            @endif
            <div class="total-row grand-total"><span>Total</span><span>Rp{{ number_format($sale->grand_total, 0, ',', '.') }}</span></div>
            <div class="total-row"><span>Dibayar</span><span>Rp{{ number_format($sale->paid_amount, 0, ',', '.') }}</span></div>
            <div class="total-row"><span>Kembalian</span><span>Rp{{ number_format($sale->change_amount, 0, ',', '.') }}</span></div>
            <div class="total-row"><span>Metode</span><span>{{ $sale->payment?->payment_method->label() ?? '—' }}</span></div>
            <div class="total-row"><span>Status pembayaran</span><span>{{ $sale->status === \App\Enums\SaleStatus::Cancelled ? 'Dibatalkan' : 'Lunas' }}</span></div>
        </section>

        @if ($settings->receipt_footer)
            <footer class="footer">{{ $settings->receipt_footer }}</footer>
        @endif
    </main>
</body>
</html>
