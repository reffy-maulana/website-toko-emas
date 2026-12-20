<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Kadar emas</flux:heading>
            <flux:subheading>Catat kadar karat dan persentase kemurnian yang terverifikasi.</flux:subheading>
        </div>

        <flux:button variant="primary" class="min-h-11" wire:click="create">Tambah kadar</flux:button>
    </header>

    <div class="app-surface w-full max-w-xl">
        <flux:input wire:model.live.debounce.300ms="search" label="Cari kadar" placeholder="Nama kadar" />
    </div>

    <p wire:loading.delay wire:target="search" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Memuat kadar emas...</p>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel kadar emas" tabindex="0">
        <flux:table class="w-full min-w-[720px] text-start text-sm !table-auto dark:text-zinc-100">
            <caption class="sr-only">Daftar kadar emas</caption>
            <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Nama</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Karat</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Kemurnian</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Status</th>
                    <th scope="col" class="text-left px-4 py-3 text-left font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($purities as $purity)
                    <tr wire:key="purity-{{ $purity->id }}" class="bg-white dark:bg-zinc-800"><td class="px-4 py-3 text-left">{{ $purities->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">
                            {{ $purity->name }}
                            @if ($purity->description)
                                <span class="mt-1 block max-w-md truncate text-xs font-normal text-zinc-600 dark:text-zinc-300">{{ $purity->description }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ rtrim(rtrim($purity->karat, '0'), '.') }}K</td>
                        <td class="px-4 py-3">{{ $purity->purity_percentage === null ? 'Belum diisi' : rtrim(rtrim($purity->purity_percentage, '0'), '.').'%' }}</td>
                        <td class="px-4 py-3">{{ $purity->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-start gap-2">
                                <flux:button size="sm" class="min-h-11" wire:click="edit({{ $purity->id }})">Ubah</flux:button>
                                <flux:button size="sm" variant="outline" class="min-h-11" wire:click="toggleStatus({{ $purity->id }})">
                                    {{ $purity->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </flux:button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-left">
                            <p class="font-medium">{{ $search !== '' ? 'Kadar tidak ditemukan.' : 'Belum ada kadar emas.' }}</p>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $search !== '' ? 'Coba kata kunci lain.' : 'Tambahkan kadar untuk mencatat harga emas.' }}</p>
                            @if ($search === '')
                                <flux:button variant="primary" class="mt-4 min-h-11" wire:click="create">Tambah kadar</flux:button>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </flux:table>
    </div>

    @if ($purities->hasPages())
        {{ $purities->links() }}
    @endif

    <flux:modal wire:model="showModal" class="md:w-xl">
        <div class="max-h-[calc(100dvh-4rem)] space-y-6 overflow-y-auto">
            <div>
                <flux:heading size="lg">{{ $editingId === null ? 'Tambah kadar emas' : 'Ubah kadar emas' }}</flux:heading>
                <flux:subheading>Persentase kemurnian bersifat opsional. Isi berdasarkan dokumen atau hasil uji.</flux:subheading>
            </div>

            <form wire:submit="save" class="space-y-4">
                <flux:input wire:model="name" label="Nama kadar" placeholder="Mis. 24K (99.9%) atau 18K (75%)" required maxlength="120" />
                <flux:input wire:model="karat" label="Karat" placeholder="Mis. 24 atau 18" type="number" min="1" max="24" step="0.01" required inputmode="decimal" />
                <flux:input wire:model="purityPercentage" label="Kemurnian (%)" placeholder="Mis. 99.90 atau 75.00" type="number" min="0.01" max="100" step="0.01" inputmode="decimal" />
                <flux:textarea wire:model="description" label="Deskripsi" placeholder="Keterangan tambahan kadar emas (opsional)" rows="3" />
                <flux:checkbox wire:model="isActive" label="Kadar aktif" />

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11">Simpan kadar</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
