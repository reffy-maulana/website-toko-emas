<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <flux:heading size="xl">Riwayat audit</flux:heading>
            <flux:text class="mt-1">Catatan perubahan data dan transaksi yang tersimpan di sistem.</flux:text>
        </div>
        <p class="text-sm text-zinc-600 dark:text-zinc-300">Data audit hanya dapat dibuka oleh owner.</p>
    </header>

    <section aria-labelledby="audit-list-title" class="app-surface space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <flux:heading id="audit-list-title" size="lg">Aktivitas terbaru</flux:heading>
                <flux:text class="mt-1">Gunakan pencarian untuk nama pelaku, jenis aktivitas, atau objek yang berubah.</flux:text>
            </div>
            <div class="w-full sm:max-w-sm">
                <flux:input id="audit-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari aktivitas atau nama pengguna" aria-label="Cari riwayat audit" />
            </div>
        </div>

        <div class="max-w-full overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel riwayat audit" tabindex="0">
            <flux:table class="min-w-[48rem] w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700 !table-auto dark:text-zinc-100">
                <caption class="sr-only">Daftar aktivitas audit terbaru</caption>
                <thead class="bg-zinc-50 text-left text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                    <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Waktu</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Pelaku</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Aktivitas</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Objek</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-800">
                    @forelse ($displayEntries as $entry)
                        <tr wire:key="audit-entry-{{ $entry['id'] }}" class="align-top"><td class="px-4 py-3 text-left">{{ $entries->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-zinc-700 dark:text-zinc-300">{{ $entry['time'] }}</td>
                            <td class="px-4 py-3 text-zinc-900 dark:text-zinc-100">{{ $entry['actor'] }}</td>
                            <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $entry['action'] }}</td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">{{ $entry['entity'] }} #{{ $entry['entity_id'] }}</td>
                            <td class="px-4 py-3">
                                @if ($entry['changes'] === [])
                                    <span class="text-zinc-500 dark:text-zinc-400">Tidak ada rincian perubahan.</span>
                                @else
                                    <details>
                                        <summary class="cursor-pointer rounded-sm text-orange-700 underline decoration-orange-600 underline-offset-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-700 dark:text-orange-400 dark:decoration-orange-400 dark:focus-visible:outline-orange-400">Lihat perubahan</summary>
                                        <dl class="mt-3 space-y-3">
                                            @foreach ($entry['changes'] as $change)
                                                <div wire:key="audit-{{ $entry['id'] }}-{{ $loop->index }}" class="space-y-1">
                                                    <dt class="font-medium text-zinc-800 dark:text-zinc-100">{{ $change['field'] }}</dt>
                                                    <dd class="break-words text-zinc-600 dark:text-zinc-300">
                                                        <span class="sr-only">Sebelumnya: </span>{{ $change['old'] }}
                                                        <span aria-hidden="true"> → </span>
                                                        <span class="sr-only">Sesudahnya: </span>{{ $change['new'] }}
                                                    </dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-left text-zinc-600 dark:text-zinc-300">
                                {{ $search === '' ? 'Belum ada catatan audit.' : 'Tidak ada catatan yang cocok dengan pencarian.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </flux:table>
        </div>

        <div>{{ $entries->links() }}</div>
    </section>
</div>
