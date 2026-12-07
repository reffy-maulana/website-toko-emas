<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Point of Sale</flux:heading>
            <flux:subheading>Pilih barang, periksa keranjang, lalu lanjutkan ke pembayaran.</flux:subheading>
        </div>
        <flux:button variant="outline" class="min-h-11" :href="route('sales.history')" wire:navigate>Riwayat transaksi</flux:button>
    </header>

    @if ($completedSaleId !== null)
        <section class="flex flex-col gap-4 rounded-xl border border-emerald-300 bg-emerald-50 p-5 dark:border-emerald-800 dark:bg-emerald-950 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-emerald-950 dark:text-emerald-100">Transaksi berhasil disimpan</h2>
                <p class="mt-1 text-sm text-emerald-900 dark:text-emerald-200">Nomor invoice <span class="font-mono font-semibold">{{ $completedInvoiceNumber }}</span></p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                @can('print-receipts')
                    <flux:button :href="route('sales.receipt', $completedSaleId)" target="_blank" rel="noopener" class="min-h-11">Cetak nota</flux:button>
                @endcan
                <flux:button class="min-h-11" :href="route('sales.show', $completedSaleId)" wire:navigate>Lihat transaksi</flux:button>
                <flux:button variant="primary" class="min-h-11" wire:click="startNewTransaction">Transaksi baru</flux:button>
            </div>
        </section>
    @endif

    @error('sale') <p role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">{{ $message }}</p> @enderror
    @error('cart') <p role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">{{ $message }}</p> @enderror
    @error('draft') <p role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">{{ $message }}</p> @enderror

    <div class="grid min-w-0 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(22rem,0.82fr)]">
        <section class="min-w-0 space-y-4" aria-labelledby="pos-products-heading">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="pos-products-heading" class="text-lg font-semibold">1. Pilih barang</h2>
                    <p class="text-sm text-zinc-600 dark:text-zinc-300">Cari barang atau pindai label untuk menambahkannya.</p>
                </div>
                <a href="#pos-cart" class="inline-flex min-h-11 items-center rounded-lg border border-zinc-300 bg-white px-4 text-sm font-medium text-zinc-900 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white dark:hover:bg-zinc-700 xl:hidden">Lihat keranjang ({{ count($cartRows) }})</a>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="grid gap-4 lg:grid-cols-2">
                    <flux:input wire:model.live.debounce.300ms="search" label="Cari berdasarkan nama atau SKU" placeholder="Nama atau SKU barang" />
                    <div>
                        <label for="pos-identifier" class="mb-1 block text-sm font-medium text-zinc-800 dark:text-zinc-100">Pindai atau masukkan kode barang</label>
                        <div class="flex flex-wrap gap-2">
                            <flux:input id="pos-identifier" wire:model="identifier" wire:keydown.enter.prevent="addByIdentifier" autocomplete="off" class="min-w-0 flex-1" placeholder="Pindai atau ketik kode" />
                            <flux:button variant="primary" class="min-h-11 shrink-0" wire:click="addByIdentifier">Tambah</flux:button>
                            <flux:button variant="outline" class="min-h-11 shrink-0" wire:click="openQrScanner">Pindai kamera</flux:button>
                        </div>
                        @error('identifier') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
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
                </div>
            </div>

            <p wire:loading.delay wire:target="search,categoryFilter,purityFilter,addItem,addByIdentifier" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Memuat barang...</p>

            <div class="grid gap-3 sm:grid-cols-2 2xl:grid-cols-3">
                @forelse ($products as $product)
                    <article wire:key="pos-product-{{ $product->id }}" class="flex h-full min-w-0 flex-col overflow-hidden rounded-xl bg-white p-2 shadow-sm ring-1 ring-zinc-200 dark:bg-zinc-900 dark:ring-zinc-700">
                        <div class="flex h-32 items-center justify-center overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800 sm:h-36">
                            @if ($product->image_path)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path) }}" alt="Foto {{ $product->name }}" loading="lazy" class="h-full w-full object-contain" />
                            @else
                                <span class="flex flex-col items-center gap-2 text-zinc-600 dark:text-zinc-300">
                                    <flux:icon.photo class="size-7" />
                                    <span class="text-xs">Tidak ada foto</span>
                                </span>
                            @endif
                        </div>
                        <div class="min-w-0 px-2 pt-3">
                            <p class="font-mono text-xs text-zinc-600 dark:text-zinc-300">{{ $product->sku }}</p>
                            <h2 class="mt-1 font-semibold text-zinc-950 dark:text-zinc-50">{{ $product->name }}</h2>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $product->category->name }} · {{ $product->goldPurity->name }}</p>
                            <p class="mt-1 text-sm">{{ number_format((float) $product->weight_grams, 3, ',', '.') }} g</p>
                        </div>
                        <div class="mt-auto px-2 pb-2 pt-4">
                            <p class="text-lg font-semibold tabular-nums">
                                @if ($product->current_selling_price !== null)
                                    Rp{{ number_format((int) $product->current_selling_price, 0, ',', '.') }}
                                @else
                                    <span class="text-sm font-medium text-amber-800 dark:text-amber-200">Harga belum tersedia</span>
                                @endif
                            </p>
                            @if (isset($cart[$product->id]) || isset($cart[(string) $product->id]))
                                <flux:button class="mt-3 min-h-11 w-full" disabled>Sudah di keranjang</flux:button>
                            @else
                                <flux:button variant="outline" class="mt-3 min-h-11 w-full" wire:click="addItem({{ $product->id }})">Tambah ke keranjang</flux:button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700 sm:col-span-2 2xl:col-span-3">
                        <p class="font-medium">{{ $search !== '' ? 'Barang tidak ditemukan.' : 'Tidak ada barang tersedia.' }}</p>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $search !== '' ? 'Ubah kata kunci atau gunakan SKU/token QR.' : 'Barang tersedia akan muncul di sini.' }}</p>
                    </div>
                @endforelse
            </div>

            @if ($products->hasPages())
                {{ $products->links() }}
            @endif
        </section>

        <aside id="pos-cart" class="min-w-0 scroll-mt-4 space-y-4" aria-label="Keranjang dan pembayaran">
            <section class="space-y-4 rounded-xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading level="2" size="lg">2. Periksa keranjang</flux:heading>
                        <flux:subheading>{{ count($cartRows) }} barang · stok belum dipesan</flux:subheading>
                    </div>
                    @if ($cartRows !== [])
                        <flux:button size="sm" variant="outline" class="min-h-11" wire:click="startNewTransaction">Kosongkan</flux:button>
                    @endif
                </div>

                @if ($cartRows === [])
                    <div class="rounded-lg bg-zinc-50 p-5 text-center text-sm text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">Tambahkan barang dari daftar untuk memulai transaksi.</div>
                @else
                    <div class="max-h-[28rem] space-y-3 overflow-y-auto pe-1">
                        @foreach ($cartRows as $cartItem)
                            <article wire:key="cart-item-{{ $cartItem->id }}" class="rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-mono text-xs text-zinc-600 dark:text-zinc-300">{{ $cartItem->sku }}</p>
                                        <h3 class="mt-1 font-medium">{{ $cartItem->name }}</h3>
                                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $cartItem->goldPurity->name }} · {{ number_format((float) $cartItem->weight_grams, 3, ',', '.') }} g</p>
                                    </div>
                                    <flux:button size="sm" variant="outline" class="min-h-11 shrink-0" wire:click="removeItem({{ $cartItem->id }})" aria-label="Hapus {{ $cartItem->name }} dari keranjang">Hapus</flux:button>
                                </div>
                                <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold">
                                            @if ($cartItem->current_selling_price !== null)
                                                Rp{{ number_format((int) $cartItem->current_selling_price, 0, ',', '.') }}
                                            @else
                                                <span class="text-amber-800 dark:text-amber-200">Harga belum tersedia</span>
                                            @endif
                                        </p>
                                        @if ($canDiscount)
                                            <label for="discount-{{ $cartItem->id }}" class="mt-2 block text-xs font-medium text-zinc-700 dark:text-zinc-200">Diskon barang (Rupiah)</label>
                                            <flux:input id="discount-{{ $cartItem->id }}" type="number" min="0" step="1" wire:model.blur="cart.{{ $cartItem->id }}.discount_amount" class="mt-1 w-44 max-w-full" />
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                <section class="space-y-3 rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800">
                    <div><h3 class="font-semibold">3. Data pelanggan</h3><p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Opsional. Pilih pelanggan atau isi data pembeli.</p></div>
                    @if ($customerId !== '')
                        <div class="flex items-start justify-between gap-3 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800">
                            <div>
                                <p class="font-medium">{{ $customerName }}</p>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $customerPhone ?: 'Tanpa nomor telepon' }}</p>
                            </div>
                            <flux:button size="sm" variant="outline" class="min-h-11" wire:click="clearCustomer">Ganti</flux:button>
                        </div>
                    @else
                        <div>
                            <flux:input wire:model.live.debounce.300ms="customerSearch" label="Cari pelanggan terdaftar" placeholder="Nama, kode, atau telepon" />
                            @if ($customerMatches->isNotEmpty())
                                <ul class="mt-2 divide-y divide-zinc-200 rounded-lg border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                                    @foreach ($customerMatches as $match)
                                        <li wire:key="customer-match-{{ $match->id }}">
                                            <flux:button type="button" variant="outline" wire:click="selectCustomer({{ $match->id }})" class="min-h-11 w-full justify-start whitespace-normal px-3 py-2 text-start">
                                                <span class="block font-medium">{{ $match->name }}</span>
                                                <span class="block text-xs text-zinc-600 dark:text-zinc-300">{{ $match->customer_code }} · {{ $match->phone ?: 'Tanpa nomor' }}</span>
                                            </flux:button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <flux:input wire:model="customerName" label="Nama pembeli (opsional)" maxlength="160" />
                            <flux:input wire:model="customerPhone" label="Telepon pembeli (opsional)" maxlength="40" />
                        </div>
                        <flux:button variant="outline" class="min-h-11 w-full" wire:click="openQuickCustomerForm">Buat pelanggan baru</flux:button>
                    @endif
                    <flux:textarea wire:model="notes" label="Catatan transaksi" rows="2" maxlength="2000" />
                </section>

                <div class="space-y-3 rounded-lg bg-zinc-100 p-4 text-sm dark:bg-zinc-800">
                    <h3 class="text-base font-semibold">4. Ringkasan pembayaran</h3>
                    <div class="flex justify-between gap-3"><span>Subtotal</span><span>Rp{{ number_format($subtotal, 0, ',', '.') }}</span></div>
                    @if ($canDiscount)
                        <div class="flex justify-between gap-3"><span>Diskon barang</span><span>−Rp{{ number_format($itemDiscountTotal, 0, ',', '.') }}</span></div>
                        <div>
                            <label for="order-discount" class="block text-sm font-medium">Diskon transaksi (Rupiah)</label>
                            <flux:input id="order-discount" type="number" min="0" step="1" wire:model.blur="orderDiscountAmount" class="mt-1 w-full" />
                        </div>
                        <div class="flex justify-between gap-3"><span>Diskon transaksi</span><span>−Rp{{ number_format($orderDiscountPreview, 0, ',', '.') }}</span></div>
                    @endif
                    <div class="flex justify-between gap-3 border-t border-zinc-200 pt-3 text-base font-semibold dark:border-zinc-700"><span>Total sementara</span><span>Rp{{ number_format($estimatedTotal, 0, ',', '.') }}</span></div>
                    <p class="text-xs text-zinc-600 dark:text-zinc-300">Harga dan stok diperiksa kembali saat pembayaran. Draft tidak mengurangi stok.</p>
                </div>

                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:button class="min-h-11" wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft">Simpan draft</flux:button>
                    <flux:button variant="primary" class="min-h-11" wire:click="startCheckout" wire:loading.attr="disabled" wire:target="startCheckout" :disabled="$cartRows === []">Lanjut ke pembayaran</flux:button>
                </div>
            </section>

            @if ($drafts !== [])
                <section class="space-y-3 rounded-xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <div>
                        <h2 class="font-semibold">Draft tersimpan</h2>
                        <p class="text-sm text-zinc-600 dark:text-zinc-300">Draft milik akun ini; tidak menahan stok.</p>
                    </div>
                    <ul class="space-y-2">
                        @foreach ($drafts as $draft)
                            <li wire:key="saved-draft-{{ $draft->id }}" class="flex flex-col gap-2 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-medium">Draft #{{ $draft->id }}</p>
                                    <p class="text-xs text-zinc-600 dark:text-zinc-300">{{ $draft->items_count }} barang · {{ $draft->updated_at->format('d/m/Y H:i') }}</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <flux:button size="sm" class="min-h-11" wire:click="resumeDraft({{ $draft->id }})">Buka draft</flux:button>
                                    <flux:button size="sm" variant="outline" class="min-h-11" wire:click="discardDraft({{ $draft->id }})" wire:confirm="Hapus draft ini? Draft yang dihapus tidak dapat dibuka kembali.">Hapus draft</flux:button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
    </div>

    <flux:modal wire:model="showCheckout" class="md:w-xl">
        <div class="max-h-[calc(100dvh-4rem)] space-y-6 overflow-y-auto">
            <div>
                <flux:heading size="lg">Selesaikan transaksi</flux:heading>
                <flux:subheading>Harga dan ketersediaan diperiksa ulang di server sebelum disimpan.</flux:subheading>
            </div>

            <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800">
                <p class="text-sm text-zinc-600 dark:text-zinc-300">Total sementara</p>
                <p class="mt-1 text-2xl font-semibold">Rp{{ number_format($estimatedTotal, 0, ',', '.') }}</p>
                <p class="mt-2 text-xs text-zinc-600 dark:text-zinc-300">Pembayaran harus sama persis dengan total. Pembayaran parsial dan kelebihan pembayaran tidak tersedia.</p>
            </div>

            <form wire:submit="completeSale" class="space-y-4">
                <flux:select wire:model="paymentMethod" label="Metode pembayaran" required>
                    @foreach ($paymentMethods as $method)
                        <option value="{{ $method->value }}">{{ $method->label() }}</option>
                    @endforeach
                </flux:select>
                <div>
                    <flux:input type="number" min="0" step="1" wire:model="paymentAmount" label="Jumlah pembayaran (Rupiah)" required />
                    @error('paymentAmount') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    <flux:button size="sm" variant="outline" class="mt-1 min-h-11" wire:click="refreshPaymentAmount" wire:loading.attr="disabled" wire:target="refreshPaymentAmount">Perbarui sesuai total terbaru</flux:button>
                </div>
                <flux:input wire:model="referenceNumber" label="Nomor referensi (opsional)" maxlength="120" />

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeCheckout">Kembali</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="completeSale">Simpan transaksi</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    <flux:modal wire:model="showQrScanner" class="md:w-lg">
        <div x-data="qrScanner" class="space-y-5">
            <div>
                <flux:heading size="lg">Pindai QR barang</flux:heading>
                <flux:subheading>Arahkan kamera ke label barang. Kode QR hanya memuat token barang.</flux:subheading>
            </div>
            <div id="qr-reader" x-ref="reader" wire:ignore class="min-h-64 overflow-hidden rounded-lg bg-zinc-950" aria-label="Tampilan kamera untuk pemindaian QR"></div>
            <p x-show="starting" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Membuka kamera…</p>
            <p x-show="errorMessage" x-text="errorMessage" role="alert" class="text-sm text-red-700 dark:text-red-300"></p>
            <div class="flex justify-end">
                <flux:button x-show="errorMessage" type="button" variant="outline" class="min-h-11" x-on:click="isOpen = true; start()">Coba lagi</flux:button>
                <flux:button variant="outline" class="min-h-11" wire:click="closeQrScanner">Tutup pemindai</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showQuickCustomer" class="md:w-lg">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Pelanggan baru</flux:heading>
                <flux:subheading>Hanya nama dan telepon yang diperlukan untuk pencatatan cepat.</flux:subheading>
            </div>
            <form wire:submit="createQuickCustomer" class="space-y-4">
                <flux:input wire:model="quickCustomerName" label="Nama pelanggan" required maxlength="160" />
                <flux:input wire:model="quickCustomerPhone" label="Nomor telepon" maxlength="40" autocomplete="tel" />
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeQuickCustomerForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="createQuickCustomer">Simpan pelanggan</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
