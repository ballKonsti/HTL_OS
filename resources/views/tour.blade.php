<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => '3D-Rundgang'])
    @vite(['resources/js/tour/main.js'])
</head>
<body class="relative h-dvh w-full overflow-hidden bg-stone-950 text-white antialiased">
    <canvas id="tour-canvas" class="block h-dvh w-full"></canvas>

    <p id="tour-status" class="pointer-events-none fixed inset-x-4 bottom-24 z-30 text-center text-sm text-white" aria-live="polite"></p>

    <x-tour.hud />
    <x-tour.enter-prompt />
    <div class="pointer-events-none fixed inset-x-4 top-20 z-20">
        <x-tour.stairwell-menu />
    </div>
    <x-tour.bunker-unlock />
    <x-tour.room-view />
</body>
</html>
