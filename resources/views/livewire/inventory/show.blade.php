<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Detail barang</flux:heading>
            <flux:subheading>{{ $item->sku }} · {{ $item->name }}</flux:subheading>
        </div>
        <div class="flex flex-col gap-2 sm:flex-row">
            @can('print-qr-labels')
                <flux:button class="min-h-11" :href="route('inventory.labels.single', $item->id)" target="_blank" rel="noopener">Cetak label</flux:button>
            @endcan
            <flux:button variant="outline" class="min-h-11" :href="route('inventory.index')" wire:navigate>Kembali ke inventaris</flux:button>
        </div>
    </header>

    <section class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6 rounded-xl border border-zinc-200 bg-white shadow-sm p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="font-mono text-sm font-semibold">{{ $item->sku }}</p>
                    <h2 class="mt-1 text-xl font-semibold text-zinc-950 dark:text-zinc-50">{{ $item->name }}</h2>
                </div>
                <span class="rounded-full bg-zinc-100 px-3 py-1 text-sm font-medium dark:bg-zinc-800">{{ $item->status->label() }}</span>
            </div>

            <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Kategori</dt><dd class="mt-1 font-medium">{{ $item->category->name }}</dd></div>
                <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Kadar emas</dt><dd class="mt-1 font-medium">{{ $item->goldPurity->name }}</dd></div>
                <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Pemasok</dt><dd class="mt-1 font-medium">{{ $item->supplier?->name ?? '—' }}</dd></div>
                <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Berat</dt><dd class="mt-1 font-medium">{{ number_format((float) $item->weight_grams, 3, ',', '.') }} gram</dd></div>
                <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Metode harga</dt><dd class="mt-1 font-medium">{{ $item->pricing_type->label() }}</dd></div>
                <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Harga jual saat ini</dt><dd class="mt-1 font-medium">{{ $currentSellingPrice === null ? 'Belum tersedia' : 'Rp'.number_format($currentSellingPrice, 0, ',', '.') }}</dd></div>
                @if ($item->pricing_type === \App\Enums\InventoryPricingType::Fixed)
                    <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Harga tetap</dt><dd class="mt-1 font-medium">Rp{{ number_format((int) $item->fixed_selling_price, 0, ',', '.') }}</dd></div>
                @else
                    <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Ongkos pembuatan</dt><dd class="mt-1 font-medium">Rp{{ number_format($item->making_fee, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Override harga total</dt><dd class="mt-1 font-medium">{{ $item->total_selling_price_override === null ? '—' : 'Rp'.number_format($item->total_selling_price_override, 0, ',', '.') }}</dd></div>
                @endif
                @if ($isOwner)
                    <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Biaya perolehan</dt><dd class="mt-1 font-medium">{{ $item->purchase_cost === null ? 'Belum diisi' : 'Rp'.number_format($item->purchase_cost, 0, ',', '.') }}</dd></div>
                @endif
                <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Waktu diterima</dt><dd class="mt-1 font-medium">{{ $item->received_at->format('d/m/Y H:i') }}</dd></div>
                <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">Token QR</dt><dd class="mt-1 break-all font-mono text-xs">{{ $item->qr_token }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-sm text-zinc-600 dark:text-zinc-300">Catatan</dt><dd class="mt-1 whitespace-pre-line font-medium">{{ $item->notes ?: '—' }}</dd></div>
            </dl>

            @if ($imageUrl)
                <div>
                    <h3 class="font-medium">Foto barang</h3>
                    <img src="{{ $imageUrl }}" alt="Foto {{ $item->name }}" class="mt-3 max-h-80 rounded-lg border border-zinc-200 object-contain dark:border-zinc-700" />
                </div>
            @endif

            <p class="text-xs text-zinc-600 dark:text-zinc-300">Dibuat oleh {{ $item->creator->name }} · {{ $item->created_at->format('d/m/Y H:i') }}@if ($item->updater) · Diubah oleh {{ $item->updater->name }}@endif</p>
        </div>

        <aside class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="font-semibold">Identitas barang</h2>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Token QR hanya berisi identitas acak barang. Pencetakan label tersedia pada modul QR dan cetak.</p>
            <p class="mt-4 break-all rounded-lg bg-zinc-50 p-3 font-mono text-xs dark:bg-zinc-800">{{ $item->qr_token }}</p>
        </aside>
    </section>

    <section class="space-y-4">
        <div>
            <flux:heading level="2" size="lg">Riwayat pergerakan stok</flux:heading>
            <flux:subheading>Setiap perubahan status tersimpan sebagai catatan yang tidak dapat diubah.</flux:subheading>
        </div>

        <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel riwayat pergerakan stok" tabindex="0">
            <flux:table class="w-full min-w-[760px] text-start text-sm !table-auto dark:text-zinc-100">
                <caption class="sr-only">Riwayat pergerakan stok barang {{ $item->sku }}</caption>
                <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                    <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Waktu</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Pergerakan</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Perubahan status</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Alasan</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Dicatat oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($item->stockMovements->sortByDesc('created_at') as $movement)
                        <tr wire:key="movement-{{ $movement->id }}" class="bg-white dark:bg-zinc-800"><td class="px-4 py-3 text-left">{{ 1 + $loop->index }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">{{ $movement->movement_type->label() }}</td>
                            <td class="px-4 py-3">{{ $movement->previous_status?->label() ?? '—' }} → {{ $movement->new_status->label() }}</td>
                            <td class="max-w-md whitespace-pre-line px-4 py-3">{{ $movement->notes ?: '—' }}</td>
                            <td class="px-4 py-3">{{ $movement->creator->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-left text-zinc-600 dark:text-zinc-300">Belum ada pergerakan stok.</td></tr>
                    @endforelse
                </tbody>
            </flux:table>
        </div>
    </section>
</div>
