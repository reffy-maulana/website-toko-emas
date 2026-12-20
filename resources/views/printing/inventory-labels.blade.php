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
        body { margin: 0; color: #11100f; background: #f4f3f1; font: 12px/1.2 -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif; }
        .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 8px; padding: 16px; }
        .toolbar a, .toolbar button { min-height: 44px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #d6d3cd; border-radius: 8px; padding: 10px 14px; color: #181715; background: #ffffff; font: inherit; font-weight: 500; text-decoration: none; cursor: pointer; }
        .toolbar .active { border-color: #c95816; background: #fff4eb; color: #9a3f0c; font-weight: 600; }
        .toolbar .btn-print { border-color: #c95816; background: #c95816; color: #ffffff; font-weight: 600; }
        .sheet-page { display: grid; grid-template-columns: repeat({{ $columns }}, {{ $settings->label_width_mm }}mm); grid-template-rows: repeat({{ $rows }}, {{ $settings->label_height_mm }}mm); width: 210mm; height: 297mm; margin: 0 auto 20px; padding: {{ $settings->label_margin_top_mm }}mm {{ $settings->label_margin_right_mm }}mm {{ $settings->label_margin_bottom_mm }}mm {{ $settings->label_margin_left_mm }}mm; overflow: hidden; align-content: start; justify-content: start; background: #ffffff; }
        .thermal-page { display: flex; width: {{ $settings->label_width_mm }}mm; height: {{ $settings->label_height_mm }}mm; margin: 16px auto; align-items: stretch; background: #ffffff; }
        .label { display: flex; width: {{ $settings->label_width_mm }}mm; height: {{ $settings->label_height_mm }}mm; align-items: center; gap: 1.5mm; padding: {{ $settings->label_margin_top_mm }}mm {{ $settings->label_margin_right_mm }}mm {{ $settings->label_margin_bottom_mm }}mm {{ $settings->label_margin_left_mm }}mm; overflow: hidden; border: 1px dashed #a3a09a; font-size: {{ $settings->label_font_size_pt }}pt; line-height: 1.2; }
        .qr { flex: 0 0 auto; width: min(18mm, max(8mm, {{ $settings->label_height_mm - $settings->label_margin_top_mm - $settings->label_margin_bottom_mm }}mm)); height: min(18mm, max(8mm, {{ $settings->label_height_mm - $settings->label_margin_top_mm - $settings->label_margin_bottom_mm }}mm)); }
        .qr svg { display: block; width: 100%; height: 100%; shape-rendering: crispEdges; }
        .details { min-width: 0; flex: 1 1 auto; display: grid; gap: .5mm; align-content: center; }
        .store { font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sku { font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Helvetica Neue', Arial, sans-serif; font-weight: 700; overflow-wrap: anywhere; }
        .name { max-height: 2.4em; overflow: hidden; font-weight: 600; overflow-wrap: anywhere; }
        .meta { color: #3d3b38; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        @media print {
            body { background: #ffffff; }
            .screen-only { display: none !important; }
            .sheet-page { margin: 0; break-after: page; box-shadow: none; }
            .sheet-page:last-child { break-after: auto; }
            .thermal-page { margin: 0; break-after: page; box-shadow: none; }
            .thermal-page:last-child { break-after: auto; }
            .label { border: 0; }
        }
        @media screen and (min-width: 600px) {
            .sheet-page, .thermal-page { box-shadow: 0 8px 24px rgb(24 23 21 / 8%); }
        }
    </style>
</head>
<body>
    <nav class="toolbar screen-only" aria-label="Pilihan label dan cetak">
        <a href="{{ request()->fullUrlWithQuery(['layout' => 'thermal']) }}" @class(['active' => $layout === 'thermal'])>Label per lembar</a>
        <a href="{{ request()->fullUrlWithQuery(['layout' => 'a4']) }}" @class(['active' => $layout === 'a4'])>Susunan label A4</a>
        <a href="{{ route('store-settings.calibration') }}">Kalibrasi printer</a>
        <button type="button" class="btn-print" onclick="window.print()">Cetak {{ number_format($items->count(), 0, ',', '.') }} label</button>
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
