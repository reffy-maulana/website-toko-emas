<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">{{ $customer->name }}</flux:heading>
            <flux:subheading>{{ $customer->customer_code }} · {{ $customer->phone ?: 'Tanpa nomor telepon' }}</flux:subheading>
        </div>
        <flux:button variant="outline" class="min-h-11" :href="route('customers.index')" wire:navigate>Kembali ke pelanggan</flux:button>
    </header>

    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <article class="rounded-xl border border-zinc-200 bg-white shadow-sm p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <p class="text-sm text-zinc-600 dark:text-zinc-300">Pembelian selesai</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums">{{ number_format($completedTransactions, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-xl border border-zinc-200 bg-white shadow-sm p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <p class="text-sm text-zinc-600 dark:text-zinc-300">Total pembelian</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums">Rp{{ number_format($totalPurchaseValue, 0, ',', '.') }}</p>
        </article>
        @if ($canViewBuybacks)
            <article class="rounded-xl border border-zinc-200 bg-white shadow-sm p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-sm text-zinc-600 dark:text-zinc-300">Transaksi jual balik</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums">{{ number_format($buybackCount, 0, ',', '.') }}</p>
            </article>
            <article class="rounded-xl border border-zinc-200 bg-white shadow-sm p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-sm text-zinc-600 dark:text-zinc-300">Total buyback</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums">Rp{{ number_format($buybackTotal, 0, ',', '.') }}</p>
            </article>
        @endif
    </section>

    <section class="grid gap-6 xl:grid-cols-[20rem_minmax(0,1fr)]">
        <article class="h-fit space-y-4 rounded-xl border border-zinc-200 bg-white shadow-sm p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="font-semibold">Informasi kontak</h2>
            <div>
                <p class="text-sm text-zinc-600 dark:text-zinc-300">Nomor telepon</p>
                <p class="mt-1">{{ $customer->phone ?: '—' }}</p>
            </div>
            <div>
                <p class="text-sm text-zinc-600 dark:text-zinc-300">Alamat</p>
                <p class="mt-1 whitespace-pre-line">{{ $customer->address ?: '—' }}</p>
            </div>
            <div>
                <p class="text-sm text-zinc-600 dark:text-zinc-300">Catatan</p>
                <p class="mt-1 whitespace-pre-line">{{ $customer->notes ?: '—' }}</p>
            </div>
        </article>

        <section class="space-y-4">
            <div>
                <flux:heading level="2" size="lg">Riwayat pembelian</flux:heading>
                <flux:subheading>Hanya transaksi yang selesai dihitung dalam ringkasan pelanggan.</flux:subheading>
            </div>
            <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel riwayat pembelian pelanggan" tabindex="0">
                <flux:table class="w-full min-w-[680px] text-start text-sm !table-auto dark:text-zinc-100">
                    <caption class="sr-only">Riwayat pembelian {{ $customer->name }}</caption>
                    <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                        <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                            <th scope="col" class="text-left px-4 py-3 font-medium">Tanggal</th>
                            <th scope="col" class="text-left px-4 py-3 font-medium">Invoice</th>
                            <th scope="col" class="text-left px-4 py-3 font-medium">Barang</th>
                            <th scope="col" class="text-left px-4 py-3 font-medium">Kasir</th>
                            <th scope="col" class="text-left px-4 py-3 text-left font-medium">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse ($sales as $sale)
                            <tr wire:key="customer-sale-{{ $sale->id }}" class="bg-white dark:bg-zinc-800"><td class="px-4 py-3 text-left">{{ $sales->firstItem() + $loop->index }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $sale->transaction_date->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3"><flux:link href="{{ route('sales.show', $sale->id) }}" wire:navigate class="text-xs tabular-nums underline underline-offset-4">{{ $sale->invoice_number }}</flux:link></td>
                                <td class="px-4 py-3">{{ number_format($sale->items_count, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">{{ $sale->cashier->name }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-left">Rp{{ number_format($sale->grand_total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-left text-zinc-600 dark:text-zinc-300">Belum ada transaksi selesai.</td></tr>
                        @endforelse
                    </tbody>
                </flux:table>
            </div>
            @if ($sales->hasPages())
                {{ $sales->links() }}
            @endif

            @if ($canViewBuybacks)
                <div class="space-y-4 pt-4">
                    <div>
                        <flux:heading level="2" size="lg">Riwayat jual balik (Buyback)</flux:heading>
                        <flux:subheading>Daftar emas pribadi yang dijual kembali oleh pelanggan ini ke toko.</flux:subheading>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel riwayat buyback pelanggan" tabindex="0">
                        <flux:table class="w-full min-w-[680px] text-start text-sm !table-auto dark:text-zinc-100">
                            <caption class="sr-only">Riwayat buyback {{ $customer->name }}</caption>
                            <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left font-medium">No.</th>
                                    <th scope="col" class="px-4 py-3 text-left font-medium">Tanggal</th>
                                    <th scope="col" class="px-4 py-3 text-left font-medium">No. Buyback</th>
                                    <th scope="col" class="px-4 py-3 text-left font-medium">Barang</th>
                                    <th scope="col" class="px-4 py-3 text-left font-medium">Berat</th>
                                    <th scope="col" class="px-4 py-3 text-left font-medium">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                                @forelse ($buybacks as $buyback)
                                    <tr wire:key="customer-buyback-{{ $buyback->id }}" class="bg-white dark:bg-zinc-800">
                                        <td class="px-4 py-3 text-left tabular-nums">{{ 1 + $loop->index }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $buyback->transaction_date->format('d/m/Y H:i') }}</td>
                                        <td class="px-4 py-3 text-xs font-medium tabular-nums">{{ $buyback->buyback_number }}</td>
                                        <td class="px-4 py-3">{{ $buyback->item_name }} · {{ $buyback->gold_purity_snapshot }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ number_format((float) $buyback->weight_grams, 3, ',', '.') }} g</td>
                                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">Rp{{ number_format($buyback->total_amount, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-4 py-8 text-left text-zinc-600 dark:text-zinc-300">Belum ada transaksi jual balik (buyback).</td></tr>
                                @endforelse
                            </tbody>
                        </flux:table>
                    </div>
                </div>
            @endif
        </section>
    </section>
</div>
