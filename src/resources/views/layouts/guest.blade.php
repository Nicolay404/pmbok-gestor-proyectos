<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Acceso') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased">
    <a href="#contenido"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-primario focus:px-4 focus:py-2 focus:text-white">
        Saltar al contenido
    </a>

    <div class="mx-auto flex min-h-screen max-w-lg flex-col justify-center px-4 py-10">
        <header class="mb-6 text-center">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-3 rounded-full px-3 py-1 text-texto no-underline">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-primario font-bold text-white" aria-hidden="true">PM</span>
                <span class="text-left">
                    <span class="block text-lg font-bold leading-tight">{{ config('app.name') }}</span>
                    <span class="block text-sm text-texto-secundario">PMBOK 7.ª edición</span>
                </span>
            </a>
        </header>

        <main id="contenido" class="rounded-contenedor border border-borde bg-superficie p-6 sm:p-8">
            @yield('contenido')
        </main>

        <footer class="mt-6 text-center text-sm text-texto-secundario">
            <a href="{{ route('estado') }}" class="font-medium text-primario underline hover:text-primario-hover">
                Consultar estado del sistema
            </a>
        </footer>
    </div>
</body>
</html>
