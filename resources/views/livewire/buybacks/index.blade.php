<div class="w-full space-y-6">
    {{-- Page header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Jual emas (Buyback)</flux:heading>
            <flux:subheading>Catat pembelian emas dari pelanggan beserta lampiran bukti jual.</flux:subheading>
        </div>
        <flux:button variant="primary" class="min-h-11 w-full sm:w-auto shrink-0" wire:click="openCreateModal">Catat buyback</flux:button>
    </header>

    {{-- Summary cards --}}
    <section aria-label="Ringkasan buyback" class="grid gap-3 sm:grid-cols-3 sm:gap-4">
        <article class="app-surface pos-card p-4">
            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Jumlah transaksi</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white">{{ number_format($summaryCount, 0, ',', '.') }}</p>
        </article>
        <article class="app-surface pos-card p-4">
            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Total berat dibeli</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white">{{ $summaryWeight }} <span class="text-base font-medium text-zinc-500 dark:text-zinc-400">g</span></p>
        </article>
        <article class="app-surface pos-card p-4">
            <p class="text-xs font-medium text-orange-700 dark:text-orange-400">Total nilai dibayarkan</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white">Rp{{ number_format($summaryAmount, 0, ',', '.') }}</p>
        </article>
    </section>

    {{-- Full-width filter bar --}}
    <section aria-label="Filter transaksi buyback" class="app-surface pos-card p-3.5 sm:p-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.4fr)_12rem_10.5rem_10.5rem_auto] lg:items-end">
            <flux:input wire:model.live.debounce.300ms="search" label="Cari buyback" placeholder="No. buyback, penjual, atau barang..." />
            <flux:select wire:model.live="paymentMethodFilter" label="Metode">
                <option value="">Semua metode</option>
                @foreach ($paymentMethods as $method)
                    <option value="{{ $method->value }}">{{ $method->label() }}</option>
                @endforeach
            </flux:select>
            <flux:input type="date" wire:model.live="dateFrom" label="Dari tanggal" />
            <flux:input type="date" wire:model.live="dateTo" label="Sampai tanggal" />
            <flux:button variant="outline" class="min-h-11 w-full lg:w-auto" wire:click="clearFilters">Reset</flux:button>
        </div>
    </section>

    <p wire:loading.delay wire:target="search,paymentMethodFilter,dateFrom,dateTo" role="status" class="text-sm text-zinc-500 dark:text-zinc-400">Memuat data buyback...</p>

    {{-- Mobile & Tablet portrait card list (zero horizontal scroll) --}}
    <div class="grid gap-3 sm:grid-cols-2 md:hidden" aria-label="Daftar transaksi buyback">
        @forelse ($buybacks as $buyback)
            <article wire:key="buyback-card-{{ $buyback->id }}" class="app-surface pos-card flex flex-col gap-3 p-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold tabular-nums text-zinc-600 dark:text-zinc-300">{{ $buyback->buyback_number }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $buyback->transaction_date->format('d/m/Y H:i') }}</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-medium text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">{{ $buyback->payment_method->label() }}</span>
                </div>

                <div class="space-y-1 border-t border-zinc-200 pt-2.5 text-sm dark:border-zinc-700">
                    <p class="font-semibold text-zinc-950 dark:text-zinc-50">{{ $buyback->seller_name }}@if ($buyback->seller_phone) <span class="font-normal text-zinc-500 dark:text-zinc-400">· {{ $buyback->seller_phone }}</span>@endif</p>
                    <p class="text-zinc-700 dark:text-zinc-200">{{ $buyback->item_name }} · {{ $buyback->gold_purity_snapshot }} · <span class="tabular-nums">{{ number_format((float) $buyback->weight_grams, 3, ',', '.') }} g</span></p>
                </div>

                <div class="flex items-baseline justify-between gap-2 border-t border-zinc-200 pt-2.5 dark:border-zinc-700">
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Total dibayarkan</span>
                    <span class="text-base font-semibold tabular-nums text-zinc-950 dark:text-white">Rp{{ number_format($buyback->total_amount, 0, ',', '.') }}</span>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <flux:button size="sm" variant="outline" class="min-h-11 w-full" wire:click="openDetailModal({{ $buyback->id }})">Detail</flux:button>
                    <flux:button size="sm" variant="primary" class="min-h-11 w-full" wire:click="openReceiptPreview({{ $buyback->id }})">Unduh Nota</flux:button>
                </div>
            </article>
        @empty
            <div class="app-surface pos-card px-5 py-10 text-center sm:col-span-2">
                <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $search !== '' || $paymentMethodFilter !== '' || $dateFrom !== '' || $dateTo !== '' ? 'Transaksi buyback tidak ditemukan.' : 'Belum ada transaksi buyback.' }}</p>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $search !== '' || $paymentMethodFilter !== '' || $dateFrom !== '' || $dateTo !== '' ? 'Ubah atau reset filter pencarian.' : 'Klik Catat buyback untuk merekam pembelian emas dari pelanggan.' }}</p>
            </div>
        @endforelse
    </div>

    {{-- Tablet landscape & Desktop table --}}
    <div class="pos-card hidden overflow-x-auto rounded-xl bg-white md:block dark:bg-zinc-900" role="region" aria-label="Tabel riwayat buyback" tabindex="0">
        <flux:table class="w-full min-w-[860px] text-start text-sm !table-auto dark:text-zinc-100">
            <caption class="sr-only">Daftar transaksi pembelian emas dari pelanggan</caption>
            <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left font-medium">No.</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Nomor</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Tanggal</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Penjual</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Barang &amp; kadar</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Berat</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Total dibayarkan</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Bukti</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($buybacks as $buyback)
                    <tr wire:key="buyback-{{ $buyback->id }}" class="bg-white hover:bg-zinc-50/70 dark:bg-zinc-900 dark:hover:bg-zinc-800/70">
                        <td class="px-4 py-3 text-left tabular-nums">{{ $buybacks->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 text-xs font-medium tabular-nums">{{ $buyback->buyback_number }}</td>
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $buyback->transaction_date->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $buyback->seller_name }}</p>
                            @if ($buyback->seller_phone)
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $buyback->seller_phone }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $buyback->item_name }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $buyback->gold_purity_snapshot }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ number_format((float) $buyback->weight_grams, 3, ',', '.') }} g</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <p class="font-semibold tabular-nums text-zinc-950 dark:text-white">Rp{{ number_format($buyback->total_amount, 0, ',', '.') }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $buyback->payment_method->label() }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <a
                                href="{{ route('buybacks.proof', $buyback) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 items-center text-sm font-medium text-orange-700 underline underline-offset-4 hover:text-orange-900 dark:text-orange-400 dark:hover:text-orange-200"
                            >
                                {{ $buyback->isProofImage() ? 'Foto' : 'PDF' }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-left">
                            <div class="flex flex-wrap gap-2">
                                <flux:button size="sm" variant="outline" class="min-h-10" wire:click="openDetailModal({{ $buyback->id }})">Detail</flux:button>
                                <flux:button size="sm" variant="primary" class="min-h-10" wire:click="openReceiptPreview({{ $buyback->id }})">Unduh Nota</flux:button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-10 text-left">
                            <p class="font-medium">{{ $search !== '' || $paymentMethodFilter !== '' || $dateFrom !== '' || $dateTo !== '' ? 'Transaksi buyback tidak ditemukan.' : 'Belum ada transaksi buyback.' }}</p>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $search !== '' || $paymentMethodFilter !== '' || $dateFrom !== '' || $dateTo !== '' ? 'Ubah atau reset filter pencarian.' : 'Klik Catat buyback untuk merekam pembelian emas dari pelanggan beserta bukti jualnya.' }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </flux:table>
    </div>

    @if ($buybacks->hasPages())
        {{ $buybacks->links() }}
    @endif

    {{-- Create Buyback modal --}}
    <flux:modal wire:model="showCreateModal" class="w-full max-w-[calc(100vw-2rem)] md:w-4xl lg:w-5xl">
        <div class="max-h-[calc(100dvh-4rem)] space-y-5 overflow-y-auto pe-1">
            <div>
                <flux:heading size="lg">Catat transaksi buyback</flux:heading>
                <flux:subheading>Isi data penjual, detail emas, dan unggah bukti jual.</flux:subheading>
            </div>

            <form wire:submit="save" class="space-y-5">
                <div class="grid gap-5 md:grid-cols-2 md:items-start">
                    {{-- Left column: Seller & payment info --}}
                    <div class="space-y-4">
                        <flux:select wire:model.live="customerId" label="Pelanggan terdaftar (opsional)">
                            <option value="">Penjual umum / belum terdaftar</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }} ({{ $customer->customer_code }})</option>
                            @endforeach
                        </flux:select>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:input wire:model="sellerName" label="Nama penjual" placeholder="Nama lengkap penjual" required />
                            <flux:input wire:model="sellerPhone" label="Nomor HP (opsional)" placeholder="Mis. 081234567890" />
                        </div>

                        <flux:input wire:model="sellerIdentityNumber" label="Nomor KTP / identitas (opsional)" placeholder="NIK atau nomor identitas lain" />

                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:select wire:model="paymentMethod" label="Metode pembayaran keluar" required>
                                @foreach ($paymentMethods as $method)
                                    <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                @endforeach
                            </flux:select>
                            <flux:input wire:model="referenceNumber" label="Nomor referensi / nota lama (opsional)" placeholder="No. transfer atau no. nota" />
                        </div>

                        <flux:input type="datetime-local" wire:model="transactionDate" label="Waktu transaksi" required />

                        <flux:textarea wire:model="notes" label="Catatan (opsional)" rows="3" maxlength="1000" placeholder="Kondisi barang, kelengkapan surat, atau keterangan lain" />
                    </div>

                    {{-- Right column: Gold item details & proof upload --}}
                    <div class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:input wire:model="itemName" label="Nama / jenis emas" placeholder="Mis. Cincin emas polos, Antam 5g" required />
                            <flux:select wire:model="goldPurityId" label="Kadar emas" required>
                                <option value="">Pilih kadar</option>
                                @foreach ($purities as $purity)
                                    <option value="{{ $purity->id }}">{{ $purity->name }}</option>
                                @endforeach
                            </flux:select>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:input type="number" min="0.001" max="9999999.999" step="0.001" wire:model.live.debounce.250ms="weightGrams" label="Berat emas (gram)" placeholder="Mis. 2.500" required />
                            <div
                                x-data="rupiahInput(@js((string) $pricePerGram), (raw) => $wire.set('pricePerGram', raw))"
                                class="grid gap-2"
                            >
                                <label for="buyback-price-per-gram" class="text-sm font-medium leading-tight text-zinc-800 dark:text-zinc-100">Harga beli per gram (Rupiah)</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm font-medium text-zinc-500 dark:text-zinc-400">Rp</span>
                                    <input
                                        id="buyback-price-per-gram"
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        required
                                        x-model="display"
                                        x-on:input="handleInput($event)"
                                        x-on:blur="commit()"
                                        x-on:keydown.enter.prevent="commit(); $el.blur()"
                                        placeholder="Mis. 1.450.000"
                                        class="min-h-10 w-full rounded-lg border border-zinc-200 bg-white py-2 pr-3 pl-9 text-sm tabular-nums text-zinc-900 shadow-xs outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-50"
                                    />
                                </div>
                                @error('pricePerGram') <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 text-sm dark:border-zinc-700 dark:bg-zinc-800" aria-live="polite">
                            <span class="text-zinc-600 dark:text-zinc-300">Total dibayarkan:</span>
                            @if ($estimatedTotal !== null)
                                <span class="ms-1 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">Rp{{ number_format($estimatedTotal, 0, ',', '.') }}</span>
                            @else
                                <span class="ms-1 text-zinc-500 dark:text-zinc-400">Lengkapi berat &amp; harga per gram.</span>
                            @endif
                        </div>

                        <div>
                            <label for="buyback-proof-file" class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-100">Bukti jual (wajib)</label>
                            <flux:input id="buyback-proof-file" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" wire:model="proofFile" required />
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Format JPG, PNG, WebP, atau PDF; maksimal 5 MB. Foto otomatis dikompres agar hemat penyimpanan.</p>
                            @error('proofFile') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror

                            <p wire:loading wire:target="proofFile" role="status" class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Mengunggah file bukti jual...</p>

                            @if ($proofFile)
                                <div class="mt-3 rounded-lg border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-700 dark:bg-zinc-800">
                                    @if ($proofFile->isPreviewable())
                                        <img src="{{ $proofFile->temporaryUrl() }}" alt="Pratinjau bukti jual" class="mx-auto max-h-44 rounded-md object-contain" />
                                    @else
                                        <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $proofFile->getClientOriginalName() }}</p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Dokumen siap diunggah ({{ number_format($proofFile->getSize() / 1024, 1, ',', '.') }} KB)</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 pt-4 sm:flex-row sm:justify-end dark:border-zinc-700">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="$set('showCreateModal', false)">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="save,proofFile">Simpan buyback</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- Detail Buyback modal --}}
    <flux:modal wire:model="showDetailModal" class="md:w-2xl">
        @if ($selectedBuyback)
            <div class="max-h-[calc(100dvh-4rem)] space-y-5 overflow-y-auto pe-1">
                <div>
                    <flux:heading size="lg">Detail buyback {{ $selectedBuyback->buyback_number }}</flux:heading>
                    <flux:subheading>{{ $selectedBuyback->transaction_date->format('d/m/Y H:i') }} · Dicatat oleh {{ $selectedBuyback->handler->name }}</flux:subheading>
                </div>

                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">Penjual</dt>
                        <dd class="mt-0.5 font-medium text-zinc-900 dark:text-zinc-100">{{ $selectedBuyback->seller_name }}</dd>
                        @if ($selectedBuyback->seller_phone)
                            <dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedBuyback->seller_phone }}</dd>
                        @endif
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">Identitas / pelanggan</dt>
                        <dd class="mt-0.5 font-medium text-zinc-900 dark:text-zinc-100">
                            {{ $selectedBuyback->seller_identity_number ?: ($selectedBuyback->customer?->customer_code ?? 'Tidak dicatat') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">Barang &amp; kadar</dt>
                        <dd class="mt-0.5 font-medium text-zinc-900 dark:text-zinc-100">{{ $selectedBuyback->item_name }}</dd>
                        <dd class="text-zinc-600 dark:text-zinc-300">{{ $selectedBuyback->gold_purity_snapshot }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">Berat &amp; harga beli</dt>
                        <dd class="mt-0.5 font-medium tabular-nums text-zinc-900 dark:text-zinc-100">{{ number_format((float) $selectedBuyback->weight_grams, 3, ',', '.') }} g</dd>
                        <dd class="tabular-nums text-zinc-600 dark:text-zinc-300">Rp{{ number_format($selectedBuyback->price_per_gram, 0, ',', '.') }} / gram</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">Total dibayarkan</dt>
                        <dd class="mt-0.5 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">Rp{{ number_format($selectedBuyback->total_amount, 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">Metode pembayaran</dt>
                        <dd class="mt-0.5 font-medium text-zinc-900 dark:text-zinc-100">{{ $selectedBuyback->payment_method->label() }}</dd>
                        @if ($selectedBuyback->reference_number)
                            <dd class="text-zinc-600 dark:text-zinc-300">Ref: {{ $selectedBuyback->reference_number }}</dd>
                        @endif
                    </div>
                </dl>

                @if ($selectedBuyback->notes)
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                        <p class="font-medium text-zinc-900 dark:text-zinc-100">Catatan</p>
                        <p class="mt-1 whitespace-pre-line text-zinc-700 dark:text-zinc-200">{{ $selectedBuyback->notes }}</p>
                    </div>
                @endif

                <div class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Lampiran bukti jual</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $selectedBuyback->proof_original_name }} ({{ number_format($selectedBuyback->proof_size_bytes / 1024, 1, ',', '.') }} KB)</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <flux:button size="sm" variant="primary" class="min-h-11" wire:click="openReceiptPreview({{ $selectedBuyback->id }})">Unduh Nota</flux:button>
                            <flux:button size="sm" variant="outline" class="min-h-11" :href="route('buybacks.proof', $selectedBuyback)" target="_blank" rel="noopener noreferrer">Buka</flux:button>
                            <flux:button size="sm" variant="outline" class="min-h-11" :href="route('buybacks.proof', ['buyback' => $selectedBuyback, 'download' => 1])">Unduh</flux:button>
                        </div>
                    </div>

                    @if ($selectedBuyback->isProofImage())
                        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-zinc-50 p-2 dark:border-zinc-700 dark:bg-zinc-800">
                            <img
                                src="{{ route('buybacks.proof', $selectedBuyback) }}"
                                alt="Bukti jual {{ $selectedBuyback->buyback_number }}"
                                class="mx-auto max-h-80 rounded object-contain"
                            />
                        </div>
                    @endif
                </div>

                <div class="flex justify-end pt-2">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeDetailModal">Tutup</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- Buyback Receipt Preview modal --}}
    <flux:modal wire:model="showReceiptModal" class="w-full max-w-[calc(100vw-2rem)] md:w-5xl">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">Preview nota penjualan (Buyback)</flux:heading>
                <flux:subheading>No. Buyback {{ $previewBuybackNumber }} — unduh file PDF untuk dicetak mandiri.</flux:subheading>
            </div>

            @if ($previewBuybackId !== null)
                <div class="overflow-hidden rounded-lg border border-zinc-300 bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900">
                    <iframe
                        id="buyback-receipt-preview-frame"
                        src="{{ route('buybacks.receipt', $previewBuybackId) }}"
                        title="Preview Nota Buyback {{ $previewBuybackNumber }}"
                        class="h-[68vh] w-full bg-white"
                    ></iframe>
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeReceiptPreview">Tutup</flux:button>
                    <div class="flex flex-wrap gap-2">
                        <flux:button :href="route('buybacks.receipt', $previewBuybackId)" target="_blank" rel="noopener" variant="outline" class="min-h-11">Buka tab baru</flux:button>
                        <flux:button
                            type="button"
                            variant="primary"
                            class="min-h-11"
                            x-on:click="document.getElementById('buyback-receipt-preview-frame')?.contentWindow?.downloadReceiptAsPdf?.('#buyback-receipt-sheet', 'nota-penjualan-{{ $previewBuybackNumber }}.pdf', $el)"
                        >
                            Unduh Nota
                        </flux:button>
                    </div>
                </div>
            @endif
        </div>
    </flux:modal>
</div>
