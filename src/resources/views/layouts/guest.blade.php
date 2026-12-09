<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Acceso') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="guest-backdrop min-h-screen overflow-x-hidden font-sans text-texto antialiased">
    <a href="#contenido"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-primario focus:px-4 focus:py-2 focus:text-white">
        Saltar al contenido
    </a>

    <div class="mx-auto flex min-h-screen w-full max-w-[1760px] items-center p-2 sm:p-3 lg:p-4">
        <div class="anim-card-enter grid w-full overflow-hidden rounded-[28px] bg-superficie shadow-[0_32px_80px_-24px_rgb(76_29_149_/_0.35)] ring-1 ring-borde lg:min-h-[calc(100dvh-2rem)] lg:grid-cols-[1.08fr_1fr] lg:rounded-[36px]">

            {{-- Panel de marca: decorativo, con la metáfora de carpetas y las cinco fases (CSS y SVG propios) --}}
            <section aria-hidden="true"
                     class="guest-panel relative hidden overflow-hidden p-10 text-white lg:m-3 lg:flex lg:flex-col lg:justify-between lg:rounded-[28px] xl:p-14">
                <div>
                    <p class="anim-stagger inline-flex w-fit items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1.5 text-sm font-semibold text-sidebar-texto-suave" style="--stagger: 0;">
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

                {{-- Carpetas de las cinco fases, una tras otra, con la última aprobada --}}
                <div class="relative mt-8">
                    <svg viewBox="0 0 360 250" class="mx-auto w-full max-w-[26rem] drop-shadow-[0_18px_28px_rgb(31_27_46_/_0.35)]" fill="none">
                        @foreach (['inicio', 'planificacion', 'ejecucion', 'seguimiento', 'cierre'] as $i => $phaseKey)
                            <g style="transform: translate({{ $i * 28 }}px, {{ $i * 24 }}px);">
                                <g class="anim-stagger" style="--stagger: {{ 3 + $i }};">
                                    <rect x="0" y="0" width="96" height="30" rx="11" fill="var(--color-fase-{{ $phaseKey }}-fondo)" stroke="var(--color-fase-{{ $phaseKey }})" stroke-width="2" />
                                    <rect x="0" y="14" width="232" height="128" rx="18" fill="var(--color-fase-{{ $phaseKey }}-fondo)" stroke="var(--color-fase-{{ $phaseKey }})" stroke-width="2" />
                                    <rect x="16" y="30" width="46" height="6" rx="3" fill="var(--color-fase-{{ $phaseKey }})" opacity="0.55" />
                                    @if ($phaseKey === 'cierre')
                                        {{-- Carpeta delantera: avance completo y aprobación --}}
                                        <rect x="16" y="64" width="150" height="8" rx="4" fill="var(--color-fase-cierre)" />
                                        <rect x="16" y="84" width="96" height="6" rx="3" fill="var(--color-fase-cierre)" opacity="0.4" />
                                        <circle cx="196" cy="94" r="22" fill="var(--color-primario)" />
                                        <path d="M185 94l8 8 14-16" stroke="var(--color-superficie)" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" />
                                    @endif
                                </g>
                            </g>
                        @endforeach
                    </svg>

                    <ol class="mt-6 flex flex-wrap gap-1.5">
                        @foreach (['inicio' => 'Inicio', 'planificacion' => 'Planificación', 'ejecucion' => 'Ejecución', 'seguimiento' => 'Seguimiento', 'cierre' => 'Cierre'] as $phaseKey => $label)
                            <li class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-sm font-semibold"
                                style="background-color: var(--color-fase-{{ $phaseKey }}-fondo); color: var(--color-fase-{{ $phaseKey }});">
                                {{ $label }}
                            </li>
                        @endforeach
                    </ol>
                </div>

                {{-- Borde curvo que une el panel con la zona del formulario --}}
                <svg class="pointer-events-none absolute inset-y-0 -right-px h-full w-14 text-superficie" viewBox="0 0 56 640" preserveAspectRatio="none" fill="currentColor">
                    <path d="M56 0H0C26 120 4 230 24 330C44 430 10 540 0 640H56Z" />
                </svg>
            </section>

            {{-- Zona del formulario --}}
            <main id="contenido" class="flex flex-col justify-center px-6 py-10 sm:px-12 lg:px-14 xl:px-16">
                <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
                    <a href="{{ route('login') }}" class="mb-8 inline-flex w-fit items-center gap-3 no-underline">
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

                <footer class="mx-auto mt-8 w-full max-w-md border-t border-borde pt-4 text-sm text-texto-secundario">
                    <a href="{{ route('estado') }}" class="inline-flex min-h-11 items-center gap-2 font-medium text-primario underline hover:text-primario-hover">
                        <x-icon name="activity" size="size-4" />
                        Consultar estado del sistema
                    </a>
                </footer>
            </main>
        </div>
    </div>
</body>
</html>
