@extends('layouts.app')

@section('titulo', 'Editar '.$project->name)
@section('migas', 'Portafolio / '.$project->name.' / Editar')
@section('encabezado', 'Editar proyecto')

@section('contenido')
    <form method="POST" action="{{ route('projects.update', $project) }}" novalidate
          class="rounded-tarjeta border border-borde bg-superficie p-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ $project->version }}">

        <p class="mb-5 text-sm text-texto-secundario">
            Si cambias el gerente, el nuevo gerente obtiene acceso y el anterior lo pierde. El cambio queda en la bitácora de auditoría.
        </p>

        @include('projects.partials.form', ['project' => $project])

        <div class="mt-6 flex flex-wrap gap-3">
            <button type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white hover:bg-primario-hover">
                Guardar cambios
            </button>
            <a href="{{ route('projects.show', $project) }}"
               class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 py-2 text-sm font-medium text-texto hover:bg-fondo">
                Cancelar
            </a>
        </div>
    </form>
@endsection
