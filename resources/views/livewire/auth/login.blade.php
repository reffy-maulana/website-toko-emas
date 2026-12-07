<!DOCTYPE html>
<html lang="id">
    <head>
        @include('partials.head', ['title' => 'Masuk'])
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <main class="flex min-h-svh items-center justify-center px-4 py-10 sm:px-6">
            <div class="w-full max-w-md">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                    <div class="flex size-11 items-center justify-center rounded-lg border border-amber-400 bg-amber-100 text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-300" aria-hidden="true">
                        <flux:icon.sparkles class="size-5" />
                    </div>
                    <div>
                        <p class="font-semibold">Toko Emas</p>
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">Sistem pengelolaan toko</p>
                    </div>
                    </div>
                    <x-theme-toggle />
                </div>

                <section class="rounded-xl border border-stone-300 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:p-8" aria-labelledby="login-heading">
                    <h1 id="login-heading" class="text-2xl font-semibold tracking-tight">Masuk</h1>
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">Masukkan email dan kata sandi akun toko kamu.</p>

                    <div class="mt-6">
                        <x-auth-session-status class="mb-4 text-sm" :status="session('status')" />

                        <x-passkey-verify label="Masuk dengan passkey" loading-label="Memproses..." separator="Atau masuk dengan email" />

                        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
                            @csrf

                            <flux:input name="email" label="Email" :value="old('email')" type="email" required autofocus autocomplete="email" />

                            <div>
                                <flux:input name="password" label="Kata sandi" type="password" required autocomplete="current-password" viewable />
                                @if (Route::has('password.request'))
                                    <div class="mt-2 text-right">
                                        <flux:link class="text-sm" :href="route('password.request')" wire:navigate>Lupa kata sandi?</flux:link>
                                    </div>
                                @endif
                            </div>

                            <flux:checkbox name="remember" label="Ingat saya" :checked="old('remember')" />

                            <flux:button variant="primary" type="submit" class="min-h-11 w-full" data-test="login-button">Masuk</flux:button>
                        </form>
                    </div>
                </section>
            </div>
        </main>

        @fluxScripts
    </body>
</html>
