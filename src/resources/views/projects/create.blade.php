@extends('layouts.app')

@section('titulo', 'Nuevo proyecto')
@section('migas', 'Portafolio / Nuevo proyecto')
@section('encabezado', 'Nuevo proyecto')

@section('contenido')
    <form method="POST" action="{{ route('projects.store') }}" novalidate
          class="rounded-tarjeta border border-borde bg-superficie p-6">
        @csrf

        <p class="mb-5 text-sm text-texto-secundario">
            El proyecto empieza en la fase <strong class="text-texto">Inicio</strong>, en estado Activo, con una copia de la plantilla de entregables vigente.
        </p>

        @include('projects.partials.form', ['project' => null])

        <div class="mt-6 flex flex-wrap gap-3">
            <button type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white hover:bg-primario-hover">
                Crear proyecto
            </button>
            <a href="{{ Route::has('projects.index') ? route('projects.index') : route('dashboard') }}"
               class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 py-2 text-sm font-medium text-texto hover:bg-fondo">
                Cancelar
            </a>
        </div>
    </form>
@endsection
