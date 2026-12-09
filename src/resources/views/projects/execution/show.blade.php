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

        <section aria-labelledby="avance-titulo" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
            <div class="flex items-center gap-3 border-b border-borde bg-gradient-to-r from-fase-ejecucion-fondo/60 via-superficie to-superficie px-5 py-4 sm:px-6">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-fase-ejecucion-fondo text-fase-ejecucion" aria-hidden="true">
                    <x-icon name="play" size="size-4" />
                </span>
                <h2 id="avance-titulo" class="text-lg font-bold text-texto">Avance y costo real</h2>
            </div>
            <dl class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-4">
                <div class="anim-stagger rounded-tarjeta border border-borde bg-fondo/45 p-4" style="--stagger: 0;">
                    <dt class="text-xs font-semibold text-texto-secundario">Avance promedio</dt>
                    <dd class="mt-2 font-mono text-2xl font-bold text-texto">{{ number_format($totals['progress'], 1, ',', '.') }} %</dd>
                </div>
                <div class="anim-stagger rounded-tarjeta border border-borde bg-fondo/45 p-4" style="--stagger: 1;">
                    <dt class="text-xs font-semibold text-texto-secundario">Tareas</dt>
                    <dd class="mt-2 font-mono text-2xl font-bold text-texto">{{ $totals['tasks_count'] }}</dd>
                </div>
                <div class="anim-stagger rounded-tarjeta border border-borde bg-fondo/45 p-4" style="--stagger: 2;">
                    <dt class="text-xs font-semibold text-texto-secundario">Horas registradas</dt>
                    <dd class="mt-2 font-mono text-2xl font-bold text-texto">{{ number_format($totals['hours'], 2, ',', '.') }}</dd>
                </div>
                <div class="anim-stagger rounded-tarjeta border border-borde bg-fondo/45 p-4" style="--stagger: 3;">
                    <dt class="text-xs font-semibold text-texto-secundario">Costo real</dt>
                    <dd class="mt-2 font-mono text-2xl font-bold text-texto">{{ CharterData::formatBudget($totals['actual_cost_cents']) }}</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="ejecucion-titulo" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
            <div class="border-b border-borde bg-fondo/50 px-5 py-4 sm:px-6">
                <h2 id="ejecucion-titulo" class="text-lg font-bold text-texto">Entregables de la fase de Ejecución</h2>
                <p class="mt-0.5 max-w-prose text-xs text-texto-secundario">Se completan solos desde su artefacto: el tablero, los registros de trabajo, los incidentes y la aceptación del cliente.</p>
            </div>

            <ul class="divide-y divide-borde">
                @foreach ($deliverables as $item)
                    @php
                        $routeName = $links[$item['key'] ?? ''] ?? null;
                        $done = ($item['status'] ?? 'pending') === 'completed';
                    @endphp
                    <li class="anim-stagger flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-primario-suave/20 sm:px-6"
                        style="--stagger: {{ $loop->index }};">
                        <div class="flex items-center gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-xl {{ $done ? 'bg-salud-verde-fondo text-salud-verde' : 'bg-fondo text-texto-secundario' }}" aria-hidden="true">
                                <x-icon :name="$done ? 'check-circle' : 'circle'" size="size-4" />
                            </span>
                            <div>
                                <p class="font-semibold text-texto">{{ $item['name'] }}</p>
                                <p class="text-xs text-texto-secundario">{{ $item['description'] ?? '' }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            @if($done)
                                <span class="inline-flex items-center gap-1 rounded-full bg-salud-verde-fondo px-2.5 py-0.5 text-xs font-semibold text-salud-verde"><x-icon name="check-circle" size="size-3.5" /><span>Completo</span></span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full border border-borde bg-fondo px-2.5 py-0.5 text-xs font-semibold text-texto-secundario"><x-icon name="circle" size="size-3.5" /><span>Pendiente</span></span>
                            @endif
                            @if($routeName !== null && Route::has($routeName))
                                <a href="{{ route($routeName, $project) }}"
                                   class="inline-flex min-h-10 items-center gap-1 rounded-full border border-borde bg-superficie px-4 text-xs font-semibold text-primario no-underline transition hover:border-primario hover:bg-primario-suave/60">
                                    <span>Abrir</span><span class="sr-only"> {{ $item['name'] }}</span>
                                    <x-icon name="chevron-right" size="size-3.5" />
                                </a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
