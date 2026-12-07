<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Riwayat harga emas</flux:heading>
            <flux:subheading>Setiap perubahan menambah catatan baru. Harga yang sudah dicatat tidak dapat diubah atau dihapus.</flux:subheading>
        </div>

        <flux:button variant="primary" class="min-h-11" wire:click="create" :disabled="$activePurities->isEmpty()">Tambah harga</flux:button>
    </header>

    <div class="app-surface w-full max-w-xl">
        <flux:select wire:model.live="purityFilter" label="Filter kadar">
            <option value="">Semua kadar</option>
            @foreach ($allPurities as $purity)
                <option value="{{ $purity->id }}">{{ $purity->name }}</option>
            @endforeach
        </flux:select>
    </div>

    @if ($activePurities->isEmpty())
        <div class="rounded-lg border border-zinc-300 bg-zinc-50 p-4 text-sm text-zinc-800 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-100">
            Tambahkan kadar emas yang aktif sebelum mencatat harga per gram.
            <flux:link class="ms-1 font-medium underline underline-offset-4" href="{{ route('master-data.purities') }}" wire:navigate>Kelola kadar emas</flux:link>
        </div>
    @endif

    <p wire:loading.delay wire:target="purityFilter" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Memuat riwayat harga...</p>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel riwayat harga emas" tabindex="0">
        <flux:table class="w-full min-w-[760px] text-start text-sm !table-auto dark:text-zinc-100">
            <caption class="sr-only">Riwayat harga emas per kadar</caption>
            <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Kadar</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Harga per gram</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Mulai berlaku</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Dicatat oleh</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($goldPrices as $goldPrice)
                    <tr wire:key="gold-price-{{ $goldPrice->id }}" class="bg-white dark:bg-zinc-800"><td class="px-4 py-3 text-left">{{ $goldPrices->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $goldPrice->goldPurity?->name ?? 'Kadar tidak tersedia' }}</td>
                        <td class="px-4 py-3 tabular-nums">Rp{{ number_format($goldPrice->selling_price_per_gram, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ $goldPrice->effective_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $goldPrice->creator?->name ?? 'Pengguna tidak tersedia' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-left">
                            <p class="font-medium">Belum ada riwayat harga.</p>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Catat harga pertama setelah kadar emas aktif tersedia.</p>
                            @if ($activePurities->isNotEmpty())
                                <flux:button variant="primary" class="mt-4 min-h-11" wire:click="create">Tambah harga</flux:button>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </flux:table>
    </div>

    @if ($goldPrices->hasPages())
        {{ $goldPrices->links() }}
    @endif

    <flux:modal wire:model="showModal" class="md:w-xl">
        <div class="max-h-[calc(100dvh-4rem)] space-y-6 overflow-y-auto">
            <div>
                <flux:heading size="lg">Catat harga emas</flux:heading>
                <flux:subheading>Harga baru tidak mengubah catatan sebelumnya.</flux:subheading>
            </div>

            <form wire:submit="save" class="space-y-4">
                <flux:select wire:model="goldPurityId" label="Kadar emas" required>
                    <option value="">Pilih kadar</option>
                    @foreach ($activePurities as $purity)
                        <option value="{{ $purity->id }}">{{ $purity->name }}</option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="sellingPricePerGram" label="Harga jual per gram (Rp)" type="number" min="1" step="1" inputmode="numeric" required />
                <flux:input wire:model="effectiveAt" label="Mulai berlaku" type="datetime-local" required />
                <flux:text class="text-sm">Pilih tanggal dan waktu mulai berlakunya harga.</flux:text>

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11">Simpan harga</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
