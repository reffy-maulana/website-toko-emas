<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Pengaturan toko dan cetak</flux:heading>
            <flux:subheading>Identitas ini digunakan pada label barang dan nota transaksi.</flux:subheading>
        </div>
        <flux:button variant="outline" class="min-h-11" :href="route('store-settings.calibration')" target="_blank" rel="noopener">Uji kalibrasi printer</flux:button>
    </header>

    <form wire:submit="save" class="space-y-6">
        <section class="space-y-5 rounded-xl border border-zinc-200 bg-white shadow-sm p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div>
                <flux:heading level="2" size="lg">Identitas toko</flux:heading>
                <flux:subheading>Gunakan nama dan kontak yang akan dicetak pada nota.</flux:subheading>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:input wire:model="storeName" label="Nama toko" required maxlength="160" />
                <flux:input wire:model="phone" label="Nomor telepon" type="tel" maxlength="40" autocomplete="tel" />
                <flux:textarea wire:model="address" label="Alamat" rows="3" maxlength="2000" class="md:col-span-2" />
                <flux:textarea wire:model="receiptFooter" label="Pesan kaki nota" rows="2" maxlength="500" class="md:col-span-2" />
            </div>

            <div class="space-y-3">
                <label for="store-logo" class="block text-sm font-medium text-zinc-800 dark:text-zinc-100">Logo toko (JPG, PNG, atau WebP; maksimal 2 MB)</label>
                <flux:input id="store-logo" type="file" wire:model="logo" accept="image/jpeg,image/png,image/webp" />
                @error('logo') <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                <p wire:loading wire:target="logo" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Mengunggah logo…</p>
                @if ($logo)
                    <p class="text-sm text-zinc-600 dark:text-zinc-300">Logo baru dipilih: {{ $logo->getClientOriginalName() }}</p>
                @elseif ($logoUrl)
                    <div class="flex flex-wrap items-center gap-4">
                        @if (! $removeLogo)
                            <img src="{{ $logoUrl }}" alt="Logo {{ $settings->store_name }}" class="max-h-20 max-w-48 rounded border border-zinc-200 object-contain p-2 dark:border-zinc-700" />
                        @else
                            <p class="text-sm text-zinc-600 dark:text-zinc-300">Logo akan dihapus saat pengaturan disimpan.</p>
                        @endif
                        <flux:checkbox wire:model="removeLogo" label="Hapus logo saat disimpan" />
                    </div>
                @endif
            </div>
        </section>

        <section class="space-y-5 rounded-xl border border-zinc-200 bg-white shadow-sm p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div>
                <flux:heading level="2" size="lg">Nota</flux:heading>
                <flux:subheading>Pilihan ukuran menjadi format awal saat nota dibuka untuk dicetak.</flux:subheading>
            </div>
            <flux:select wire:model="defaultReceiptSize" label="Ukuran nota default" required>
                <option value="58">Thermal 58 mm</option>
                <option value="80">Thermal 80 mm</option>
                <option value="a4">A4</option>
            </flux:select>
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800"><p class="text-sm text-zinc-600 dark:text-zinc-300">Format invoice</p><p class="mt-1 font-mono font-semibold">INV-YYYYMMDD-0001</p></div>
                <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800"><p class="text-sm text-zinc-600 dark:text-zinc-300">Mata uang</p><p class="mt-1 font-semibold">Rupiah (IDR)</p></div>
                <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800"><p class="text-sm text-zinc-600 dark:text-zinc-300">Zona waktu</p><p class="mt-1 font-semibold">Asia/Jakarta</p></div>
            </div>
        </section>

        <section class="space-y-5 rounded-xl border border-zinc-200 bg-white shadow-sm p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div>
                <flux:heading level="2" size="lg">Label barang</flux:heading>
                <flux:subheading>Ukuran dan jarak menggunakan milimeter. Harga jual tidak dicetak pada label.</flux:subheading>
            </div>

            <flux:select wire:model="defaultLabelLayout" label="Susunan cetak default" required>
                <option value="thermal">Satu label per halaman printer thermal</option>
                <option value="a4">Lembar label A4</option>
            </flux:select>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <flux:input type="number" min="20" max="100" step="0.1" wire:model="labelWidthMm" label="Lebar label (mm)" required />
                <flux:input type="number" min="10" max="60" step="0.1" wire:model="labelHeightMm" label="Tinggi label (mm)" required />
                <flux:input type="number" min="5" max="16" step="0.5" wire:model="labelFontSizePt" label="Ukuran huruf (pt)" required />
                <div class="rounded-lg bg-zinc-50 p-3 text-sm dark:bg-zinc-800"><p class="font-medium">Margin label</p><p class="mt-1 text-zinc-600 dark:text-zinc-300">Atas, kanan, bawah, dan kiri dalam mm.</p></div>
                <flux:input type="number" min="0" max="20" step="0.1" wire:model="labelMarginTopMm" label="Margin atas (mm)" required />
                <flux:input type="number" min="0" max="20" step="0.1" wire:model="labelMarginRightMm" label="Margin kanan (mm)" required />
                <flux:input type="number" min="0" max="20" step="0.1" wire:model="labelMarginBottomMm" label="Margin bawah (mm)" required />
                <flux:input type="number" min="0" max="20" step="0.1" wire:model="labelMarginLeftMm" label="Margin kiri (mm)" required />
            </div>

            <div class="max-w-sm rounded-lg border border-dashed border-zinc-400 p-3 dark:border-zinc-600">
                <p class="mb-2 text-xs text-zinc-600 dark:text-zinc-300">Pratinjau ukuran tersimpan</p>
                <div class="flex items-center gap-2 overflow-hidden bg-white p-2 text-xs text-zinc-950" style="width: {{ $settings->label_width_mm }}mm; height: {{ $settings->label_height_mm }}mm; font-size: {{ $settings->label_font_size_pt }}pt">
                    <div class="grid aspect-square h-full place-items-center border border-zinc-900 text-[8px]">QR</div>
                    <div class="min-w-0"><strong class="block truncate">{{ $settings->store_name }}</strong><span class="block font-mono">EM-CONTOH-0001</span><span class="block truncate">Cincin Emas</span><span>Emas 22K · 2,350 g</span></div>
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="save,logo">Simpan pengaturan</flux:button>
        </div>
    </form>

    <section class="space-y-4 rounded-xl border border-zinc-200 bg-white shadow-sm p-5 dark:border-zinc-700 dark:bg-zinc-900" aria-labelledby="backup-title">
        <div class="space-y-1">
            <flux:heading id="backup-title" level="2" size="lg">Backup database</flux:heading>
            <flux:subheading>Unduh file SQL yang berisi struktur dan seluruh data database toko.</flux:subheading>
        </div>
        <p class="text-sm text-zinc-700 dark:text-zinc-300">Foto barang dan logo tidak termasuk. Simpan juga folder file unggahan untuk pemulihan lengkap. File SQL berisi data sensitif; simpan di tempat aman.</p>
        @error('backup')
            <p role="alert" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
        @enderror
        <form method="POST" action="{{ route('store-settings.backup') }}">
            @csrf
            <flux:button type="submit" variant="primary" class="min-h-11">Unduh backup SQL</flux:button>
        </form>
    </section>
</div>
