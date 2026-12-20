<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Kategori barang</flux:heading>
            <flux:subheading>Kelola kategori perhiasan dan barang emas.</flux:subheading>
        </div>

        <flux:button variant="primary" class="min-h-11" wire:click="create">Tambah kategori</flux:button>
    </header>

    <div class="app-surface w-full max-w-xl">
        <flux:input wire:model.live.debounce.300ms="search" label="Cari kategori" placeholder="Nama atau kode kategori" />
    </div>

    <p wire:loading.delay wire:target="search" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Memuat kategori...</p>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel kategori" tabindex="0">
        <flux:table class="w-full min-w-[680px] text-start text-sm !table-auto dark:text-zinc-100">
            <caption class="sr-only">Daftar kategori barang</caption>
            <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Nama kategori</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Kode</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Deskripsi</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Status</th>
                    <th scope="col" class="text-left px-4 py-3 text-left font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($categories as $category)
                    <tr wire:key="category-{{ $category->id }}" class="bg-white dark:bg-zinc-800"><td class="px-4 py-3 text-left">{{ $categories->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $category->name }}</td>
                        <td class="px-4 py-3 text-xs">{{ $category->code }}</td>
                        <td class="max-w-sm truncate px-4 py-3 text-zinc-700 dark:text-zinc-300">{{ $category->description ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-start gap-2">
                                <flux:button size="sm" class="min-h-11" wire:click="edit({{ $category->id }})">Ubah</flux:button>
                                <flux:button size="sm" variant="outline" class="min-h-11" wire:click="toggleStatus({{ $category->id }})">
                                    {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </flux:button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-left">
                            <p class="font-medium">{{ $search !== '' ? 'Kategori tidak ditemukan.' : 'Belum ada kategori.' }}</p>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $search !== '' ? 'Coba kata kunci lain.' : 'Tambahkan kategori agar barang dapat dikelompokkan.' }}</p>
                            @if ($search === '')
                                <flux:button variant="primary" class="mt-4 min-h-11" wire:click="create">Tambah kategori</flux:button>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </flux:table>
    </div>

    @if ($categories->hasPages())
        {{ $categories->links() }}
    @endif

    <flux:modal wire:model="showModal" class="md:w-xl">
        <div class="max-h-[calc(100dvh-4rem)] space-y-6 overflow-y-auto">
            <div>
                <flux:heading size="lg">{{ $editingId === null ? 'Tambah kategori' : 'Ubah kategori' }}</flux:heading>
                <flux:subheading>Gunakan kategori yang mudah dikenali saat mencatat barang.</flux:subheading>
            </div>

            <form wire:submit="save" class="space-y-4">
                <flux:input wire:model="name" label="Nama kategori" placeholder="Mis. Cincin, Kalung, Gelang" required maxlength="120" />
                <div>
                    <flux:input wire:model="code" label="Kode" placeholder="Mis. cincin" required maxlength="50" />
                    <flux:text class="mt-1 text-sm">Kode akan disimpan dengan huruf kecil dan tanda hubung.</flux:text>
                </div>
                <flux:textarea wire:model="description" label="Deskripsi" placeholder="Keterangan singkat kategori (opsional)" rows="3" />
                <flux:checkbox wire:model="isActive" label="Kategori aktif" />

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11">Simpan kategori</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
