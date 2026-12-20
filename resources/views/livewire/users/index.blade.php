<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <flux:heading size="xl">Pengguna</flux:heading>
            <flux:text class="mt-1">Kelola akun admin dan kasir toko.</flux:text>
        </div>

        @can('create', App\Models\User::class)
            <flux:button variant="primary" wire:click="create">Tambah pengguna</flux:button>
        @endcan
    </header>

    @if ($showForm)
        <section aria-labelledby="user-form-title" class="app-surface sm:p-6">
            <div class="mb-5">
                <flux:heading id="user-form-title" size="lg">
                    {{ $editingId === null ? 'Akun baru' : 'Ubah data pengguna' }}
                </flux:heading>
                @if ($editingId !== null)
                    <flux:text class="mt-1">Email tidak diubah di halaman ini. Pengguna dapat memperbaruinya dari profil sendiri.</flux:text>
                @endif
            </div>

            <form wire:submit="save" class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <flux:input wire:model="name" label="Nama" placeholder="Nama lengkap pengguna" autocomplete="name" />

                    @if ($editingId === null)
                        <flux:input wire:model="email" label="Email" type="email" placeholder="nama@tokoemas.com" autocomplete="email" />
                    @else
                        <div class="space-y-1.5">
                            <span class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Email</span>
                            <p class="break-all rounded-md border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $email }}</p>
                        </div>
                    @endif

                    <div class="space-y-1.5">
                        <flux:select id="user-role" wire:model="role" label="Peran">
                            <option value="admin">Admin</option>
                            <option value="cashier">Kasir</option>
                        </flux:select>
                        @error('role')
                            <p class="text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($editingId === null)
                        <flux:input wire:model="password" label="Kata sandi awal" type="password" placeholder="Minimal 12 karakter" autocomplete="new-password" />
                        <flux:input wire:model="password_confirmation" label="Ulangi kata sandi" type="password" placeholder="Ketik ulang kata sandi" autocomplete="new-password" />
                        <p class="text-sm text-zinc-600 dark:text-zinc-300 sm:col-span-2">Gunakan minimal 12 karakter, huruf besar dan kecil, angka, serta simbol. Kata sandi tidak disimpan di riwayat audit.</p>
                    @endif
                </div>

                @error('user')
                    <p class="text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>
                @enderror

                <div class="flex flex-wrap gap-3">
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">{{ $editingId === null ? 'Buat akun' : 'Simpan perubahan' }}</span>
                        <span wire:loading wire:target="save">Menyimpan…</span>
                    </flux:button>
                    <flux:button type="button" variant="outline" wire:click="closeForm">Tutup</flux:button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="user-list-title" class="app-surface space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <flux:heading id="user-list-title" size="lg">Akun toko</flux:heading>
                <flux:text class="mt-1">Akun owner utama tidak dapat diubah atau dihapus dari daftar ini.</flux:text>
            </div>
            <div class="w-full sm:max-w-sm">
                <flux:input id="user-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau email" aria-label="Cari nama atau email" />
            </div>
        </div>

        <div class="max-w-full overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabel pengguna" tabindex="0">
            <flux:table class="min-w-[42rem] w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700 !table-auto dark:text-zinc-100">
                <caption class="sr-only">Daftar akun pengguna toko</caption>
                <thead class="bg-zinc-50 text-left text-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                    <tr><th scope="col" class="text-left px-4 py-3 text-left font-medium">No.</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Nama</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Email</th>
                        <th scope="col" class="text-left px-4 py-3 font-medium">Peran</th>
                        <th scope="col" class="text-left px-4 py-3 text-left font-medium">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-800">
                    @forelse ($users as $user)
                        <tr wire:key="user-{{ $user->id }}"><td class="px-4 py-3 text-left">{{ $users->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $user->name }}</td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">{{ $user->email }}</td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">{{ $user->role->label() }}</td>
                            <td class="px-4 py-3 text-left">
                                @if ($user->role->value !== 'owner' && auth()->user()->can('update', $user))
                                    <flux:button size="sm" variant="outline" wire:click="edit({{ $user->id }})">Ubah</flux:button>
                                @else
                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Akun utama</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-left text-zinc-600 dark:text-zinc-300">
                                {{ $search === '' ? 'Belum ada akun pengguna.' : 'Tidak ada akun yang cocok dengan pencarian.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </flux:table>
        </div>

        <div>{{ $users->links() }}</div>
    </section>
</div>
