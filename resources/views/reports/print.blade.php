<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report->title }} · Toko Emas</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; color: #18181b; background: #f4f4f5; font: 13px/1.45 Arial, sans-serif; }
        .toolbar { display: flex; justify-content: center; gap: 8px; margin-bottom: 16px; }
        .toolbar a, .toolbar button { min-height: 44px; border: 1px solid #a1a1aa; border-radius: 8px; padding: 10px 14px; color: #18181b; background: white; font: inherit; text-decoration: none; cursor: pointer; }
        main { max-width: 1100px; margin: 0 auto; padding: 28px; background: white; }
        h1 { margin: 0; font-size: 22px; }
        .meta { margin: 6px 0 22px; color: #52525b; }
        .summary { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; }
        .summary div { min-width: 180px; padding: 10px 12px; border: 1px solid #e4e4e7; border-radius: 8px; }
        .summary dt { color: #52525b; font-size: 11px; }
        .summary dd { margin: 4px 0 0; font-size: 15px; font-weight: 700; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { padding: 8px 10px; border: 1px solid #e4e4e7; text-align: left; vertical-align: top; }
        th:first-child { width: 1%; white-space: nowrap; }
        tbody td:first-child { white-space: nowrap; }
        thead { background: #f4f4f5; }
        tfoot { background: #fffbeb; font-weight: 700; }
        .empty { padding: 36px 12px; text-align: center; color: #52525b; }
        @page { size: A4 landscape; margin: 12mm; }
        @media print {
            body { padding: 0; background: white; }
            .screen-only { display: none !important; }
            main { max-width: none; padding: 0; }
            .table-wrap { overflow: visible; }
            table { break-inside: auto; }
            tr { break-inside: avoid; }
            thead { display: table-header-group; }
            tfoot { display: table-row-group; }
        }
    </style>
</head>
<body>
    <nav class="toolbar screen-only" aria-label="Kontrol laporan">
        <a href="{{ route('reports.index') }}">Kembali ke laporan</a>
        <button type="button" onclick="window.print()">Cetak laporan</button>
    </nav>
    <main>
        <header>
            <h1>{{ $report->title }}</h1>
            <p class="meta">{{ $report->snapshot ? 'Snapshot stok saat ini' : 'Periode '.$dateFrom->format('d/m/Y').' – '.$dateTo->format('d/m/Y') }} · Dicetak {{ $generatedAt->format('d/m/Y H:i') }} WIB</p>
        </header>
        @if ($report->summary !== [])
            <dl class="summary">
                @foreach ($report->summary as $summary)
                    <div><dt>{{ $summary['label'] }}</dt><dd><x-report-value :value="$summary['value']" :format="$summary['format']" /></dd></div>
                @endforeach
            </dl>
        @endif
        @if ($report->rows === [])
            <p class="empty">Tidak ada data pada periode ini.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>@foreach ($report->columns as $column)<th scope="col" class="text-left">{{ $column['label'] }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($report->rows as $row)
                            <tr><td class="px-4 py-3 text-left">{{ 1 + $loop->index }}</td>@foreach ($report->columns as $column)<td><x-report-value :value="$row[$column['key']] ?? null" :format="$column['format']" /></td>@endforeach</tr>
                        @endforeach
                    </tbody>
                    @if ($report->totals !== [])
                        <tfoot><tr><td class="px-4 py-3 text-left"></td>
                            @foreach ($report->columns as $column)
                                <td>@if ($loop->first) Total @elseif (array_key_exists($column['key'], $report->totals)) <x-report-value :value="$report->totals[$column['key']]" :format="$column['format']" /> @endif</td>
                            @endforeach
                        </tr></tfoot>
                    @endif
                </table>
            </div>
        @endif
    </main>
</body>
</html>
