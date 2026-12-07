<div
    x-data="{ get darkMode() { return this.$flux.dark }, set darkMode(value) { this.$flux.appearance = value ? 'dark' : 'light' } }"
    class="flex min-h-11 items-center justify-between gap-2 px-2 in-data-flux-sidebar-collapsed-desktop:justify-center in-data-flux-sidebar-collapsed-desktop:px-0"
>
    <span class="text-sm font-medium text-zinc-700 dark:text-zinc-200 in-data-flux-sidebar-collapsed-desktop:sr-only">Mode gelap</span>
    <flux:switch x-model="darkMode" aria-label="Mode gelap" />
</div>
