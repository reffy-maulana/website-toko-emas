<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="min-w-0 !px-4 sm:!px-6 lg:!px-8">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
