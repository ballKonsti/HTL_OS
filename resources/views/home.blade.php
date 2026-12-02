<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">


<head>
    @include('partials.head')
</head>

<body class="m-0 min-h-screen overflow-hidden bg-black antialiased">

    <div id="boot-screen"
         class="relative flex h-screen w-full items-center justify-center overflow-hidden bg-black">
            <button
                id="audio-toggle"
                type="button"
                class="text-yellow-400 absolute right-8 top-8 z-30 p-3 transition hover:scale-110"
                aria-label="Ton einschalten">

                <svg id="audio-off" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                    <path stroke-linecap="round" stroke-linejoin="round" 
                    d="M19.114 5.636a9 9 0 0 1 0 12.728M16.463 8.288a5.25 5.25 0 0 1 0 7.424M6.75 8.25l4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                </svg>

                <svg id="audio-on" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6 hidden">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M17.25 9.75 19.5 12m0 0 2.25 2.25M19.5 12l2.25-2.25M19.5 12l-2.25 2.25m-10.5-6 4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                </svg>

            </button>

        <video
            autoplay
            muted
            loop
            playsinline
            src="{{ asset('videos/around.mp4') }}"
            class="absolute inset-0 ">
        </video>

        <!-- Dunkle Ebene für bessere Lesbarkeit -->
        <div class="absolute inset-0 bg-black/50"></div>

        <!-- HTL_OS Logo und Schriftzug -->
        <div class="relative z-10 flex flex-col items-center text-center">

            <p class="mb-3 text-base font-bold tracking-[0.4em] text-yellow-400">
                HTL VILLACH
            </p>

            <h1 class="text-9xl font-black font-bold  tracking-widest text-yellow-400 md:text-8xl">
                HTL_OS
            </h1>

            <p class="mt-5 font-bold text-sm tracking-[0.3em] text-white">
                VIRTUAL TOUR EXPERIENCE
            </p>

        
        <button
            type="button"
            id="start-tour"
            class="mt-10 rounded-md border-2 border-yellow-400 bg-yellow-400
                px-8 py-4 font-bold uppercase tracking-widest text-black
                transition duration-300
                hover:bg-transparent hover:text-yellow-400
                focus:outline-none focus:ring-4 focus:ring-yellow-400/50">

            starten
        </button>
        </div>
    </div>

    
    <video
        id="dive-in"
        class="fixed inset-0 z-20 hidden h-full w-full bg-black object-cover"
        muted
        playsinline
        preload="auto"
        src="{{ asset('videos/dive-in.mp4') }}">
    </video>

    <!-- Schwarzer Bildschirm -->
    <div id="black-screen"
        class="fixed inset-0 z-30 hidden bg-black">
    </div>



    <script>
    const startButton = document.getElementById('start-tour');
    const bootScreen = document.getElementById('boot-screen');
    const diveVideo = document.getElementById('dive-in');

    startButton.addEventListener('click', () => {

        // Startbildschirm ausblenden
        bootScreen.classList.add('hidden');

        // Zweites Video anzeigen
        diveVideo.classList.remove('hidden');

        // Video starten
        diveVideo.play().catch(error => {
            console.error('Video konnte nicht gestartet werden:', error);
        });

    });

    const audioButton = document.getElementById('audio-toggle');
    const audioOff = document.getElementById('audio-off');
    const audioOn = document.getElementById('audio-on');

    let audioEnabled = false;

    audioButton.addEventListener('click', () => {

        audioEnabled = !audioEnabled;

        document.querySelectorAll('video').forEach(video => {
            video.muted = !audioEnabled;
        });

        audioOff.classList.toggle('hidden', audioEnabled);
        audioOn.classList.toggle('hidden', !audioEnabled);

    });

    diveVideo.addEventListener('ended', () => {

    // Dive-in-Video ausblenden
    diveVideo.classList.add('hidden');

    // Schwarzen Bildschirm anzeigen
    const blackScreen = document.getElementById('black-screen');
    blackScreen.classList.remove('hidden');

    // Kurz warten und zur nächsten Seite wechseln
    setTimeout(() => {
        window.location.href = "/rundgang";
    }, 1500);

});
    </script>

</body>

</html>

