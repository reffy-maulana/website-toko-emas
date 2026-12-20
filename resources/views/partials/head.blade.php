<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="{{ asset('images/anara-gold-mark.png') }}" type="image/png">
<link rel="shortcut icon" href="{{ asset('images/anara-gold-mark.png') }}" type="image/png">
<link rel="apple-touch-icon" href="{{ asset('images/anara-gold-mark.png') }}">

@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>
    (function () {
        const applyStoredTheme = () => {
            try {
                let appearance = localStorage.getItem('flux.appearance');
                if (appearance === null) {
                    appearance = 'light';
                    localStorage.setItem('flux.appearance', appearance);
                }

                const isDark = appearance === 'dark'
                    || (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);

                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
            } catch (error) {
                // The page remains usable if browser storage is unavailable.
            }
        };

        applyStoredTheme();

        if (!window.__fluxDarkNavGuardRegistered) {
            window.__fluxDarkNavGuardRegistered = true;
            document.addEventListener('livewire:navigating', applyStoredTheme);
            document.addEventListener('livewire:navigated', applyStoredTheme);
        }
    })();
</script>
@fluxAppearance
