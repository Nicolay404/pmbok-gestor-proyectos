@php
    $autenticado = auth()->check();
    $layout = $autenticado ? 'layouts.app' : 'layouts.guest';
@endphp

@extends($layout)

@section('titulo', 'Acceso denegado')
@section('migas', 'Autorización')
@section('encabezado', 'Acceso denegado')

@section('contenido')
    <section aria-labelledby="titulo-403" class="rounded-tarjeta border border-borde bg-superficie p-6 sm:p-8">
        <p role="alert" class="inline-flex items-center gap-2 rounded-full bg-salud-rojo-fondo px-4 py-1.5 text-sm font-semibold text-salud-rojo">
            <span aria-hidden="true">⛔</span>
            <span>Error 403 · Permiso insuficiente</span>
        </p>

        <h2 id="titulo-403" class="mt-4 text-2xl font-bold text-texto">
            No tienes permisos para acceder a este recurso
        </h2>

        <p class="mt-2 max-w-prose text-base text-texto-secundario">
            Esta sección o proyecto está restringido según tu rol o asignación actual. Si necesitas acceso, solicita una revisión a la PMO.
        </p>

        <div class="mt-6">
            <a href="{{ $autenticado ? route('dashboard') : route('login') }}"
               class="inline-flex min-h-12 items-center justify-center rounded-full bg-primario px-6 py-2.5 text-sm font-semibold text-white hover:bg-primario-hover">
                {{ $autenticado ? 'Volver al inicio' : 'Ir a iniciar sesión' }}
            </a>
        </div>
    </section>
@endsection
