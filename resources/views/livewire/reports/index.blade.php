<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Laporan toko</flux:heading>
            <flux:subheading>Gunakan rentang maksimal 366 hari. Transaksi batal tidak masuk omzet.</flux:subheading>
        </div>
        <flux:button variant="outline" class="min-h-11" :href="route('dashboard')" wire:navigate>Kembali ke dashboard</flux:button>
    </header>

    <section aria-label="Filter laporan" class="space-y-4 rounded-2xl border border-zinc-200 bg-white shadow-sm p-4 dark:border-zinc-700 dark:bg-zinc-900 sm:p-5">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <flux:select wire:model="reportType" label="Jenis laporan">
                @foreach ($reportTypes as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endforeach
            </flux:select>
            <flux:input type="date" wire:model="dateFrom" label="Tanggal mulai" />
            <flux:input type="date" wire:model="dateTo" label="Tanggal akhir" />
            @if ($showGrouping)
                <flux:select wire:model="grouping" label="Kelompok periode">
                    <option value="day">Harian</option>
                    <option value="week">Mingguan</option>
                    <option value="month">Bulanan</option>
                </flux:select>
            @endif
        </div>
        @if (in_array($reportType, ['inventory-by-category', 'inventory-by-purity'], true))
            <p class="text-sm text-zinc-600 dark:text-zinc-300">Laporan inventaris menampilkan posisi stok saat ini; tanggal tidak mengubah hasilnya.</p>
        @endif
        @error('reportType') <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
        @error('dateFrom') <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
        @error('dateTo') <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
        @error('grouping') <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
        <div class="flex flex-wrap gap-2">
            <flux:button variant="primary" class="min-h-11" wire:click="applyFilters">Tampilkan laporan</flux:button>
            <flux:button variant="outline" class="min-h-11" wire:click="clearFilters">Atur ulang</flux:button>
            @if ($report)
                <flux:button variant="outline" class="min-h-11" :href="route('reports.export', ['type' => $reportType, 'from' => $dateFrom, 'to' => $dateTo, 'grouping' => $grouping])">Unduh CSV</flux:button>
                <flux:button variant="outline" class="min-h-11" :href="route('reports.print', ['type' => $reportType, 'from' => $dateFrom, 'to' => $dateTo, 'grouping' => $grouping])" target="_blank" rel="noopener">Cetak laporan</flux:button>
            @endif
        </div>
    </section>

    @if ($report)
        @if ($report->summary !== [])
            <section aria-label="Ringkasan laporan" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($report->summary as $summary)
                    <article wire:key="report-summary-{{ $loop->index }}" class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-300">{{ $summary['label'] }}</p>
                        <p class="mt-2 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white"><x-report-value :value="$summary['value']" :format="$summary['format']" /></p>
                    </article>
                @endforeach
            </section>
        @endif

        <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <header class="flex flex-col gap-1 border-b border-zinc-200 px-4 py-4 sm:px-5 dark:border-zinc-700">
                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ $report->title }}</h2>
                <p class="text-sm text-zinc-600 dark:text-zinc-300">
                    @if ($report->snapshot)
                        Snapshot stok saat ini
                    @else
                        {{ \Carbon\CarbonImmutable::parse($dateFrom)->format('d/m/Y') }} – {{ \Carbon\CarbonImmutable::parse($dateTo)->format('d/m/Y') }}
                    @endif
                </p>
            </header>
            @if ($report->rows === [])
                <div class="px-4 py-10 text-center sm:px-5">
                    <p class="font-medium text-zinc-800 dark:text-zinc-100">Belum ada data pada periode ini.</p>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Pilih rentang tanggal lain untuk melihat laporan.</p>
                </div>
            @else
                <div class="max-w-full overflow-x-auto" role="region" aria-label="Tabel laporan" tabindex="0">
                    <flux:table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700 !table-auto dark:text-zinc-100">
                        <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                            <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                                @foreach ($report->columns as $column)
                                    <th scope="col" class="text-left whitespace-nowrap px-4 py-3 font-semibold sm:px-5">{{ $column['label'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($report->rows as $rowIndex => $row)
                                <tr wire:key="report-row-{{ $rowIndex }}" class="text-zinc-800 dark:text-zinc-100"><td class="px-4 py-3 text-left">{{ (($report->currentPage - 1) * $report->perPage) + 1 + $loop->index }}</td>
                                    @foreach ($report->columns as $column)
                                        <td class="whitespace-nowrap px-4 py-3 sm:px-5"><x-report-value :value="$row[$column['key']] ?? null" :format="$column['format']" /></td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        @if ($report->totals !== [])
                            <tfoot class="border-t border-zinc-200 bg-orange-50/70 font-semibold text-zinc-950 dark:border-zinc-700 dark:bg-orange-500/10 dark:text-white">
                                <tr><td class="px-4 py-3 text-left"></td>
                                    @foreach ($report->columns as $column)
                                        <td class="whitespace-nowrap px-4 py-3 sm:px-5">
                                            @if ($loop->first)
                                                Total
                                            @elseif (array_key_exists($column['key'], $report->totals))
                                                <x-report-value :value="$report->totals[$column['key']]" :format="$column['format']" />
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        @endif
                    </flux:table>
                </div>
                @if ($report->rowCount > $report->perPage)
                    @php($firstRow = (($report->currentPage - 1) * $report->perPage) + 1)
                    @php($lastRow = min($report->currentPage * $report->perPage, $report->rowCount))
                    @php($lastPage = (int) ceil($report->rowCount / $report->perPage))
                    <nav class="flex flex-col gap-3 border-t border-zinc-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700" aria-label="Halaman laporan">
                        <p class="text-sm text-zinc-600 dark:text-zinc-300">Menampilkan {{ number_format($firstRow, 0, ',', '.') }}–{{ number_format($lastRow, 0, ',', '.') }} dari {{ number_format($report->rowCount, 0, ',', '.') }} baris</p>
                        <div class="flex gap-2">
                            <flux:button variant="outline" class="min-h-11" wire:click="previousPage" :disabled="$report->currentPage <= 1">Sebelumnya</flux:button>
                            <flux:button variant="outline" class="min-h-11" wire:click="nextPage" :disabled="$report->currentPage >= $lastPage">Berikutnya</flux:button>
                        </div>
                    </nav>
                @endif
            @endif
        </section>
    @else
        <div class="rounded-2xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-950 dark:border-orange-500/30 dark:bg-orange-500/10 dark:text-orange-100" role="status">
            Periksa jenis laporan dan rentang tanggal. Maksimum rentang yang bisa diproses adalah 366 hari.
        </div>
    @endif
</div>
