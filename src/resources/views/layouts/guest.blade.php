<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Acceso') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased"
      style="background: linear-gradient(115deg, #f3eeff 0%, #f6f5fa 52%, #ede7fe 100%);">
    <a href="#contenido"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-primario focus:px-4 focus:py-2 focus:text-white">
        Saltar al contenido
    </a>

    <div class="mx-auto flex min-h-screen max-w-4xl flex-col justify-center px-4 py-8 sm:px-6 sm:py-12">
        <main id="contenido"
              class="anim-card-enter grid grid-cols-1 overflow-visible rounded-contenedor border border-borde bg-superficie p-4 shadow-xl shadow-primario/5 sm:p-5 md:grid-cols-12 md:gap-4">
            {{-- Panel ilustrativo izquierdo con la metáfora de carpetas PMBOK 7 --}}
            <aside aria-hidden="true"
                   class="login-art-panel relative hidden flex-col justify-between rounded-[20px] bg-fase-inicio-fondo p-6 md:col-span-5 md:flex">
                <a href="{{ route('login') }}" tabindex="-1" class="inline-flex items-center gap-2.5 text-primario no-underline">
                    <span class="flex size-8 items-center justify-center rounded-xl bg-primario text-white">
                        <x-icon name="folder" size="size-4" />
                    </span>
                    <span class="text-sm font-bold tracking-tight text-primario">{{ config('app.name') }}</span>
                </a>

                {{-- Ilustración original en SVG con carpetas de fases y hoja de métricas flotante --}}
                <div class="relative my-6 flex items-center justify-center">
                    <svg viewBox="0 0 300 260" class="w-full max-w-[270px] overflow-visible" fill="none" xmlns="http://www.w3.org/2000/svg">
                        {{-- Sombra suave de base --}}
                        <ellipse cx="140" cy="236" rx="98" ry="12" fill="#DDD3F7" />

                        {{-- Hoja de informe con barras (inclinada, sobresaliendo hacia la derecha como en la referencia) --}}
                        <g class="anim-login-sheet">
                            <g transform="translate(185 8) rotate(12)">
                                <rect x="0" y="0" width="82" height="100" rx="8" fill="#FFFFFF" stroke="#5E5873" stroke-width="2" />
                                <rect x="14" y="34" width="11" height="24" rx="3" fill="#DDD3F7" />
                                <rect x="31" y="20" width="11" height="38" rx="3" fill="#6D28D9" />
                                <rect x="48" y="28" width="11" height="30" rx="3" fill="#DDD3F7" />
                                <rect x="14" y="68" width="52" height="6" rx="3" fill="#EDE7FE" />
                                <rect x="14" y="80" width="36" height="6" rx="3" fill="#EDE7FE" />
                            </g>
                        </g>

                        {{-- Carpeta trasera (Planificación) --}}
                        <g class="anim-login-folder-1">
                            <g transform="translate(22 52)">
                                <path d="M0 14C0 6.268 6.268 0 14 0H74L88 16H178C185.732 16 192 22.268 192 30V136C192 143.732 185.732 150 178 150H14C6.268 150 0 143.732 0 136V14Z"
                                      fill="#E3EEFD" stroke="#1F1B2E" stroke-width="2.5" stroke-linejoin="round" />
                            </g>
                        </g>

                        {{-- Carpeta intermedia (Ejecución) --}}
                        <g class="anim-login-folder-2">
                            <g transform="translate(38 78)">
                                <path d="M0 14C0 6.268 6.268 0 14 0H70L84 16H178C185.732 16 192 22.268 192 30V126C192 133.732 185.732 140 178 140H14C6.268 140 0 133.732 0 126V14Z"
                                      fill="#FDECE0" stroke="#1F1B2E" stroke-width="2.5" stroke-linejoin="round" />
                            </g>
                        </g>

                        {{-- Carpeta frontal principal (Seguimiento / Inicio morado) --}}
                        <g class="anim-login-folder-3">
                            <g transform="translate(18 106)">
                                <path d="M0 14C0 6.268 6.268 0 14 0H74L90 18H190C197.732 18 204 24.268 204 32V112C204 119.732 197.732 126 190 126H14C6.268 126 0 119.732 0 112V14Z"
                                      fill="#FFFFFF" stroke="#1F1B2E" stroke-width="2.5" stroke-linejoin="round" />
                                {{-- Etiqueta de fase dentro de la carpeta --}}
                                <rect x="18" y="34" width="76" height="22" rx="11" fill="#F3EEFF" stroke="#6D28D9" stroke-width="1.5" />
                                <circle cx="31" cy="45" r="4" fill="#6D28D9" />
                                <rect x="41" y="42" width="42" height="6" rx="3" fill="#6D28D9" />
                                {{-- Barra de progreso de entregables --}}
                                <rect x="18" y="72" width="168" height="10" rx="5" fill="#F6F5FA" />
                                <rect x="18" y="72" width="122" height="10" rx="5" fill="#6D28D9" />
                                {{-- Puntos de equipo --}}
                                <circle cx="28" cy="102" r="9" fill="#E2F5EC" stroke="#047857" stroke-width="1.5" />
                                <circle cx="48" cy="102" r="9" fill="#E3EEFD" stroke="#1D4ED8" stroke-width="1.5" />
                                <circle cx="68" cy="102" r="9" fill="#FDECE0" stroke="#9A3412" stroke-width="1.5" />
                                <rect x="126" y="97" width="60" height="10" rx="5" fill="#EDE7FE" />
                            </g>
                        </g>

                        {{-- Barras de lista flotantes cruzando el borde derecho (detalle de la referencia) --}}
                        <g class="anim-login-pills">
                            <g transform="translate(216 146)">
                                <circle cx="8" cy="8" r="6" fill="#6D28D9" stroke="#1F1B2E" stroke-width="2" />
                                <rect x="24" y="3" width="58" height="10" rx="5" fill="#DDD3F7" stroke="#1F1B2E" stroke-width="2" />
                                <circle cx="8" cy="30" r="6" fill="#047857" stroke="#1F1B2E" stroke-width="2" />
                                <rect x="24" y="25" width="48" height="10" rx="5" fill="#E2F5EC" stroke="#1F1B2E" stroke-width="2" />
                            </g>
                        </g>
                    </svg>
                </div>

                <div>
                    <p class="text-sm font-bold text-texto">Gestión por fases PMBOK 7</p>
                    <p class="mt-1 text-xs leading-relaxed text-texto-secundario">
                        Portafolio, entregables obligatorios y trazabilidad de aprobaciones en un solo espacio.
                    </p>
                </div>
            </aside>

            {{-- Panel derecho con el formulario --}}
            <div class="flex flex-col justify-center px-3 py-6 sm:px-8 sm:py-8 md:col-span-7 md:px-10 md:py-10">
                <header class="mb-6 flex items-center justify-center md:hidden">
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2.5 text-texto no-underline">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-primario text-white" aria-hidden="true">
                            <x-icon name="folder" size="size-5" />
                        </span>
                        <span class="text-left">
                            <span class="block text-base font-bold leading-tight">{{ config('app.name') }}</span>
                            <span class="block text-xs text-texto-secundario">PMBOK 7.ª edición</span>
                        </span>
                    </a>
                </header>

                @yield('contenido')
            </div>
        </main>

        <footer class="mt-5 text-center text-xs text-texto-secundario">
            <a href="{{ route('estado') }}" class="font-medium text-primario underline hover:text-primario-hover">
                Consultar estado del sistema
            </a>
        </footer>
    </div>
</body>
</html>
