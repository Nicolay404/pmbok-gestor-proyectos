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
           class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover">
            <x-icon name="plus" size="size-4" />
            <span>Nuevo proyecto</span>
        </a>
    @endcan
@endsection

@section('contenido')
    @if($result->projectsWithInactiveManager > 0)
        <div role="status" class="mb-6 flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
            <x-icon name="alert-triangle" size="size-5" class="mt-0.5" />
            <p>
                <strong>{{ $result->projectsWithInactiveManager === 1 ? '1 proyecto tiene' : $result->projectsWithInactiveManager.' proyectos tienen' }} un gerente desactivado.</strong>
                Reasígnalos desde la edición del proyecto para que alguien pueda seguir trabajando en ellos.
            </p>
        </div>
    @endif

    <section aria-label="Filtros del portafolio" class="rounded-tarjeta border border-borde bg-superficie p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-borde pb-3">
            <div class="flex items-center gap-2 text-sm font-semibold text-texto">
                <x-icon name="sliders" size="size-4" class="text-primario" />
                <span>Filtros</span>
            </div>
            @if($result->filters !== [])
                <a href="{{ route('projects.index') }}"
                   class="inline-flex min-h-9 items-center gap-1 rounded-full border border-borde bg-fondo px-3 text-xs font-semibold text-texto no-underline transition hover:bg-primario-suave hover:text-primario">
                    <x-icon name="x" size="size-3.5" />
                    <span>Quitar filtros</span>
                </a>
            @endif
        </div>

        <div class="space-y-3">
            <x-filter-chips name="fase" legend="Filtrar por fase" :options="$phaseOptions" :filters="$result->filters" />
            @if($isSuperadmin)
                <x-filter-chips name="gerente" legend="Filtrar por gerente" :options="$managerOptions" :filters="$result->filters" all-label="Todos" />
            @endif
            <x-filter-chips name="estado" legend="Filtrar por estado" :options="$statusOptions" :filters="$result->filters" all-label="Todos" />
        </div>
    </section>

    @if($projects->isEmpty())
        <section aria-labelledby="titulo-portafolio" class="mt-6 rounded-tarjeta border border-borde bg-superficie p-10 text-center">
            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-primario-suave text-primario" aria-hidden="true">
                <x-icon name="folder" size="size-6" />
            </span>
            <h2 id="titulo-portafolio" class="mt-4 text-base font-bold text-texto" aria-live="polite">
                @if($result->filters !== [])
                    Ningún proyecto cumple los filtros
                @elseif($isSuperadmin)
                    Todavía no hay proyectos
                @else
                    Todavía no tienes proyectos asignados
                @endif
            </h2>
            @if($result->filters !== [])
                <p class="mt-1 text-sm text-texto-secundario">Quita uno de los filtros o vuelve a ver todos los proyectos.</p>
                <a href="{{ route('projects.index') }}"
                   class="mt-4 inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario px-5 py-2 text-sm font-medium text-texto no-underline transition hover:bg-fondo">
                    Quitar filtros
                </a>
            @elseif($isSuperadmin)
                <p class="mt-1 text-sm text-texto-secundario">Registra el primero con el botón "Nuevo proyecto".</p>
            @else
                <p class="mt-1 text-sm text-texto-secundario">Cuando la PMO te asigne uno, aparecerá aquí.</p>
            @endif
        </section>
    @else
        {{-- Carpetas de proyectos coloreadas por fase (guía de diseño §3 y §4, ref-01 y ref-02) --}}
        <section aria-labelledby="titulo-carpetas" class="mt-6">
            <div class="mb-3 flex items-baseline justify-between gap-2">
                <h2 id="titulo-carpetas" class="text-base font-bold text-texto">
                    Carpetas de proyectos
                    <span class="ml-1.5 inline-flex items-center rounded-full bg-primario-suave px-2.5 py-0.5 font-mono text-xs font-semibold text-primario">
                        {{ $projects->total() }}
                    </span>
                </h2>
                <p class="text-xs text-texto-secundario">El color pastel identifica la fase actual</p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($projects as $project)
                    <x-project-folder
                        :project="$project"
                        :manager="$result->managers->get((string) $project->manager_id)"
                        :status-setting="$statuses[$project->status->value]"
                        :index="$loop->index"
                    />
                @endforeach
            </div>
        </section>

        {{-- Vista tabular completa debajo de las carpetas (ref-01, FR-018) --}}
        <section aria-labelledby="titulo-portafolio" class="mt-8 rounded-tarjeta border border-borde bg-superficie">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-borde px-5 py-4">
                <h2 id="titulo-portafolio" class="text-base font-bold text-texto" aria-live="polite">
                    Proyectos (<span class="font-mono">{{ $projects->total() }}</span>)
                </h2>
                <p class="text-xs text-texto-secundario">Ordenados por última modificación</p>
            </div>

            <div tabindex="0" role="region" aria-labelledby="titulo-portafolio" class="table-region">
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
                            @php
                                $manager = $result->managers->get((string) $project->manager_id);
                                $managerName = $manager?->name ?? 'Gerente eliminado';
                                $initials = collect(preg_split('/\s+/', trim($managerName)) ?: [])
                                    ->filter()
                                    ->take(2)
                                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->join('');
                            @endphp
                            <tr class="border-b border-borde transition hover:bg-fondo/60 last:border-b-0">
                                <th scope="row" class="px-5 py-3.5 font-semibold text-texto">
                                    <a href="{{ route('projects.show', $project) }}"
                                       class="inline-flex items-center gap-2 text-texto no-underline hover:text-primario hover:underline">
                                        <x-icon name="folder" size="size-4" class="text-primario" />
                                        <span>{{ $project->name }}</span>
                                    </a>
                                </th>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-primario-suave text-[11px] font-bold text-primario" aria-hidden="true">
                                            {{ $initials }}
                                        </span>
                                        <div>
                                            <span>{{ $managerName }}</span>
                                            @if($manager && ! $manager->isActive())
                                                <span class="block text-xs text-texto-secundario">(desactivado)</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center rounded-full border px-3 py-0.5 text-xs font-semibold {{ $project->current_phase->surfaceClasses() }}">
                                        {{ $project->current_phase->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5"><x-status-badge :setting="$statuses[$project->status->value]" /></td>
                                <td class="px-5 py-3.5 font-mono text-xs text-texto-secundario">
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
        </section>
    @endif
@endsection
