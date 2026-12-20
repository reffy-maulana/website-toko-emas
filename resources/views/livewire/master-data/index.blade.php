<div class="w-full space-y-6">
    <header class="space-y-1">
        <flux:heading level="1" size="xl">Master Data</flux:heading>
        <flux:subheading>Kelola kategori, kadar emas, dan riwayat harga emas dalam satu tempat.</flux:subheading>
    </header>

    <div class="inline-flex flex-wrap gap-1 rounded-xl border border-zinc-200 bg-zinc-50 p-1 dark:border-zinc-700 dark:bg-zinc-950" role="tablist" aria-label="Tab master data">
        @if ($canManageMasterData)
            <button
                type="button"
                role="tab"
                wire:click="switchTab('categories')"
                aria-selected="{{ $activeTab === 'categories' ? 'true' : 'false' }}"
                @class([
                    'min-h-10 rounded-lg px-4 text-sm font-medium transition-colors',
                    'bg-accent text-white shadow-xs' => $activeTab === 'categories',
                    'text-zinc-700 hover:text-zinc-950 dark:text-zinc-300 dark:hover:text-white' => $activeTab !== 'categories',
                ])
            >
                Kategori
            </button>
            <button
                type="button"
                role="tab"
                wire:click="switchTab('purities')"
                aria-selected="{{ $activeTab === 'purities' ? 'true' : 'false' }}"
                @class([
                    'min-h-10 rounded-lg px-4 text-sm font-medium transition-colors',
                    'bg-accent text-white shadow-xs' => $activeTab === 'purities',
                    'text-zinc-700 hover:text-zinc-950 dark:text-zinc-300 dark:hover:text-white' => $activeTab !== 'purities',
                ])
            >
                Kadar emas
            </button>
        @endif
        @if ($canManageGoldPrices)
            <button
                type="button"
                role="tab"
                wire:click="switchTab('gold-prices')"
                aria-selected="{{ $activeTab === 'gold-prices' ? 'true' : 'false' }}"
                @class([
                    'min-h-10 rounded-lg px-4 text-sm font-medium transition-colors',
                    'bg-accent text-white shadow-xs' => $activeTab === 'gold-prices',
                    'text-zinc-700 hover:text-zinc-950 dark:text-zinc-300 dark:hover:text-white' => $activeTab !== 'gold-prices',
                ])
            >
                Harga emas
            </button>
        @endif
    </div>

    <div>
        @if ($activeTab === 'categories' && $canManageMasterData)
            <livewire:master-data.categories wire:key="master-tab-categories" />
        @elseif ($activeTab === 'purities' && $canManageMasterData)
            <livewire:master-data.purities wire:key="master-tab-purities" />
        @elseif ($activeTab === 'gold-prices' && $canManageGoldPrices)
            <livewire:master-data.gold-prices wire:key="master-tab-gold-prices" />
        @endif
    </div>
</div>
