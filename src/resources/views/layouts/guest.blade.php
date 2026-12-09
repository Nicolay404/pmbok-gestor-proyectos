<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@php
    // Carrusel del panel: public/images/login-carrusel-N.(jpg|webp|png), en orden. Sin imágenes se usa el degradado con las carpetas.
    $slides = collect(glob(public_path('images/login-carrusel-*.{jpg,webp,png}'), GLOB_BRACE) ?: [])
        ->sort()
        ->map(fn (string $file): string => 'images/'.basename($file))
        ->values();
    $slidePositions = ['50% 38%', '50% 40%', '62% 100%'];
    $loginImage = $slides->first();
    // Fondo de pantalla completa: login-fondo-pantalla.* y, si no existe, la misma imagen del panel.
    $screenImage = collect(['jpg', 'webp', 'png'])
        ->map(fn (string $ext): string => 'images/login-fondo-pantalla.'.$ext)
        ->first(fn (string $path): bool => file_exists(public_path($path))) ?? $loginImage;
    $screenStyle = $screenImage ? "background-image: url('".asset($screenImage)."');" : '';
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Acceso') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="guest-backdrop relative min-h-screen overflow-x-hidden font-sans text-texto antialiased">
    <a href="#contenido"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-primario focus:px-4 focus:py-2 focus:text-white">
        Saltar al contenido
    </a>

    {{-- Recorte inclinado con esquinas suaves para el panel de marca (coordenadas relativas al panel) --}}
    <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
        <defs>
            <clipPath id="guest-panel-clip" clipPathUnits="objectBoundingBox">
                <path d="M0.05 0H0.95Q1 0 0.995 0.04L0.935 0.96Q0.93 1 0.88 1H0.05Q0 1 0 0.96V0.04Q0 0 0.05 0Z" />
            </clipPath>
        </defs>
    </svg>

    {{-- Fondo de pantalla completa: la misma imagen cubriendo toda la pantalla --}}
    <div aria-hidden="true" class="guest-hero pointer-events-none fixed inset-0" style="{{ $screenStyle }}"></div>

    <div class="relative mx-auto flex min-h-screen w-full max-w-[1312px] items-center p-3 sm:p-8 lg:p-14">
        <div class="guest-neon relative w-full rounded-[28px] lg:rounded-[40px]">
        <div class="anim-card-enter grid w-full overflow-hidden rounded-[28px] bg-superficie p-0 shadow-[0_32px_80px_-24px_rgb(31_27_46_/_0.55)] lg:h-[710px] lg:grid-cols-[1.08fr_1fr] lg:rounded-[40px] lg:p-3">

            {{-- Panel de marca: decorativo; usa la imagen si existe o las carpetas de las cinco fases si no --}}
            <section data-carousel
                     aria-label="Presentación del producto"
                     class="guest-panel relative hidden overflow-hidden p-8 text-white lg:flex lg:flex-col lg:justify-between"
                     style="clip-path: url(#guest-panel-clip);">
                @if ($slides->isNotEmpty())
                    <div aria-hidden="true" class="absolute inset-0">
                        @foreach ($slides as $n => $slide)
                            <div data-slide-item
                                 class="guest-slide {{ $n === 0 ? 'is-active' : '' }}"
                                 style="background-image: url('{{ asset($slide) }}'); background-position: {{ $slidePositions[$n] ?? 'center' }};"></div>
                        @endforeach
                    </div>
                    <span aria-hidden="true" class="guest-panel-scrim absolute inset-0"></span>
                @endif

                <div class="relative" aria-hidden="true">
                    <p class="anim-stagger inline-flex w-fit items-center gap-2 rounded-full border border-white/30 bg-white/10 px-3.5 py-1.5 text-sm font-semibold text-white backdrop-blur-sm" style="--stagger: 0;">
                        <span class="size-2 rounded-full bg-salud-verde-fondo"></span>
                        Estándar PMBOK 7.ª edición
                    </p>

                    <p class="anim-stagger mt-6 max-w-md text-balance text-4xl font-extrabold leading-[1.1] tracking-tight xl:text-[2.75rem]" style="--stagger: 1;">
                        Controla cada fase de tus proyectos sin perder trazabilidad.
                    </p>

                    <p class="anim-stagger mt-4 max-w-sm text-base leading-relaxed text-sidebar-texto-suave" style="--stagger: 2;">
                        Portafolio por carpetas, líneas base congeladas, valor ganado y aprobaciones auditadas en una sola plataforma.
                    </p>
                </div>

                <div class="relative mt-8 pr-4" aria-hidden="true">
                    @unless ($loginImage)
                        {{-- Carpetas de las cinco fases, una tras otra, con la última aprobada --}}
                        <svg viewBox="0 0 360 250" class="mx-auto w-full max-w-[26rem] drop-shadow-[0_18px_28px_rgb(31_27_46_/_0.35)]" fill="none">
                            @foreach (['inicio', 'planificacion', 'ejecucion', 'seguimiento', 'cierre'] as $i => $phaseKey)
                                <g style="transform: translate({{ $i * 28 }}px, {{ $i * 24 }}px);">
                                    <g class="anim-stagger" style="--stagger: {{ 3 + $i }};">
                                        <rect x="0" y="0" width="96" height="30" rx="11" fill="var(--color-fase-{{ $phaseKey }}-fondo)" stroke="var(--color-fase-{{ $phaseKey }})" stroke-width="2" />
                                        <rect x="0" y="14" width="232" height="128" rx="18" fill="var(--color-fase-{{ $phaseKey }}-fondo)" stroke="var(--color-fase-{{ $phaseKey }})" stroke-width="2" />
                                        <rect x="16" y="30" width="46" height="6" rx="3" fill="var(--color-fase-{{ $phaseKey }})" opacity="0.55" />
                                        @if ($phaseKey === 'cierre')
                                            <rect x="16" y="64" width="150" height="8" rx="4" fill="var(--color-fase-cierre)" />
                                            <rect x="16" y="84" width="96" height="6" rx="3" fill="var(--color-fase-cierre)" opacity="0.4" />
                                            <circle cx="196" cy="94" r="22" fill="var(--color-primario)" />
                                            <path d="M185 94l8 8 14-16" stroke="var(--color-superficie)" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" />
                                        @endif
                                    </g>
                                </g>
                            @endforeach
                        </svg>
                    @endunless

                    <ol class="mt-6 flex flex-wrap gap-1.5">
                        @foreach (['inicio' => 'Inicio', 'planificacion' => 'Planificación', 'ejecucion' => 'Ejecución', 'seguimiento' => 'Seguimiento', 'cierre' => 'Cierre'] as $phaseKey => $label)
                            <li class="inline-flex items-center rounded-full px-2.5 py-1 text-sm font-semibold"
                                style="background-color: var(--color-fase-{{ $phaseKey }}-fondo); color: var(--color-fase-{{ $phaseKey }});">
                                {{ $label }}
                            </li>
                        @endforeach
                    </ol>
                </div>
                @if ($slides->count() > 1)
                    {{-- Controles del carrusel: anterior, siguiente y pausa (WCAG 2.2.2) --}}
                    <div role="group" aria-label="Carrusel de imágenes" class="absolute right-7 top-5 z-10 flex items-center gap-2">
                        <button type="button" data-slide-prev aria-label="Imagen anterior"
                                class="guest-arrow inline-flex size-11 items-center justify-center rounded-full border border-white/80 text-white transition hover:bg-white/15">
                            <x-icon name="arrow-left" size="size-4" />
                        </button>
                        <button type="button" data-slide-next aria-label="Imagen siguiente"
                                class="guest-arrow inline-flex size-11 items-center justify-center rounded-full border border-white/80 text-white transition hover:bg-white/15">
                            <x-icon name="arrow-right" size="size-4" />
                        </button>
                        <button type="button" data-carousel-toggle
                                aria-label="Pausar carrusel"
                                class="guest-arrow inline-flex size-11 items-center justify-center rounded-full border border-white/80 text-white transition hover:bg-white/15">
                            <span data-icon-pause><x-icon name="pause" size="size-4" /></span>
                            <span data-icon-play class="hidden"><x-icon name="play" size="size-4" /></span>
                        </button>
                    </div>
                @endif
            </section>

            {{-- Zona del formulario --}}
            <main id="contenido" class="flex flex-col justify-center px-6 py-8 sm:px-12 lg:px-12 lg:py-6">
                <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
                    <a href="{{ route('login') }}" class="mb-5 inline-flex w-fit items-center gap-3 no-underline">
                        <span class="flex size-11 items-center justify-center rounded-2xl bg-gradient-to-br from-sidebar-profundo via-primario to-sidebar-borde text-white shadow-md shadow-primario/30" aria-hidden="true">
                            <x-icon name="folder" size="size-5" />
                        </span>
                        <span class="leading-tight">
                            <span class="block text-base font-bold text-texto">{{ config('app.name') }}</span>
                            <span class="block text-sm text-texto-secundario">PMBOK 7.ª edición</span>
                        </span>
                    </a>

                    @yield('contenido')
                </div>
            </main>
        </div>
        </div>
    </div>

    <script>
        (() => {
            const root = document.querySelector('[data-carousel]');
            if (!root) { return; }
            const slides = [...root.querySelectorAll('[data-slide-item]')];
            const toggle = root.querySelector('[data-carousel-toggle]');
            if (slides.length < 2 || !toggle) { return; }

            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            let current = 0;
            let timer = null;

            const show = (index) => {
                current = (index + slides.length) % slides.length;
                slides.forEach((slide, i) => slide.classList.toggle('is-active', i === current));
            };
            const setToggle = (playing) => {
                toggle.setAttribute('aria-label', playing ? 'Pausar carrusel' : 'Reanudar carrusel');
                toggle.querySelector('[data-icon-pause]').classList.toggle('hidden', !playing);
                toggle.querySelector('[data-icon-play]').classList.toggle('hidden', playing);
            };
            const stop = () => { clearInterval(timer); timer = null; setToggle(false); };
            const play = () => { clearInterval(timer); timer = setInterval(() => show(current + 1), 6000); setToggle(true); };

            const go = (step) => { show(current + step); if (timer) { play(); } };
            root.querySelector('[data-slide-prev]')?.addEventListener('click', () => go(-1));
            root.querySelector('[data-slide-next]')?.addEventListener('click', () => go(1));
            toggle.addEventListener('click', () => (timer ? stop() : play()));

            // Con "reducir movimiento" el carrusel arranca en pausa; la persona puede cambiar de imagen a mano.
            reduceMotion.matches ? stop() : play();
        })();
    </script>
</body>
</html>
