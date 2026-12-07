<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kalibrasi printer</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #18181b; background: #f4f4f5; font: 14px/1.45 Arial, sans-serif; }
        .toolbar { display: flex; justify-content: center; padding: 16px; }
        .toolbar button { min-height: 44px; border: 1px solid #a16207; border-radius: 8px; padding: 10px 16px; background: #fefce8; font: inherit; cursor: pointer; }
        .sheet { width: 190mm; min-height: 277mm; margin: 0 auto 24px; padding: 8mm; background: white; }
        h1 { margin: 0 0 2mm; font-size: 20px; }
        .muted { color: #52525b; }
        .sample { display: flex; width: {{ $settings->label_width_mm }}mm; height: {{ $settings->label_height_mm }}mm; margin: 10mm 0; align-items: center; gap: 1mm; padding: {{ $settings->label_margin_top_mm }}mm {{ $settings->label_margin_right_mm }}mm {{ $settings->label_margin_bottom_mm }}mm {{ $settings->label_margin_left_mm }}mm; border: 1px dashed #111; font-size: {{ $settings->label_font_size_pt }}pt; }
        .sample-qr { display: grid; width: min(18mm, {{ $settings->label_height_mm - 4 }}mm); height: min(18mm, {{ $settings->label_height_mm - 4 }}mm); place-items: center; border: 1px solid #111; font-size: 7pt; }
        .ruler-x { position: relative; width: 100mm; height: 8mm; margin: 12mm 0 8mm; border-top: 1px solid #111; }
        .ruler-x::before, .ruler-x::after { position: absolute; top: -2mm; width: 1px; height: 4mm; background: #111; content: ''; }
        .ruler-x::before { left: 0; }
        .ruler-x::after { right: 0; }
        .ruler-y { display: inline-block; width: 8mm; height: 100mm; margin: 0 8mm 0 0; vertical-align: middle; border-left: 1px solid #111; }
        .ruler-y::before, .ruler-y::after { display: block; width: 4mm; height: 1px; background: #111; content: ''; }
        .ruler-y::after { margin-top: calc(100mm - 1px); }
        .screen-note { max-width: 80ch; }
        @media print { body { background: white; } .screen-only { display: none !important; } .sheet { width: auto; min-height: 0; margin: 0; padding: 0; } }
    </style>
</head>
<body>
    <nav class="toolbar screen-only"><button type="button" onclick="window.print()">Cetak halaman kalibrasi</button></nav>
    <main class="sheet">
        <h1>Uji ukuran cetak</h1>
        <p class="muted">Toko: {{ $settings->store_name }} · Label {{ $settings->label_width_mm }} × {{ $settings->label_height_mm }} mm</p>
        <p class="screen-note">Cetak pada ukuran asli (100%), tanpa “fit to page”. Ukur garis mendatar dan tegak; masing-masing harus 100 mm. Kotak berikut mengikuti ukuran label yang tersimpan.</p>

        <div class="ruler-x" aria-hidden="true"></div>
        <p>Garis mendatar: 100 mm</p>
        <div class="ruler-y" aria-hidden="true"></div><span>Garis tegak: 100 mm</span>

        <section class="sample" aria-label="Contoh label sesuai pengaturan">
            <div class="sample-qr">QR</div>
            <div><strong>{{ $settings->store_name }}</strong><br>SKU-TEST-0001<br>Emas 22K · 2,350 g</div>
        </section>
        <p class="muted">Jika ukuran tidak sesuai, periksa skala cetak browser dan ukuran kertas pada driver printer.</p>
    </main>
</body>
</html>
