<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Inicio') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fondo font-sans text-texto antialiased">
    <a href="#contenido"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-primario focus:px-4 focus:py-2 focus:text-white">
        Saltar al contenido
    </a>

    @php
        $usuario = auth()->user();
        $iniciales = $usuario
            ? collect(preg_split('/\s+/', trim($usuario->name)) ?: [])
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                ->join('')
            : '';
    @endphp

    <div class="flex min-h-screen flex-col md:flex-row">
        <aside class="app-sidebar w-full bg-sidebar text-white md:sticky md:top-0 md:flex md:h-screen md:w-64 md:shrink-0 md:flex-col md:overflow-x-clip">
            <div class="flex shrink-0 items-center justify-between px-5 py-5">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-3 text-white no-underline">
                    <span class="flex size-10 items-center justify-center rounded-2xl bg-white text-primario-hover shadow-xs" aria-hidden="true">
                        <x-icon name="folder" size="size-5" />
                    </span>
                    <span>
                        <span class="block text-base font-bold leading-tight text-white">{{ config('app.name') }}</span>
                        <span class="block text-xs text-sidebar-texto-suave">PMBOK 7.ª edición</span>
                    </span>
                </a>
                <button type="button"
                        data-sidebar-toggle
                        aria-expanded="false"
                        aria-controls="navegacion-principal"
                        class="inline-flex min-h-11 items-center rounded-full border border-sidebar-texto-suave/70 bg-sidebar-profundo px-3.5 text-sm font-medium text-white md:hidden">
                    Menú
                </button>
            </div>

            <nav id="navegacion-principal"
                 aria-label="Navegación principal"
                 class="hidden flex-1 space-y-1 px-3 pt-4 pb-6 md:block md:overflow-y-auto md:pr-0 md:pl-3">
                <a href="{{ route('dashboard') }}"
                   @if(request()->routeIs('dashboard')) aria-current="page" @endif
                   class="sidebar-link {{ request()->routeIs('dashboard') ? 'sidebar-link--active' : '' }}">
                    <x-icon name="home" size="size-4" />
                    <span>Inicio</span>
                </a>

                @php
                    $isScorecardActive = request()->routeIs('scorecards.*') || request()->routeIs('projects.scorecard');
                    $isProjectsActive = (request()->routeIs('projects.*') || request()->is('proyectos', 'proyectos/*')) && ! $isScorecardActive;
                @endphp

                @if(Route::has('projects.index'))
                    <a href="{{ route('projects.index') }}"
                       @if($isProjectsActive) aria-current="page" @endif
                       class="sidebar-link {{ $isProjectsActive ? 'sidebar-link--active' : '' }}">
                        <x-icon name="folder" size="size-4" />
                        <span>{{ $usuario && $usuario->isSuperadmin() ? 'Portafolio' : 'Mis proyectos' }}</span>
                    </a>
                @endif

                @if(Route::has('scorecards.index'))
                    <a href="{{ route('scorecards.index') }}"
                       @if($isScorecardActive) aria-current="page" @endif
                       class="sidebar-link {{ $isScorecardActive ? 'sidebar-link--active' : '' }}">
                        <x-icon name="bar-chart" size="size-4" />
                        <span>Cuadro de mando</span>
                    </a>
                @endif

                @if(Route::has('lessons.library'))
                    <a href="{{ route('lessons.library') }}"
                       @if(request()->routeIs('lessons.library')) aria-current="page" @endif
                       class="sidebar-link {{ request()->routeIs('lessons.library') ? 'sidebar-link--active' : '' }}">
                        <x-icon name="file-text" size="size-4" />
                        <span>Lecciones aprendidas</span>
                    </a>
                @endif

                @stack('menu_especificaciones')

                @if($usuario && $usuario->isSuperadmin() && (Route::has('templates.index') || Route::has('statuses.index') || Route::has('risk-categories.index')))
                    <p class="px-4 pt-5 pb-1 text-xs font-semibold text-sidebar-texto-suave">Configuración</p>
                    @if(Route::has('templates.index'))
                        <a href="{{ route('templates.index') }}"
                           @if(request()->routeIs('templates.*')) aria-current="page" @endif
                           class="sidebar-link {{ request()->routeIs('templates.*') ? 'sidebar-link--active' : '' }}">
                            <x-icon name="clipboard" size="size-4" />
                            <span>Plantilla de entregables</span>
                        </a>
                    @endif
                    @if(Route::has('statuses.index'))
                        <a href="{{ route('statuses.index') }}"
                           @if(request()->routeIs('statuses.*')) aria-current="page" @endif
                           class="sidebar-link {{ request()->routeIs('statuses.*') ? 'sidebar-link--active' : '' }}">
                            <x-icon name="tag" size="size-4" />
                            <span>Estados de proyecto</span>
                        </a>
                    @endif
                    @if(Route::has('risk-categories.index'))
                        <a href="{{ route('risk-categories.index') }}"
                           @if(request()->routeIs('risk-categories.*')) aria-current="page" @endif
                           class="sidebar-link {{ request()->routeIs('risk-categories.*') ? 'sidebar-link--active' : '' }}">
                            <x-icon name="alert-triangle" size="size-4" />
                            <span>Categorías de riesgo</span>
                        </a>
                    @endif
                    @if(Route::has('cmi-settings.index'))
                        <a href="{{ route('cmi-settings.index') }}"
                           @if(request()->routeIs('cmi-settings.*')) aria-current="page" @endif
                           class="flex min-h-11 items-center gap-3 rounded-full px-4 py-2 text-sm transition {{ request()->routeIs('cmi-settings.*') ? 'bg-primario-suave font-semibold text-primario' : 'font-medium text-texto hover:bg-fondo' }}">
                            <x-icon name="bar-chart" size="size-4" />
                            <span>Metas y umbrales CMI</span>
                        </a>
                    @endif
                    @if(Route::has('cmi-defaults.index'))
                        <a href="{{ route('cmi-defaults.index') }}"
                           @if(request()->routeIs('cmi-defaults.*')) aria-current="page" @endif
                           class="flex min-h-11 items-center gap-3 rounded-full px-4 py-2 text-sm transition {{ request()->routeIs('cmi-defaults.*') ? 'bg-primario-suave font-semibold text-primario' : 'font-medium text-texto hover:bg-fondo' }}">
                            <x-icon name="sliders" size="size-4" />
                            <span>Diseños por rol CMI</span>
                        </a>
                    @endif
                @endif

                @if($usuario && $usuario->isSuperadmin())
                    <p class="px-4 pt-5 pb-1 text-xs font-semibold text-sidebar-texto-suave">Administración</p>
                    <a href="{{ Route::has('users.index') ? route('users.index') : url('/usuarios') }}"
                       @if(request()->routeIs('users.*')) aria-current="page" @endif
                       class="sidebar-link {{ request()->routeIs('users.*') ? 'sidebar-link--active' : '' }}">
                        <x-icon name="users" size="size-4" />
                        <span>Usuarios</span>
                    </a>
                    <a href="{{ Route::has('audit-logs.index') ? route('audit-logs.index') : url('/auditoria') }}"
                       @if(request()->routeIs('audit-logs.*')) aria-current="page" @endif
                       class="sidebar-link {{ request()->routeIs('audit-logs.*') ? 'sidebar-link--active' : '' }}">
                        <x-icon name="shield" size="size-4" />
                        <span>Auditoría</span>
                    </a>
                @endif

                <div class="pt-4">
                    <a href="{{ route('estado') }}"
                       class="sidebar-link">
                        <x-icon name="activity" size="size-4" />
                        <span>Estado del sistema</span>
                    </a>
                </div>
            </nav>

            @if($usuario)
                <div class="shrink-0 border-t border-sidebar-borde/60 bg-sidebar-profundo/60 px-4 py-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-primario-hover" aria-hidden="true">
                            {{ $iniciales }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-white">{{ $usuario->name }}</p>
                            <p class="truncate text-xs text-sidebar-texto-suave">{{ $usuario->email }}</p>
                        </div>
                    </div>
                    <p class="mt-2.5 inline-flex items-center rounded-full border border-sidebar-borde bg-sidebar-profundo px-3 py-0.5 text-xs font-semibold text-sidebar-texto-suave">
                        {{ $usuario->role->label() }}
                    </p>

                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <button type="submit"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-sidebar-texto-suave/60 bg-sidebar-profundo px-4 py-2 text-sm font-semibold text-white transition hover:bg-primario active:scale-[0.985]">
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            @endif
        </aside>

        <div class="flex min-w-0 flex-1 flex-col bg-fondo">
            <header class="border-b border-borde/80 bg-fondo px-6 py-4">
                <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-texto-secundario">@yield('migas', 'Inicio')</p>
                        <h1 class="mt-0.5 truncate text-2xl font-bold tracking-tight text-texto">@yield('encabezado', 'Panel principal')</h1>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @yield('acciones')
                    </div>
                </div>
            </header>

            <main id="contenido" class="anim-page-enter mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6">
                @if (session('status'))
                    <div role="status" class="anim-banner-enter mb-6 flex items-center gap-2.5 rounded-tarjeta border border-salud-verde bg-salud-verde-fondo px-4 py-3 text-sm font-medium text-salud-verde">
                        <x-icon name="check-circle" size="size-5" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="anim-banner-enter mb-6 flex items-center gap-2.5 rounded-tarjeta border border-salud-rojo bg-salud-rojo-fondo px-4 py-3 text-sm font-medium text-salud-rojo">
                        <x-icon name="x-circle" size="size-5" />
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @yield('contenido')
            </main>
        </div>
    </div>
</body>
</html>
