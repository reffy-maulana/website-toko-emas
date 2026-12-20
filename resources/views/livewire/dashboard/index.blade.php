<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Ringkasan toko</flux:heading>
            <flux:subheading>Angka penjualan memakai transaksi selesai.</flux:subheading>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-live-clock />
            @can('create-sales')
                <flux:button variant="primary" class="min-h-11" :href="route('sales.pos')" wire:navigate>Buat transaksi</flux:button>
            @endcan
            @can('view-operational-reports')
                <flux:button variant="outline" class="min-h-11" :href="route('reports.index')" wire:navigate>Buka laporan</flux:button>
            @endcan
        </div>
    </header>

    <section aria-label="Ringkasan hari ini" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-orange-200 bg-white p-4 shadow-xs dark:border-orange-500/30 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-medium text-orange-700 dark:text-orange-400">Omzet hari ini</p>
                <span class="rounded-full bg-orange-50 px-2 py-0.5 text-xs font-medium text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">Hari ini</span>
            </div>
            <p class="mt-2 text-2xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white">Rp{{ number_format($todayRevenue, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-300">Total bersih setelah diskon</p>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white shadow-sm p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-300">Transaksi hari ini</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ number_format($todayTransactions, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Transaksi lunas dan selesai</p>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white shadow-sm p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-300">Barang tersedia</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white">{{ number_format($availableItems, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Total unit aktif siap dijual</p>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white shadow-sm p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-300">Berat emas tersedia</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white">{{ number_format($availableGoldWeight, 3, ',', '.') }} <span class="text-base font-medium">g</span></p>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Total berat × qty stok aktif</p>
        </article>
        @if ($todayBuybackTotal !== null)
            <article class="rounded-2xl border border-zinc-200 bg-white shadow-sm p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-300">Buyback hari ini</p>
                <p class="mt-2 text-2xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white">Rp{{ number_format($todayBuybackTotal, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ number_format($todayBuybackCount ?? 0, 0, ',', '.') }} transaksi pembelian balik</p>
            </article>
        @endif
        @if ($monthlyGrossProfit !== null)
            <article class="rounded-2xl border border-zinc-200 bg-white shadow-sm p-4 dark:border-zinc-700 dark:bg-zinc-900 sm:col-span-2 xl:col-span-1">
                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-300">Laba kotor bulan ini</p>
                <p class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">Rp{{ number_format($monthlyGrossProfit, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Omzet bersih dikurangi biaya historis</p>
            </article>
        @endif
    </section>

    <section class="grid grid-cols-[minmax(0,1fr)] gap-4 xl:grid-cols-[minmax(0,1.5fr)_minmax(18rem,1fr)]">
        <article class="min-w-0 rounded-2xl border border-zinc-200 bg-white shadow-sm p-4 dark:border-zinc-700 dark:bg-zinc-900 sm:p-5">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-zinc-950 dark:text-white">Omzet 7 hari terakhir</h2>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Dikelompokkan menurut tanggal transaksi.</p>
                </div>
                <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-medium text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">Rupiah</span>
            </div>
            <div class="max-w-full overflow-x-auto" role="region" aria-label="Grafik omzet, geser untuk melihat seluruh data" tabindex="0">
                <div x-data="salesTrendChart(@js($chartLabels), @js($chartRevenues))" class="h-64 min-w-[36rem] sm:h-72">
                    <canvas x-ref="canvas" role="img" aria-label="Grafik omzet harian selama tujuh hari terakhir"></canvas>
                </div>
            </div>
            <div class="sr-only">
            <table>
                <caption>Data grafik omzet tujuh hari terakhir</caption>
                <thead><tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th><th scope="col" class="text-left">Tanggal</th><th scope="col" class="text-left">Omzet</th></tr></thead>
                <tbody>
                    @foreach ($chartLabels as $index => $label)
                        <tr><td class="px-4 py-3 text-left">{{ 1 + $loop->index }}</td><th scope="row" class="text-left">{{ $label }}</th><td>Rp{{ number_format($chartRevenues[$index], 0, ',', '.') }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </article>

        <article class="rounded-2xl border border-zinc-200 bg-white shadow-sm p-4 dark:border-zinc-700 dark:bg-zinc-900 sm:p-5">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">Transaksi terbaru</h2>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Enam penjualan terakhir yang selesai.</p>
            </div>
            @if ($recentSales->isEmpty())
                <div class="rounded-xl border border-dashed border-zinc-300 px-4 py-8 text-center dark:border-zinc-700">
                    <p class="font-medium text-zinc-800 dark:text-zinc-100">Belum ada penjualan selesai.</p>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Transaksi yang sudah dibayar akan muncul di sini.</p>
                </div>
            @else
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($recentSales as $sale)
                        <li wire:key="dashboard-sale-{{ $sale->id }}" class="flex flex-wrap items-start justify-between gap-x-3 gap-y-1 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <flux:link class="font-medium text-zinc-950 underline decoration-zinc-300 underline-offset-4 hover:decoration-orange-600 dark:text-white dark:hover:decoration-orange-400" href="{{ route('sales.show', $sale->id) }}" wire:navigate>{{ $sale->invoice_number }}</flux:link>
                                <p class="mt-1 truncate text-sm text-zinc-600 dark:text-zinc-300">{{ $sale->customer_name_snapshot ?: 'Pelanggan umum' }}</p>
                                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $sale->transaction_date?->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · {{ $sale->cashier->name }}</p>
                            </div>
                            <strong class="whitespace-nowrap text-sm text-zinc-950 dark:text-white">Rp{{ number_format($sale->grand_total, 0, ',', '.') }}</strong>
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>
    </section>
</div>
