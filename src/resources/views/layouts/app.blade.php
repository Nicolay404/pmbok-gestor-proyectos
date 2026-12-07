<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Inicio') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased">
    <a href="#contenido"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-primario focus:px-4 focus:py-2 focus:text-white">
        Saltar al contenido
    </a>

    @php
        $usuario = auth()->user();
    @endphp

    <div class="flex min-h-screen flex-col md:flex-row">
        <aside class="w-full border-b border-borde bg-superficie md:flex md:w-64 md:shrink-0 md:flex-col md:border-b-0 md:border-r">
            <div class="flex items-center justify-between px-5 py-4">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-3 text-texto no-underline">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primario text-sm font-bold text-white" aria-hidden="true">PM</span>
                    <span>
                        <span class="block text-base font-bold leading-tight">{{ config('app.name') }}</span>
                        <span class="block text-xs text-texto-secundario">PMBOK 7.ª edición</span>
                    </span>
                </a>
                <button type="button"
                        data-sidebar-toggle
                        aria-expanded="false"
                        aria-controls="navegacion-principal"
                        class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario px-3 text-sm font-medium text-texto md:hidden">
                    Menú
                </button>
            </div>

            <nav id="navegacion-principal"
                 aria-label="Navegación principal"
                 class="hidden flex-1 space-y-1 px-3 pb-4 md:block">
                <a href="{{ route('dashboard') }}"
                   @if(request()->routeIs('dashboard')) aria-current="page" @endif
                   class="flex min-h-11 items-center gap-3 rounded-full px-4 py-2 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-primario-suave text-primario font-semibold' : 'text-texto hover:bg-fondo' }}">
                    <span>Inicio</span>
                </a>

                @if(Route::has('projects.index'))
                    <a href="{{ route('projects.index') }}"
                       @if(request()->routeIs('projects.*')) aria-current="page" @endif
                       class="flex min-h-11 items-center gap-3 rounded-full px-4 py-2 text-sm font-medium transition {{ request()->routeIs('projects.*') ? 'bg-primario-suave text-primario font-semibold' : 'text-texto hover:bg-fondo' }}">
                        <span>Portafolio</span>
                    </a>
                @endif

                @stack('menu_especificaciones')

                @if($usuario && $usuario->isSuperadmin() && (Route::has('templates.index') || Route::has('statuses.index')))
                    <p class="px-4 pt-4 text-xs font-semibold uppercase tracking-wide text-texto-secundario">Configuración</p>
                    @if(Route::has('templates.index'))
                        <a href="{{ route('templates.index') }}"
                           @if(request()->routeIs('templates.*')) aria-current="page" @endif
                           class="flex min-h-11 items-center gap-3 rounded-full px-4 py-2 text-sm font-medium transition {{ request()->routeIs('templates.*') ? 'bg-primario-suave text-primario font-semibold' : 'text-texto hover:bg-fondo' }}">
                            <span>Plantilla de entregables</span>
                        </a>
                    @endif
                    @if(Route::has('statuses.index'))
                        <a href="{{ route('statuses.index') }}"
                           @if(request()->routeIs('statuses.*')) aria-current="page" @endif
                           class="flex min-h-11 items-center gap-3 rounded-full px-4 py-2 text-sm font-medium transition {{ request()->routeIs('statuses.*') ? 'bg-primario-suave text-primario font-semibold' : 'text-texto hover:bg-fondo' }}">
                            <span>Estados de proyecto</span>
                        </a>
                    @endif
                @endif

                @if($usuario && $usuario->isSuperadmin())
                    <a href="{{ Route::has('users.index') ? route('users.index') : url('/usuarios') }}"
                       @if(request()->routeIs('users.*')) aria-current="page" @endif
                       class="flex min-h-11 items-center gap-3 rounded-full px-4 py-2 text-sm font-medium transition {{ request()->routeIs('users.*') ? 'bg-primario-suave text-primario font-semibold' : 'text-texto hover:bg-fondo' }}">
                        <span>Usuarios</span>
                    </a>
                    <a href="{{ Route::has('audit-logs.index') ? route('audit-logs.index') : url('/auditoria') }}"
                       @if(request()->routeIs('audit-logs.*')) aria-current="page" @endif
                       class="flex min-h-11 items-center gap-3 rounded-full px-4 py-2 text-sm font-medium transition {{ request()->routeIs('audit-logs.*') ? 'bg-primario-suave text-primario font-semibold' : 'text-texto hover:bg-fondo' }}">
                        <span>Auditoría</span>
                    </a>
                @endif

                <a href="{{ route('estado') }}"
                   class="flex min-h-11 items-center gap-3 rounded-full px-4 py-2 text-sm font-medium text-texto hover:bg-fondo">
                    <span>Estado del sistema</span>
                </a>
            </nav>

            @if($usuario)
                <div class="border-t border-borde px-4 py-4">
                    <p class="truncate text-sm font-semibold text-texto">{{ $usuario->name }}</p>
                    <p class="truncate text-xs text-texto-secundario">{{ $usuario->email }}</p>
                    <p class="mt-2 inline-flex items-center rounded-full bg-primario-suave px-3 py-0.5 text-xs font-semibold text-primario">
                        {{ $usuario->role->label() }}
                    </p>

                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <button type="submit"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-texto-secundario bg-superficie px-4 py-2 text-sm font-medium text-texto hover:bg-fondo">
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            @endif
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="border-b border-borde bg-superficie px-6 py-4">
                <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-texto-secundario">@yield('migas', 'Inicio')</p>
                        <h1 class="text-xl font-bold text-texto">@yield('encabezado', 'Panel principal')</h1>
                    </div>
                    <div>
                        @yield('acciones')
                    </div>
                </div>
            </header>

            <main id="contenido" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6">
                @if (session('status'))
                    <div role="status" class="mb-6 flex items-center gap-2 rounded-tarjeta border border-salud-verde bg-salud-verde-fondo px-4 py-3 text-sm font-medium text-salud-verde">
                        <x-icon name="check-circle" class="size-5" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-6 flex items-center gap-2 rounded-tarjeta border border-salud-rojo bg-salud-rojo-fondo px-4 py-3 text-sm font-medium text-salud-rojo">
                        <x-icon name="x-circle" />
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @yield('contenido')
            </main>
        </div>
    </div>
</body>
</html>
