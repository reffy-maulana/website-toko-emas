<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Backup database</flux:heading>
            <flux:subheading>Unduh salinan SQL struktur dan seluruh data toko. Fitur ini hanya tersedia untuk pemilik.</flux:subheading>
        </div>
    </header>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.25fr)_minmax(20rem,0.9fr)]">
        <section class="app-surface space-y-5 p-5" aria-labelledby="backup-action-title">
            <div class="space-y-1">
                <flux:heading id="backup-action-title" level="2" size="lg">Buat salinan SQL sekarang</flux:heading>
                <flux:subheading>File cadangan dihasilkan langsung dari database aktif dan langsung terunduh ke perangkat kamu.</flux:subheading>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3.5 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    <p class="font-medium text-zinc-900 dark:text-zinc-50">Termasuk di dalam SQL</p>
                    <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">Seluruh data barang, penjualan, pembayaran, buyback, pelanggan, harga emas, pengguna, pengaturan toko, dan riwayat audit.</p>
                </div>
                <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3.5 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    <p class="font-medium text-zinc-900 dark:text-zinc-50">Tidak termasuk di dalam SQL</p>
                    <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">File foto barang, bukti jual buyback, dan logo toko di folder penyimpanan. Cadangkan folder unggahan secara terpisah untuk pemulihan penuh.</p>
                </div>
            </div>

            <div class="rounded-lg border border-orange-200 bg-orange-50/70 px-4 py-3 text-sm text-orange-950 dark:border-orange-500/30 dark:bg-orange-500/10 dark:text-orange-100">
                File SQL memuat data operasional dan keuangan sensitif. Simpan di lokasi aman yang hanya dapat diakses pemilik.
            </div>

            @error('backup')
                <p role="alert" class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-950/50 dark:text-red-200">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                <p class="text-xs text-zinc-600 dark:text-zinc-300">
                    @if ($lastBackup)
                        Backup terakhir: <strong class="font-medium text-zinc-900 dark:text-zinc-100">{{ $lastBackup->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }} WIB</strong>
                    @else
                        Belum ada catatan unduhan backup.
                    @endif
                </p>
                <form method="POST" action="{{ route('backups.download') }}">
                    @csrf
                    <flux:button type="submit" variant="primary" class="min-h-11">Unduh backup SQL</flux:button>
                </form>
            </div>
        </section>

        <section class="app-surface space-y-4 p-5" aria-labelledby="backup-history-title">
            <div class="space-y-1">
                <flux:heading id="backup-history-title" level="2" size="lg">Riwayat unduhan backup</flux:heading>
                <flux:subheading>Sepuluh aktivitas unduhan backup terakhir yang tercatat di audit log.</flux:subheading>
            </div>

            @if ($recentBackups->isEmpty())
                <div class="rounded-lg border border-dashed border-zinc-300 px-4 py-8 text-center dark:border-zinc-700">
                    <p class="text-sm font-medium text-zinc-800 dark:text-zinc-100">Belum ada riwayat backup.</p>
                    <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">Setiap unduhan backup SQL oleh pemilik akan otomatis tercatat di sini.</p>
                </div>
            @else
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($recentBackups as $entry)
                        <li wire:key="backup-log-{{ $entry->id }}" class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0 text-sm">
                            <div class="min-w-0">
                                <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $entry->user?->name ?? 'Pemilik' }}</p>
                                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">IP: {{ $entry->ip_address ?: '—' }}</p>
                            </div>
                            <span class="whitespace-nowrap text-xs font-medium tabular-nums text-zinc-700 dark:text-zinc-300">
                                {{ $entry->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
