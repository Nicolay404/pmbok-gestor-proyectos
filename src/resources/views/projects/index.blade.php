@extends('layouts.app')

@php
    $isSuperadmin = auth()->user()->isSuperadmin();
    $projects = $result->projects;

    $activeFilterTags = [];
    if (isset($result->filters['fase'], $phaseOptions[$result->filters['fase']])) {
        $activeFilterTags['fase'] = 'Fase: '.$phaseOptions[$result->filters['fase']]['label'];
    }
    if ($isSuperadmin && isset($result->filters['gerente'], $managerOptions[$result->filters['gerente']])) {
        $activeFilterTags['gerente'] = 'Gerente: '.$managerOptions[$result->filters['gerente']]['label'];
    }
    if (isset($result->filters['estado'], $statusOptions[$result->filters['estado']])) {
        $activeFilterTags['estado'] = 'Estado: '.$statusOptions[$result->filters['estado']]['label'];
    }
@endphp

@section('titulo', 'Portafolio de proyectos')
@section('migas', 'Inicio / Portafolio')
@section('encabezado', $isSuperadmin ? 'Portafolio de proyectos' : 'Mis proyectos')

@section('acciones')
    @can('create', \App\Models\Project::class)
        <a href="{{ route('projects.create') }}"
           class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover active:scale-[0.985]">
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

    <section aria-label="Filtros del portafolio" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-borde bg-primario-suave/65 px-5 py-3.5">
            <div class="flex flex-wrap items-center gap-3">
                <span class="flex size-8 items-center justify-center rounded-xl bg-superficie text-primario shadow-2xs" aria-hidden="true">
                    <x-icon name="sliders" size="size-4" />
                </span>
                <div>
                    <p class="text-sm font-bold text-texto">Control del portafolio</p>
                    <p class="text-xs text-texto-secundario">Combina fase, gerente o estado para enfocar el seguimiento.</p>
                </div>
                <span aria-live="polite"
                      class="inline-flex items-center rounded-full border border-borde bg-superficie px-2.5 py-0.5 text-xs font-medium text-texto-secundario">
                    Mostrando <strong class="mx-1 font-mono text-texto">{{ $projects->total() }}</strong> {{ $projects->total() === 1 ? 'proyecto' : 'proyectos' }}
                </span>
            </div>

            @if($activeFilterTags !== [])
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($activeFilterTags as $filterKey => $filterText)
                        <a href="{{ route('projects.index', array_diff_key($result->filters, [$filterKey => true])) }}"
                           aria-label="Quitar filtro {{ $filterText }}"
                           class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-primario/30 bg-superficie px-2.5 py-1 text-xs font-semibold text-primario no-underline transition hover:border-primario hover:bg-primario hover:text-white">
                            <span>{{ $filterText }}</span>
                            <span aria-hidden="true" class="text-sm leading-none">&times;</span>
                        </a>
                    @endforeach

                    <a href="{{ route('projects.index') }}"
                       class="inline-flex min-h-8 items-center gap-1 rounded-full border border-borde bg-superficie px-3 py-1 text-xs font-semibold text-texto no-underline transition hover:border-primario hover:bg-primario-suave hover:text-primario">
                        <x-icon name="x" size="size-3.5" />
                        <span>Limpiar filtros</span>
                    </a>
                </div>
            @endif
        </div>

        <div class="space-y-3 p-4 sm:px-5 sm:py-4">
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
                <p class="mt-1 text-sm text-texto-secundario">Ajusta la fase, el gerente o el estado para volver a visualizar el portafolio completo.</p>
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

        {{-- Directorio tabular completo debajo de las carpetas (ref-01, FR-018) --}}
        <section aria-labelledby="titulo-portafolio" class="mt-8 overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-borde bg-gradient-to-r from-primario-suave/55 via-superficie to-superficie px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primario-suave text-primario" aria-hidden="true">
                        <x-icon name="folder" size="size-5" />
                    </span>
                    <div>
                        <h2 id="titulo-portafolio" class="text-base font-bold text-texto" aria-live="polite">
                            Directorio de proyectos (<span class="font-mono">{{ $projects->total() }}</span>)
                        </h2>
                        <p class="text-xs text-texto-secundario">Abre una carpeta para gestionar su fase actual, entregables y aprobaciones.</p>
                    </div>
                </div>
                @if($projects->total() > 0)
                    <p class="rounded-full border border-borde bg-superficie px-3 py-1 font-mono text-xs text-texto-secundario">
                        {{ $projects->firstItem() }} a {{ $projects->lastItem() }} de {{ $projects->total() }}
                    </p>
                @endif
            </div>

            <div tabindex="0" role="region" aria-labelledby="titulo-portafolio" class="table-region">
                <table class="w-full min-w-[780px] border-collapse text-left text-sm">
                    <caption class="sr-only">Proyectos ordenados por última modificación</caption>
                    <thead class="border-b border-borde bg-fondo/80 text-xs font-semibold text-texto-secundario">
                        <tr>
                            <th scope="col" class="py-3 pl-6 pr-5 font-semibold">Proyecto</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Gerente</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Fase actual</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Estado</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Última modificación</th>
                            <th scope="col" class="px-5 py-3 text-right font-semibold"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($projects as $project)
                            @php
                                $phase = $project->current_phase;
                                $mandatory = $project->mandatoryFor($phase);
                                $mandatoryTotal = count($mandatory);
                                $mandatoryDone = $mandatoryTotal - count($project->missingMandatory($phase));
                                $progress = $mandatoryTotal > 0 ? (int) round(($mandatoryDone / $mandatoryTotal) * 100) : 100;

                                $phaseAccent = match ($phase) {
                                    \App\Enums\Phase::Initiation => 'bg-fase-inicio',
                                    \App\Enums\Phase::Planning => 'bg-fase-planificacion',
                                    \App\Enums\Phase::Execution => 'bg-fase-ejecucion',
                                    \App\Enums\Phase::MonitoringControl => 'bg-fase-seguimiento',
                                    \App\Enums\Phase::Closing => 'bg-fase-cierre',
                                };

                                $manager = $result->managers->get((string) $project->manager_id);
                                $managerName = $manager?->name ?? 'Gerente eliminado';
                                $initials = collect(preg_split('/\s+/', trim($managerName)) ?: [])
                                    ->filter()
                                    ->take(2)
                                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->join('');
                            @endphp
                            <tr class="anim-stagger group border-b border-borde transition-colors duration-150 hover:bg-primario-suave/30 focus-within:bg-primario-suave/20 last:border-b-0"
                                style="--stagger: {{ $loop->index }};">
                                <th scope="row" class="relative py-4 pl-6 pr-5 font-semibold text-texto">
                                    <span class="portfolio-row-accent {{ $phaseAccent }}" aria-hidden="true"></span>
                                    <div class="flex flex-col gap-1.5">
                                        <a href="{{ route('projects.show', $project) }}"
                                           class="inline-flex items-center gap-2 text-texto no-underline transition-colors group-hover:text-primario hover:underline">
                                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg border-0 {{ $phase->surfaceClasses() }}" aria-hidden="true">
                                                <x-icon name="folder" size="size-4" />
                                            </span>
                                            <span>{{ $project->name }}</span>
                                        </a>
                                        <div class="flex items-center gap-2 pl-9">
                                            <div class="h-1.5 w-24 overflow-hidden rounded-full bg-fondo" aria-hidden="true">
                                                <div class="anim-bar-grow h-full rounded-full {{ $phaseAccent }}" style="width: {{ $progress }}%"></div>
                                            </div>
                                            <span class="font-mono text-[11px] font-medium text-texto-secundario">
                                                {{ $mandatoryDone }}/{{ $mandatoryTotal }} obligatorios
                                            </span>
                                        </div>
                                    </div>
                                </th>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primario-suave text-xs font-bold text-primario ring-1 ring-borde" aria-hidden="true">
                                            {{ $initials }}
                                        </span>
                                        <div>
                                            <span class="font-medium text-texto">{{ $managerName }}</span>
                                            @if($manager && ! $manager->isActive())
                                                <span class="block text-xs font-medium text-salud-ambar">(desactivado)</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-0.5 text-xs font-semibold {{ $phase->surfaceClasses() }}">
                                        <span class="size-1.5 rounded-full {{ $phaseAccent }}" aria-hidden="true"></span>
                                        <span>{{ $phase->label() }}</span>
                                    </span>
                                </td>
                                <td class="px-5 py-4"><x-status-badge :setting="$statuses[$project->status->value]" /></td>
                                <td class="px-5 py-4">
                                    @if($project->updated_at)
                                        <time datetime="{{ $project->updated_at->toIso8601String() }}" class="block font-mono text-xs font-medium text-texto">
                                            {{ $project->updated_at->format('d/m/Y H:i') }}
                                        </time>
                                        <span class="block text-xs text-texto-secundario">
                                            {{ $project->updated_at->diffForHumans() }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('projects.show', $project) }}"
                                       aria-label="Abrir carpeta {{ $project->name }}"
                                       class="inline-flex min-h-9 items-center gap-1 rounded-full border border-borde bg-superficie px-3.5 py-1.5 text-xs font-semibold text-primario no-underline transition duration-150 group-hover:border-primario group-hover:bg-primario group-hover:text-white">
                                        <span>Abrir carpeta</span>
                                        <x-icon name="chevron-right" size="size-3.5" />
                                    </a>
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
