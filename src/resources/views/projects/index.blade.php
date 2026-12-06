@extends('layouts.app')

@php
    $isSuperadmin = auth()->user()->isSuperadmin();
    $projects = $result->projects;
@endphp

@section('titulo', 'Portafolio de proyectos')
@section('migas', 'Inicio / Portafolio')
@section('encabezado', $isSuperadmin ? 'Portafolio de proyectos' : 'Mis proyectos')

@section('acciones')
    @can('create', \App\Models\Project::class)
        <a href="{{ route('projects.create') }}"
           class="inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white no-underline hover:bg-primario-hover">
            Nuevo proyecto
        </a>
    @endcan
@endsection

@section('contenido')
    @if($result->projectsWithInactiveManager > 0)
        <p role="status" class="mb-6 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm">
            <strong>{{ $result->projectsWithInactiveManager === 1 ? '1 proyecto tiene' : $result->projectsWithInactiveManager.' proyectos tienen' }} un gerente desactivado.</strong>
            Reasígnalos desde la edición del proyecto para que alguien pueda seguir trabajando en ellos.
        </p>
    @endif

    <section aria-label="Filtros del portafolio" class="space-y-4 rounded-tarjeta border border-borde bg-superficie p-5">
        <x-filter-chips name="fase" legend="Filtrar por fase" :options="$phaseOptions" :filters="$result->filters" />
        @if($isSuperadmin)
            <x-filter-chips name="gerente" legend="Filtrar por gerente" :options="$managerOptions" :filters="$result->filters" all-label="Todos" />
        @endif
        <x-filter-chips name="estado" legend="Filtrar por estado" :options="$statusOptions" :filters="$result->filters" all-label="Todos" />
    </section>

    <section aria-labelledby="titulo-portafolio" class="mt-6 rounded-tarjeta border border-borde bg-superficie">
        <div class="border-b border-borde px-5 py-4">
            <h2 id="titulo-portafolio" class="text-base font-bold" aria-live="polite">
                Proyectos (<span class="font-mono">{{ $projects->total() }}</span>)
            </h2>
        </div>

        @if($projects->isEmpty())
            <div class="p-8 text-center">
                @if($result->filters !== [])
                    <p class="text-base font-semibold">Ningún proyecto cumple los filtros</p>
                    <p class="mt-1 text-sm text-texto-secundario">Quita uno de los filtros o vuelve a ver todos los proyectos.</p>
                    <a href="{{ route('projects.index') }}"
                       class="mt-4 inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario px-5 py-2 text-sm font-medium text-texto no-underline hover:bg-fondo">
                        Quitar filtros
                    </a>
                @elseif($isSuperadmin)
                    <p class="text-base font-semibold">Todavía no hay proyectos</p>
                    <p class="mt-1 text-sm text-texto-secundario">Registra el primero con el botón "Nuevo proyecto".</p>
                @else
                    <p class="text-base font-semibold">Todavía no tienes proyectos asignados</p>
                    <p class="mt-1 text-sm text-texto-secundario">Cuando la PMO te asigne uno, aparecerá aquí.</p>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-left text-sm">
                    <caption class="sr-only">Proyectos ordenados por última modificación</caption>
                    <thead class="border-b border-borde bg-fondo text-texto-secundario">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">Proyecto</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Gerente</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Fase actual</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Estado</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Última modificación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($projects as $project)
                            @php($manager = $result->managers->get((string) $project->manager_id))
                            <tr class="border-b border-borde last:border-b-0">
                                <th scope="row" class="px-5 py-3 font-medium">
                                    <a href="{{ route('projects.show', $project) }}">{{ $project->name }}</a>
                                </th>
                                <td class="px-5 py-3">
                                    {{ $manager?->name ?? 'Gerente eliminado' }}
                                    @if($manager && ! $manager->isActive())
                                        <span class="block text-xs text-texto-secundario">(desactivado)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center rounded-full border px-3 py-0.5 text-xs font-semibold {{ $project->current_phase->surfaceClasses() }}">
                                        {{ $project->current_phase->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3"><x-status-badge :setting="$statuses[$project->status->value]" /></td>
                                <td class="px-5 py-3 font-mono text-xs">
                                    @if($project->updated_at)
                                        <time datetime="{{ $project->updated_at->toIso8601String() }}">{{ $project->updated_at->format('d/m/Y H:i') }}</time>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($projects->hasPages())
                <div class="border-t border-borde px-5 py-4">{{ $projects->links() }}</div>
            @endif
        @endif
    </section>
@endsection
