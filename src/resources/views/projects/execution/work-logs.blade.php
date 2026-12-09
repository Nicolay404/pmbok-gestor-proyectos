@extends('layouts.app')

@php
    use App\Data\CharterData;

    $statusSetting = $statuses[$project->status->value];
    $primary = 'inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover';
    $action = 'inline-flex min-h-9 items-center rounded-full border border-borde bg-superficie px-2.5 text-xs font-medium text-texto no-underline hover:bg-fondo';
    $money = fn (int $cents): string => CharterData::formatBudget($cents);
    $hours = fn (float $value): string => number_format($value, 2, ',', '.');
    $totals = $progress['totals'];
    $selected = $filter !== '' ? $tasks->get($filter) : null;
@endphp

@section('titulo', $project->name.' | Registros de trabajo')
@section('migas', 'Portafolio / '.$project->name.' / Ejecución / Registros')
@section('encabezado', $project->name)

@section('acciones')
    <x-status-badge :setting="$statusSetting" />
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="execution" />
        <x-execution-nav :project="$project" active="worklogs" />

        @if($beforeExecution)
            <div class="flex items-start gap-3 rounded-tarjeta border border-borde bg-fondo/60 p-4 text-sm text-texto-secundario">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p>Los registros de trabajo se habilitan al llegar a Ejecución. Fase actual: <strong>{{ $project->current_phase->label() }}</strong>.</p>
            </div>
        @elseif(! $editable)
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p>Los registros están en solo lectura (fase {{ $project->current_phase->label() }}, proyecto {{ $statusSetting->label }}).</p>
            </div>
        @endif

        <section aria-labelledby="totales-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="totales-titulo" class="text-xl font-bold text-texto">Horas y costo real</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                <div class="rounded-tarjeta border border-borde bg-fondo/50 p-4">
                    <dt class="text-sm text-texto-secundario">Horas del proyecto</dt>
                    <dd class="mt-1 font-mono text-2xl font-bold text-texto">{{ $hours($totals['hours']) }}</dd>
                </div>
                <div class="rounded-tarjeta border border-borde bg-fondo/50 p-4">
                    <dt class="text-sm text-texto-secundario">Costo real del proyecto</dt>
                    <dd class="mt-1 font-mono text-2xl font-bold text-texto">{{ $money($totals['actual_cost_cents']) }}</dd>
                </div>
                <div class="rounded-tarjeta border border-borde bg-fondo/50 p-4">
                    <dt class="text-sm text-texto-secundario">Tareas</dt>
                    <dd class="mt-1 font-mono text-2xl font-bold text-texto">{{ $totals['tasks_count'] }}</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="registros-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="registros-titulo" class="text-xl font-bold text-texto">Registros de trabajo</h2>
                    <p class="mt-1 max-w-prose text-sm text-texto-secundario">El más reciente primero. El costo real de una tarea es la suma de los montos de sus registros.</p>
                </div>
                <form method="GET" action="{{ route('worklogs.index', $project) }}" class="flex flex-wrap items-end gap-2">
                    <div>
                        <label for="filtro-tarea" class="block text-sm font-semibold">Filtrar por tarea</label>
                        <select id="filtro-tarea" name="tarea" class="mt-1.5 block min-h-11 rounded-xl border border-texto-secundario bg-superficie px-3 text-sm text-texto">
                            <option value="">Todas las tareas</option>
                            @foreach ($tasks as $id => $task)
                                <option value="{{ $id }}" @selected($id === $filter)>{{ $task->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="{{ $action }} min-h-11 px-4 text-sm">Filtrar</button>
                </form>
            </div>

            @if($selected !== null)
                @php($row = $progress['tasks'][$filter] ?? ['hours' => 0.0, 'actual_cost_cents' => 0])
                <p class="mt-4 rounded-tarjeta border border-borde bg-fondo/50 p-3 text-sm">
                    <strong>{{ $selected->name }}</strong>: {{ $hours($row['hours']) }} horas y {{ $money($row['actual_cost_cents']) }} de costo real.
                    @if($editable)
                        <a href="{{ route('worklogs.index', [$project, 'nuevo' => $filter]) }}" class="{{ $action }} ml-2">Registrar trabajo<span class="sr-only"> en {{ $selected->name }}</span></a>
                    @endif
                </p>
            @endif

            @if($logs->isEmpty())
                <div class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center">
                    <x-icon name="clock" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Todavía no hay registros de trabajo</p>
                    <p class="mt-1 text-sm text-texto-secundario">Registra las horas y los costos desde la tabla de tareas de abajo.</p>
                </div>
            @else
                <div role="region" tabindex="0" aria-label="Tabla de registros de trabajo, desplazable" class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[40rem] text-left text-sm">
                        <caption class="sr-only">Registros de trabajo del proyecto</caption>
                        <thead>
                            <tr class="border-b border-borde text-texto-secundario">
                                <th scope="col" class="py-2 pr-3 font-semibold">Fecha</th>
                                <th scope="col" class="py-2 pr-3 font-semibold">Tarea</th>
                                <th scope="col" class="py-2 pr-3 font-semibold">Miembro</th>
                                <th scope="col" class="py-2 pr-3 text-right font-semibold">Horas</th>
                                <th scope="col" class="py-2 pr-3 text-right font-semibold">Monto</th>
                                <th scope="col" class="py-2 font-semibold">Nota</th>
                                @if($editable)<th scope="col" class="py-2 pl-3 font-semibold"><span class="sr-only">Acciones</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-borde">
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="py-2 pr-3"><time datetime="{{ $log->worked_on->toDateString() }}">{{ $log->worked_on->format('d/m/Y') }}</time></td>
                                    <td class="py-2 pr-3">{{ $tasks->get($log->task_id)?->name ?? 'Tarea eliminada' }}</td>
                                    <td class="py-2 pr-3">{{ $log->member['name'] ?? '' }}</td>
                                    <td class="py-2 pr-3 text-right font-mono">{{ $hours($log->hours) }}</td>
                                    <td class="py-2 pr-3 text-right font-mono">{{ $money($log->amount_cents) }}</td>
                                    <td class="py-2">{{ $log->note }}</td>
                                    @if($editable)
                                        <td class="py-2 pl-3"><a href="{{ route('worklogs.index', [$project, 'registro' => (string) $log->getKey()]) }}" class="{{ $action }}">Editar<span class="sr-only"> el registro del {{ $log->worked_on->format('d/m/Y') }}</span></a></td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if($filter === '')
            <section aria-labelledby="por-tarea-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
                <h2 id="por-tarea-titulo" class="text-xl font-bold text-texto">Horas y costo por tarea</h2>
                @if($tasks->isEmpty())
                    <p class="mt-3 text-sm text-texto-secundario">Todavía no hay tareas: créalas en el tablero para registrar trabajo.</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[32rem] text-left text-sm">
                            <caption class="sr-only">Horas y costo real por tarea</caption>
                            <thead>
                                <tr class="border-b border-borde text-texto-secundario">
                                    <th scope="col" class="py-2 pr-3 font-semibold">Tarea</th>
                                    <th scope="col" class="py-2 pr-3 text-right font-semibold">Horas</th>
                                    <th scope="col" class="py-2 pr-3 text-right font-semibold">Costo real</th>
                                    @if($editable)<th scope="col" class="py-2 pl-3 font-semibold"><span class="sr-only">Acciones</span></th>@endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-borde">
                                @foreach ($tasks as $id => $task)
                                    @php($row = $progress['tasks'][$id] ?? ['hours' => 0.0, 'actual_cost_cents' => 0])
                                    <tr>
                                        <th scope="row" class="py-2 pr-3 font-medium"><a href="{{ route('worklogs.index', [$project, 'tarea' => $id]) }}">{{ $task->name }}</a></th>
                                        <td class="py-2 pr-3 text-right font-mono">{{ $hours($row['hours']) }}</td>
                                        <td class="py-2 pr-3 text-right font-mono">{{ $money($row['actual_cost_cents']) }}</td>
                                        @if($editable)
                                            <td class="py-2 pl-3"><a href="{{ route('worklogs.index', [$project, 'nuevo' => $id]) }}" class="{{ $action }}">Registrar trabajo<span class="sr-only"> en {{ $task->name }}</span></a></td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>

    @if($editable)
        @if($newTask !== null)
            @include('projects.execution.partials.work-log-dialog', ['mode' => 'new', 'log' => null, 'task' => $newTask, 'dialogId' => 'dlg-log-new', 'open' => true])
        @endif
        @if($editing !== null)
            @include('projects.execution.partials.work-log-dialog', ['mode' => 'edit', 'log' => $editing, 'task' => $tasks->get($editing->task_id), 'dialogId' => 'dlg-log-edit', 'open' => true])
        @endif
    @endif
@endsection
