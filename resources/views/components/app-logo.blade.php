@props([
    'sidebar' => false,
])

@if($sidebar)
    <a
        data-flux-sidebar-brand
        {{ $attributes->merge(['class' => 'flex min-w-0 items-center gap-2 rounded-md py-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600']) }}
    >
        <img
            src="{{ asset('images/anara-gold-logo.png') }}"
            alt="Anara Gold"
            class="h-10 w-auto max-w-[168px] object-contain"
        />
    </a>
@else
    <a
        {{ $attributes->merge(['class' => 'flex min-w-0 items-center gap-2 rounded-md py-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600']) }}
    >
        <img
            src="{{ asset('images/anara-gold-logo.png') }}"
            alt="Anara Gold"
            class="h-9 w-auto max-w-[160px] object-contain"
        />
    </a>
@endif
