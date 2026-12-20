<!DOCTYPE html>
<html lang="id">
    <head>
        @include('partials.head', ['title' => 'Masuk'])
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased dark:bg-zinc-800 dark:text-zinc-50">
        <main class="flex min-h-svh items-center justify-center px-4 py-10 sm:px-6">
            <div class="w-full max-w-md">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <a href="{{ route('home') }}" class="flex items-center rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-600">
                        <img
                            src="{{ asset('images/anara-gold-logo.png') }}"
                            alt="Anara Gold"
                            class="h-12 w-auto max-w-[210px] object-contain sm:h-14"
                        />
                    </a>
                    <x-theme-toggle />
                </div>

                <section class="pos-card rounded-xl bg-white p-6 dark:bg-zinc-900 sm:p-8" aria-labelledby="login-heading">
                    <h1 id="login-heading" class="text-2xl font-semibold tracking-tight">Masuk</h1>
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">Masukkan email dan kata sandi akun toko kamu.</p>

                    <div class="mt-6">
                        <x-auth-session-status class="mb-4 text-sm" :status="session('status')" />

                        <x-passkey-verify label="Masuk dengan passkey" loading-label="Memproses..." separator="Atau masuk dengan email" />

                        <form
                            method="POST"
                            action="{{ route('login.store') }}"
                            class="flex flex-col gap-5"
                            x-data="{ submitting: false }"
                            x-on:submit="if ($el.checkValidity()) { submitting = true; }"
                            x-on:pageshow.window="submitting = false"
                        >
                            @csrf

                            <flux:input name="email" label="Email" :value="old('email')" type="email" placeholder="nama@tokoemas.com" required autofocus autocomplete="email" />

                            <div>
                                <flux:input name="password" label="Kata sandi" type="password" placeholder="Masukkan kata sandi" required autocomplete="current-password" viewable />
                                @if (Route::has('password.request'))
                                    <div class="mt-2 text-right">
                                        <flux:link class="text-sm" :href="route('password.request')" wire:navigate>Lupa kata sandi?</flux:link>
                                    </div>
                                @endif
                            </div>

                            <flux:checkbox name="remember" label="Ingat saya" :checked="old('remember')" />

                            <flux:button
                                variant="primary"
                                type="submit"
                                class="min-h-11 w-full"
                                data-test="login-button"
                                x-bind:disabled="submitting"
                                x-bind:aria-busy="submitting.toString()"
                            >
                                <span x-show="! submitting">Masuk</span>
                                <span x-show="submitting" x-cloak class="inline-flex items-center justify-center gap-2">
                                    <svg class="size-4 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V1C5.925 1 1 5.925 1 12h3Z" />
                                    </svg>
                                    <span>Memproses...</span>
                                </span>
                            </flux:button>
                        </form>
                    </div>
                </section>
            </div>
        </main>

        @fluxScripts
    </body>
</html>
