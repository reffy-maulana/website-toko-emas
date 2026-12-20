<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Riwayat harga emas</flux:heading>
            <flux:subheading>Pantau pergerakan harga per gram dari waktu ke waktu. Tambahkan catatan baru setiap harga berubah atau hapus catatan yang keliru.</flux:subheading>
        </div>

        <flux:button variant="primary" class="min-h-11 shrink-0" wire:click="create" :disabled="$activePurities->isEmpty()">Tambah harga</flux:button>
    </header>

    @if ($summaryCards !== [])
        <section aria-label="Ringkasan harga emas berlaku" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($summaryCards as $card)
                <article wire:key="purity-summary-{{ $card['purity']->id }}" class="app-surface flex flex-col justify-between gap-2 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ $card['purity']->name }}</p>
                        @if ($card['diff'] !== null && $card['diff'] > 0)
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                ↑ +Rp{{ number_format($card['diff'], 0, ',', '.') }}
                            </span>
                        @elseif ($card['diff'] !== null && $card['diff'] < 0)
                            <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">
                                ↓ −Rp{{ number_format(abs($card['diff']), 0, ',', '.') }}
                            </span>
                        @elseif ($card['current'] !== null)
                            <span class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                Harga awal
                            </span>
                        @endif
                    </div>

                    <div>
                        <p class="text-2xl font-semibold tracking-tight tabular-nums text-zinc-950 dark:text-white">
                            @if ($card['current'] !== null)
                                Rp{{ number_format($card['current']->selling_price_per_gram, 0, ',', '.') }}<span class="text-sm font-normal text-zinc-500 dark:text-zinc-400"> /g</span>
                            @else
                                <span class="text-base font-medium text-zinc-500 dark:text-zinc-400">Belum ada harga</span>
                            @endif
                        </p>
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                            @if ($card['current'] !== null)
                                Berlaku sejak {{ $card['current']->effective_at?->format('d/m/Y H:i') }} · {{ $card['count'] }} catatan
                            @else
                                Tambahkan harga pertama untuk kadar ini
                            @endif
                        </p>
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    <div class="app-surface flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="w-full max-w-sm">
            <flux:select wire:model.live="purityFilter" label="Filter kadar">
                <option value="">Semua kadar</option>
                @foreach ($allPurities as $purity)
                    <option value="{{ $purity->id }}">{{ $purity->name }}</option>
                @endforeach
            </flux:select>
        </div>
        <p class="text-xs text-zinc-600 dark:text-zinc-300">Grafik dan tabel otomatis mengikuti filter kadar yang dipilih.</p>
    </div>

    @if ($chartLabels !== [] && $chartDatasets !== [])
        <section class="app-surface min-w-0 p-4 sm:p-5" aria-label="Grafik riwayat harga emas">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-zinc-950 dark:text-white">Grafik pergerakan harga</h2>
                    <p class="mt-0.5 text-xs text-zinc-600 dark:text-zinc-300">Menampilkan riwayat harga jual per gram berdasarkan waktu mulai berlaku.</p>
                </div>
                <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-medium text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">Rupiah / gram</span>
            </div>
            <div class="max-w-full overflow-x-auto" role="region" aria-label="Grafik riwayat harga, geser untuk melihat seluruh data" tabindex="0">
                <div
                    wire:key="gold-price-chart-{{ md5($purityFilter.'|'.json_encode($chartLabels).'|'.json_encode($chartDatasets)) }}"
                    x-data="goldPriceHistoryChart(@js($chartLabels), @js($chartDatasets))"
                    class="h-64 min-w-[30rem] sm:h-72"
                >
                    <canvas x-ref="canvas" role="img" aria-label="Grafik garis riwayat harga emas per gram"></canvas>
                </div>
            </div>
        </section>
    @endif

    @if ($activePurities->isEmpty())
        <div class="rounded-lg border border-zinc-300 bg-zinc-50 p-4 text-sm text-zinc-800 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-100">
            Tambahkan kadar emas yang aktif sebelum mencatat harga per gram.
            <flux:link class="ms-1 font-medium underline underline-offset-4" href="{{ route('master-data.purities') }}" wire:navigate>Kelola kadar emas</flux:link>
        </div>
    @endif

    <p wire:loading.delay wire:target="purityFilter" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Memuat riwayat harga...</p>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel riwayat harga emas" tabindex="0">
        <flux:table class="w-full min-w-[880px] text-start text-sm !table-auto dark:text-zinc-100">
            <caption class="sr-only">Riwayat harga emas per kadar</caption>
            <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left font-medium">No.</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Kadar</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Harga per gram</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Perubahan</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Status</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Mulai berlaku</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Dicatat oleh</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($goldPrices as $goldPrice)
                    @php
                        $delta = $deltaById[$goldPrice->id] ?? ['diff' => null, 'percent' => null];
                        $isCurrent = ($activeIdByPurity[(int) $goldPrice->gold_purity_id] ?? null) === $goldPrice->id;
                        $isScheduled = $goldPrice->effective_at !== null && $goldPrice->effective_at->greaterThan($now);
                    @endphp
                    <tr wire:key="gold-price-{{ $goldPrice->id }}" class="bg-white dark:bg-zinc-800">
                        <td class="px-4 py-3 text-left">{{ $goldPrices->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $goldPrice->goldPurity?->name ?? 'Kadar tidak tersedia' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold tabular-nums">Rp{{ number_format($goldPrice->selling_price_per_gram, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">
                            @if ($delta['diff'] === null)
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">Harga awal</span>
                            @elseif ($delta['diff'] > 0)
                                <span class="text-xs font-medium text-emerald-700 dark:text-emerald-300">
                                    ↑ +Rp{{ number_format($delta['diff'], 0, ',', '.') }}
                                    @if ($delta['percent'] !== null)
                                        ({{ number_format($delta['percent'], 2, ',', '.') }}%)
                                    @endif
                                </span>
                            @elseif ($delta['diff'] < 0)
                                <span class="text-xs font-medium text-rose-700 dark:text-rose-300">
                                    ↓ −Rp{{ number_format(abs($delta['diff']), 0, ',', '.') }}
                                    @if ($delta['percent'] !== null)
                                        ({{ number_format($delta['percent'], 2, ',', '.') }}%)
                                    @endif
                                </span>
                            @else
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">Tetap</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($isCurrent)
                                <span class="inline-flex rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-medium text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">Berlaku</span>
                            @elseif ($isScheduled)
                                <span class="inline-flex rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-medium text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">Terjadwal</span>
                            @else
                                <span class="inline-flex rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200">Riwayat</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $goldPrice->effective_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $goldPrice->creator?->name ?? 'Pengguna tidak tersedia' }}</td>
                        <td class="px-4 py-3">
                            <flux:button size="sm" variant="danger" class="min-h-11" wire:click="confirmDelete({{ $goldPrice->id }})">Hapus</flux:button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-left">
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
                <flux:subheading>Harga baru disimpan sebagai catatan riwayat baru tanpa mengubah catatan sebelumnya.</flux:subheading>
            </div>

            <form wire:submit="save" class="space-y-4">
                <flux:select wire:model="goldPurityId" label="Kadar emas" required>
                    <option value="">Pilih kadar</option>
                    @foreach ($activePurities as $purity)
                        <option value="{{ $purity->id }}">{{ $purity->name }}</option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="sellingPricePerGram" label="Harga jual per gram (Rp)" placeholder="Mis. 1550000" type="number" min="1" step="1" inputmode="numeric" required />
                <flux:input wire:model="effectiveAt" label="Mulai berlaku" type="datetime-local" required />
                <flux:text class="text-sm">Pilih tanggal dan waktu mulai berlakunya harga.</flux:text>

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11">Simpan harga</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    <flux:modal wire:model="showDeleteModal" class="md:w-lg">
        @if ($deletingPrice)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">Hapus catatan harga emas</flux:heading>
                    <flux:subheading>Catatan yang dihapus akan dicatat ke riwayat audit. Transaksi lama tetap menyimpan snapshot harganya sendiri.</flux:subheading>
                </div>

                <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3.5 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    <p class="font-semibold text-zinc-900 dark:text-zinc-50">{{ $deletingPrice->goldPurity?->name ?? 'Kadar tidak tersedia' }}</p>
                    <p class="mt-0.5 font-semibold tabular-nums text-zinc-800 dark:text-zinc-100">Rp{{ number_format($deletingPrice->selling_price_per_gram, 0, ',', '.') }} / gram</p>
                    <p class="mt-0.5 text-xs text-zinc-600 dark:text-zinc-300">Mulai berlaku: {{ $deletingPrice->effective_at?->format('d/m/Y H:i') }}</p>
                </div>

                <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeDeleteModal">Batal</flux:button>
                    <flux:button type="button" variant="danger" class="min-h-11" wire:click="deletePrice" wire:loading.attr="disabled" wire:target="deletePrice">
                        Hapus harga
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>
</div>
