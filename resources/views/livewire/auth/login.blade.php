<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head', ['title' => __('Log in')])
</head>
<body class="app-background min-h-dvh text-stone-100 antialiased">
    <main class="relative flex min-h-dvh items-center justify-center overflow-hidden px-4 py-10">
        <div class="pointer-events-none fixed inset-0 bg-[radial-gradient(circle_at_20%_15%,rgb(230_163_184_/_12%),transparent_45%),radial-gradient(circle_at_80%_85%,rgb(244_114_182_/_8%),transparent_42%)]" aria-hidden="true"></div>

        <section class="glass-panel animate-login-panel relative z-10 w-full max-w-md rounded-3xl p-6 sm:p-8">
            <header class="mb-6">
                <p class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.22em] text-pink-200">
                    <span>HTL OS</span>
                    <span class="animate-login-caret inline-block h-3.5 w-1.5 rounded-xs bg-pink-200" aria-hidden="true"></span>
                </p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-white">Team-Anmeldung</h1>
                <p class="mt-1 text-sm text-stone-300/80">Melde dich mit deinem HTL OS Konto an.</p>
            </header>

            <x-auth-session-status class="mb-4 text-center text-sm text-pink-200" :status="session('status')" />

            <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-medium uppercase tracking-wider text-stone-300">E-Mail</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="name@htl-os.local"
                        class="w-full rounded-xl border border-pink-100/15 bg-black/25 px-4 py-3 text-sm text-white placeholder:text-stone-400/60 focus:border-pink-200/60 focus:outline-none focus:ring-2 focus:ring-pink-200/20"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="password" class="block text-xs font-medium uppercase tracking-wider text-stone-300">Passwort</label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" wire:navigate class="text-xs text-pink-200/85 transition hover:text-pink-100">Passwort vergessen?</a>
                        @endif
                    </div>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="w-full rounded-xl border border-pink-100/15 bg-black/25 px-4 py-3 text-sm text-white placeholder:text-stone-400/60 focus:border-pink-200/60 focus:outline-none focus:ring-2 focus:ring-pink-200/20"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                    @enderror
                </div>

                <label class="inline-flex items-center gap-2.5 text-sm text-stone-300">
                    <input type="checkbox" name="remember" @checked(old('remember')) class="size-4 rounded border-pink-100/25 bg-black/30 text-pink-200 focus:ring-pink-200/30">
                    <span>Angemeldet bleiben</span>
                </label>

                <button
                    type="submit"
                    data-test="login-button"
                    class="gradient-accent mt-1 inline-flex min-h-11 w-full items-center justify-center rounded-xl px-4 py-3 text-sm font-semibold text-stone-950 shadow-lg shadow-pink-200/15 transition hover:brightness-105 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pink-200"
                >
                    Anmelden
                </button>
            </form>
        </section>
    </main>
</body>
</html>
