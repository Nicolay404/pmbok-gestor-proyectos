@extends('layouts.app')

@php
    use App\Data\CharterData;

    $statusSetting = $statuses[$project->status->value];
    $links = ['task_board' => 'tasks.index', 'actuals_log' => 'worklogs.index', 'issue_log' => 'incidents.index', 'client_acceptance' => 'deliveries.index'];
@endphp

@section('titulo', $project->name.' | Ejecución')
@section('migas', 'Portafolio / '.$project->name.' / Ejecución')
@section('encabezado', $project->name)

@section('acciones')
    <x-status-badge :setting="$statusSetting" />
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="execution" />
        <x-execution-nav :project="$project" active="summary" />

        @if($beforeExecution)
            <div class="flex items-start gap-3 rounded-tarjeta border border-borde bg-fondo/60 p-4 text-sm text-texto-secundario">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p>La ejecución se habilita al llegar a Ejecución. Fase actual: <strong>{{ $project->current_phase->label() }}</strong>.</p>
            </div>
        @endif

        <section aria-labelledby="avance-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="avance-titulo" class="text-xl font-bold text-texto">Avance y costo real</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-tarjeta border border-borde bg-fondo/50 p-4">
                    <dt class="text-sm text-texto-secundario">Avance promedio</dt>
                    <dd class="mt-1 font-mono text-2xl font-bold text-texto">{{ number_format($totals['progress'], 1, ',', '.') }} %</dd>
                </div>
                <div class="rounded-tarjeta border border-borde bg-fondo/50 p-4">
                    <dt class="text-sm text-texto-secundario">Tareas</dt>
                    <dd class="mt-1 font-mono text-2xl font-bold text-texto">{{ $totals['tasks_count'] }}</dd>
                </div>
                <div class="rounded-tarjeta border border-borde bg-fondo/50 p-4">
                    <dt class="text-sm text-texto-secundario">Horas registradas</dt>
                    <dd class="mt-1 font-mono text-2xl font-bold text-texto">{{ number_format($totals['hours'], 2, ',', '.') }}</dd>
                </div>
                <div class="rounded-tarjeta border border-borde bg-fondo/50 p-4">
                    <dt class="text-sm text-texto-secundario">Costo real</dt>
                    <dd class="mt-1 font-mono text-2xl font-bold text-texto">{{ CharterData::formatBudget($totals['actual_cost_cents']) }}</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="ejecucion-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="ejecucion-titulo" class="text-xl font-bold text-texto">Entregables de la fase de Ejecución</h2>
            <p class="mt-1 max-w-prose text-sm text-texto-secundario">Se completan solos desde su artefacto: el tablero, los registros de trabajo, los incidentes y la aceptación del cliente.</p>

            <ul class="mt-5 divide-y divide-borde rounded-tarjeta border border-borde">
                @foreach ($deliverables as $item)
                    @php($routeName = $links[$item['key'] ?? ''] ?? null)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <p class="font-semibold text-texto">{{ $item['name'] }}</p>
                            <p class="text-sm text-texto-secundario">{{ $item['description'] ?? '' }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            @if(($item['status'] ?? 'pending') === 'completed')
                                <span class="inline-flex items-center gap-1 text-sm font-medium text-salud-verde"><x-icon name="check-circle" size="size-4" /><span>Completo</span></span>
                            @else
                                <span class="inline-flex items-center gap-1 text-sm font-medium text-texto-secundario"><x-icon name="circle" size="size-4" /><span>Pendiente</span></span>
                            @endif
                            @if($routeName !== null && Route::has($routeName))
                                <a href="{{ route($routeName, $project) }}" class="inline-flex min-h-9 items-center rounded-full border border-borde bg-superficie px-3 text-sm font-medium text-texto no-underline hover:bg-fondo">Abrir<span class="sr-only"> {{ $item['name'] }}</span></a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
