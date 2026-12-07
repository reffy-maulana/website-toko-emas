<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Pemasok</flux:heading>
            <flux:subheading>Simpan kontak pemasok yang digunakan toko.</flux:subheading>
        </div>

        <flux:button variant="primary" class="min-h-11" wire:click="create">Tambah pemasok</flux:button>
    </header>

    <div class="app-surface w-full max-w-xl">
        <flux:input wire:model.live.debounce.300ms="search" label="Cari pemasok" placeholder="Nama atau nomor telepon" />
    </div>

    <p wire:loading.delay wire:target="search" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Memuat pemasok...</p>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel pemasok" tabindex="0">
        <flux:table class="w-full min-w-[760px] text-start text-sm !table-auto dark:text-zinc-100">
            <caption class="sr-only">Daftar pemasok</caption>
            <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Nama pemasok</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Telepon</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Alamat</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Status</th>
                    <th scope="col" class="text-left px-4 py-3 text-left font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($suppliers as $supplier)
                    <tr wire:key="supplier-{{ $supplier->id }}" class="bg-white dark:bg-zinc-800"><td class="px-4 py-3 text-left">{{ $suppliers->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">
                            {{ $supplier->name }}
                            @if ($supplier->notes)
                                <span class="mt-1 block max-w-md truncate text-xs font-normal text-zinc-600 dark:text-zinc-300">{{ $supplier->notes }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $supplier->phone ?: '—' }}</td>
                        <td class="max-w-sm truncate px-4 py-3 text-zinc-700 dark:text-zinc-300">{{ $supplier->address ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-start gap-2">
                                <flux:button size="sm" class="min-h-11" wire:click="edit({{ $supplier->id }})">Ubah</flux:button>
                                <flux:button size="sm" variant="outline" class="min-h-11" wire:click="toggleStatus({{ $supplier->id }})">
                                    {{ $supplier->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </flux:button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-left">
                            <p class="font-medium">{{ $search !== '' ? 'Pemasok tidak ditemukan.' : 'Belum ada pemasok.' }}</p>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $search !== '' ? 'Coba kata kunci lain.' : 'Tambahkan pemasok untuk mencatat asal barang.' }}</p>
                            @if ($search === '')
                                <flux:button variant="primary" class="mt-4 min-h-11" wire:click="create">Tambah pemasok</flux:button>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </flux:table>
    </div>

    @if ($suppliers->hasPages())
        {{ $suppliers->links() }}
    @endif

    <flux:modal wire:model="showModal" class="md:w-xl">
        <div class="max-h-[calc(100dvh-4rem)] space-y-6 overflow-y-auto">
            <div>
                <flux:heading size="lg">{{ $editingId === null ? 'Tambah pemasok' : 'Ubah pemasok' }}</flux:heading>
                <flux:subheading>Data kontak pemasok hanya digunakan untuk operasional toko.</flux:subheading>
            </div>

            <form wire:submit="save" class="space-y-4">
                <flux:input wire:model="name" label="Nama pemasok" required maxlength="160" />
                <flux:input wire:model="phone" label="Nomor telepon" type="tel" maxlength="40" autocomplete="tel" />
                <flux:textarea wire:model="address" label="Alamat" rows="2" />
                <flux:textarea wire:model="notes" label="Catatan" rows="3" />
                <flux:checkbox wire:model="isActive" label="Pemasok aktif" />

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11">Simpan pemasok</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
