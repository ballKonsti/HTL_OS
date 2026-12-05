<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head', ['title' => 'Design Preview — HTL OS'])
</head>
<body class="app-background min-h-dvh text-stone-100 antialiased">
    <main class="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-8 sm:px-6">
        <header class="glass-panel rounded-3xl p-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-pink-200">HTL OS · Design Preview</p>
            <h1 class="mt-1 text-2xl font-semibold text-white">Tour-Komponenten Übersicht</h1>
            <p class="mt-2 text-sm text-stone-300">Vorschau aller Komponenten aus <code class="text-pink-200">resources/views/components/tour/</code> für Desktop &amp; Mobile (Chrome DevTools / Responsive Mode).</p>
        </header>

        <section class="glass-panel rounded-3xl p-6">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wider text-pink-200">A2 · HUD / Steuerungs-Overlay</h2>
            <div class="relative h-72 w-full overflow-hidden rounded-2xl border border-pink-100/15 bg-stone-900/70 [transform:translateZ(0)]">
                <x-tour.hud />
            </div>
        </section>

        <section class="glass-panel rounded-3xl p-6">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wider text-pink-200">A3 · Enter-Prompt („E zum Betreten“)</h2>
            <div class="relative h-36 w-full overflow-hidden rounded-2xl border border-pink-100/15 bg-stone-900/70 [transform:translateZ(0)] [&_[hidden]]:inline-flex">
                <x-tour.enter-prompt />
            </div>
        </section>

        <section class="glass-panel rounded-3xl p-6">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wider text-pink-200">A4 · Stiegenhaus-Menü</h2>
            <div class="[&_[hidden]]:block">
                <x-tour.stairwell-menu />
            </div>
        </section>

        <section class="glass-panel rounded-3xl p-6">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wider text-pink-200">A6 · Bunker-Unlock</h2>
            <div class="relative h-36 w-full overflow-hidden rounded-2xl border border-pink-100/15 bg-stone-900/70 [transform:translateZ(0)] [&_[hidden]]:block">
                <x-tour.bunker-unlock />
            </div>
        </section>

        <section class="glass-panel rounded-3xl p-6">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wider text-pink-200">A5 · Raum-Ansicht (Dialog-Markup)</h2>
            <p class="mb-4 text-xs text-stone-400">Im Live-Rundgang öffnet sich <code class="text-pink-200">#room-view</code> als Modal-Dialog bei Taste <kbd class="rounded border border-pink-100/20 px-1.5 py-0.5">E</kbd>.</p>
            <div class="rounded-2xl border border-pink-100/15 bg-stone-900/70 p-4">
                <div class="[&_dialog]:static [&_dialog]:block">
                    <x-tour.room-view />
                </div>
            </div>
        </section>
    </main>
</body>
</html>
