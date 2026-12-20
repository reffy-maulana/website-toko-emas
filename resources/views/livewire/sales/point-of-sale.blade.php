<div class="w-full space-y-6">
    {{-- Page header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Point of Sale</flux:heading>
            <flux:subheading>Cari atau pindai barang untuk membuat transaksi penjualan.</flux:subheading>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-live-clock />
            <a
                href="#pos-cart"
                class="inline-flex min-h-11 items-center rounded-lg border border-zinc-200 bg-white px-4 text-sm font-medium text-zinc-900 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-50 dark:hover:bg-zinc-800 md:hidden"
            >
                Keranjang ({{ count($cartRows) }})
            </a>
            <flux:button variant="outline" class="min-h-11" :href="route('sales.history')" wire:navigate>Riwayat transaksi</flux:button>
        </div>
    </header>

    {{-- Completed transaction confirmation --}}
    @if ($completedSaleId !== null)
        <section class="pos-card flex flex-col gap-4 rounded-xl border border-emerald-300 bg-emerald-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-700 dark:bg-emerald-950/60" role="status">
            <div>
                <h2 class="font-semibold text-emerald-950 dark:text-emerald-100">Transaksi berhasil disimpan</h2>
                <p class="mt-0.5 text-sm text-emerald-900 dark:text-emerald-200">Invoice <span class="font-semibold tabular-nums">{{ $completedInvoiceNumber }}</span></p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('print-receipts')
                    <flux:button type="button" wire:click="openReceiptModal" class="min-h-11">Preview &amp; cetak nota</flux:button>
                @endcan
                <flux:button variant="outline" class="min-h-11" :href="route('sales.show', $completedSaleId)" wire:navigate>Lihat detail</flux:button>
                <flux:button variant="primary" class="min-h-11" wire:click="startNewTransaction">Transaksi baru</flux:button>
            </div>
        </section>
    @endif

    {{-- Global validation alerts --}}
    @error('sale') <p role="alert" class="rounded-lg border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-950 dark:border-orange-500/30 dark:bg-orange-500/10 dark:text-orange-100">{{ $message }}</p> @enderror
    @error('cart') <p role="alert" class="rounded-lg border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-950 dark:border-orange-500/30 dark:bg-orange-500/10 dark:text-orange-100">{{ $message }}</p> @enderror
    @error('draft') <p role="alert" class="rounded-lg border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-950 dark:border-orange-500/30 dark:bg-orange-500/10 dark:text-orange-100">{{ $message }}</p> @enderror

    {{-- Full-width search, QR, and filters bar --}}
    <section class="app-surface pos-card p-3.5 sm:p-4" aria-labelledby="pos-products-heading">
        <h2 id="pos-products-heading" class="sr-only">Cari dan filter barang</h2>

        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <div class="flex min-w-0 flex-1 flex-wrap gap-2">
                <label for="pos-search" class="sr-only">Cari nama barang, SKU, atau kode QR</label>
                <flux:input
                    id="pos-search"
                    wire:model.live.debounce.300ms="search"
                    wire:keydown.enter.prevent="addByIdentifier"
                    autocomplete="off"
                    class="min-w-[12rem] flex-1"
                    placeholder="Cari nama barang, SKU, atau tempel kode QR..."
                />
                <flux:button variant="primary" class="min-h-11 shrink-0" wire:click="addByIdentifier">Tambah</flux:button>
                <flux:button variant="outline" class="min-h-11 shrink-0" icon="qr-code" wire:click="openQrScanner">Pindai QR</flux:button>
            </div>

            <div class="grid shrink-0 grid-cols-2 gap-2 lg:w-[22rem]">
                <flux:select wire:model.live="categoryFilter" aria-label="Filter kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="purityFilter" aria-label="Filter kadar emas">
                    <option value="">Semua kadar</option>
                    @foreach ($purities as $purity)
                        <option value="{{ $purity->id }}">{{ $purity->name }}</option>
                    @endforeach
                </flux:select>
            </div>
        </div>

        @error('identifier') <p role="alert" class="mt-2 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
    </section>

    {{-- Two-column workspace: Cart keeps comfortable width; product cards yield space --}}
    <div class="grid min-w-0 items-start gap-4 md:grid-cols-[minmax(0,1fr)_21rem] lg:grid-cols-[minmax(0,1fr)_23rem] xl:gap-6 xl:grid-cols-[minmax(0,1fr)_25rem]">
        {{-- Left: Product grid --}}
        <section class="min-w-0 space-y-4" aria-label="Daftar barang">
            <p wire:loading.delay wire:target="search,categoryFilter,purityFilter,addItem,addByIdentifier" role="status" class="text-sm text-zinc-500 dark:text-zinc-400">Memuat barang...</p>

            <div class="grid gap-3 grid-cols-1 sm:grid-cols-2 md:grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                @forelse ($products as $product)
                    @php($inCart = isset($cart[$product->id]) || isset($cart[(string) $product->id]))
                    <article
                        wire:key="pos-product-{{ $product->id }}"
                        @class([
                            'pos-card flex h-full min-w-0 flex-col overflow-hidden rounded-xl border p-2.5 transition-colors',
                            'border-orange-400 bg-orange-50/40 ring-1 ring-orange-200 dark:border-orange-500/70 dark:bg-orange-500/10 dark:ring-orange-500/30' => $inCart,
                            'border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900' => ! $inCart,
                        ])
                    >
                        <div class="relative flex h-24 items-center justify-center overflow-hidden rounded-lg bg-zinc-50 dark:bg-zinc-800 xl:h-32">
                            @if ($product->image_path)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path) }}"
                                    alt="Foto {{ $product->name }}"
                                    loading="lazy"
                                    class="h-full w-full object-contain"
                                />
                            @else
                                <img
                                    src="{{ asset('images/anara-gold-logo.png') }}"
                                    alt="Anara Gold"
                                    loading="lazy"
                                    class="h-full w-full object-contain p-5 opacity-60"
                                />
                            @endif

                            @if ($inCart)
                                <span class="absolute top-2 right-2 inline-flex items-center gap-1 rounded-full bg-[#c95816] px-2.5 py-0.5 text-[11px] font-semibold text-white shadow-xs">
                                    ✓ Di keranjang
                                </span>
                            @elseif ($product->quantity === 1)
                                <span class="absolute top-2 right-2 inline-flex items-center rounded-full bg-orange-100 px-2.5 py-0.5 text-[11px] font-semibold tabular-nums text-orange-900 shadow-xs">
                                    Sisa 1 {{ $product->unit->label() }}
                                </span>
                            @else
                                <span class="absolute top-2 right-2 inline-flex items-center rounded-full bg-white/95 px-2.5 py-0.5 text-[11px] font-semibold tabular-nums text-zinc-800 shadow-xs dark:bg-zinc-900/90 dark:text-zinc-100">
                                    Stok {{ $product->quantity }} {{ $product->unit->label() }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-3 min-w-0 flex-1 space-y-1">
                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ $product->sku }}</p>
                            <h3 class="truncate text-sm font-semibold text-zinc-950 dark:text-zinc-50">{{ $product->name }}</h3>
                            <p class="text-xs text-zinc-600 dark:text-zinc-300">
                                {{ $product->category->name }} · {{ $product->goldPurity->name }} · <span class="tabular-nums">{{ number_format((float) $product->weight_grams, 3, ',', '.') }} g</span>
                            </p>
                        </div>

                        <div class="mt-4 flex flex-col gap-2.5">
                            <p class="text-base font-semibold tabular-nums text-zinc-950 dark:text-white">
                                @if ($product->current_selling_price !== null)
                                    Rp{{ number_format((int) $product->current_selling_price, 0, ',', '.') }}
                                @else
                                    <span class="text-xs font-medium text-orange-700 dark:text-orange-400">Harga belum diatur</span>
                                @endif
                            </p>

                            @if ($inCart)
                                <button
                                    type="button"
                                    disabled
                                    class="inline-flex min-h-11 w-full cursor-not-allowed items-center justify-center rounded-lg border border-zinc-300 bg-zinc-100 px-3 text-xs font-semibold text-zinc-700 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200"
                                >
                                    ✓ Sudah di keranjang
                                </button>
                            @else
                                <flux:button size="sm" variant="primary" class="min-h-11 w-full" wire:click="addItem({{ $product->id }})">Tambah</flux:button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-zinc-300 px-6 py-12 text-center dark:border-zinc-700 sm:col-span-2 2xl:col-span-3">
                        <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $search !== '' ? 'Barang tidak ditemukan' : 'Belum ada barang tersedia' }}</p>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $search !== '' ? 'Coba kata kunci lain atau ubah filter kategori dan kadar.' : 'Barang berstatus tersedia akan tampil di sini.' }}</p>
                    </div>
                @endforelse
            </div>

            @if ($products->hasPages())
                <div class="pt-2">{{ $products->links() }}</div>
            @endif
        </section>

        {{-- Right: Single flat order panel sticky from tablet upward --}}
        <aside id="pos-cart" class="min-w-0 scroll-mt-4 space-y-4 md:sticky md:top-4 xl:top-6" aria-label="Keranjang dan pembayaran">
            <section class="app-surface pos-card overflow-hidden p-0">
                {{-- Keranjang header --}}
                <div class="flex items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <flux:heading level="2" size="lg">Keranjang</flux:heading>
                            @if (count($cartRows) > 0)
                                <span class="inline-flex items-center rounded-full bg-[#c95816] px-2.5 py-0.5 text-xs font-semibold tabular-nums text-white">{{ count($cartRows) }} item</span>
                            @endif
                        </div>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($cartRows) }} barang · stok belum dipesan</p>
                    </div>
                    @if ($cartRows !== [])
                        <flux:button size="sm" variant="outline" class="min-h-9" wire:click="startNewTransaction">Kosongkan</flux:button>
                    @endif
                </div>

                {{-- Cart items --}}
                <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    @if ($cartRows === [])
                        <p class="py-4 text-center text-sm text-zinc-500 dark:text-zinc-400">Pilih barang dari katalog untuk memulai transaksi.</p>
                    @else
                        <ul class="max-h-80 space-y-2.5 overflow-y-auto pe-1">
                            @foreach ($cartRows as $cartItem)
                                <li wire:key="cart-item-{{ $cartItem->id }}" class="space-y-2.5 rounded-xl border border-orange-200 bg-orange-50/40 p-3 dark:border-orange-500/30 dark:bg-orange-500/10">
                                    <div class="flex items-start gap-2.5">
                                        <div class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-zinc-200 bg-white p-1 dark:border-zinc-700 dark:bg-zinc-900">
                                            @if ($cartItem->image_path)
                                                <img
                                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($cartItem->image_path) }}"
                                                    alt="Foto {{ $cartItem->name }}"
                                                    class="h-full w-full object-contain"
                                                />
                                            @else
                                                <img
                                                    src="{{ asset('images/anara-gold-logo.png') }}"
                                                    alt="Anara Gold"
                                                    class="h-full w-full object-contain opacity-70"
                                                />
                                            @endif
                                        </div>

                                        <div class="min-w-0 flex-1 space-y-0.5">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="truncate text-sm font-semibold leading-snug text-zinc-950 dark:text-zinc-50">{{ $cartItem->name }}</p>
                                                <button
                                                    type="button"
                                                    wire:click="removeItem({{ $cartItem->id }})"
                                                    aria-label="Hapus {{ $cartItem->name }} dari keranjang"
                                                    class="inline-flex min-h-8 shrink-0 items-center rounded-md bg-red-600 px-2.5 text-xs font-semibold text-white hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ $cartItem->sku }}</p>
                                            <p class="text-xs text-zinc-600 dark:text-zinc-300">{{ $cartItem->goldPurity->name }} · <span class="tabular-nums">{{ number_format((float) $cartItem->weight_grams, 3, ',', '.') }} g</span></p>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-orange-200/70 pt-2 dark:border-orange-500/20">
                                        <div class="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                wire:click="decrementItem({{ $cartItem->id }})"
                                                aria-label="Kurangi jumlah {{ $cartItem->name }}"
                                                @disabled(($cartItem->cart_quantity ?? 1) <= 1)
                                                class="inline-flex size-8 items-center justify-center rounded-md border border-zinc-300 bg-white text-sm font-bold text-zinc-800 hover:bg-zinc-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-100"
                                            >
                                                −
                                            </button>
                                            <input
                                                type="number"
                                                min="1"
                                                max="{{ $cartItem->quantity }}"
                                                value="{{ $cartItem->cart_quantity ?? 1 }}"
                                                x-on:change="$wire.setItemQuantity({{ $cartItem->id }}, $event.target.value)"
                                                aria-label="Jumlah {{ $cartItem->name }}"
                                                class="h-8 w-12 rounded-md border border-zinc-300 bg-white text-center text-xs font-semibold tabular-nums text-zinc-950 outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                                            />
                                            <button
                                                type="button"
                                                wire:click="incrementItem({{ $cartItem->id }})"
                                                aria-label="Tambah jumlah {{ $cartItem->name }}"
                                                @disabled(($cartItem->cart_quantity ?? 1) >= $cartItem->quantity)
                                                class="inline-flex size-8 items-center justify-center rounded-md border border-zinc-300 bg-white text-sm font-bold text-zinc-800 hover:bg-zinc-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-100"
                                            >
                                                +
                                            </button>
                                            <span class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ $cartItem->unit->label() }} · maks {{ $cartItem->quantity }}</span>
                                        </div>

                                        <p class="text-sm font-semibold tabular-nums text-zinc-950 dark:text-white">
                                            @if ($cartItem->cart_line_total !== null)
                                                Rp{{ number_format((int) $cartItem->cart_line_total, 0, ',', '.') }}
                                            @else
                                                <span class="text-xs font-medium text-orange-700 dark:text-orange-400">Harga belum diatur</span>
                                            @endif
                                        </p>
                                    </div>

                                    @if ($canDiscount)
                                        <div class="flex items-center justify-end gap-1.5" x-data="rupiahInput(@js((string) ($cart[$cartItem->id]['discount_amount'] ?? '0')), (raw) => $wire.set('cart.{{ $cartItem->id }}.discount_amount', raw))">
                                            <label for="discount-{{ $cartItem->id }}" class="text-xs text-zinc-500 dark:text-zinc-400">Diskon</label>
                                            <div class="relative w-32">
                                                <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-xs font-medium text-zinc-500 dark:text-zinc-400">Rp</span>
                                                <input
                                                    id="discount-{{ $cartItem->id }}"
                                                    type="text"
                                                    inputmode="numeric"
                                                    autocomplete="off"
                                                    x-model="display"
                                                    x-on:input="handleInput($event)"
                                                    x-on:blur="commit()"
                                                    x-on:keydown.enter.prevent="commit(); $el.blur()"
                                                    placeholder="0"
                                                    class="min-h-8 w-full rounded-md border border-zinc-200 bg-white py-1 pr-2.5 pl-8 text-right text-xs tabular-nums text-zinc-900 shadow-xs outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-50"
                                                />
                                            </div>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- Pelanggan --}}
                <div class="space-y-3 border-t border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-zinc-950 dark:text-zinc-50">Pelanggan <span class="font-normal text-zinc-500 dark:text-zinc-400">(opsional)</span></h3>
                        @if ($customerId === '')
                            <button
                                type="button"
                                wire:click="openQuickCustomerForm"
                                class="inline-flex min-h-9 items-center rounded-lg bg-[#c95816] px-3 text-xs font-semibold text-white hover:bg-[#b14c12] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600"
                            >
                                + Baru
                            </button>
                        @endif
                    </div>

                    @if ($customerId !== '')
                        <div class="flex items-center justify-between gap-3 rounded-lg bg-zinc-50 px-3 py-2.5 dark:bg-zinc-800">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-zinc-950 dark:text-zinc-50">{{ $customerName }}</p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $customerPhone ?: 'Tanpa nomor telepon' }}</p>
                            </div>
                            <flux:button size="sm" variant="outline" class="min-h-9 shrink-0" wire:click="clearCustomer">Ganti</flux:button>
                        </div>
                    @else
                        <div class="space-y-2.5">
                            <flux:input wire:model.live.debounce.300ms="customerSearch" aria-label="Cari pelanggan terdaftar" placeholder="Cari pelanggan terdaftar..." />
                            @if ($customerMatches->isNotEmpty())
                                <ul class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 bg-white dark:divide-zinc-700 dark:border-zinc-700 dark:bg-zinc-900">
                                    @foreach ($customerMatches as $match)
                                        <li wire:key="customer-match-{{ $match->id }}">
                                            <button
                                                type="button"
                                                wire:click="selectCustomer({{ $match->id }})"
                                                class="flex min-h-11 w-full flex-col items-start justify-center px-3 py-2 text-start text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800"
                                            >
                                                <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $match->name }}</span>
                                                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $match->customer_code }} · {{ $match->phone ?: 'Tanpa nomor' }}</span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="grid gap-2.5 sm:grid-cols-2">
                                <flux:input wire:model="customerName" aria-label="Nama pembeli" placeholder="Nama pembeli" maxlength="160" />
                                <flux:input wire:model="customerPhone" aria-label="Telepon pembeli" placeholder="No. telepon" maxlength="40" />
                            </div>
                        </div>
                    @endif

                    <details class="text-sm">
                        <summary class="cursor-pointer select-none text-xs font-medium text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100">Catatan transaksi</summary>
                        <div class="mt-2">
                            <flux:textarea wire:model="notes" aria-label="Catatan transaksi" placeholder="Tambahkan catatan bila perlu" rows="2" maxlength="2000" />
                        </div>
                    </details>
                </div>

                {{-- Ringkasan pembayaran --}}
                <div class="space-y-2.5 border-t border-zinc-200 bg-zinc-50/80 px-5 py-4 text-sm dark:border-zinc-700 dark:bg-zinc-950/60">
                    <div class="flex justify-between gap-3 text-zinc-600 dark:text-zinc-300">
                        <span>Subtotal</span>
                        <span class="tabular-nums">Rp{{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>

                    @if ($canDiscount)
                        <div class="flex justify-between gap-3 text-zinc-600 dark:text-zinc-300">
                            <span>Diskon barang</span>
                            <span class="tabular-nums">−Rp{{ number_format($itemDiscountTotal, 0, ',', '.') }}</span>
                        </div>
                        <div
                            class="flex items-center justify-between gap-3"
                            x-data="rupiahInput(@js((string) $orderDiscountAmount), (raw) => $wire.set('orderDiscountAmount', raw))"
                        >
                            <label for="order-discount" class="text-zinc-600 dark:text-zinc-300">Diskon transaksi</label>
                            <div class="relative w-36">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs font-medium text-zinc-500 dark:text-zinc-400">Rp</span>
                                <input
                                    id="order-discount"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    x-model="display"
                                    x-on:input="handleInput($event)"
                                    x-on:blur="commit()"
                                    x-on:keydown.enter.prevent="commit(); $el.blur()"
                                    placeholder="0"
                                    class="min-h-9 w-full rounded-lg border border-zinc-200 bg-white py-1.5 pr-3 pl-9 text-right text-sm tabular-nums text-zinc-900 shadow-xs outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-50"
                                />
                            </div>
                        </div>
                        @if ($orderDiscountPreview > 0)
                            <div class="flex justify-between gap-3 text-xs text-zinc-500 dark:text-zinc-400">
                                <span>Potongan transaksi</span>
                                <span class="tabular-nums">−Rp{{ number_format($orderDiscountPreview, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    @endif

                    <div class="flex items-baseline justify-between gap-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                        <span class="font-semibold text-zinc-950 dark:text-white">Total</span>
                        <span class="text-xl font-semibold tabular-nums text-zinc-950 dark:text-white">Rp{{ number_format($estimatedTotal, 0, ',', '.') }}</span>
                    </div>

                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Harga dan stok divalidasi ulang saat pembayaran disimpan.</p>

                    <div class="grid gap-2 pt-2 sm:grid-cols-[auto_1fr]">
                        <flux:button variant="outline" class="min-h-11" wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft">Simpan draft</flux:button>
                        <flux:button variant="primary" class="min-h-11" wire:click="startCheckout" wire:loading.attr="disabled" wire:target="startCheckout" :disabled="$cartRows === []">Bayar sekarang</flux:button>
                    </div>
                </div>
            </section>

            {{-- Saved drafts --}}
            @if ($drafts !== [])
                <section class="app-surface pos-card space-y-3 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold text-zinc-950 dark:text-zinc-50">Draft tersimpan</h2>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ count($drafts) }} draft</span>
                    </div>
                    <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($drafts as $draft)
                            <li wire:key="saved-draft-{{ $draft->id }}" class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Draft #{{ $draft->id }}</p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $draft->items_count }} barang · {{ $draft->updated_at->format('d/m H:i') }}</p>
                                </div>
                                <div class="flex shrink-0 gap-1.5">
                                    <flux:button size="sm" variant="outline" class="min-h-9" wire:click="resumeDraft({{ $draft->id }})">Buka</flux:button>
                                    <button
                                        type="button"
                                        wire:click="confirmDiscardDraft({{ $draft->id }})"
                                        class="inline-flex min-h-9 items-center rounded-lg bg-red-600 px-2.5 text-xs font-semibold text-white hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
    </div>

    {{-- Checkout modal (cashier drawer style) --}}
    <flux:modal wire:model="showCheckout" class="w-full max-w-[calc(100vw-2rem)] md:w-3xl">
        <div
            class="max-h-[calc(100dvh-4rem)] space-y-5 overflow-y-auto"
            x-data="{
                total: {{ (int) $estimatedTotal }},
                method: $wire.entangle('paymentMethod'),
                raw: Number($wire.get('paymentAmount') || 0),
                display: '',
                init() {
                    this.syncFromWire();
                    this.$watch('$wire.showCheckout', (open) => {
                        if (open) {
                            this.total = {{ (int) $estimatedTotal }};
                            this.syncFromWire();
                        }
                    });
                    this.$watch('method', (next) => {
                        if (next !== 'cash' && this.raw !== this.total) {
                            this.setAmount(this.total);
                        }
                    });
                },
                syncFromWire() {
                    const wireVal = Number(String($wire.get('paymentAmount') ?? '').replace(/\D+/g, ''));
                    this.raw = Number.isFinite(wireVal) ? wireVal : 0;
                    this.display = this.raw > 0 ? this.format(this.raw) : '';
                },
                format(num) {
                    return new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(num)));
                },
                setAmount(num) {
                    this.raw = Math.max(0, Math.round(num));
                    this.display = this.raw > 0 ? this.format(this.raw) : '';
                    $wire.set('paymentAmount', String(this.raw), false);
                },
                addAmount(delta) {
                    this.setAmount(this.raw + delta);
                },
                onInput(event) {
                    const digits = String(event.target.value ?? '').replace(/\D+/g, '');
                    this.raw = digits === '' ? 0 : Number(digits);
                    this.display = digits === '' ? '' : this.format(this.raw);
                    event.target.value = this.display;
                    $wire.set('paymentAmount', digits === '' ? '' : String(this.raw), false);
                },
                get diff() {
                    return this.raw - this.total;
                },
                get canSubmit() {
                    if (this.total <= 0 && this.raw === 0) return true;
                    return this.method === 'cash' ? this.raw >= this.total : this.raw === this.total;
                }
            }"
        >
            <div>
                <flux:heading size="lg">Pembayaran kasir</flux:heading>
                <flux:subheading>Harga dan ketersediaan barang divalidasi ulang di server saat transaksi disimpan.</flux:subheading>
            </div>

            <form wire:submit="completeSale" class="space-y-5">
                <div class="grid gap-5 md:grid-cols-2">
                    {{-- Left column: Cash register calculation --}}
                    <div class="space-y-4">
                        <div class="rounded-xl border border-zinc-300 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/80">
                            <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Total tagihan</p>
                            <p class="mt-1 text-3xl font-bold tabular-nums text-zinc-950 dark:text-white">Rp{{ number_format($estimatedTotal, 0, ',', '.') }}</p>
                        </div>

                        <div class="space-y-2">
                            <label for="checkout-payment-amount" class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                Uang masuk / jumlah pembayaran
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-base font-semibold text-zinc-500 dark:text-zinc-400">Rp</span>
                                <input
                                    id="checkout-payment-amount"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    x-model="display"
                                    x-on:input="onInput($event)"
                                    placeholder="0"
                                    required
                                    class="min-h-12 w-full rounded-lg border border-zinc-300 bg-white py-2.5 pr-4 pl-11 text-right text-xl font-semibold tabular-nums text-zinc-950 shadow-xs outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white"
                                />
                            </div>
                            @error('paymentAmount')
                                <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                            @enderror

                            <div class="flex flex-wrap gap-2 pt-1">
                                <button
                                    type="button"
                                    x-on:click="setAmount(total)"
                                    wire:click="refreshPaymentAmount"
                                    class="inline-flex min-h-9 items-center rounded-lg border border-zinc-300 bg-white px-3 text-xs font-semibold text-zinc-800 hover:bg-zinc-50 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
                                >
                                    Uang pas
                                </button>
                                <template x-if="method === 'cash'">
                                    <div class="flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            x-on:click="addAmount(50000)"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-zinc-300 bg-white px-3 text-xs font-semibold tabular-nums text-zinc-800 hover:bg-zinc-50 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
                                        >
                                            +50.000
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="addAmount(100000)"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-zinc-300 bg-white px-3 text-xs font-semibold tabular-nums text-zinc-800 hover:bg-zinc-50 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
                                        >
                                            +100.000
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="addAmount(500000)"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-zinc-300 bg-white px-3 text-xs font-semibold tabular-nums text-zinc-800 hover:bg-zinc-50 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
                                        >
                                            +500.000
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Live Kembalian / Kurang readout --}}
                        <div
                            class="rounded-xl border p-4 transition-colors"
                            x-bind:class="diff >= 0 && (method === 'cash' || diff === 0)
                                ? 'border-emerald-300 bg-emerald-50 dark:border-emerald-700 dark:bg-emerald-950/50'
                                : 'border-red-300 bg-red-50 dark:border-red-700 dark:bg-red-950/50'"
                        >
                            <template x-if="method === 'cash' && diff >= 0">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="text-sm font-medium text-emerald-900 dark:text-emerald-200">Kembalian</span>
                                    <span class="text-2xl font-bold tabular-nums text-emerald-800 dark:text-emerald-100" x-text="'Rp' + format(diff)"></span>
                                </div>
                            </template>
                            <template x-if="method === 'cash' && diff < 0">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="text-sm font-medium text-red-900 dark:text-red-200">Uang kurang</span>
                                    <span class="text-2xl font-bold tabular-nums text-red-700 dark:text-red-200" x-text="'Rp' + format(Math.abs(diff))"></span>
                                </div>
                            </template>
                            <template x-if="method !== 'cash' && diff === 0">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-sm font-medium text-emerald-900 dark:text-emerald-200">Status non-tunai</span>
                                    <span class="text-sm font-semibold text-emerald-800 dark:text-emerald-100">Nominal sesuai tagihan</span>
                                </div>
                            </template>
                            <template x-if="method !== 'cash' && diff !== 0">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="text-sm font-medium text-red-900 dark:text-red-200">Non-tunai harus pas</span>
                                    <span class="text-lg font-bold tabular-nums text-red-700 dark:text-red-200" x-text="'Rp' + format(total)"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Right column: Method, reference, and optional proof --}}
                    <div class="space-y-4">
                        <flux:select wire:model="paymentMethod" label="Metode pembayaran" required>
                            @foreach ($paymentMethods as $method)
                                <option value="{{ $method->value }}">{{ $method->label() }}</option>
                            @endforeach
                        </flux:select>

                        <flux:input wire:model="referenceNumber" label="Nomor referensi (opsional)" placeholder="No. referensi transfer, QRIS, atau debit" maxlength="120" />

                        <div class="space-y-2">
                            <label for="checkout-payment-proof" class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                Bukti transaksi <span class="font-normal text-zinc-500 dark:text-zinc-400">(opsional)</span>
                            </label>
                            <input
                                id="checkout-payment-proof"
                                type="file"
                                wire:model="paymentProof"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full cursor-pointer rounded-lg border border-zinc-300 bg-white text-sm text-zinc-700 file:mr-3 file:cursor-pointer file:border-0 file:bg-zinc-100 file:px-3 file:py-2.5 file:text-xs file:font-semibold file:text-zinc-900 hover:file:bg-zinc-200 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-300 dark:file:bg-zinc-800 dark:file:text-zinc-100 dark:hover:file:bg-zinc-700"
                            />
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">JPG, PNG, atau WebP maksimal 5 MB. Otomatis dikompres saat disimpan.</p>
                            <p wire:loading wire:target="paymentProof" class="text-xs font-medium text-orange-700 dark:text-orange-300">Mengunggah foto bukti...</p>
                            @error('paymentProof')
                                <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                            @enderror

                            @if ($paymentProof)
                                <div class="flex items-center gap-3 rounded-lg border border-zinc-200 bg-zinc-50 p-2.5 dark:border-zinc-700 dark:bg-zinc-800/70">
                                    @if (method_exists($paymentProof, 'isPreviewable') && $paymentProof->isPreviewable())
                                        <img src="{{ $paymentProof->temporaryUrl() }}" alt="Preview bukti transaksi" class="size-14 rounded-md object-cover" />
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs font-medium text-zinc-900 dark:text-zinc-100">{{ $paymentProof->getClientOriginalName() }}</p>
                                        <p class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ number_format($paymentProof->getSize() / 1024, 0, ',', '.') }} KB</p>
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="removePaymentProof"
                                        class="inline-flex min-h-8 items-center rounded-md bg-red-600 px-2.5 text-xs font-semibold text-white hover:bg-red-700"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 pt-4 sm:flex-row sm:justify-end dark:border-zinc-700">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeCheckout">Kembali</flux:button>
                    <flux:button
                        type="submit"
                        variant="primary"
                        class="min-h-11"
                        wire:loading.attr="disabled"
                        wire:target="completeSale,paymentProof"
                        x-bind:disabled="!canSubmit"
                    >
                        Simpan &amp; cetak nota
                    </flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- Receipt Preview modal (shown after sale completion) --}}
    <flux:modal wire:model="showReceiptModal" class="w-full max-w-[calc(100vw-2rem)] md:w-5xl">
        <div class="space-y-4">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <flux:heading size="lg">Preview nota penjualan</flux:heading>
                    <flux:subheading>Invoice {{ $completedInvoiceNumber }} — cetak atau simpan sebagai PDF.</flux:subheading>
                </div>
            </div>

            @if ($completedSaleId !== null)
                <div class="overflow-hidden rounded-lg border border-zinc-300 bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900">
                    <iframe
                        id="pos-receipt-preview-frame"
                        src="{{ route('sales.receipt', $completedSaleId) }}"
                        title="Preview Nota Penjualan {{ $completedInvoiceNumber }}"
                        class="h-[68vh] w-full bg-white"
                    ></iframe>
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeReceiptModal">Tutup</flux:button>
                    <div class="flex flex-wrap gap-2">
                        <flux:button :href="route('sales.receipt', $completedSaleId)" target="_blank" rel="noopener" variant="outline" class="min-h-11">Buka tab baru</flux:button>
                        <flux:button
                            type="button"
                            variant="outline"
                            class="min-h-11"
                            x-on:click="document.getElementById('pos-receipt-preview-frame')?.contentWindow?.downloadReceiptAsPdf?.('#receipt-sheet', 'nota-pembelian-{{ $completedInvoiceNumber }}.pdf', $el)"
                        >
                            Unduh Nota
                        </flux:button>
                        <flux:button type="button" variant="primary" class="min-h-11" wire:click="startNewTransaction">Transaksi baru</flux:button>
                    </div>
                </div>
            @endif
        </div>
    </flux:modal>

    {{-- QR Scanner modal --}}
    <flux:modal wire:model="showQrScanner" class="md:w-lg">
        <div x-data="qrScanner" class="space-y-5">
            <div>
                <flux:heading size="lg">Pindai QR barang</flux:heading>
                <flux:subheading>Arahkan kamera ke label barang. Kode QR hanya memuat token barang.</flux:subheading>
            </div>
            <div id="qr-reader" x-ref="reader" wire:ignore class="min-h-64 overflow-hidden rounded-lg bg-zinc-950" aria-label="Tampilan kamera untuk pemindaian QR"></div>
            <p x-show="starting" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Membuka kamera...</p>
            <p x-show="errorMessage" x-text="errorMessage" role="alert" class="text-sm text-red-700 dark:text-red-300"></p>
            <div class="flex justify-end gap-2">
                <flux:button x-show="errorMessage" type="button" variant="outline" class="min-h-11" x-on:click="isOpen = true; start()">Coba lagi</flux:button>
                <flux:button variant="outline" class="min-h-11" wire:click="closeQrScanner">Tutup</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Quick Customer modal --}}
    <flux:modal wire:model="showQuickCustomer" class="md:w-lg">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Pelanggan baru</flux:heading>
                <flux:subheading>Hanya nama dan telepon yang diperlukan untuk pencatatan cepat.</flux:subheading>
            </div>
            <form wire:submit="createQuickCustomer" class="space-y-4">
                <flux:input wire:model="quickCustomerName" label="Nama pelanggan" placeholder="Nama lengkap pelanggan" required maxlength="160" />
                <flux:input wire:model="quickCustomerPhone" label="Nomor telepon" placeholder="Mis. 081234567890" maxlength="40" autocomplete="tel" />
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeQuickCustomerForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="createQuickCustomer">Simpan pelanggan</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- Confirm discard draft modal --}}
    <flux:modal wire:model="showDiscardDraftModal" class="md:w-lg">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">Hapus draft transaksi</flux:heading>
                <flux:subheading>Draft yang dihapus tidak dapat dibuka kembali. Stok barang tidak terpengaruh.</flux:subheading>
            </div>
            @if ($discardingDraftId !== null)
                <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3.5 text-sm font-medium text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-50">
                    Draft #{{ $discardingDraftId }}
                </div>
            @endif
            <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeDiscardDraftModal">Batal</flux:button>
                <flux:button type="button" variant="danger" class="min-h-11" wire:click="discardDraft" wire:loading.attr="disabled" wire:target="discardDraft">Hapus draft</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
