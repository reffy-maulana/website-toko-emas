<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Inventaris barang</flux:heading>
            <flux:subheading>Catat dan telusuri setiap barang perhiasan satu per satu.</flux:subheading>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row">
            @can('print-qr-labels')
                <flux:button class="min-h-11" wire:click="printSelectedLabels" wire:loading.attr="disabled" wire:target="printSelectedLabels" :disabled="$selectedIds === []">Cetak label terpilih ({{ count($selectedIds) }})</flux:button>
            @endcan
            <flux:button variant="primary" class="min-h-11" wire:click="create">Tambah barang</flux:button>
        </div>
    </header>

    @error('inventory')
        <p role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">{{ $message }}</p>
    @enderror

    <section aria-label="Filter inventaris" class="space-y-4 rounded-xl border border-zinc-200 bg-white shadow-sm p-4 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <flux:input wire:model.live.debounce.300ms="search" label="Cari barang" placeholder="SKU, nama, atau token QR" />

            <flux:select wire:model.live="categoryFilter" label="Kategori">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="purityFilter" label="Kadar emas">
                <option value="">Semua kadar</option>
                @foreach ($purities as $purity)
                    <option value="{{ $purity->id }}">{{ $purity->name }}</option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="supplierFilter" label="Pemasok">
                <option value="">Semua pemasok</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="statusFilter" label="Status">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </flux:select>

            <flux:input type="date" wire:model.live="receivedFrom" label="Diterima mulai" />
            <flux:input type="date" wire:model.live="receivedTo" label="Diterima sampai" />
            <div class="flex items-end">
                <flux:button variant="outline" class="min-h-11 w-full sm:w-auto" wire:click="clearFilters">Bersihkan filter</flux:button>
            </div>
        </div>
    </section>

    <p wire:loading.delay wire:target="search,categoryFilter,purityFilter,supplierFilter,statusFilter,receivedFrom,receivedTo" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Memuat inventaris...</p>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel inventaris" tabindex="0">
        <flux:table class="w-full min-w-[1080px] text-start text-sm !table-auto dark:text-zinc-100">
            <caption class="sr-only">Daftar barang inventaris</caption>
            <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                    @can('print-qr-labels')
                        <th scope="col" class="text-left px-3 py-3 font-medium"><span class="sr-only">Pilih barang</span></th>
                    @endcan
                    <th scope="col" class="text-left px-4 py-3 font-medium">Barang</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Kategori dan kadar</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Berat</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Harga jual</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Status</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Diterima</th>
                    <th scope="col" class="text-left px-4 py-3 text-left font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($items as $item)
                    <tr wire:key="inventory-item-{{ $item->id }}" class="bg-white dark:bg-zinc-800"><td class="px-4 py-3 text-left">{{ $items->firstItem() + $loop->index }}</td>
                        @can('print-qr-labels')
                            <td class="px-3 py-3"><flux:checkbox wire:model.live="selectedIds" value="{{ $item->id }}" aria-label="Pilih {{ $item->sku }} untuk cetak label" /></td>
                        @endcan
                        <td class="px-4 py-3">
                            <flux:link href="{{ route('inventory.show', $item->id) }}" wire:navigate class="font-mono text-xs font-semibold text-zinc-900 underline decoration-zinc-400 underline-offset-4 dark:text-zinc-100">{{ $item->sku }}</flux:link>
                            <p class="mt-1 font-medium text-zinc-900 dark:text-zinc-100">{{ $item->name }}</p>
                            <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">{{ $item->supplier?->name ?? 'Tanpa pemasok' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p>{{ $item->category->name }}</p>
                            <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">{{ $item->goldPurity->name }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">{{ number_format((float) $item->weight_grams, 3, ',', '.') }} g</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($item->current_selling_price !== null)
                                Rp{{ number_format((int) $item->current_selling_price, 0, ',', '.') }}
                            @else
                                <span class="text-zinc-500">Harga emas belum tersedia</span>
                            @endif
                            <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">{{ $item->pricing_type->label() }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span @class([
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100' => $item->status === \App\Enums\InventoryStatus::Available,
                                'bg-amber-100 text-amber-900 dark:bg-amber-900 dark:text-amber-100' => $item->status === \App\Enums\InventoryStatus::Reserved,
                                'bg-zinc-200 text-zinc-800 dark:bg-zinc-700 dark:text-zinc-100' => in_array($item->status, [\App\Enums\InventoryStatus::Inactive, \App\Enums\InventoryStatus::Sold], true),
                                'bg-rose-100 text-rose-900 dark:bg-rose-900 dark:text-rose-100' => $item->status === \App\Enums\InventoryStatus::Damaged,
                            ])>{{ $item->status->label() }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $item->received_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-start gap-2">
                                <flux:button size="sm" class="min-h-11" :href="route('inventory.show', $item->id)" wire:navigate>Detail</flux:button>
                                @if ($item->status !== \App\Enums\InventoryStatus::Sold)
                                    <flux:button size="sm" variant="outline" class="min-h-11" wire:click="edit({{ $item->id }})">Ubah</flux:button>
                                    <flux:button size="sm" variant="outline" class="min-h-11" wire:click="beginStatusChange({{ $item->id }})">Ubah status</flux:button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->can('print-qr-labels') ? 9 : 8 }}" class="px-4 py-10 text-left">
                            <p class="font-medium">{{ $search !== '' || $categoryFilter !== '' || $purityFilter !== '' || $supplierFilter !== '' || $statusFilter !== '' || $receivedFrom !== '' || $receivedTo !== '' ? 'Barang tidak ditemukan.' : 'Inventaris masih kosong.' }}</p>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $search !== '' || $categoryFilter !== '' || $purityFilter !== '' || $supplierFilter !== '' || $statusFilter !== '' || $receivedFrom !== '' || $receivedTo !== '' ? 'Ubah kata kunci atau filter pencarian.' : 'Tambahkan barang pertama untuk mulai mencatat stok.' }}</p>
                            @if ($search === '' && $categoryFilter === '' && $purityFilter === '' && $supplierFilter === '' && $statusFilter === '' && $receivedFrom === '' && $receivedTo === '')
                                <flux:button variant="primary" class="mt-4 min-h-11" wire:click="create">Tambah barang</flux:button>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </flux:table>
    </div>

    @if ($items->hasPages())
        {{ $items->links() }}
    @endif

    <flux:modal wire:model="showModal" class="md:w-3xl">
        <div class="max-h-[calc(100dvh-4rem)] space-y-6 overflow-y-auto">
            <div>
                <flux:heading size="lg">{{ $editingId === null ? 'Tambah barang' : 'Ubah barang' }}</flux:heading>
                <flux:subheading>Setiap barang memiliki SKU dan token QR sendiri.</flux:subheading>
            </div>

            <form wire:submit="save" class="space-y-4">
                <flux:input wire:model="name" label="Nama barang" required maxlength="160" />

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="categoryId" label="Kategori" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                        @if ($editingItem && ! $editingItem->category->is_active)
                            <option value="{{ $editingItem->category_id }}">{{ $editingItem->category->name }} (nonaktif)</option>
                        @endif
                    </flux:select>
                    <flux:select wire:model="goldPurityId" label="Kadar emas" required>
                        <option value="">Pilih kadar</option>
                        @foreach ($purities as $purity)
                            <option value="{{ $purity->id }}">{{ $purity->name }}</option>
                        @endforeach
                        @if ($editingItem && ! $editingItem->goldPurity->is_active)
                            <option value="{{ $editingItem->gold_purity_id }}">{{ $editingItem->goldPurity->name }} (nonaktif)</option>
                        @endif
                    </flux:select>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="supplierId" label="Pemasok">
                        <option value="">Tanpa pemasok</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                        @endforeach
                        @if ($editingItem && $editingItem->supplier && ! $editingItem->supplier->is_active)
                            <option value="{{ $editingItem->supplier_id }}">{{ $editingItem->supplier->name }} (nonaktif)</option>
                        @endif
                    </flux:select>
                    <flux:input type="number" min="0.001" max="9999999.999" step="0.001" wire:model.live.debounce.250ms="weightGrams" label="Berat (gram)" required />
                </div>

                @if ($isOwner)
                    <div>
                        <flux:input type="number" min="0" step="1" wire:model="purchaseCost" label="Biaya perolehan (Rupiah)" />
                        <flux:text class="mt-1 text-sm">Data ini hanya dapat dilihat pemilik. Boleh diisi setelah barang dicatat.</flux:text>
                    </div>
                @endif

                <flux:select wire:model.live="pricingType" label="Metode harga jual" required>
                    @foreach ($pricingTypes as $pricingOption)
                        <option value="{{ $pricingOption->value }}">{{ $pricingOption->label() }}</option>
                    @endforeach
                </flux:select>

                @if ($pricingType === \App\Enums\InventoryPricingType::Fixed->value)
                    <flux:input type="number" min="0" step="1" wire:model.live.debounce.250ms="fixedSellingPrice" label="Harga jual tetap (Rupiah)" required />
                    <flux:text class="text-sm text-zinc-600 dark:text-zinc-300">Harga tetap sudah mencakup ongkos pembuatan.</flux:text>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input type="number" min="0" step="1" wire:model.live.debounce.250ms="makingFee" label="Ongkos pembuatan (Rupiah)" />
                        <flux:input type="number" min="0" step="1" wire:model.live.debounce.250ms="totalSellingPriceOverride" label="Override harga jual total (opsional)" />
                    </div>
                    <flux:text class="text-sm text-zinc-600 dark:text-zinc-300">Tanpa override, harga dihitung dari berat × harga emas terkini + ongkos.</flux:text>
                @endif

                <div class="rounded-lg bg-zinc-50 p-3 text-sm dark:bg-zinc-800" aria-live="polite">
                    <span class="font-medium">Pratinjau harga jual:</span>
                    @if ($pricePreview !== null)
                        Rp{{ number_format($pricePreview, 0, ',', '.') }}
                    @else
                        <span class="text-zinc-600 dark:text-zinc-300">Lengkapi data harga atau masukkan harga emas aktif terlebih dahulu.</span>
                    @endif
                </div>

                <flux:input type="datetime-local" wire:model="receivedAt" label="Waktu diterima" required />

                <div>
                    <label for="inventory-image" class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-100">Foto barang</label>
                    <flux:input id="inventory-image" type="file" accept="image/jpeg,image/png,image/webp" wire:model="image" />
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">JPG, PNG, atau WebP; maksimal 2 MB.</p>
                    @error('image') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror

                    @if ($image)
                        <img src="{{ $image->temporaryUrl() }}" alt="Pratinjau foto barang" class="mt-3 max-h-48 rounded-lg border border-zinc-200 object-contain dark:border-zinc-700" />
                    @elseif ($editingItem?->image_path && ! $removeImage)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($editingItem->image_path) }}" alt="Foto {{ $editingItem->name }}" class="mt-3 max-h-48 rounded-lg border border-zinc-200 object-contain dark:border-zinc-700" />
                        <flux:checkbox wire:model="removeImage" label="Hapus foto saat menyimpan" class="mt-3" />
                    @endif
                    <p wire:loading wire:target="image" role="status" class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Mengunggah foto...</p>
                </div>

                <flux:textarea wire:model="notes" label="Catatan" rows="3" maxlength="4000" />

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="save,image">Simpan barang</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    <flux:modal wire:model="showStatusModal" class="md:w-lg">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Ubah status barang</flux:heading>
                @if ($statusItem)
                    <flux:subheading>{{ $statusItem->sku }} · {{ $statusItem->name }} · Saat ini: {{ $statusItem->status->label() }}</flux:subheading>
                @endif
            </div>

            <form wire:submit="saveStatusChange" class="space-y-4">
                <flux:select wire:model="newStatus" label="Status baru" required>
                    <option value="">Pilih status</option>
                    @foreach ($allowedStatusOptions as $statusOption)
                        <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                    @endforeach
                </flux:select>
                <flux:textarea wire:model="statusReason" label="Alasan perubahan" rows="3" required maxlength="1000" />
                @error('status') <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeStatusForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="saveStatusChange">Simpan status</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
