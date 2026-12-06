@extends('layouts.app')

@section('titulo', 'Nuevo entregable tipo')
@section('migas', 'Configuración / Plantilla de entregables / Nuevo')
@section('encabezado', 'Nuevo entregable tipo')

@section('contenido')
    <form method="POST" action="{{ route('templates.store') }}" novalidate
          class="rounded-tarjeta border border-borde bg-superficie p-6">
        @csrf

        <p class="mb-5 text-sm text-texto-secundario">
            El nuevo entregable se copiará a los proyectos que se creen desde ahora. Los proyectos existentes no cambian.
        </p>

        @include('settings.templates.form', ['domains' => $domains])

        <div class="mt-6 flex flex-wrap gap-3">
            <button type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white hover:bg-primario-hover">
                Guardar entregable tipo
            </button>
            <a href="{{ route('templates.index') }}"
               class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 py-2 text-sm font-medium text-texto hover:bg-fondo">
                Cancelar
            </a>
        </div>
    </form>
@endsection
