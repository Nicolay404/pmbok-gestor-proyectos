@extends('layouts.app')

@php
    $statusSetting = $statuses[$project->status->value];
    $primary = 'inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover';
    $action = 'inline-flex min-h-9 items-center rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline hover:bg-fondo';
    $activityNames = collect($activityOptions)->mapWithKeys(fn (array $row): array => [(string) $row['id'] => $row['name']])->all();
    $backlogNames = collect($backlogOptions)->mapWithKeys(fn (array $row): array => [(string) $row['id'] => $row['name']])->all();
    $hasMissing = $missing['activities'] !== [] || $missing['backlog'] !== [] || $missing['packages'] !== [];
@endphp

@section('titulo', $project->name.' | Tablero')
@section('migas', 'Portafolio / '.$project->name.' / Ejecución / Tablero')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @if($editable)
            <button type="button" data-open-dialog="dlg-task-new" class="{{ $primary }}">
                <x-icon name="plus" size="size-4" /><span>Nueva tarea</span>
            </button>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="execution" />
        <x-execution-nav :project="$project" active="board" />

        @if($beforeExecution)
            <div class="flex items-start gap-3 rounded-tarjeta border border-borde bg-fondo/60 p-4 text-sm text-texto-secundario">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p>El tablero se habilita al llegar a Ejecución. Fase actual: <strong>{{ $project->current_phase->label() }}</strong>.</p>
            </div>
        @elseif(! $editable)
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p>El tablero está en solo lectura (fase {{ $project->current_phase->label() }}, proyecto {{ $statusSetting->label }}).</p>
            </div>
        @endif

        @if(! $beforeExecution && $hasMissing)
            <section aria-labelledby="faltantes-titulo" class="rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-texto">
                <h2 id="faltantes-titulo" class="font-semibold text-salud-ambar">Trabajo planificado sin tareas</h2>
                @foreach ([['activities', 'Actividades sin tarea', 'actividad'], ['backlog', 'Elementos del backlog sin tarea', 'backlog'], ['packages', 'Paquetes de trabajo sin tareas', null]] as [$key, $title, $kind])
                    @if($missing[$key] !== [])
                        <h3 class="mt-3 font-medium">{{ $title }}</h3>
                        <ul class="mt-1 space-y-1">
                            @foreach ($missing[$key] as $row)
                                <li class="flex flex-wrap items-center gap-2">
                                    <span>{{ $row['name'] }}</span>
                                    @if($editable && $kind !== null)
                                        <a href="{{ route('tasks.index', [$project, 'crear' => $kind.':'.$row['id']]) }}" class="{{ $action }}">Crear tarea<span class="sr-only"> para {{ $row['name'] }}</span></a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endforeach
            </section>
        @endif

        <section aria-labelledby="tablero-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="tablero-titulo" class="text-xl font-bold text-texto">Tablero de tareas</h2>
            <p class="mt-1 max-w-prose text-sm text-texto-secundario">Cada tarea tiene un responsable, un avance y fechas.@if($editable) Cambia de columna con «Mover a».@endif</p>

            @if($tasks->isEmpty())
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="check-circle" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Todavía no hay tareas</p>
                    <p class="mt-1 text-sm text-texto-secundario">Crea una desde una actividad del cronograma o desde un elemento del backlog.</p>
                    @if($editable)
                        <button type="button" data-open-dialog="dlg-task-new" class="mt-4 {{ $primary }}"><x-icon name="plus" size="size-4" /><span>Nueva tarea</span></button>
                    @endif
                </div>
            @endif

            <div class="mt-6 grid gap-4 lg:grid-cols-4" data-kanban>
                @foreach ($columns as $status => $column)
                    <section aria-labelledby="col-{{ $status }}" data-kanban-column="{{ $status }}" class="rounded-tarjeta border border-borde bg-fondo/50 p-3">
                        <h3 id="col-{{ $status }}" class="flex items-center justify-between text-sm font-bold text-texto">
                            <span>{{ $column['label'] }}</span>
                            <span class="rounded-full bg-superficie px-2 py-0.5 font-mono text-xs">{{ $column['count'] }}<span class="sr-only"> tareas</span></span>
                        </h3>
                        <ul class="mt-3 space-y-3">
                            @foreach ($column['tasks'] as $row)
                                @php($task = $row['task'])
                                @php($flag = $flags[$row['id']])
                                <li class="rounded-tarjeta border border-borde bg-superficie p-3 text-sm" data-kanban-card="{{ $row['id'] }}">
                                    <p class="font-semibold text-texto">{{ $task->name }}</p>
                                    <p class="mt-1 text-xs text-texto-secundario">
                                        {{ $task->assignee['name'] ?? 'Sin responsable' }}
                                        @if($flag['no_active_assignee'])<span class="font-semibold text-salud-ambar"> (sin responsable activo)</span>@endif
                                    </p>
                                    <p class="mt-1 text-xs text-texto-secundario">
                                        <time datetime="{{ $task->planned_start->toDateString() }}">{{ $task->planned_start->format('d/m/Y') }}</time> a
                                        <time datetime="{{ $task->planned_end->toDateString() }}">{{ $task->planned_end->format('d/m/Y') }}</time>
                                    </p>
                                    <p class="mt-1 text-xs text-texto-secundario">
                                        @if($task->activity_id !== null)
                                            Actividad: {{ $activityNames[$task->activity_id] ?? 'no disponible' }}
                                        @elseif($task->backlog_item_id !== null)
                                            Backlog: {{ $backlogNames[$task->backlog_item_id] ?? 'no disponible' }}
                                        @else
                                            <span class="font-semibold text-salud-ambar">Sin vínculo con el plan</span>
                                        @endif
                                    </p>
                                    <div class="mt-2 flex items-center gap-2">
                                        <progress max="100" value="{{ $task->progress }}" aria-label="Avance de {{ $task->name }}" class="h-2 w-full"></progress>
                                        <span class="font-mono text-xs">{{ $task->progress }} %</span>
                                    </div>
                                    @if($editable)
                                        <div class="mt-3 flex flex-wrap items-center gap-2">
                                            <form method="POST" action="{{ route('tasks.move', [$project, $task]) }}" class="flex items-center gap-1.5" data-kanban-move>
                                                @csrf
                                                @method('PATCH')
                                                <label for="mover-{{ $row['id'] }}" class="text-xs">Mover a</label>
                                                <select id="mover-{{ $row['id'] }}" name="status" class="min-h-9 rounded-lg border border-texto-secundario bg-superficie px-2 text-xs text-texto">
                                                    @foreach ($columnLabels as $value => $label)
                                                        <option value="{{ $value }}" @selected($value === $status)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="{{ $action }}">Mover<span class="sr-only"> {{ $task->name }}</span></button>
                                            </form>
                                            <a href="{{ route('tasks.index', [$project, 'tarea' => $row['id']]) }}" class="{{ $action }}">Editar<span class="sr-only"> {{ $task->name }}</span></a>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        </section>
    </div>

    @if($editable)
        @include('projects.execution.partials.task-dialog', ['mode' => 'new', 'task' => null, 'dialogId' => 'dlg-task-new', 'open' => $prefill !== null])
        @if($editing !== null)
            @include('projects.execution.partials.task-dialog', ['mode' => 'edit', 'task' => $editing, 'dialogId' => 'dlg-task-edit', 'open' => true])
        @endif
    @endif
@endsection
