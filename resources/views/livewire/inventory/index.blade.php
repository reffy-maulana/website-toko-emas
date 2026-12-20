<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Inventaris barang</flux:heading>
            <flux:subheading>Catat dan telusuri setiap barang perhiasan satu per satu.</flux:subheading>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row">
            @can('print-qr-labels')
                @if ($selectMode)
                    <flux:button variant="outline" class="min-h-11" wire:click="toggleSelectMode">Batal pilih</flux:button>
                    <flux:button
                        class="min-h-11"
                        wire:click="openLabelPreview"
                        wire:loading.attr="disabled"
                        wire:target="openLabelPreview"
                        :disabled="$selectedIds === []"
                    >
                        Pratinjau &amp; cetak ({{ count($selectedIds) }})
                    </flux:button>
                @else
                    <flux:button variant="outline" class="min-h-11" icon="printer" wire:click="toggleSelectMode">Cetak nota</flux:button>
                @endif
            @endcan
            <flux:button variant="primary" class="min-h-11" wire:click="create">Tambah barang</flux:button>
        </div>
    </header>

    @if ($selectMode)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-orange-200 bg-orange-50/70 px-4 py-3 text-sm text-orange-950 dark:border-orange-500/30 dark:bg-orange-500/10 dark:text-orange-100" role="status">
            <p>Mode cetak multiple aktif. Centang barang yang ingin dicetak label QR-nya (<strong>{{ count($selectedIds) }}</strong> dipilih).</p>
            @error('selectedIds') <p role="alert" class="text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
        </div>
    @endif

    @error('inventory')
        <p role="alert" class="rounded-lg border border-orange-200 bg-orange-50 p-3 text-sm text-orange-950 dark:border-orange-500/30 dark:bg-orange-500/10 dark:text-orange-100">{{ $message }}</p>
    @enderror

    <section aria-label="Filter inventaris" class="app-surface space-y-4 p-4">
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

            <flux:select wire:model.live="statusFilter" label="Ketersediaan">
                <option value="">Semua barang</option>
                <option value="available">Tersedia (stok &gt; 0)</option>
                <option value="out_of_stock">Stok habis (0)</option>
                <option value="inactive">Nonaktif</option>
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
        <flux:table class="w-full min-w-[1040px] text-start text-sm !table-auto dark:text-zinc-100">
            <caption class="sr-only">Daftar barang inventaris</caption>
            <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left font-medium">No.</th>
                    @if ($selectMode)
                        @can('print-qr-labels')
                            <th scope="col" class="px-3 py-3 text-left font-medium"><span class="sr-only">Pilih barang</span></th>
                        @endcan
                    @endif
                    <th scope="col" class="px-4 py-3 text-left font-medium">Barang</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Dibeli dari</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Kategori dan kadar</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Berat</th>
                    @if ($isOwner)
                        <th scope="col" class="px-4 py-3 text-left font-medium">Harga beli awal</th>
                    @endif
                    <th scope="col" class="px-4 py-3 text-left font-medium">Harga jual</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Stok</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Diterima</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($items as $item)
                    <tr wire:key="inventory-item-{{ $item->id }}" class="bg-white dark:bg-zinc-800">
                        <td class="px-4 py-3 text-left tabular-nums">{{ $items->firstItem() + $loop->index }}</td>
                        @if ($selectMode)
                            @can('print-qr-labels')
                                <td class="px-3 py-3"><flux:checkbox wire:model.live="selectedIds" value="{{ $item->id }}" aria-label="Pilih {{ $item->sku }} untuk cetak label" /></td>
                            @endcan
                        @endif
                        <td class="px-4 py-3">
                            <flux:link href="{{ route('inventory.show', $item->id) }}" wire:navigate class="text-xs font-semibold text-zinc-900 underline decoration-zinc-400 underline-offset-4 dark:text-zinc-100">{{ $item->sku }}</flux:link>
                            <p class="mt-1 font-medium text-zinc-900 dark:text-zinc-100">{{ $item->name }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $item->supplier?->name ?? 'Tanpa pemasok' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p>{{ $item->category->name }}</p>
                            <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">{{ $item->goldPurity->name }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ number_format((float) $item->weight_grams, 3, ',', '.') }} g</td>
                        @if ($isOwner)
                            <td class="whitespace-nowrap px-4 py-3 tabular-nums">
                                @if ($item->purchase_cost !== null)
                                    Rp{{ number_format((int) $item->purchase_cost, 0, ',', '.') }}
                                @else
                                    <span class="text-zinc-500 dark:text-zinc-400">Belum diisi</span>
                                @endif
                                <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">Tgl beli: {{ $item->received_at->format('d/m/Y') }}</p>
                            </td>
                        @endif
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">
                            @if ($item->current_selling_price !== null)
                                Rp{{ number_format((int) $item->current_selling_price, 0, ',', '.') }}
                            @else
                                <span class="text-zinc-500">Harga emas belum tersedia</span>
                            @endif
                            <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">{{ $item->pricing_type->label() }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">
                            @if (! $item->is_active)
                                <span class="inline-flex rounded-full bg-zinc-200 px-2.5 py-1 text-xs font-medium text-zinc-800 dark:bg-zinc-700 dark:text-zinc-100">Nonaktif</span>
                                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $item->quantity }} {{ $item->unit->label() }}</p>
                            @elseif ($item->quantity === 0)
                                <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-1 text-xs font-medium text-rose-900 dark:bg-rose-900 dark:text-rose-100">Habis</span>
                            @elseif ($item->quantity === 1)
                                <span class="inline-flex rounded-full bg-orange-100 px-2.5 py-1 text-xs font-medium text-orange-900 dark:bg-orange-500/20 dark:text-orange-200">Sisa 1 {{ $item->unit->label() }}</span>
                            @else
                                <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100">{{ $item->quantity }} {{ $item->unit->label() }}</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $item->received_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap justify-start gap-2">
                                <flux:button size="sm" class="min-h-10" :href="route('inventory.show', $item->id)" wire:navigate>Detail</flux:button>
                                <flux:button size="sm" variant="outline" class="min-h-10" wire:click="edit({{ $item->id }})">Ubah</flux:button>
                                @if ($item->sale_items_count === 0)
                                    <flux:button size="sm" variant="danger" class="min-h-10" wire:click="confirmDelete({{ $item->id }})">Hapus</flux:button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 9 + ($selectMode && auth()->user()->can('print-qr-labels') ? 1 : 0) + ($isOwner ? 1 : 0) }}" class="px-4 py-10 text-left">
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

    {{-- Wide 2-column Create / Edit modal (includes Status change when editing) --}}
    <flux:modal wire:model="showModal" class="w-full max-w-[calc(100vw-2rem)] md:w-4xl lg:w-5xl">
        <div class="max-h-[calc(100dvh-4rem)] space-y-5 overflow-y-auto pe-1">
            <div>
                <flux:heading size="lg">{{ $editingId === null ? 'Tambah barang' : 'Ubah barang' }}</flux:heading>
                <flux:subheading>Berat, harga beli awal, dan harga jual diisi per 1 satuan barang.{{ $editingId !== null ? ' Perubahan stok otomatis tercatat di riwayat pergerakan stok.' : '' }}</flux:subheading>
            </div>

            <form wire:submit="save" class="space-y-5">
                <div class="grid gap-5 md:grid-cols-2 md:items-start">
                    {{-- Left column: Item identity, classification, status, notes --}}
                    <div class="space-y-4">
                        <flux:input wire:model="name" label="Nama barang" placeholder="Mis. Cincin Emas Polos 24K" required maxlength="160" />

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
                            <flux:input type="number" min="0.001" max="9999999.999" step="0.001" wire:model.live.debounce.250ms="weightGrams" label="Berat (gram)" placeholder="Mis. 3.250" required />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:input type="number" min="0" max="1000000" step="1" wire:model.live="quantity" label="Stok (qty)" placeholder="Mis. 5" required />
                            <flux:select wire:model="unit" label="Satuan" required>
                                @foreach ($units as $unitOption)
                                    <option value="{{ $unitOption->value }}">{{ $unitOption->label() }}</option>
                                @endforeach
                            </flux:select>
                        </div>

                        <flux:input type="datetime-local" wire:model="receivedAt" label="Waktu diterima" required />

                        <div class="space-y-3 rounded-lg border border-zinc-200 bg-zinc-50 p-3.5 dark:border-zinc-700 dark:bg-zinc-800">
                            <flux:switch wire:model.live="isActive" label="Aktif dijual" description="Nonaktifkan jika barang rusak atau ditarik dari etalase tanpa menghapus data." />

                            @if ($editingItem && (int) $quantity !== (int) $editingItem->quantity)
                                <flux:textarea
                                    wire:model="stockCorrectionReason"
                                    label="Alasan koreksi stok (opsional)"
                                    placeholder="Mis. hasil stok opname, restok pemasok, atau koreksi input"
                                    rows="2"
                                    maxlength="1000"
                                />
                            @endif
                        </div>

                        <flux:textarea wire:model="notes" label="Catatan" placeholder="Detail model, ukuran, atau keterangan barang (opsional)" rows="3" maxlength="4000" />
                    </div>

                    {{-- Right column: Cost, pricing, preview, and photo --}}
                    <div class="space-y-4">
                        @if ($isOwner)
                            <div>
                                <flux:input type="number" min="0" step="1" wire:model="purchaseCost" label="Biaya perolehan (Rupiah)" placeholder="Mis. 4200000" />
                                <flux:text class="mt-1 text-xs">Hanya dapat dilihat pemilik. Boleh diisi setelah barang dicatat.</flux:text>
                            </div>
                        @endif

                        <flux:select wire:model.live="pricingType" label="Metode harga jual" required>
                            @foreach ($pricingTypes as $pricingOption)
                                <option value="{{ $pricingOption->value }}">{{ $pricingOption->label() }}</option>
                            @endforeach
                        </flux:select>

                        @if ($pricingType === \App\Enums\InventoryPricingType::Fixed->value)
                            <div>
                                <flux:input type="number" min="0" step="1" wire:model.live.debounce.250ms="fixedSellingPrice" label="Harga jual tetap (Rupiah)" placeholder="Mis. 4850000" required />
                                <flux:text class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">Harga tetap sudah mencakup ongkos pembuatan.</flux:text>
                            </div>
                        @else
                            <div class="grid gap-4 sm:grid-cols-2">
                                <flux:input type="number" min="0" step="1" wire:model.live.debounce.250ms="makingFee" label="Ongkos pembuatan (Rupiah)" placeholder="Mis. 150000" />
                                <flux:input type="number" min="0" step="1" wire:model.live.debounce.250ms="totalSellingPriceOverride" label="Override harga jual total (opsional)" placeholder="Otomatis jika kosong" />
                            </div>
                            <flux:text class="text-xs text-zinc-600 dark:text-zinc-300">Tanpa override, harga dihitung dari berat × harga emas terkini + ongkos.</flux:text>
                        @endif

                        <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 text-sm dark:border-zinc-700 dark:bg-zinc-800" aria-live="polite">
                            <span class="text-zinc-600 dark:text-zinc-300">Pratinjau harga jual:</span>
                            @if ($pricePreview !== null)
                                <span class="ms-1 font-semibold tabular-nums text-zinc-950 dark:text-white">Rp{{ number_format($pricePreview, 0, ',', '.') }}</span>
                            @else
                                <span class="ms-1 text-zinc-500 dark:text-zinc-400">Lengkapi data harga terlebih dahulu.</span>
                            @endif
                        </div>

                        <div>
                            <label for="inventory-image" class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-100">Foto barang</label>
                            <flux:input id="inventory-image" type="file" accept="image/jpeg,image/png,image/webp" wire:model="image" />
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">JPG, PNG, atau WebP; maksimal 2 MB.</p>
                            @error('image') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror

                            @if ($image)
                                <img src="{{ $image->temporaryUrl() }}" alt="Pratinjau foto barang" class="mt-3 max-h-44 rounded-lg border border-zinc-200 object-contain dark:border-zinc-700" />
                            @elseif ($editingItem?->image_path && ! $removeImage)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($editingItem->image_path) }}" alt="Foto {{ $editingItem->name }}" class="mt-3 max-h-44 rounded-lg border border-zinc-200 object-contain dark:border-zinc-700" />
                                <flux:checkbox wire:model="removeImage" label="Hapus foto saat menyimpan" class="mt-3" />
                            @endif
                            <p wire:loading wire:target="image" role="status" class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Mengunggah foto...</p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 pt-4 sm:flex-row sm:justify-end dark:border-zinc-700">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="save,image">Simpan barang</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- Label print preview modal --}}
    <flux:modal wire:model="showLabelPreviewModal" class="w-full max-w-[calc(100vw-2rem)] md:w-5xl">
        <div class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <flux:heading size="lg">Pratinjau cetak label QR</flux:heading>
                    <flux:subheading>{{ count($selectedIds) }} label barang siap dicetak.</flux:subheading>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($labelPreviewUrl !== '')
                        <flux:button variant="outline" class="min-h-10" :href="$labelPreviewUrl" target="_blank" rel="noopener">Buka tab baru</flux:button>
                        <flux:button
                            variant="primary"
                            class="min-h-10"
                            type="button"
                            onclick="document.getElementById('label-preview-frame')?.contentWindow?.print()"
                        >
                            Cetak sekarang
                        </flux:button>
                    @endif
                </div>
            </div>

            @if ($labelPreviewUrl !== '')
                <div class="overflow-hidden rounded-lg border border-zinc-200 bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-950">
                    <iframe
                        id="label-preview-frame"
                        src="{{ $labelPreviewUrl }}"
                        title="Pratinjau label QR terpilih"
                        class="h-[68vh] w-full bg-white"
                    ></iframe>
                </div>
            @endif

            <div class="flex justify-end">
                <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeLabelPreview">Tutup</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Delete confirmation modal --}}
    <flux:modal wire:model="showDeleteModal" class="md:w-lg">
        @if ($deletingItem)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">Hapus barang dari inventaris</flux:heading>
                    <flux:subheading>Tindakan ini menghapus data barang yang belum pernah terjual secara permanen. Riwayat audit penghapusan tetap tercatat.</flux:subheading>
                </div>

                <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3.5 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    <p class="text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ $deletingItem->sku }}</p>
                    <p class="mt-0.5 font-semibold text-zinc-900 dark:text-zinc-50">{{ $deletingItem->name }}</p>
                    <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">Dibeli dari: {{ $deletingItem->supplier?->name ?? 'Tanpa pemasok' }} · Status: {{ $deletingItem->status->label() }}</p>
                </div>

                @if ($deletingItem->status === \App\Enums\InventoryStatus::Sold || $deletingItem->sale_items_count > 0)
                    <p role="alert" class="rounded-lg border border-orange-200 bg-orange-50 px-3.5 py-2.5 text-sm text-orange-950 dark:border-orange-500/30 dark:bg-orange-500/10 dark:text-orange-100">
                        Barang ini tidak dapat dihapus karena sudah tercatat pada riwayat transaksi. Gunakan fitur <strong>Ubah</strong> untuk mengubah status barang.
                    </p>
                @endif

                @error('delete')
                    <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror

                <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeDeleteModal">Batal</flux:button>
                    <flux:button
                        type="button"
                        variant="danger"
                        class="min-h-11"
                        wire:click="deleteItem"
                        wire:loading.attr="disabled"
                        wire:target="deleteItem"
                        :disabled="$deletingItem->status === \App\Enums\InventoryStatus::Sold || $deletingItem->sale_items_count > 0"
                    >
                        Hapus barang
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>
</div>
