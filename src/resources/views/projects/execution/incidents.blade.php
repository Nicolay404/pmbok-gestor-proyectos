@extends('layouts.app')

@php
    use App\Enums\IncidentPriority;
    use App\Enums\IncidentStatus;

    $statusSetting = $statuses[$project->status->value];
    $primary = 'inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover';
    $action = 'inline-flex min-h-9 items-center rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline hover:bg-fondo';
    $select = 'mt-1.5 block min-h-11 rounded-xl border border-texto-secundario bg-superficie px-3 text-sm text-texto';
    $taskNames = $tasks->mapWithKeys(fn ($task): array => [(string) $task->getKey() => $task->name])->all();
@endphp

@section('titulo', $project->name.' | Incidentes')
@section('migas', 'Portafolio / '.$project->name.' / Ejecución / Incidentes')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @if($editable)
            <button type="button" data-open-dialog="dlg-incident-new" class="{{ $primary }}">
                <x-icon name="plus" size="size-4" /><span>Nuevo incidente</span>
            </button>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="execution" />
        <x-execution-nav :project="$project" active="incidents" />

        @if($beforeExecution)
            <div class="flex items-start gap-3 rounded-tarjeta border border-borde bg-fondo/60 p-4 text-sm text-texto-secundario">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p>Los incidentes se habilitan al llegar a Ejecución. Fase actual: <strong>{{ $project->current_phase->label() }}</strong>.</p>
            </div>
        @elseif(! $editable)
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p>Los incidentes están en solo lectura (fase {{ $project->current_phase->label() }}, proyecto {{ $statusSetting->label }}).</p>
            </div>
        @endif

        <section aria-labelledby="resumen-incidentes" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="resumen-incidentes" class="text-xl font-bold text-texto">Registro de incidentes</h2>
            <p class="mt-1 max-w-prose text-sm text-texto-secundario">
                El registro queda completo cuando todos los incidentes están resueltos y hay al menos uno, o cuando declaras que no hay incidentes por ahora.
            </p>
            <p class="mt-3 text-sm">
                <strong>{{ $unresolved }}</strong> {{ $unresolved === 1 ? 'incidente sin resolver' : 'incidentes sin resolver' }} de {{ $total }}.
            </p>
            @if($declaration !== null)
                <p class="mt-2 flex items-center gap-2 text-sm font-medium text-salud-verde">
                    <x-icon name="check-circle" size="size-4" />
                    <span>Declaraste «Sin incidentes por ahora» el <time datetime="{{ $declaration->declared_at->toDateString() }}">{{ $declaration->declared_at->format('d/m/Y') }}</time>.</span>
                </p>
            @elseif($editable && $unresolved === 0)
                <form method="POST" action="{{ route('incidents.none', $project) }}" class="mt-3">
                    @csrf
                    <button type="submit" class="{{ $action }} min-h-11 px-4 text-sm">Sin incidentes por ahora</button>
                </form>
            @endif
        </section>

        <section aria-labelledby="lista-incidentes" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 id="lista-incidentes" class="text-xl font-bold text-texto">Incidentes</h2>
                <form method="GET" action="{{ route('incidents.index', $project) }}" class="flex flex-wrap items-end gap-2">
                    <div>
                        <label for="filtro-estado" class="block text-sm font-semibold">Estado</label>
                        <select id="filtro-estado" name="estado" class="{{ $select }}">
                            <option value="">Todos</option>
                            @foreach (IncidentStatus::cases() as $case)
                                <option value="{{ $case->value }}" @selected($statusFilter === $case)>{{ $case->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filtro-prioridad" class="block text-sm font-semibold">Prioridad</label>
                        <select id="filtro-prioridad" name="prioridad" class="{{ $select }}">
                            <option value="">Todas</option>
                            @foreach (IncidentPriority::cases() as $case)
                                <option value="{{ $case->value }}" @selected($priorityFilter === $case)>{{ $case->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="{{ $action }} min-h-11 px-4 text-sm">Filtrar</button>
                </form>
            </div>

            @if($incidents->isEmpty())
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="alert-triangle" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">{{ $total === 0 ? 'Todavía no hay incidentes' : 'Ningún incidente cumple el filtro' }}</p>
                    <p class="mt-1 text-sm text-texto-secundario">{{ $total === 0 ? 'Registra el primero o declara que no hay incidentes por ahora.' : 'Cambia el estado o la prioridad elegidos.' }}</p>
                </div>
            @else
                <div role="region" tabindex="0" aria-label="Tabla de incidentes, desplazable" class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[44rem] text-left text-sm">
                        <caption class="sr-only">Incidentes del proyecto, de mayor a menor prioridad</caption>
                        <thead>
                            <tr class="border-b border-borde text-texto-secundario">
                                <th scope="col" class="py-2 pr-3 font-semibold">Incidente</th>
                                <th scope="col" class="py-2 pr-3 font-semibold">Prioridad</th>
                                <th scope="col" class="py-2 pr-3 font-semibold">Estado</th>
                                <th scope="col" class="py-2 pr-3 font-semibold">Responsable</th>
                                <th scope="col" class="py-2 pr-3 font-semibold">Reportado</th>
                                @if($editable)<th scope="col" class="py-2 pl-3 font-semibold"><span class="sr-only">Acciones</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-borde">
                            @foreach ($incidents as $incident)
                                <tr>
                                    <th scope="row" class="py-2 pr-3 font-medium">
                                        {{ $incident->title }}
                                        @if($incident->task_id !== null)
                                            <span class="block text-xs font-normal text-texto-secundario">Tarea: {{ $taskNames[$incident->task_id] ?? 'no disponible' }}</span>
                                        @endif
                                        @if($incident->resolution !== null && $incident->status === IncidentStatus::Resolved)
                                            <span class="block text-xs font-normal text-texto-secundario">Resolución: {{ $incident->resolution }}</span>
                                        @endif
                                    </th>
                                    <td class="py-2 pr-3"><span class="inline-flex items-center gap-1"><x-icon :name="$incident->priority->icon()" size="size-4" /><span>{{ $incident->priority->label() }}</span></span></td>
                                    <td class="py-2 pr-3"><span class="inline-flex items-center gap-1"><x-icon :name="$incident->status->icon()" size="size-4" /><span>{{ $incident->status->label() }}</span></span></td>
                                    <td class="py-2 pr-3">{{ $incident->assignee['name'] ?? '' }}</td>
                                    <td class="py-2 pr-3"><time datetime="{{ $incident->reported_on->toDateString() }}">{{ $incident->reported_on->format('d/m/Y') }}</time></td>
                                    @if($editable)
                                        <td class="py-2 pl-3"><a href="{{ route('incidents.index', [$project, 'incidente' => (string) $incident->getKey()]) }}" class="{{ $action }}">Gestionar<span class="sr-only"> {{ $incident->title }}</span></a></td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    @if($editable)
        @include('projects.execution.partials.incident-dialog', ['mode' => 'new', 'incident' => null, 'dialogId' => 'dlg-incident-new', 'open' => false])
        @if($editing !== null)
            @include('projects.execution.partials.incident-dialog', ['mode' => 'edit', 'incident' => $editing, 'dialogId' => 'dlg-incident-edit', 'open' => true])
        @endif
    @endif
@endsection
