@php
    $previewStoreName = 'ANARA GOLD';
    $previewHeaderLogoUrl = asset('images/anara-gold-logo.png');
    $previewWatermarkUrl = asset('images/anara-gold-mark-cream.png');
    $previewAddress = trim($address) !== '' ? trim($address) : 'Jl. Pangeran Sogiri, RT.04/RW.03, Tanah Baru, Kec. Bogor Utara, Kota Bogor, Jawa Barat, 16154';
    $previewPhone = trim($phone) !== '' ? trim($phone) : '0815-8611-6493';
    $previewTagline = trim($receiptTagline) !== '' ? trim($receiptTagline) : 'AMAN - TRANSPARAN - HARGA TERBAIK';
    $previewInstagram = trim($receiptInstagram) !== '' ? trim($receiptInstagram) : '@anaraagold';
    $previewFooter = trim($receiptFooter);

    $previewPurchaseNotes = collect(preg_split('/\r\n|\r|\n/', (string) $receiptPurchaseNotes))
        ->map(fn (string $line): string => trim($line))
        ->filter()
        ->values();
    if ($previewPurchaseNotes->isEmpty()) {
        $previewPurchaseNotes = collect([
            'Barang/emas yang dibeli telah diperiksa, dihitung dan disetujui oleh kedua belah pihak.',
            'Pembeli menyatakan bahwa transaksi ini dilakukan secara sukarela dan sudah sesuai dengan harga yang disepakati.',
            'Nota ini sebagai bukti pembelian yang sah.',
        ]);
    }

    $previewSaleStatement = trim($receiptSaleStatement) !== ''
        ? trim($receiptSaleStatement)
        : 'Dengan ini saya menyatakan bahwa barang/emas yang dijual pada transaksi ini adalah milik pribadi saya, bukan hasil dari tindak kriminal, pencurian, atau kegiatan ilegal lainnya. Apabila di kemudian hari ditemukan bahwa barang tersebut berasal dari tindak kriminal, saya bersedia bertanggung jawab sesuai dengan hukum yang berlaku.';

    $safeLabelWidth = max(20.0, min(100.0, is_numeric($labelWidthMm) ? (float) $labelWidthMm : (float) $settings->label_width_mm));
    $safeLabelHeight = max(10.0, min(60.0, is_numeric($labelHeightMm) ? (float) $labelHeightMm : (float) $settings->label_height_mm));
    $safeLabelFont = max(5.0, min(16.0, is_numeric($labelFontSizePt) ? (float) $labelFontSizePt : (float) $settings->label_font_size_pt));
    $safeMarginTop = max(0.0, min(20.0, is_numeric($labelMarginTopMm) ? (float) $labelMarginTopMm : (float) $settings->label_margin_top_mm));
    $safeMarginRight = max(0.0, min(20.0, is_numeric($labelMarginRightMm) ? (float) $labelMarginRightMm : (float) $settings->label_margin_right_mm));
    $safeMarginBottom = max(0.0, min(20.0, is_numeric($labelMarginBottomMm) ? (float) $labelMarginBottomMm : (float) $settings->label_margin_bottom_mm));
    $safeMarginLeft = max(0.0, min(20.0, is_numeric($labelMarginLeftMm) ? (float) $labelMarginLeftMm : (float) $settings->label_margin_left_mm));
    $qrBoxMm = max(8.0, min(18.0, $safeLabelHeight - $safeMarginTop - $safeMarginBottom));
@endphp

