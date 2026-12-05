<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="relative h-dvh w-full overflow-hidden bg-stone-950 text-white antialiased">
    <img id="tour-image" alt="Virtueller Rundgang" class="block h-dvh w-full object-cover">

    <p id="tour-status" class="pointer-events-none fixed inset-x-4 bottom-24 z-30 text-center text-sm text-white" aria-live="polite"></p>

    <x-tour.bunker-unlock />
    <x-tour.room-view />
</body>
</html>
