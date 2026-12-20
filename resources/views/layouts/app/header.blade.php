<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased dark:bg-zinc-800 dark:text-zinc-50">
        <flux:header container class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-950">
            <flux:sidebar.toggle class="min-h-11 lg:hidden mr-2" icon="bars-2" inset="left" aria-label="Buka menu navigasi">
                Menu
            </flux:sidebar.toggle>

            <x-app-logo href="{{ route('dashboard') }}" wire:navigate />

            <flux:navbar class="-mb-px max-lg:hidden">
                <flux:navbar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ __('Dashboard') }}
                </flux:navbar.item>
            </flux:navbar>

            <flux:spacer />

            <div class="w-40"><x-theme-toggle /></div>
            <x-desktop-user-menu />
        </flux:header>

        <!-- Mobile Menu -->
        <flux:sidebar collapsible="mobile" sticky class="lg:hidden border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')">
                    <flux:sidebar.item icon="layout-grid" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard')  }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @can('manage-inventory')
                    <flux:sidebar.group heading="Inventaris">
                        <flux:sidebar.item icon="archive-box" :href="route('inventory.index')" :current="request()->routeIs('inventory.*')" wire:navigate>
                            Daftar barang
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan

                @if (auth()->user()->can('create-sales') || auth()->user()->can('view-sales-history'))
                    <flux:sidebar.group heading="Penjualan">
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
                    </flux:sidebar.group>
                @endif

                @can('manage-customers')
                    <flux:sidebar.group heading="Pelanggan">
                        <flux:sidebar.item icon="users" :href="route('customers.index')" :current="request()->routeIs('customers.*')" wire:navigate>
                            Daftar pelanggan
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan

                @if (auth()->user()->can('manage-master-data') || auth()->user()->can('manage-gold-prices'))
                    <flux:sidebar.group heading="Data master">
                        @can('manage-master-data')
                            <flux:sidebar.item icon="tag" :href="route('master-data.categories')" :current="request()->routeIs('master-data.categories')" wire:navigate>
                                Kategori
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="scale" :href="route('master-data.purities')" :current="request()->routeIs('master-data.purities')" wire:navigate>
                                Kadar emas
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="truck" :href="route('master-data.suppliers')" :current="request()->routeIs('master-data.suppliers')" wire:navigate>
                                Pemasok
                            </flux:sidebar.item>
                        @endcan
                        @can('manage-gold-prices')
                            <flux:sidebar.item icon="banknotes" :href="route('gold-prices.index')" :current="request()->routeIs('gold-prices.*')" wire:navigate>
                                Harga emas
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endif

                @can('manage-store-settings')
                    <flux:sidebar.group heading="Pengaturan toko">
                        <flux:sidebar.item icon="adjustments-horizontal" :href="route('store-settings.edit')" :current="request()->routeIs('store-settings.*')" wire:navigate>
                            Toko dan cetak
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan
            </flux:sidebar.nav>

            <flux:spacer />

        </flux:sidebar>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group position="top end">
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
