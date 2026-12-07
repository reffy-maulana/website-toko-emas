<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label inventaris · {{ $settings->store_name }}</title>
    <style>
        @if ($layout === 'a4')
            @page { size: A4 portrait; margin: 0; }
        @else
            @page { size: {{ $settings->label_width_mm }}mm {{ $settings->label_height_mm }}mm; margin: 0; }
        @endif
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; background: #f4f4f5; font: 12px/1.2 Arial, sans-serif; }
        .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 8px; padding: 16px; }
        .toolbar a, .toolbar button { min-height: 44px; border: 1px solid #a1a1aa; border-radius: 8px; padding: 10px 14px; color: #18181b; background: white; font: inherit; text-decoration: none; cursor: pointer; }
        .sheet-page { display: grid; grid-template-columns: repeat({{ $columns }}, {{ $settings->label_width_mm }}mm); grid-template-rows: repeat({{ $rows }}, {{ $settings->label_height_mm }}mm); width: 210mm; height: 297mm; padding: {{ $settings->label_margin_top_mm }}mm {{ $settings->label_margin_right_mm }}mm {{ $settings->label_margin_bottom_mm }}mm {{ $settings->label_margin_left_mm }}mm; overflow: hidden; align-content: start; justify-content: start; background: white; }
        .thermal-page { display: flex; width: {{ $settings->label_width_mm }}mm; height: {{ $settings->label_height_mm }}mm; margin: 16px auto; align-items: stretch; background: white; }
        .label { display: flex; width: {{ $settings->label_width_mm }}mm; height: {{ $settings->label_height_mm }}mm; align-items: center; gap: 1mm; padding: {{ $settings->label_margin_top_mm }}mm {{ $settings->label_margin_right_mm }}mm {{ $settings->label_margin_bottom_mm }}mm {{ $settings->label_margin_left_mm }}mm; overflow: hidden; border: 1px dashed #a1a1aa; font-size: {{ $settings->label_font_size_pt }}pt; }
        .qr { flex: 0 0 auto; width: min(18mm, {{ $settings->label_height_mm - 4 }}mm); height: min(18mm, {{ $settings->label_height_mm - 4 }}mm); }
        .qr svg { display: block; width: 100%; height: 100%; shape-rendering: crispEdges; }
        .details { min-width: 0; display: grid; gap: .6mm; align-content: center; }
        .store { font-weight: 700; }
        .sku { font-family: monospace; font-weight: 700; overflow-wrap: anywhere; }
        .name { max-height: 2.4em; overflow: hidden; font-weight: 600; overflow-wrap: anywhere; }
        .meta { color: #27272a; }
        @media print {
            body { background: white; }
            .screen-only { display: none !important; }
            .sheet-page { margin: 0; break-after: page; }
            .sheet-page:last-child { break-after: auto; }
            .thermal-page { margin: 0; break-after: page; }
            .thermal-page:last-child { break-after: auto; }
            .label { border: 0; }
        }
        @media screen and (min-width: 600px) {
            .sheet-page, .thermal-page { box-shadow: 0 8px 24px rgb(24 24 27 / 10%); }
        }
    </style>
</head>
<body>
    <nav class="toolbar screen-only" aria-label="Pilihan label dan cetak">
        <a href="{{ request()->fullUrlWithQuery(['layout' => 'thermal']) }}" @class(['active' => $layout === 'thermal'])>Label per lembar</a>
        <a href="{{ request()->fullUrlWithQuery(['layout' => 'a4']) }}" @class(['active' => $layout === 'a4'])>Susunan label A4</a>
        <a href="{{ route('store-settings.calibration') }}">Kalibrasi printer</a>
        <button type="button" onclick="window.print()">Cetak {{ number_format($items->count(), 0, ',', '.') }} label</button>
    </nav>

    @if ($layout === 'a4')
        @foreach ($pages as $page)
            <main class="sheet-page">
                @foreach ($page as $item)
                    <article class="label" wire:key="label-{{ $item->id }}">
                        <div class="qr" role="img" aria-label="QR barang {{ $item->sku }}">{!! $qrCodes[$item->id] !!}</div>
                        <div class="details">
                            <span class="store">{{ $settings->store_name }}</span>
                            <span class="sku">{{ $item->sku }}</span>
                            <span class="name">{{ $item->name }}</span>
                            <span class="meta">{{ $item->goldPurity->name }} · {{ number_format((float) $item->weight_grams, 3, ',', '.') }} g</span>
                        </div>
                    </article>
                @endforeach
            </main>
        @endforeach
    @else
        @foreach ($items as $item)
            <main class="thermal-page">
                <article class="label">
                    <div class="qr" role="img" aria-label="QR barang {{ $item->sku }}">{!! $qrCodes[$item->id] !!}</div>
                    <div class="details">
                        <span class="store">{{ $settings->store_name }}</span>
                        <span class="sku">{{ $item->sku }}</span>
                        <span class="name">{{ $item->name }}</span>
                        <span class="meta">{{ $item->goldPurity->name }} · {{ number_format((float) $item->weight_grams, 3, ',', '.') }} g</span>
                    </div>
                </article>
            </main>
        @endforeach
    @endif
</body>
</html>
