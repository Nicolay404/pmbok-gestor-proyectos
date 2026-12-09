<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Acceso') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen overflow-x-hidden bg-fondo font-sans text-texto antialiased">
    <a href="#contenido"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-primario focus:px-4 focus:py-2 focus:text-white">
        Saltar al contenido
    </a>

    {{-- Fondo geométrico editorial en morado (CSS y SVG puro, sin imágenes generadas por IA) --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        {{-- Bloque morado diagonal izquierdo --}}
        <svg class="absolute inset-0 h-full w-full" viewBox="0 0 1440 900" preserveAspectRatio="none" fill="none">
            <defs>
                <linearGradient id="login-purple-grad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#4C1D95" />
                    <stop offset="55%" stop-color="#5B21B6" />
                    <stop offset="100%" stop-color="#6D28D9" />
                </linearGradient>
                <pattern id="login-dot-grid" width="28" height="28" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.4" fill="#FFFFFF" fill-opacity="0.14" />
                </pattern>
            </defs>

            {{-- Onda diagonal morada principal --}}
            <path d="M0 0H860C760 260 800 600 660 900H0V0Z" fill="url(#login-purple-grad)" />
            <path d="M0 0H860C760 260 800 600 660 900H0V0Z" fill="url(#login-dot-grid)" />

            {{-- Acento sutil en esquina superior derecha --}}
            <path d="M1140 0H1440V220C1320 140 1230 70 1140 0Z" fill="#EDE7FE" />
            {{-- Acento sutil en esquina inferior derecha --}}
            <path d="M1440 660V900H1080C1210 830 1340 760 1440 660Z" fill="#EDE7FE" />
        </svg>
    </div>

    <div class="mx-auto grid min-h-screen max-w-7xl grid-cols-1 items-center gap-10 px-4 py-8 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-12">
        {{-- Columna izquierda: composición editorial con tarjetas reales del producto --}}
        <section aria-hidden="true" class="hidden flex-col justify-center text-white lg:col-span-7 lg:flex lg:pr-8">
            <div class="anim-stagger inline-flex w-fit items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1 text-xs font-semibold text-sidebar-texto-suave backdrop-blur-sm" style="--stagger: 0;">
                <span class="size-2 rounded-full bg-salud-verde-fondo"></span>
                <span>Estándar PMBOK 7.ª edición</span>
            </div>

            <h2 class="anim-stagger mt-5 max-w-lg text-4xl font-extrabold leading-[1.12] tracking-tight text-white xl:text-[42px]" style="--stagger: 1;">
                Controla cada fase de tus proyectos sin perder trazabilidad.
            </h2>

            <p class="anim-stagger mt-3.5 max-w-md text-sm leading-relaxed text-sidebar-texto-suave" style="--stagger: 2;">
                Portafolio por carpetas, líneas base congeladas, valor ganado y aprobaciones auditadas en una sola plataforma.
            </p>

            {{-- Composición de tarjetas flotantes de interfaz real --}}
            <div class="relative mt-9 max-w-lg space-y-4">
                {{-- Tarjeta 1: Carpeta de proyecto en curso --}}
                <div class="anim-stagger rounded-2xl border border-white/20 bg-white/95 p-4 text-texto shadow-2xl shadow-sidebar-profundo/35 transition duration-300 hover:-translate-y-1" style="--stagger: 3;">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-fase-seguimiento-fondo text-fase-seguimiento">
                                <x-icon name="folder" size="size-5" />
                            </span>
                            <div>
                                <p class="text-sm font-bold text-texto">Migración del ERP financiero</p>
                                <p class="text-xs text-texto-secundario">Seguimiento y control · 3/3 obligatorios</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-salud-verde-fondo px-2.5 py-1 text-xs font-semibold text-salud-verde">
                            <x-icon name="check-circle" size="size-3.5" />
                            <span>En curso</span>
                        </span>
                    </div>
                    <div class="mt-3.5 h-2 w-full overflow-hidden rounded-full bg-fondo">
                        <div class="anim-bar-grow h-full w-4/5 rounded-full bg-gradient-to-r from-primario to-sidebar-borde"></div>
                    </div>
                </div>

                {{-- Fila inferior: 2 mini tarjetas métricas --}}
                <div class="grid grid-cols-2 gap-4">
                    <div class="anim-stagger rounded-2xl border border-white/20 bg-sidebar-profundo/75 p-4 text-white backdrop-blur-md transition duration-300 hover:-translate-y-1" style="--stagger: 4;">
                        <p class="text-xs font-medium text-sidebar-texto-suave">Desempeño EVM</p>
                        <div class="mt-2 flex items-baseline gap-3 font-mono">
                            <span class="text-lg font-bold text-white">CPI 1.04</span>
                            <span class="text-xs font-semibold text-salud-verde-fondo">SPI 0.98</span>
                        </div>
                        <div class="mt-2.5 flex items-end gap-1.5">
                            <span class="h-3 w-2.5 rounded-t bg-white/30"></span>
                            <span class="h-5 w-2.5 rounded-t bg-white/45"></span>
                            <span class="h-4 w-2.5 rounded-t bg-white/40"></span>
                            <span class="h-7 w-2.5 rounded-t bg-white/75"></span>
                            <span class="h-8 w-2.5 rounded-t bg-salud-verde-fondo"></span>
                        </div>
                    </div>

                    <div class="anim-stagger rounded-2xl border border-white/20 bg-white/95 p-4 text-texto shadow-xl shadow-sidebar-profundo/25 transition duration-300 hover:-translate-y-1" style="--stagger: 5;">
                        <p class="text-xs font-semibold text-texto-secundario">Flujo por fases</p>
                        <div class="mt-2.5 flex items-center gap-1.5">
                            <span class="flex size-6 items-center justify-center rounded-full bg-fase-inicio-fondo text-fase-inicio"><x-icon name="check" size="size-3.5" /></span>
                            <span class="h-0.5 flex-1 rounded bg-primario/40"></span>
                            <span class="flex size-6 items-center justify-center rounded-full bg-fase-planificacion-fondo text-fase-planificacion"><x-icon name="check" size="size-3.5" /></span>
                            <span class="h-0.5 flex-1 rounded bg-primario/40"></span>
                            <span class="flex size-6 items-center justify-center rounded-full bg-fase-ejecucion-fondo text-fase-ejecucion"><x-icon name="check" size="size-3.5" /></span>
                            <span class="h-0.5 flex-1 rounded bg-borde"></span>
                            <span class="flex size-6 items-center justify-center rounded-full bg-primario text-white"><x-icon name="current" size="size-3.5" /></span>
                        </div>
                        <p class="mt-2 text-[11px] font-medium text-texto-secundario">Aprobación auditable por paso</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Columna derecha: tarjeta flotante de inicio de sesión --}}
        <main id="contenido"
              class="anim-card-enter mx-auto w-full max-w-[430px] rounded-[28px] border border-borde/80 bg-superficie/95 p-7 shadow-[0_24px_64px_-16px_rgb(91_33_182_/_0.22)] backdrop-blur-xl sm:p-9 lg:col-span-5 lg:ml-auto">
            <div class="mb-6 flex flex-col items-center text-center">
                <a href="{{ route('login') }}"
                   aria-label="{{ config('app.name') }}"
                   class="inline-flex size-13 items-center justify-center rounded-2xl bg-gradient-to-br from-sidebar-profundo via-primario to-sidebar-borde text-white shadow-md shadow-primario/30 transition hover:scale-105">
                    <x-icon name="folder" size="size-6" />
                </a>
                <span class="mt-2.5 inline-flex items-center rounded-full bg-primario-suave px-3 py-0.5 text-[11px] font-bold text-primario">
                    {{ config('app.name') }} · PMBOK 7
                </span>
            </div>

            @yield('contenido')

            <footer class="mt-6 border-t border-borde/70 pt-4 text-center text-xs text-texto-secundario">
                <a href="{{ route('estado') }}" class="font-medium text-primario underline hover:text-primario-hover">
                    Consultar estado del sistema
                </a>
            </footer>
        </main>
    </div>
</body>
</html>
