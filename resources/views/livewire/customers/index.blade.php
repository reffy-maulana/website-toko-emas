<div class="w-full space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <flux:heading level="1" size="xl">Pelanggan</flux:heading>
            <flux:subheading>Kelola informasi kontak dan riwayat pembelian pelanggan.</flux:subheading>
        </div>
        <flux:button variant="primary" class="min-h-11" wire:click="create">Tambah pelanggan</flux:button>
    </header>

    <div class="app-surface w-full max-w-xl">
        <flux:input wire:model.live.debounce.300ms="search" label="Cari pelanggan" placeholder="Kode, nama, atau nomor telepon" />
    </div>

    <p wire:loading.delay wire:target="search" role="status" class="text-sm text-zinc-600 dark:text-zinc-300">Memuat pelanggan...</p>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel pelanggan" tabindex="0">
        <flux:table class="w-full min-w-[760px] text-start text-sm !table-auto dark:text-zinc-100">
            <caption class="sr-only">Daftar pelanggan</caption>
            <thead class="bg-zinc-50 text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Pelanggan</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Nomor telepon</th>
                    <th scope="col" class="text-left px-4 py-3 font-medium">Alamat</th>
                    <th scope="col" class="text-left px-4 py-3 text-left font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($customers as $customer)
                    <tr wire:key="customer-{{ $customer->id }}" class="bg-white dark:bg-zinc-800"><td class="px-4 py-3 text-left">{{ $customers->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3">
                            <flux:link href="{{ route('customers.show', $customer->id) }}" wire:navigate class="font-medium text-zinc-900 underline decoration-zinc-400 underline-offset-4 dark:text-zinc-100">{{ $customer->name }}</flux:link>
                            <p class="mt-1 font-mono text-xs text-zinc-600 dark:text-zinc-300">{{ $customer->customer_code }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $customer->phone ?: '—' }}</td>
                        <td class="max-w-sm truncate px-4 py-3">{{ $customer->address ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-start gap-2">
                                <flux:button size="sm" class="min-h-11" wire:click="edit({{ $customer->id }})">Ubah</flux:button>
                                <flux:button size="sm" variant="outline" class="min-h-11" :href="route('customers.show', $customer->id)" wire:navigate>Riwayat</flux:button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-left">
                            <p class="font-medium">{{ $search !== '' ? 'Pelanggan tidak ditemukan.' : 'Belum ada pelanggan.' }}</p>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $search !== '' ? 'Coba kata kunci lain.' : 'Pelanggan juga dapat dibuat langsung dari halaman POS.' }}</p>
                            @if ($search === '')
                                <flux:button variant="primary" class="mt-4 min-h-11" wire:click="create">Tambah pelanggan</flux:button>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </flux:table>
    </div>

    @if ($customers->hasPages())
        {{ $customers->links() }}
    @endif

    <flux:modal wire:model="showModal" class="md:w-xl">
        <div class="max-h-[calc(100dvh-4rem)] space-y-6 overflow-y-auto">
            <div>
                <flux:heading size="lg">{{ $editingId === null ? 'Tambah pelanggan' : 'Ubah pelanggan' }}</flux:heading>
                <flux:subheading>Catat informasi yang diperlukan untuk pelayanan di toko.</flux:subheading>
            </div>

            <form wire:submit="save" class="space-y-4">
                <flux:input wire:model="name" label="Nama pelanggan" required maxlength="160" />
                <flux:input wire:model="phone" label="Nomor telepon" maxlength="40" autocomplete="tel" />
                <flux:textarea wire:model="address" label="Alamat" rows="3" maxlength="2000" />
                <flux:textarea wire:model="notes" label="Catatan" rows="3" maxlength="4000" />

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="outline" class="min-h-11" wire:click="closeForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="save">Simpan pelanggan</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