<div class="w-full space-y-6" x-data="{ previewTab: 'pembelian' }">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Nota &amp; Label</flux:heading>
            <flux:subheading>Sesuaikan identitas toko, teks pada nota Pembelian (POS) &amp; Penjualan (Buyback), serta ukuran label QR barang.</flux:subheading>
        </div>
        <flux:button variant="outline" class="min-h-11 shrink-0" :href="route('store-settings.calibration')" target="_blank" rel="noopener">Uji kalibrasi printer</flux:button>
    </header>

    <div class="grid min-w-0 items-start gap-6 xl:grid-cols-[minmax(0,1.15fr)_minmax(24rem,0.95fr)]">
        <div class="min-w-0 space-y-6">
            <form wire:submit="save" class="space-y-6">
                <section class="app-surface space-y-5 p-5">
                    <div>
                        <flux:heading level="2" size="lg">Identitas toko pada nota &amp; label</flux:heading>
                        <flux:subheading>Tampil pada header hitam-emas kedua nota dan pada label QR barang.</flux:subheading>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <flux:input value="ANARA GOLD" label="Nama toko" disabled />
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Terkunci untuk menjaga konsistensi nota &amp; label.</p>
                        </div>
                        <flux:input wire:model.live.debounce.200ms="phone" label="Nomor telepon / WhatsApp" placeholder="Mis. 0815-8611-6493" type="tel" maxlength="40" autocomplete="tel" />
                        <flux:textarea wire:model.live.debounce.200ms="address" label="Alamat toko" placeholder="Jl. Pangeran Sogiri, RT.04/RW.03, Bogor" rows="2" maxlength="2000" class="md:col-span-2" />
                    </div>

                    <div class="space-y-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        <p class="text-sm font-medium text-zinc-800 dark:text-zinc-100">Logo header nota</p>
                        <div class="flex flex-wrap items-center gap-4 rounded-lg border border-zinc-200 bg-zinc-950 px-4 py-3 dark:border-zinc-700">
                            <img src="{{ $previewHeaderLogoUrl }}" alt="ANARA GOLD" class="h-12 w-auto object-contain" />
                            <p class="text-xs text-zinc-300">Terkunci — kedua nota PDF &amp; PNG menggunakan logo resmi <span class="font-medium text-amber-200">anara-gold-logo.png</span>.</p>
                        </div>
                    </div>
                </section>

                <section class="app-surface space-y-5 p-5">
                    <div>
                        <flux:heading level="2" size="lg">Isi template nota (PDF &amp; Gambar)</flux:heading>
                        <flux:subheading>Nota menggunakan format A4 portrait dan dapat diunduh sebagai PDF maupun gambar PNG.</flux:subheading>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <flux:input wire:model.live.debounce.200ms="receiptTagline" label="Tagline header nota" placeholder="AMAN - TRANSPARAN - HARGA TERBAIK" maxlength="160" />
                        <flux:input wire:model.live.debounce.200ms="receiptInstagram" label="Akun Instagram footer" placeholder="@anaraagold" maxlength="80" />
                    </div>

                    <div x-on:focusin="previewTab = 'pembelian'">
                        <flux:textarea
                            wire:model.live.debounce.200ms="receiptPurchaseNotes"
                            label="5. Catatan — Nota Pembelian Emas (POS)"
                            placeholder="Tulis satu poin per baris. Kosongkan untuk memakai catatan standar."
                            rows="3"
                            maxlength="2000"
                        />
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Setiap baris baru otomatis menjadi satu nomor urut di kotak catatan nota POS.</p>
                    </div>

                    <div x-on:focusin="previewTab = 'penjualan'">
                        <flux:textarea
                            wire:model.live.debounce.200ms="receiptSaleStatement"
                            label="5. Pernyataan — Nota Penjualan Emas (Buyback)"
                            placeholder="Kosongkan untuk memakai pernyataan kepemilikan standar."
                            rows="3"
                            maxlength="2000"
                        />
                    </div>

                    <flux:textarea
                        wire:model.live.debounce.200ms="receiptFooter"
                        label="Pesan tambahan footer nota (opsional)"
                        placeholder="Mis. Terima kasih sudah berbelanja."
                        rows="2"
                        maxlength="500"
                    />
                </section>

                <section class="app-surface space-y-5 p-5" x-on:click="previewTab = 'label'">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <flux:heading level="2" size="lg">Pengaturan label barang</flux:heading>
                            <flux:subheading>Ukuran dan margin dalam milimeter. Harga jual tidak dicetak pada label.</flux:subheading>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <flux:button type="button" size="sm" variant="outline" wire:click="applyLabelPreset('40', '20', '6.5')" x-on:click="previewTab = 'label'">40 × 20 mm</flux:button>
                            <flux:button type="button" size="sm" variant="outline" wire:click="applyLabelPreset('50', '25', '7.5')" x-on:click="previewTab = 'label'">50 × 25 mm</flux:button>
                            <flux:button type="button" size="sm" variant="outline" wire:click="applyLabelPreset('60', '30', '8.5')" x-on:click="previewTab = 'label'">60 × 30 mm</flux:button>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Susunan cetak label default">
                        @foreach ([
                            'thermal' => ['title' => 'Printer thermal (1 per halaman)', 'desc' => 'Cocok untuk roll stiker label perhiasan'],
                            'a4' => ['title' => 'Lembar label A4', 'desc' => 'Cetak banyak label dalam satu halaman A4'],
                        ] as $layoutValue => $layoutMeta)
                            <label
                                @class([
                                    'flex min-h-11 cursor-pointer flex-col justify-between rounded-xl border p-3.5 transition-colors',
                                    'border-orange-500 bg-orange-50/70 dark:border-orange-400 dark:bg-orange-500/10' => $defaultLabelLayout === $layoutValue,
                                    'border-zinc-200 bg-white hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:bg-zinc-800' => $defaultLabelLayout !== $layoutValue,
                                ])
                            >
                                <span class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-50">{{ $layoutMeta['title'] }}</span>
                                    <input
                                        type="radio"
                                        name="defaultLabelLayout"
                                        value="{{ $layoutValue }}"
                                        wire:model.live="defaultLabelLayout"
                                        x-on:change="previewTab = 'label'"
                                        class="size-4 accent-[#c95816]"
                                    />
                                </span>
                                <span class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">{{ $layoutMeta['desc'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('defaultLabelLayout') <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror

                    <div class="grid gap-4 sm:grid-cols-3">
                        <flux:input type="number" min="20" max="100" step="0.1" wire:model.live.debounce.200ms="labelWidthMm" label="Lebar label (mm)" placeholder="Mis. 50" required />
                        <flux:input type="number" min="10" max="60" step="0.1" wire:model.live.debounce.200ms="labelHeightMm" label="Tinggi label (mm)" placeholder="Mis. 25" required />
                        <flux:input type="number" min="5" max="16" step="0.5" wire:model.live.debounce.200ms="labelFontSizePt" label="Ukuran huruf (pt)" placeholder="Mis. 7.5" required />
                    </div>

                    <div class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        <p class="text-sm font-medium text-zinc-800 dark:text-zinc-100">Margin dalam label (mm)</p>
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                            <flux:input type="number" min="0" max="20" step="0.1" wire:model.live.debounce.200ms="labelMarginTopMm" label="Atas" placeholder="1.5" required />
                            <flux:input type="number" min="0" max="20" step="0.1" wire:model.live.debounce.200ms="labelMarginRightMm" label="Kanan" placeholder="1.5" required />
                            <flux:input type="number" min="0" max="20" step="0.1" wire:model.live.debounce.200ms="labelMarginBottomMm" label="Bawah" placeholder="1.5" required />
                            <flux:input type="number" min="0" max="20" step="0.1" wire:model.live.debounce.200ms="labelMarginLeftMm" label="Kiri" placeholder="1.5" required />
                        </div>
                    </div>
                </section>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="save,logo">
                        <span wire:loading.remove wire:target="save">Simpan pengaturan</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </flux:button>
                </div>
            </form>
        </div>

        <aside class="min-w-0 space-y-4 xl:sticky xl:top-6" aria-label="Pratinjau langsung cetakan">
            <section class="app-surface space-y-4 p-4 sm:p-5">
                <div class="space-y-3">
                    <div>
                        <h2 class="text-base font-semibold text-zinc-950 dark:text-white">Pratinjau langsung</h2>
                        <p class="text-xs text-zinc-600 dark:text-zinc-300">Perubahan di form langsung tampil pada contoh nota dan label.</p>
                    </div>
                    <div class="grid grid-cols-3 rounded-lg border border-zinc-200 bg-zinc-50 p-1 dark:border-zinc-700 dark:bg-zinc-950" role="tablist" aria-label="Pilih pratinjau">
                        <button
                            type="button"
                            role="tab"
                            x-on:click="previewTab = 'pembelian'"
                            x-bind:aria-selected="(previewTab === 'pembelian').toString()"
                            x-bind:class="previewTab === 'pembelian' ? 'bg-accent text-white shadow-xs' : 'text-zinc-700 hover:text-zinc-950 dark:text-zinc-300 dark:hover:text-white'"
                            class="min-h-9 rounded-md px-2 text-xs font-medium transition-colors"
                        >
                            Pembelian
                        </button>
                        <button
                            type="button"
                            role="tab"
                            x-on:click="previewTab = 'penjualan'"
                            x-bind:aria-selected="(previewTab === 'penjualan').toString()"
                            x-bind:class="previewTab === 'penjualan' ? 'bg-accent text-white shadow-xs' : 'text-zinc-700 hover:text-zinc-950 dark:text-zinc-300 dark:hover:text-white'"
                            class="min-h-9 rounded-md px-2 text-xs font-medium transition-colors"
                        >
                            Penjualan
                        </button>
                        <button
                            type="button"
                            role="tab"
                            x-on:click="previewTab = 'label'"
                            x-bind:aria-selected="(previewTab === 'label').toString()"
                            x-bind:class="previewTab === 'label' ? 'bg-accent text-white shadow-xs' : 'text-zinc-700 hover:text-zinc-950 dark:text-zinc-300 dark:hover:text-white'"
                            class="min-h-9 rounded-md px-2 text-xs font-medium transition-colors"
                        >
                            Label
                        </button>
                    </div>
                </div>

                {{-- Tab 1: Preview Nota Pembelian (POS) --}}
                <div x-show="previewTab === 'pembelian'" class="space-y-2">
                    <div class="flex items-center justify-between text-xs text-zinc-600 dark:text-zinc-300">
                        <span>Template transaksi POS</span>
                        <span class="rounded-full bg-orange-50 px-2.5 py-0.5 font-medium text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">A4 · PDF / PNG</span>
                    </div>

                    <div class="relative mx-auto flex aspect-[210/297] w-full max-w-[360px] flex-col overflow-hidden rounded-lg border border-zinc-300 bg-[#faf5ea] font-sans text-[8px] leading-snug text-[#1d160e] shadow-md tabular-nums">
                        <img src="{{ $previewWatermarkUrl }}" alt="" aria-hidden="true" class="pointer-events-none absolute top-[54%] left-1/2 z-0 w-[68%] -translate-x-1/2 -translate-y-1/2 opacity-25 select-none" />
                        <div class="relative z-10 bg-gradient-to-b from-[#0b0a08] to-[#241b10] px-3 pt-2.5 pb-2 text-[#f6dc9b]">
                            <div class="flex items-center justify-between gap-2">
                                <img src="{{ $previewHeaderLogoUrl }}" alt="ANARA GOLD" class="h-10 w-auto max-w-[165px] object-contain shrink-0" />
                                <div class="text-right shrink-0">
                                    <p class="text-[9.5px] font-bold leading-tight text-[#fff8e8]">BUKTI TRANSAKSI<br>PEMBELIAN EMAS</p>
                                    <p class="mt-0.5 text-[5.5px] font-sans tracking-wide text-[#ebd090]">{{ $previewTagline }}</p>
                                </div>
                            </div>
                            <p class="mt-1.5 border-t border-[#d8b45c]/30 pt-1 text-center font-sans text-[7px] text-[#f0e6cf]">{{ $previewAddress }}</p>
                        </div>

                        <div class="relative z-10 space-y-2 p-2.5">
                            <div class="flex justify-end">
                                <span class="border border-[#d9c493] bg-[#f5eedf] px-2 py-0.5 font-bold">Tanggal : <span class="font-normal underline">20 Desember 2026</span></span>
                            </div>

                            <div>
                                <div class="inline-block bg-gradient-to-r from-[#dcb96a] to-[#ecd496] px-2 py-0.5 text-[6.5px] font-bold uppercase">1. Data Pembeli</div>
                                <div class="border border-[#dccaa2] bg-[#fffaef] px-2 py-1.5 text-[7px]">
                                    <p><span class="inline-block w-12 font-semibold">NAMA</span>: Siti Rahma</p>
                                    <p><span class="inline-block w-12 font-semibold">No. HP</span>: 0812-3456-7890</p>
                                </div>
                            </div>

                            <div>
                                <div class="inline-block bg-gradient-to-r from-[#dcb96a] to-[#ecd496] px-2 py-0.5 text-[6.5px] font-bold uppercase">2. Rincian Emas yang Dibeli</div>
                                <table class="w-full border-collapse border border-[#5e4b2b] bg-[#fffaef] text-[6.5px]">
                                    <thead class="bg-[#edd395]">
                                        <tr>
                                            <th class="border border-[#5e4b2b] px-1 py-0.5">No.</th>
                                            <th class="border border-[#5e4b2b] px-1 py-0.5">Jenis Emas</th>
                                            <th class="border border-[#5e4b2b] px-1 py-0.5">Kadar</th>
                                            <th class="border border-[#5e4b2b] px-1 py-0.5">Berat</th>
                                            <th class="border border-[#5e4b2b] px-1 py-0.5 text-right">Total (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="border border-[#5e4b2b] px-1 py-0.5 text-center">1</td>
                                            <td class="border border-[#5e4b2b] px-1 py-0.5">Cincin Emas Polos</td>
                                            <td class="border border-[#5e4b2b] px-1 py-0.5 text-center">22K</td>
                                            <td class="border border-[#5e4b2b] px-1 py-0.5 text-center">2,350</td>
                                            <td class="border border-[#5e4b2b] px-1 py-0.5 text-right tabular-nums">3.675.000</td>
                                        </tr>
                                        <tr><td class="border border-[#5e4b2b] px-1 py-1 text-center">2</td><td class="border border-[#5e4b2b]"></td><td class="border border-[#5e4b2b]"></td><td class="border border-[#5e4b2b]"></td><td class="border border-[#5e4b2b]"></td></tr>
                                    </tbody>
                                </table>
                            </div>

                            <div>
                                <div class="inline-block bg-gradient-to-r from-[#dcb96a] to-[#ecd496] px-2 py-0.5 text-[6.5px] font-bold uppercase">3. Gambar / Sketsa Emas</div>
                                <div class="mt-0.5 grid grid-cols-4 gap-1">
                                    @for ($i = 0; $i < 4; $i++)
                                        <div class="aspect-square border border-[#dccaa2] bg-[#f8f2e4] grid place-items-center text-[6px] text-[#9b8459]">{{ $i === 0 ? 'Foto' : '' }}</div>
                                    @endfor
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <div class="inline-block bg-gradient-to-r from-[#dcb96a] to-[#ecd496] px-2 py-0.5 text-[6.5px] font-bold uppercase">4. Total Pembelian</div>
                                    <div class="border-2 border-[#e3c277] bg-[#fcf6e8] p-2 text-[11px] font-bold tabular-nums">Rp 3.675.000</div>
                                </div>
                                <div>
                                    <div class="inline-block bg-gradient-to-r from-[#dcb96a] to-[#ecd496] px-2 py-0.5 text-[6.5px] font-bold uppercase">5. Catatan</div>
                                    <div class="border border-[#dccaa2] bg-[#fbf6eb] p-1.5 font-sans text-[5.8px] leading-tight">
                                        <ol class="list-decimal space-y-0.5 pl-2.5">
                                            @foreach ($previewPurchaseNotes->take(4) as $noteLine)
                                                <li>{{ $noteLine }}</li>
                                            @endforeach
                                        </ol>
                                    </div>
                                </div>
                            </div>

                            <div class="mx-auto w-3/4">
                                <div class="mx-auto w-2/3 bg-gradient-to-r from-[#dcb96a] to-[#ecd496] py-0.5 text-center text-[6.5px] font-bold uppercase">6. Tanda Tangan</div>
                                <div class="grid grid-cols-2 gap-1.5 text-center text-[6.5px]">
                                    <div class="flex h-10 flex-col justify-between border border-[#dccaa2] bg-[#fbf6eb] p-1"><span>Pembeli</span><span>(...........)</span></div>
                                    <div class="flex h-10 flex-col justify-between border border-[#dccaa2] bg-[#fbf6eb] p-1"><span>Petugas</span><span>(...........)</span></div>
                                </div>
                            </div>
                        </div>

                        <div class="relative z-10 mt-auto bg-[#0e0b08] px-2.5 py-1.5">
                            <div class="flex items-center justify-between rounded-full bg-[#3d2e1b] px-3 py-1 font-sans text-[6px] text-[#f6e7c4]">
                                <span>Thank You For Your Business.</span>
                                <span>{{ $previewPhone }}</span>
                                <span>{{ $previewInstagram }}</span>
                            </div>
                            @if ($previewFooter !== '')
                                <p class="mt-1 text-center font-sans text-[5.8px] text-[#e6d5b2]">{{ $previewFooter }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Tab 2: Preview Nota Penjualan (Buyback) --}}
                <div x-show="previewTab === 'penjualan'" x-cloak class="space-y-2">
                    <div class="flex items-center justify-between text-xs text-zinc-600 dark:text-zinc-300">
                        <span>Template transaksi Buyback</span>
                        <span class="rounded-full bg-orange-50 px-2.5 py-0.5 font-medium text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">A4 · PDF / PNG</span>
                    </div>

                    <div class="relative mx-auto flex aspect-[210/297] w-full max-w-[360px] flex-col overflow-hidden rounded-lg border border-zinc-300 bg-[#faf5ea] font-sans text-[8px] leading-snug text-[#1d160e] shadow-md tabular-nums">
                        <img src="{{ $previewWatermarkUrl }}" alt="" aria-hidden="true" class="pointer-events-none absolute top-[54%] left-1/2 z-0 w-[68%] -translate-x-1/2 -translate-y-1/2 opacity-25 select-none" />
                        <div class="relative z-10 bg-gradient-to-b from-[#0b0a08] to-[#241b10] px-3 pt-2.5 pb-2 text-[#f6dc9b]">
                            <div class="flex items-center justify-between gap-2">
                                <img src="{{ $previewHeaderLogoUrl }}" alt="ANARA GOLD" class="h-10 w-auto max-w-[165px] object-contain shrink-0" />
                                <div class="text-right shrink-0">
                                    <p class="text-[9.5px] font-bold leading-tight text-[#fff8e8]">BUKTI TRANSAKSI<br>PENJUALAN EMAS</p>
                                    <p class="mt-0.5 text-[5.5px] font-sans tracking-wide text-[#ebd090]">{{ $previewTagline }}</p>
                                </div>
                            </div>
                            <p class="mt-1.5 border-t border-[#d8b45c]/30 pt-1 text-center font-sans text-[7px] text-[#f0e6cf]">{{ $previewAddress }}</p>
                        </div>

                        <div class="relative z-10 space-y-2 p-2.5">
                            <div class="flex justify-end">
                                <span class="border border-[#d9c493] bg-[#f5eedf] px-2 py-0.5 font-bold">Tanggal : <span class="font-normal underline">20 Desember 2026</span></span>
                            </div>

                            <div>
                                <div class="inline-block bg-gradient-to-r from-[#dcb96a] to-[#ecd496] px-2 py-0.5 text-[6.5px] font-bold uppercase">1. Data Penjualan</div>
                                <div class="border border-[#dccaa2] bg-[#fffaef] px-2 py-1.5 text-[7px]">
                                    <p><span class="inline-block w-12 font-semibold">NAMA</span>: Budi Santoso</p>
                                    <p><span class="inline-block w-12 font-semibold">No. HP</span>: 0812-9876-5432</p>
                                </div>
                            </div>

                            <div>
                                <div class="inline-block bg-gradient-to-r from-[#dcb96a] to-[#ecd496] px-2 py-0.5 text-[6.5px] font-bold uppercase">2. Rincian Emas yang Dijual</div>
                                <table class="w-full border-collapse border border-[#5e4b2b] bg-[#fffaef] text-[6.5px]">
                                    <thead class="bg-[#edd395]">
                                        <tr>
                                            <th class="border border-[#5e4b2b] px-1 py-0.5">No.</th>
                                            <th class="border border-[#5e4b2b] px-1 py-0.5">Jenis Emas</th>
                                            <th class="border border-[#5e4b2b] px-1 py-0.5">Kadar</th>
                                            <th class="border border-[#5e4b2b] px-1 py-0.5">Berat</th>
                                            <th class="border border-[#5e4b2b] px-1 py-0.5 text-right">Total (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="border border-[#5e4b2b] px-1 py-0.5 text-center">1</td>
                                            <td class="border border-[#5e4b2b] px-1 py-0.5">Gelang Emas Rantai</td>
                                            <td class="border border-[#5e4b2b] px-1 py-0.5 text-center">18K</td>
                                            <td class="border border-[#5e4b2b] px-1 py-0.5 text-center">3,000</td>
                                            <td class="border border-[#5e4b2b] px-1 py-0.5 text-right tabular-nums">3.150.000</td>
                                        </tr>
                                        <tr><td class="border border-[#5e4b2b] px-1 py-1 text-center">2</td><td class="border border-[#5e4b2b]"></td><td class="border border-[#5e4b2b]"></td><td class="border border-[#5e4b2b]"></td><td class="border border-[#5e4b2b]"></td></tr>
                                    </tbody>
                                </table>
                            </div>

                            <div>
                                <div class="inline-block bg-gradient-to-r from-[#dcb96a] to-[#ecd496] px-2 py-0.5 text-[6.5px] font-bold uppercase">3. Total Dibayarkan</div>
                                <div class="border-2 border-[#e3c277] bg-[#fcf6e8] px-2.5 py-1.5 text-[11px] font-bold tabular-nums">Rp 3.150.000</div>
                            </div>

                            <div>
                                <div class="inline-block bg-gradient-to-r from-[#dcb96a] to-[#ecd496] px-2 py-0.5 text-[6.5px] font-bold uppercase">4. Metode Pembayaran</div>
                                <div class="grid grid-cols-[1fr_1.6fr] gap-2 border-2 border-[#e3c277] bg-[#fcf6e8] p-2 text-[6.5px]">
                                    <div class="space-y-1 border-r border-[#2c2214] pr-2">
                                        <p>☐ Tunai</p>
                                        <p>☑ Transfer</p>
                                    </div>
                                    <div class="space-y-0.5">
                                        <p class="font-bold">No. Rekening Penerima</p>
                                        <p class="border-b border-[#3a2e19]/40">Bank: BCA</p>
                                        <p class="border-b border-[#3a2e19]/40">No. Rek: 1234567890</p>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-[1.1fr_1fr] gap-2">
                                <div>
                                    <div class="mx-auto w-3/4 bg-gradient-to-r from-[#dcb96a] to-[#ecd496] py-0.5 text-center text-[6px] font-bold uppercase">6. Tanda Tangan</div>
                                    <div class="grid grid-cols-2 gap-1 text-center text-[6px]">
                                        <div class="flex h-11 flex-col justify-between border border-[#dccaa2] bg-[#fbf6eb] p-1"><span>Penjual</span><span>(........)</span></div>
                                        <div class="flex h-11 flex-col justify-between border border-[#dccaa2] bg-[#fbf6eb] p-1"><span>Petugas</span><span>(........)</span></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="w-full bg-gradient-to-r from-[#dcb96a] to-[#ecd496] px-2 py-0.5 text-[6px] font-bold uppercase">5. Pernyataan</div>
                                    <div class="border border-[#dccaa2] bg-[#fbf6eb] p-1.5 font-sans text-[5.4px] leading-tight">
                                        {{ \Illuminate\Support\Str::limit($previewSaleStatement, 260) }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="relative z-10 mt-auto bg-[#0e0b08] px-2.5 py-1.5">
                            <div class="flex items-center justify-between rounded-full bg-[#3d2e1b] px-3 py-1 font-sans text-[6px] text-[#f6e7c4]">
                                <span>Thank You For Your Business.</span>
                                <span>{{ $previewPhone }}</span>
                                <span>{{ $previewInstagram }}</span>
                            </div>
                            @if ($previewFooter !== '')
                                <p class="mt-1 text-center font-sans text-[5.8px] text-[#e6d5b2]">{{ $previewFooter }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Tab 3: Preview Label Barang --}}
                <div x-show="previewTab === 'label'" x-cloak class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-600 dark:text-zinc-300">
                        <span>{{ number_format($safeLabelWidth, 1, ',', '.') }} × {{ number_format($safeLabelHeight, 1, ',', '.') }} mm · {{ number_format($safeLabelFont, 1, ',', '.') }} pt</span>
                        <span class="rounded-full bg-orange-50 px-2.5 py-0.5 font-medium text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">{{ $defaultLabelLayout === 'a4' ? 'Lembar A4' : 'Thermal 1/halaman' }}</span>
                    </div>

                    <div class="flex flex-col items-center justify-center gap-4 overflow-x-auto rounded-xl border border-zinc-200 bg-zinc-100 p-5 dark:border-zinc-700 dark:bg-zinc-950">
                        <div
                            class="flex shrink-0 items-center overflow-hidden rounded-sm border border-dashed border-zinc-400 bg-white text-zinc-950 shadow-sm"
                            style="width: {{ $safeLabelWidth }}mm; height: {{ $safeLabelHeight }}mm; padding: {{ $safeMarginTop }}mm {{ $safeMarginRight }}mm {{ $safeMarginBottom }}mm {{ $safeMarginLeft }}mm; gap: 1.5mm; font-size: {{ $safeLabelFont }}pt; line-height: 1.2;"
                        >
                            <div
                                class="flex shrink-0 items-center justify-center"
                                style="width: {{ $qrBoxMm }}mm; height: {{ $qrBoxMm }}mm;"
                                aria-hidden="true"
                            >
                                <svg viewBox="0 0 25 25" class="h-full w-full text-zinc-950" fill="currentColor" shape-rendering="crispEdges">
                                    <path d="M0 0h7v7H0V0zm1 1v5h5V1H1zm1 1h3v3H2V2zm16-2h7v7h-7V0zm1 1v5h5V1h-5zm1 1h3v3h-3V2zM0 18h7v7H0v-7zm1 1v5h5v-5H1zm1 1h3v3H2v-3zM9 0h2v2H9V0zm3 1h2v3h-2V1zm-3 3h2v2H9V4zm4 2h3v2h-3V6zM9 8h2v3H9V8zm3 1h2v2h-2V9zm4-1h2v2h-2V8zm3 1h3v2h-3V9zm4 0h2v3h-2V9zM0 9h2v2H0V9zm3 1h3v2H3v-2zm4 2h2v3H7v-3zm3 0h3v2h-3v-2zm4 1h2v3h-2v-3zm3-1h2v2h-2v-2zm3 1h2v3h-2v-3zM0 13h3v2H0v-2zm4 1h2v2H4v-2zm6 2h2v3h-2v-3zm3 1h3v2h-3v-2zm5-1h2v2h-2v-2zm3 1h4v2h-4v-2zM9 20h3v2H9v-2zm4 1h2v4h-2v-4zm3-1h3v2h-3v-2zm4 1h2v2h-2v-2zm-11 2h2v2H9v-2zm7 0h3v2h-3v-2zm5 0h4v2h-4v-2z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <p class="truncate font-bold leading-tight">{{ $previewStoreName }}</p>
                                <p class="truncate font-bold leading-tight tabular-nums">EM-CONTOH-001</p>
                                <p class="truncate font-medium leading-tight">Cincin Emas Polos</p>
                                <p class="truncate leading-tight text-zinc-700">22K · 2,350 g</p>
                            </div>
                        </div>

                        @if ($defaultLabelLayout === 'a4')
                            <div class="w-full max-w-[220px] rounded-lg border border-zinc-200 bg-white p-2.5 text-center shadow-xs dark:border-zinc-700 dark:bg-zinc-900">
                                <p class="mb-2 text-[10px] font-medium text-zinc-500 dark:text-zinc-400">Ilustrasi susunan lembar A4</p>
                                <div class="grid grid-cols-3 gap-1">
                                    @for ($i = 0; $i < 9; $i++)
                                        <div class="h-4 rounded-[2px] border border-dashed border-zinc-300 bg-zinc-50 dark:border-zinc-600 dark:bg-zinc-800"></div>
                                    @endfor
                                </div>
                            </div>
                        @endif
                    </div>

                    <p class="text-xs text-zinc-600 dark:text-zinc-300">
                        Margin: atas {{ number_format($safeMarginTop, 1, ',', '.') }} mm, kanan {{ number_format($safeMarginRight, 1, ',', '.') }} mm, bawah {{ number_format($safeMarginBottom, 1, ',', '.') }} mm, kiri {{ number_format($safeMarginLeft, 1, ',', '.') }} mm.
                    </p>
                </div>
            </section>
        </aside>
    </div>
</div>
