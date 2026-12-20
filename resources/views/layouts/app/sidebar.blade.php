<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased dark:bg-zinc-800 dark:text-zinc-50">
        <flux:sidebar sticky :collapsible="true" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-950 lg:sticky lg:top-0 lg:h-dvh lg:self-start">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse tooltip="Buka atau tutup sidebar" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                    @can('view-operational-reports')
                        <flux:sidebar.item icon="chart-bar" :href="route('reports.index')" :current="request()->routeIs('reports.*')" wire:navigate>
                            Laporan
                        </flux:sidebar.item>
                    @endcan
                </flux:sidebar.group>

                @if (auth()->user()->can('manage-inventory') || auth()->user()->can('manage-master-data') || auth()->user()->can('manage-gold-prices'))
                    <flux:sidebar.group heading="Inventaris & Master Data" class="grid">
                        @can('manage-inventory')
                            <flux:sidebar.item icon="archive-box" :href="route('inventory.index')" :current="request()->routeIs('inventory.*')" wire:navigate>
                                Daftar barang
                            </flux:sidebar.item>
                        @endcan
                        @if (auth()->user()->can('manage-master-data') || auth()->user()->can('manage-gold-prices'))
                            <flux:sidebar.item icon="squares-2x2" :href="route('master-data.index')" :current="request()->routeIs('master-data.index', 'master-data.categories', 'master-data.purities', 'gold-prices.*')" wire:navigate>
                                Master Data
                            </flux:sidebar.item>
                        @endif
                    </flux:sidebar.group>
                @endif

                @if (auth()->user()->can('create-sales') || auth()->user()->can('view-sales-history') || auth()->user()->can('manage-buybacks'))
                    <flux:sidebar.group heading="Penjualan" class="grid">
                        @can('create-sales')
                            <flux:sidebar.item icon="shopping-cart" :href="route('sales.pos')" :current="request()->routeIs('sales.pos')" wire:navigate>
                                Point of Sale
                            </flux:sidebar.item>
                        @endcan
                        @can('view-sales-history')
                            <flux:sidebar.item icon="receipt-percent" :href="route('sales.history')" :current="request()->routeIs('sales.history', 'sales.show')" wire:navigate>
                                Riwayat transaksi
                            </flux:sidebar.item>
                        @endcan
                        @can('manage-buybacks')
                            <flux:sidebar.item icon="arrow-uturn-left" :href="route('buybacks.index')" :current="request()->routeIs('buybacks.*')" wire:navigate>
                                Jual emas (Buyback)
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endif

                @if (auth()->user()->can('manage-customers') || auth()->user()->can('manage-master-data'))
                    <flux:sidebar.group heading="Customer & Supplier" class="grid">
                        @can('manage-customers')
                            <flux:sidebar.item icon="users" :href="route('customers.index')" :current="request()->routeIs('customers.*')" wire:navigate>
                                Daftar Customer
                            </flux:sidebar.item>
                        @endcan
                        @can('manage-master-data')
                            <flux:sidebar.item icon="truck" :href="route('master-data.suppliers')" :current="request()->routeIs('master-data.suppliers')" wire:navigate>
                                Daftar Supplier
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endif

                @can('manage-store-settings')
                    <flux:sidebar.group heading="Cetak" class="grid">
                        <flux:sidebar.item icon="printer" :href="route('store-settings.edit')" :current="request()->routeIs('store-settings.*')" wire:navigate>
                            Nota & Label
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan

                @if (auth()->user()->can('manage-users') || auth()->user()->can('view-audit-logs') || auth()->user()->can('manage-database-backups'))
                    <flux:sidebar.group heading="Administrasi" class="grid">
                        @can('manage-users')
                            <flux:sidebar.item icon="users" :href="route('users.index')" :current="request()->routeIs('users.*')" wire:navigate>
                                Pengguna
                            </flux:sidebar.item>
                        @endcan
                        @can('view-audit-logs')
                            <flux:sidebar.item icon="clipboard-document-list" :href="route('audit-logs.index')" :current="request()->routeIs('audit-logs.*')" wire:navigate>
                                Riwayat audit
                            </flux:sidebar.item>
                        @endcan
                        @can('manage-database-backups')
                            <flux:sidebar.item icon="circle-stack" :href="route('backups.index')" :current="request()->routeIs('backups.*')" wire:navigate>
                                Backup database
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <x-theme-toggle />
            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group position="top end">
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
