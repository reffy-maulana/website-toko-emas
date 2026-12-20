@php
    $storeName = 'ANARA GOLD';
    $headerLogoUrl = asset('images/anara-gold-logo.png');
    $watermarkUrl = asset('images/anara-gold-mark-cream.png');
    $storeAddress = $settings->address ?: 'Jl. Pangeran Sogiri, RT.04/RW.03, Tanah Baru, Kec. Bogor Utara, Kota Bogor, Jawa Barat, 16154';
    $storePhone = $settings->phone ?: '0815-8611-6493';
    $storeTagline = $settings->receipt_tagline ?: 'AMAN - TRANSPARAN - HARGA TERBAIK';
    $storeInstagram = $settings->receipt_instagram ?: '@anaraagold';
    $purchaseNotesLines = collect(preg_split('/\r\n|\r|\n/', (string) ($settings->receipt_purchase_notes ?? '')))
        ->map(fn (string $line): string => trim($line))
        ->filter()
        ->values();
    if ($purchaseNotesLines->isEmpty()) {
        $purchaseNotesLines = collect([
            'Barang/emas yang dibeli telah diperiksa, dihitung dan disetujui oleh kedua belah pihak.',
            'Pembeli menyatakan bahwa transaksi ini dilakukan secara sukarela dan sudah sesuai dengan harga yang disepakati.',
            'Nota ini sebagai bukti pembelian yang sah.',
        ]);
    }
    $indonesianMonths = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $txDate = ($sale->transaction_date ?? now())->setTimezone($settings->timezone);
    $dateFormatted = $txDate->format('d').' '.$indonesianMonths[(int) $txDate->format('n')].' '.$txDate->format('Y');
    $minRows = max(4, $sale->items->count());
    $customerAddress = $sale->customer?->address ?? '';
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota Pembelian {{ $sale->invoice_number }}</title>
    @vite('resources/js/receipt-export.js')
    <style>
        @page { size: A4 portrait; margin: 0; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; color: #1d160e; background: #edeae4; font: 13px/1.4 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Arial, sans-serif; font-variant-numeric: lining-nums tabular-nums; }
        .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 8px; padding: 14px 16px 8px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif; }
        .toolbar a, .toolbar button { min-height: 42px; display: inline-flex; align-items: center; justify-content: center; gap: 6px; border: 1px solid #d6d3cd; border-radius: 8px; padding: 8px 14px; color: #181715; background: #fff; font: 500 13px/1 -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif; text-decoration: none; cursor: pointer; }
        .toolbar .btn-pdf { border-color: #c95816; background: #c95816; color: #fff; font-weight: 600; }
        .toolbar .btn-img { border-color: #9f7529; background: #fdf6e3; color: #5b3e0d; font-weight: 600; }
        .proof-panel { max-width: 794px; margin: 0 auto 12px; padding: 10px 16px; border: 1px solid #ddd6c7; border-radius: 10px; background: #fff; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif; font-size: 12px; }
        .proof-form { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .proof-form input[type="file"] { font: inherit; max-width: 230px; }
        .proof-form button { min-height: 36px; border: 1px solid #c95816; border-radius: 7px; padding: 6px 12px; background: #fff4eb; color: #9a3f0c; font: 600 12px/1 sans-serif; cursor: pointer; }
        .proof-toggle { display: inline-flex; align-items: center; gap: 6px; font-weight: 500; color: #181715; text-decoration: none; padding: 7px 10px; border: 1px solid #d6d3cd; border-radius: 7px; background: #fafafa; }
        .proof-status { max-width: 794px; margin: 0 auto 10px; padding: 8px 14px; border-radius: 8px; font: 500 12px/1.4 sans-serif; text-align: center; }
        .proof-ok { border: 1px solid #86efac; background: #f0fdf4; color: #166534; }
        .proof-err { border: 1px solid #fda4af; background: #fff1f2; color: #9f1239; }

        .sheet-wrap { overflow-x: auto; padding: 0 12px 28px; }
        .sheet {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            background:
                radial-gradient(circle at 20% 25%, rgba(214, 185, 128, 0.14), transparent 40%),
                radial-gradient(circle at 85% 60%, rgba(214, 185, 128, 0.12), transparent 42%),
                linear-gradient(160deg, #faf5ea 0%, #f5eee0 50%, #f8f2e6 100%);
            box-shadow: 0 12px 32px rgba(24, 20, 14, 0.16);
            overflow: hidden;
        }
        .sheet-watermark {
            position: absolute;
            top: 54%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 142mm;
            height: auto;
            opacity: 0.24;
            pointer-events: none;
            user-select: none;
            z-index: 0;
        }
        .hero, .hero-wave, .cancelled-stamp, .content, .sheet-footer {
            position: relative;
            z-index: 1;
        }
        .cancelled-stamp {
            margin: 6mm 10mm 0;
            border: 2px solid #be123c;
            padding: 2mm;
            color: #9f1239;
            background: #fff1f2;
            text-align: center;
            font: 700 14px/1.2 sans-serif;
            letter-spacing: 0.1em;
        }

        /* Header */
        .hero {
            position: relative;
            background: linear-gradient(180deg, #0b0a08 0%, #1a150f 75%, #241b10 100%);
            color: #f6dc9b;
            padding: 5.5mm 9mm 8mm;
        }
        .hero-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6mm;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 3.5mm;
            min-width: 0;
        }
        .brand-header-logo {
            height: 22mm;
            width: auto;
            max-width: 96mm;
            object-fit: contain;
            display: block;
        }
        .doc-title-box {
            text-align: right;
            flex-shrink: 0;
        }
        .doc-title {
            margin: 0;
            font: 700 20px/1.2 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Arial, sans-serif;
            letter-spacing: 0.04em;
            color: #fff8e8;
        }
        .doc-tagline {
            margin: 2mm 0 0;
            font: 600 9.5px/1.2 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Arial, sans-serif;
            letter-spacing: 0.06em;
            color: #ebd090;
        }
        .hero-address {
            margin: 2.5mm 0 0;
            padding-top: 2mm;
            border-top: 1px solid rgba(216, 180, 92, 0.35);
            text-align: center;
            font: 400 12px/1.35 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Arial, sans-serif;
            color: #f0e6cf;
        }
        .hero-wave {
            display: block;
            width: 100%;
            height: 7mm;
            background: #1a150f;
            margin-top: -1px;
        }

        /* Body */
        .content {
            flex: 1 0 auto;
            padding: 3mm 9mm 6mm;
            display: flex;
            flex-direction: column;
            gap: 4.5mm;
        }
        .date-row {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 3mm;
            font: 600 12px/1.2 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Arial, sans-serif;
            font-variant-numeric: lining-nums tabular-nums;
        }
        .date-pill {
            display: inline-flex;
            align-items: center;
            gap: 2mm;
            background: #f5eedf;
            border: 1px solid #d9c493;
            padding: 1.5mm 4mm;
        }
        .date-val {
            font-weight: 500;
            border-bottom: 1px solid #6b5630;
            padding: 0 2mm;
        }

        .sec-tab {
            display: inline-block;
            min-width: 68mm;
            padding: 1.4mm 4mm;
            background: linear-gradient(90deg, #dcb96a 0%, #ecd496 65%, #e2c278 100%);
            color: #241a0d;
            font: 700 10.5px/1.2 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Arial, sans-serif;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .sec-tab-wide { min-width: 98mm; }
        .sec-tab-center {
            display: block;
            width: 72mm;
            margin: 0 auto;
            text-align: center;
        }
        .cream-box {
            border: 1px solid #dccaa2;
            background: rgba(255, 250, 239, 0.85);
            padding: 3mm 4mm;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 28mm 4mm 1fr;
            row-gap: 2mm;
            font: 600 11.5px/1.38 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Arial, sans-serif;
            font-variant-numeric: lining-nums tabular-nums;
        }
        .info-val { font-weight: 500; }

        /* Table */
        .table-frame {
            border: 1px solid #dccaa2;
            background: rgba(255, 250, 239, 0.85);
            padding: 2mm;
        }
        table.gold-table {
            width: 100%;
            border-collapse: collapse;
            font: 400 11.5px/1.35 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Arial, sans-serif;
            font-variant-numeric: lining-nums tabular-nums;
        }
        table.gold-table thead th {
            background: linear-gradient(180deg, #f2ddaa 0%, #e4c47a 100%);
            border: 1px solid #5e4b2b;
            padding: 2mm 2.5mm;
            text-align: center;
            color: #21170a;
            font-weight: 700;
            font-size: 11px;
        }
        table.gold-table thead th small {
            display: block;
            font-weight: 400;
            font-size: 9px;
            margin-top: 0.5mm;
        }
        table.gold-table tbody td {
            border: 1px solid #5e4b2b;
            padding: 2.2mm 2.5mm;
            height: 8.5mm;
            vertical-align: middle;
        }
        .td-no { width: 11mm; text-align: center; font-weight: 600; }
        .td-kadar { width: 32mm; text-align: center; }
        .td-berat { width: 28mm; text-align: center; }
        .td-total { width: 38mm; text-align: right; font-variant-numeric: tabular-nums; }

        /* Photo slots */
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 3mm;
            margin-top: 1.5mm;
        }
        .photo-slot {
            aspect-ratio: 1 / 1;
            border: 1px solid #dccaa2;
            background: #f8f2e4;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5mm;
        }
        .photo-slot img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        /* Total + Notes row */
        .total-notes-row {
            display: grid;
            grid-template-columns: 1.2fr 0.95fr;
            gap: 5mm;
            align-items: start;
        }
        .total-box {
            border: 3px solid #e3c277;
            background: #fcf6e8;
            padding: 5mm 6mm;
            display: flex;
            align-items: baseline;
            gap: 4mm;
            min-height: 24mm;
        }
        .total-currency {
            font: 700 21px/1 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Arial, sans-serif;
            color: #1a140c;
        }
        .total-amount {
            font: 700 25px/1.1 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Arial, sans-serif;
            color: #110d07;
            font-variant-numeric: lining-nums tabular-nums;
            border-bottom: 1.5px dotted #2c2214;
            padding-bottom: 1.5mm;
            flex: 1;
        }
        .notes-box {
            border: 1px solid #dccaa2;
            background: #fbf6eb;
            padding: 3mm 4mm;
            font: 400 9.5px/1.45 -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            color: #2b2217;
        }
        .notes-box ol {
            margin: 0;
            padding-left: 4.5mm;
        }
        .notes-box li { margin-bottom: 1.2mm; }
        .notes-box li:last-child { margin-bottom: 0; }

        /* Signatures */
        .sig-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 5mm;
            width: 122mm;
            margin: 1mm auto 0;
        }
        .sig-box {
            border: 1px solid #dccaa2;
            background: #fbf6eb;
            padding: 2.5mm 4mm 3.5mm;
            text-align: center;
            height: 30mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            font-size: 10.5px;
        }
        .sig-line {
            color: #2b2217;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            font-size: 10px;
        }

        /* Footer */
        .sheet-footer {
            background: #0e0b08;
            padding: 3mm 9mm;
            margin-top: auto;
        }
        .footer-bar {
            background: #3d2e1b;
            border-radius: 999px;
            padding: 2.2mm 7mm;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 4mm;
            color: #f6e7c4;
            font: 500 10.5px/1.2 -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
        }
        .footer-sep { opacity: 0.45; }
        .footer-item { display: inline-flex; align-items: center; gap: 1.5mm; white-space: nowrap; }

        @media print {
            body { background: #fff; }
            .screen-only { display: none !important; }
            .sheet-wrap { padding: 0; overflow: visible; }
            .sheet { width: 210mm; height: 297mm; min-height: 297mm; box-shadow: none; margin: 0; }
        }
    </style>
</head>
<body>
    <nav class="toolbar screen-only" aria-label="Pilihan unduh nota pembelian">
        <button type="button" class="btn-pdf" onclick="window.downloadReceiptAsPdf('#receipt-sheet', 'nota-pembelian-{{ $sale->invoice_number }}.pdf', this)">Unduh Nota</button>
        <button type="button" class="btn-img" onclick="window.downloadReceiptAsImage('#receipt-sheet', 'nota-pembelian-{{ $sale->invoice_number }}.png', this)">Unduh Gambar (PNG)</button>
    </nav>

    <div class="proof-panel screen-only" aria-label="Opsi lampiran bukti foto">
        <form class="proof-form" method="POST" action="{{ route('sales.proof.store', $sale) }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="size" value="{{ $paperSize }}">
            <label for="proof-photo-input" style="font-weight:600;">{{ $hasProof ? 'Ganti bukti foto:' : 'Lampirkan bukti foto:' }}</label>
            <input id="proof-photo-input" type="file" name="proof_photo" accept="image/jpeg,image/png,image/webp" required>
            <button type="submit">Unggah ke nota</button>
        </form>
        @if ($hasProof)
            <a class="proof-toggle" href="{{ route('sales.receipt', ['sale' => $sale->id, 'size' => $paperSize, 'proof' => $showProof ? '0' : '1']) }}">
                {{ $showProof ? '✓ Bukti foto ditampilkan (klik untuk sembunyikan)' : 'Tampilkan bukti foto di nota' }}
            </a>
        @endif
    </div>

    @if (session('proof_status'))
        <div class="proof-status proof-ok screen-only" role="status">{{ session('proof_status') }}</div>
    @endif
    @error('proof_photo')
        <div class="proof-status proof-err screen-only" role="alert">{{ $message }}</div>
    @enderror

    <div class="sheet-wrap">
        <main id="receipt-sheet" class="sheet">
            <img class="sheet-watermark" src="{{ $watermarkUrl }}" alt="" aria-hidden="true">
            <header class="hero">
                <div class="hero-inner">
                    <div class="brand">
                        <img class="brand-header-logo" src="{{ $headerLogoUrl }}" alt="ANARA GOLD">
                    </div>
                    <div class="doc-title-box">
                        <h2 class="doc-title">BUKTI TRANSAKSI<br>PEMBELIAN EMAS</h2>
                        <p class="doc-tagline">{{ $storeTagline }}</p>
                    </div>
                </div>
                <p class="hero-address">{{ $storeAddress }}</p>
            </header>
            <svg class="hero-wave" viewBox="0 0 1200 40" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0,18 Q280,45 600,18 T1200,18 L1200,40 L0,40 Z" fill="#faf5ea" />
            </svg>

            @if ($sale->status === \App\Enums\SaleStatus::Cancelled)
                <div class="cancelled-stamp">TRANSAKSI DIBATALKAN</div>
            @endif

            <div class="content">
                <div class="date-row">
                    <span class="muted" style="font:500 10.5px/1 'Segoe UI',-apple-system,BlinkMacSystemFont,'Helvetica Neue',Arial,sans-serif;font-variant-numeric:lining-nums tabular-nums;color:#5d4a2b;">{{ $sale->invoice_number }}</span>
                    <div class="date-pill">
                        <span>Tanggal :</span>
                        <span class="date-val">{{ $dateFormatted }}</span>
                    </div>
                </div>

                <section>
                    <div class="sec-tab">1. DATA PEMBELI</div>
                    <div class="cream-box">
                        <div class="info-grid">
                            <span>NAMA</span><span>:</span><span class="info-val">{{ $sale->customer_name_snapshot ?: '—' }}</span>
                            <span>No. HP</span><span>:</span><span class="info-val">{{ $sale->customer_phone_snapshot ?: '—' }}</span>
                            <span>ALAMAT</span><span>:</span><span class="info-val">{{ $customerAddress ?: '—' }}</span>
                        </div>
                    </div>
                </section>

                <section>
                    <div class="sec-tab sec-tab-wide">2. RINCIAN EMAS YANG DIBELI</div>
                    <div class="table-frame">
                        <table class="gold-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Jenis Emas<small>(Cincin/Gelang/Kalung/dll)</small></th>
                                    <th>Kadar<small>(Karat / %)</small></th>
                                    <th>Berat<small>(gram)</small></th>
                                    <th>Total Harga<small>(Rp)</small></th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($row = 0; $row < $minRows; $row++)
                                    @php($item = $sale->items->get($row))
                                    <tr>
                                        <td class="td-no">{{ $row + 1 }}</td>
                                        <td>{{ $item ? $item->item_name_snapshot.($item->quantity > 1 ? ' ('.$item->quantity.' '.($item->unit_snapshot ?: 'pcs').')' : '') : '' }}</td>
                                        <td class="td-kadar">{{ $item?->gold_purity_snapshot ?? '' }}</td>
                                        <td class="td-berat">{{ $item ? number_format((float) $item->weight_grams_snapshot * max(1, (int) $item->quantity), 3, ',', '.') : '' }}</td>
                                        <td class="td-total">{{ $item ? number_format($item->subtotal, 0, ',', '.') : '' }}</td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>
                </section>

                <section>
                    <div class="sec-tab sec-tab-wide">3. GAMBAR / SKETSA EMAS</div>
                    <div class="photo-grid">
                        @for ($slot = 0; $slot < 4; $slot++)
                            <div class="photo-slot">
                                @if (isset($photoSlots[$slot]))
                                    <img src="{{ $photoSlots[$slot] }}" alt="Foto emas {{ $slot + 1 }}">
                                @endif
                            </div>
                        @endfor
                    </div>
                </section>

                <section class="total-notes-row">
                    <div>
                        <div class="sec-tab">4. TOTAL PEMBELIAN</div>
                        <div class="total-box">
                            <span class="total-currency">Rp</span>
                            <span class="total-amount">{{ number_format($sale->grand_total, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div>
                        <div class="sec-tab">5. CATATAN</div>
                        <div class="notes-box">
                            <ol>
                                @foreach ($purchaseNotesLines as $noteLine)
                                    <li>{{ $noteLine }}</li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </section>

                <section>
                    <div class="sec-tab sec-tab-center">6. TANDA TANGAN</div>
                    <div class="sig-grid">
                        <div class="sig-box">
                            <span>Pembeli</span>
                            <span class="sig-line">(....................................)</span>
                        </div>
                        <div class="sig-box">
                            <span>Petugas {{ $storeName }}</span>
                            <span class="sig-line">(....................................)</span>
                        </div>
                    </div>
                </section>
            </div>

            <footer class="sheet-footer">
                <div class="footer-bar">
                    <span class="footer-item">Thank You For Your Business.</span>
                    <span class="footer-sep">|</span>
                    <span class="footer-item">{{ $storePhone }}</span>
                    <span class="footer-sep">|</span>
                    <span class="footer-item">{{ $storeInstagram }}</span>
                </div>
                @if ($settings->receipt_footer)
                    <p style="margin:2mm 0 0;text-align:center;color:#e6d5b2;font:400 9.5px/1.3 -apple-system,BlinkMacSystemFont,'Segoe UI',Arial,sans-serif;white-space:pre-line;">{{ $settings->receipt_footer }}</p>
                @endif
            </footer>
        </main>
    </div>
</body>
</html>
