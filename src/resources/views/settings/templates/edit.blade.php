@extends('layouts.app')

@section('titulo', 'Editar '.$template->name)
@section('migas', 'Configuración / Plantilla de entregables / Editar')
@section('encabezado', 'Editar entregable tipo')

@section('contenido')
    <form method="POST" action="{{ route('templates.update', $template) }}" novalidate
          class="rounded-tarjeta border border-borde bg-superficie p-6">
        @csrf
        @method('PUT')

        <p class="mb-5 text-sm text-texto-secundario">
            Los cambios solo se aplican a los proyectos que se creen desde ahora. Los proyectos existentes conservan su copia.
        </p>

        @include('settings.templates.form', ['domains' => $domains, 'template' => $template])

        <div class="mt-6 flex flex-wrap gap-3">
            <button type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white hover:bg-primario-hover">
                Guardar cambios
            </button>
            <a href="{{ route('templates.index') }}"
               class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 py-2 text-sm font-medium text-texto hover:bg-fondo">
                Cancelar
            </a>
        </div>
    </form>
@endsection
