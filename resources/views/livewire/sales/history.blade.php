<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Riwayat transaksi</flux:heading>
            <flux:subheading>Telusuri transaksi selesai dan yang dibatalkan.</flux:subheading>
        </div>
        <flux:button variant="primary" class="min-h-11" :href="route('sales.pos')" wire:navigate>Buat transaksi</flux:button>
    </header>

    <section aria-label="Filter transaksi" class="grid gap-4 rounded-xl border border-zinc-200 bg-white shadow-sm p-4 sm:grid-cols-2 xl:grid-cols-4 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:input wire:model.live.debounce.300ms="search" label="Cari transaksi" placeholder="Nomor invoice atau nama pelanggan" />
        <flux:select wire:model.live="statusFilter" label="Status">
            <option value="">Semua status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}">{{ $status->label() }}</option>
            @endforeach
        </flux:select>
        <flux:input type="date" wire:model.live="dateFrom" label="Tanggal mulai" />
        <div class="flex items-end gap-2">
            <flux:input type="date" wire:model.live="dateTo" label="Tanggal sampai" />
            <flux:button variant="outline" class="min-h-11 shrink-0" wire:click="clearFilters">Reset</flux:button>
        </div>
    </section>

    <p wire:loading.delay wire:target="search,statusFilter,dateFrom,dateTo" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Memuat transaksi...</p>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel riwayat transaksi" tabindex="0">
        <flux:table class="w-full min-w-[840px] text-start text-sm !table-auto dark:text-zinc-100">
            <caption class="sr-only">Daftar riwayat transaksi</caption>
            <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Invoice</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Tanggal</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Pelanggan</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Kasir</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Status</th>
                    <th scope="col" class="text-left px-4 py-3 text-left font-medium">Total</th>
                    <th scope="col" class="text-left px-4 py-3 text-left font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($sales as $sale)
                    <tr wire:key="sale-{{ $sale->id }}" class="bg-white dark:bg-zinc-800"><td class="px-4 py-3 text-left">{{ $sales->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 text-xs font-medium tabular-nums">{{ $sale->invoice_number }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $sale->transaction_date->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $sale->customer_name_snapshot ?: 'Tamu' }}</td>
                        <td class="px-4 py-3">{{ $sale->cashier->name }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100' => $sale->status === \App\Enums\SaleStatus::Completed,
                                'bg-rose-100 text-rose-900 dark:bg-rose-900 dark:text-rose-100' => $sale->status === \App\Enums\SaleStatus::Cancelled,
                            ])>{{ $sale->status->label() }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-left">Rp{{ number_format($sale->grand_total, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-left">
                            <div class="flex flex-wrap items-center gap-2">
                                @can('print-receipts')
                                    <flux:button size="sm" variant="outline" class="min-h-10" wire:click="openReceiptPreview({{ $sale->id }})">Unduh Nota</flux:button>
                                @endcan
                                <flux:button size="sm" class="min-h-10" :href="route('sales.show', $sale->id)" wire:navigate>Detail</flux:button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-left">
                            <p class="font-medium">{{ $search !== '' || $statusFilter !== '' || $dateFrom !== '' || $dateTo !== '' ? 'Transaksi tidak ditemukan.' : 'Belum ada transaksi selesai.' }}</p>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $search !== '' || $statusFilter !== '' || $dateFrom !== '' || $dateTo !== '' ? 'Ubah filter pencarian.' : 'Transaksi yang selesai akan muncul di sini.' }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </flux:table>
    </div>

    @if ($sales->hasPages())
        {{ $sales->links() }}
    @endif

    @can('print-receipts')
        <flux:modal wire:model="showReceiptModal" class="w-full max-w-[calc(100vw-2rem)] md:w-5xl">
            <div class="space-y-4">
                <div>
                    <flux:heading size="lg">Preview nota penjualan</flux:heading>
                    <flux:subheading>Invoice {{ $previewInvoiceNumber }} — cetak atau simpan sebagai PDF.</flux:subheading>
                </div>

                @if ($previewSaleId !== null)
                    <div class="overflow-hidden rounded-lg border border-zinc-300 bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900">
                        <iframe
                            id="history-receipt-preview-frame"
                            src="{{ route('sales.receipt', $previewSaleId) }}"
                            title="Preview Nota Penjualan {{ $previewInvoiceNumber }}"
                            class="h-[68vh] w-full bg-white"
                        ></iframe>
                    </div>

                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeReceiptPreview">Tutup</flux:button>
                        <div class="flex flex-wrap gap-2">
                            <flux:button :href="route('sales.receipt', $previewSaleId)" target="_blank" rel="noopener" variant="outline" class="min-h-11">Buka tab baru</flux:button>
                            <flux:button
                                type="button"
                                variant="primary"
                                class="min-h-11"
                                x-on:click="document.getElementById('history-receipt-preview-frame')?.contentWindow?.downloadReceiptAsPdf?.('#receipt-sheet', 'nota-pembelian-{{ $previewInvoiceNumber }}.pdf', $el)"
                            >
                                Unduh Nota
                            </flux:button>
                        </div>
                    </div>
                @endif
            </div>
        </flux:modal>
    @endcan
</div>
