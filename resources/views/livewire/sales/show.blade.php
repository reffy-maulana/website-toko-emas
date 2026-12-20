<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Transaksi {{ $sale->invoice_number }}</flux:heading>
            <flux:subheading>{{ $sale->transaction_date?->format('d/m/Y H:i') ?? 'Belum ada tanggal transaksi' }} · {{ $sale->cashier->name }}</flux:subheading>
        </div>
        <div class="flex flex-col gap-2 sm:flex-row">
            @can('print-receipts')
                @if (in_array($sale->status, [\App\Enums\SaleStatus::Completed, \App\Enums\SaleStatus::Cancelled], true))
                    <flux:button :href="route('sales.receipt', $sale->id)" target="_blank" rel="noopener" class="min-h-11">Cetak nota</flux:button>
                @endif
            @endcan
            <flux:button variant="outline" class="min-h-11" :href="route('sales.history')" wire:navigate>Kembali ke riwayat</flux:button>
            @can('cancel-sales')
                @if ($sale->status === \App\Enums\SaleStatus::Completed)
                    <flux:button variant="danger" class="min-h-11" wire:click="openCancelForm">Batalkan transaksi</flux:button>
                @endif
            @endcan
        </div>
    </header>

    @error('sale') <p role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">{{ $message }}</p> @enderror

    @if ($sale->status === \App\Enums\SaleStatus::Cancelled)
        <section class="rounded-xl border border-rose-300 bg-rose-50 p-4 dark:border-rose-800 dark:bg-rose-950">
            <h2 class="font-semibold text-rose-950 dark:text-rose-100">Transaksi dibatalkan</h2>
            <p class="mt-1 text-sm text-rose-900 dark:text-rose-200">{{ $sale->cancellation_reason }}</p>
            <p class="mt-2 text-xs text-rose-900 dark:text-rose-200">Dana dikonfirmasi telah dikembalikan dan barang dikonfirmasi telah diterima kembali pada {{ $sale->cancelled_at->format('d/m/Y H:i') }}.</p>
        </section>
    @endif

    <section class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <section class="rounded-xl border border-zinc-200 bg-white shadow-sm p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="font-semibold">Pelanggan</h2>
                <p class="mt-2 font-medium">{{ $sale->customer_name_snapshot ?: 'Transaksi tamu' }}</p>
                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $sale->customer_phone_snapshot ?: 'Tanpa nomor telepon' }}</p>
            </section>

            <section class="space-y-4">
                <h2 class="font-semibold">Barang transaksi</h2>
                <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel barang transaksi" tabindex="0">
                    <flux:table class="w-full min-w-[820px] text-start text-sm !table-auto dark:text-zinc-100">
                        <caption class="sr-only">Barang pada invoice {{ $sale->invoice_number }}</caption>
                        <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                            <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                                <th scope="col" class="text-left px-4 py-3 font-medium">Barang</th>
                                <th scope="col" class="text-left px-4 py-3 font-medium">Kadar / berat</th>
                                <th scope="col" class="text-left px-4 py-3 text-left font-medium">Harga</th>
                                <th scope="col" class="text-left px-4 py-3 text-left font-medium">Diskon</th>
                                <th scope="col" class="text-left px-4 py-3 text-left font-medium">Subtotal</th>
                                @if ($canViewCosts)
                                    <th scope="col" class="text-left px-4 py-3 text-left font-medium">Biaya perolehan</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @foreach ($sale->items as $item)
                                <tr wire:key="sale-item-{{ $item->id }}" class="bg-white dark:bg-zinc-800"><td class="px-4 py-3 text-left">{{ 1 + $loop->index }}</td>
                                    <td class="px-4 py-3"><span class="text-xs">{{ $item->sku_snapshot }}</span><p class="mt-1 font-medium">{{ $item->item_name_snapshot }} @if($item->quantity > 1)<span class="text-xs font-normal text-zinc-600 dark:text-zinc-300">({{ $item->quantity }} {{ $item->unit_snapshot }})</span>@endif</p></td>
                                    <td class="px-4 py-3">{{ $item->gold_purity_snapshot }}<p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">{{ number_format((float) $item->weight_grams_snapshot, 3, ',', '.') }} g</p></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-left">Rp{{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-left">Rp{{ number_format($item->discount_amount, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-left">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                    @if ($canViewCosts)
                                        <td class="whitespace-nowrap px-4 py-3 text-left">Rp{{ number_format($item->purchase_cost_snapshot, 0, ',', '.') }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </flux:table>
                </div>
            </section>
        </div>

        <aside class="h-fit space-y-5 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">Ringkasan pembayaran</h2>
                <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium dark:bg-zinc-800">{{ $sale->status->label() }}</span>
            </div>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-3"><dt>Subtotal</dt><dd>Rp{{ number_format($sale->subtotal, 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3"><dt>Diskon</dt><dd>−Rp{{ number_format($sale->discount_amount, 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3 border-t border-zinc-200 pt-3 text-base font-semibold dark:border-zinc-700"><dt>Total</dt><dd>Rp{{ number_format($sale->grand_total, 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3"><dt>Dibayar</dt><dd>Rp{{ number_format($sale->paid_amount, 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3"><dt>Kembalian</dt><dd>Rp{{ number_format($sale->change_amount, 0, ',', '.') }}</dd></div>
            </dl>
            @if ($sale->payment)
                <div class="border-t border-zinc-200 pt-4 text-sm dark:border-zinc-700">
                    <p class="font-medium">{{ $sale->payment->payment_method->label() }}</p>
                    <p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $sale->payment->paid_at->format('d/m/Y H:i') }}</p>
                    @if ($sale->payment->reference_number)
                        <p class="mt-1 break-all text-zinc-600 dark:text-zinc-300">Referensi: {{ $sale->payment->reference_number }}</p>
                    @endif
                </div>
            @endif
            @if ($sale->notes)
                <div class="border-t border-zinc-200 pt-4 text-sm dark:border-zinc-700">
                    <p class="font-medium">Catatan transaksi</p>
                    <p class="mt-1 whitespace-pre-line">{{ $sale->notes }}</p>
                </div>
            @endif
        </aside>
    </section>

    @can('cancel-sales')
        <flux:modal wire:model="showCancelModal" class="md:w-xl">
            <div class="max-h-[calc(100dvh-4rem)] space-y-6 overflow-y-auto">
                <div>
                    <flux:heading size="lg">Batalkan transaksi</flux:heading>
                    <flux:subheading>Catatan pembayaran tetap tersimpan. Barang akan dikembalikan ke stok tersedia.</flux:subheading>
                </div>
                <form wire:submit="cancelSale" class="space-y-4">
                    <flux:textarea wire:model="cancellationReason" label="Alasan pembatalan" placeholder="Tuliskan alasan pembatalan transaksi" rows="3" maxlength="2000" required />
                    <flux:checkbox wire:model="refundConfirmed" label="Saya sudah memproses pengembalian dana secara manual." />
                    <flux:checkbox wire:model="itemsReturned" label="Saya sudah menerima kembali barang dalam kondisi layak jual." />
                    @error('refundConfirmed') <p role="alert" class="text-sm text-red-700 dark:text-red-300">Konfirmasi pengembalian dana wajib dicentang.</p> @enderror
                    @error('itemsReturned') <p role="alert" class="text-sm text-red-700 dark:text-red-300">Konfirmasi penerimaan barang wajib dicentang.</p> @enderror
                    @error('cancellationConfirmation') <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror

                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                        <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeCancelForm">Kembali</flux:button>
                        <flux:button type="submit" variant="danger" class="min-h-11" wire:loading.attr="disabled" wire:target="cancelSale">Konfirmasi pembatalan</flux:button>
                    </div>
                </form>
            </div>
        </flux:modal>
    @endcan
</div>
