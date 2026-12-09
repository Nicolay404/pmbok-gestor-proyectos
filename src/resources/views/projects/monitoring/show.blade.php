@extends('layouts.app')

@php
    use App\Data\CharterData;

    $statusSetting = $statuses[$project->status->value];
    $formatIndex = static fn (?float $value): string => $value === null ? 'Sin datos' : number_format($value, 2);
@endphp

@section('titulo', $project->name.' | Seguimiento y control')
@section('migas', 'Portafolio / '.$project->name.' / Seguimiento y control')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="monitoring" />
        <x-monitoring-nav :project="$project" active="summary" />

        <section aria-labelledby="seguimiento-resumen-titulo" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-borde bg-gradient-to-r from-fase-seguimiento-fondo/60 via-superficie to-superficie p-5 sm:p-6">
                <div class="flex items-start gap-3.5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-fase-seguimiento-fondo text-fase-seguimiento" aria-hidden="true">
                        <x-icon name="activity" size="size-5" />
                    </span>
                    <div>
                        <h2 id="seguimiento-resumen-titulo" class="text-xl font-bold text-texto">Seguimiento y control</h2>
                        <p class="mt-1 text-sm text-texto-secundario">
                            Control del desempeño frente a líneas base (Medición) y gobierno de cambios, riesgos y aprendizajes (Incertidumbre).
                        </p>
                    </div>
                </div>
                <x-monitoring.index-badge :status="$report?->overallStatus" />
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-4">
                <article class="anim-stagger flex flex-col justify-between rounded-tarjeta border border-borde bg-fondo/45 p-4 transition hover:border-primario/45" style="--stagger: 0;">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold text-texto-secundario">Valor ganado (EVM)</h3>
                            <span class="flex size-7 items-center justify-center rounded-lg bg-fase-seguimiento-fondo text-fase-seguimiento" aria-hidden="true">
                                <x-icon name="bar-chart" size="size-3.5" />
                            </span>
                        </div>
                        @if($report !== null)
                            <p class="mt-2 font-mono text-lg font-bold text-texto">CPI {{ $formatIndex($report->cpi) }} / SPI {{ $formatIndex($report->spi) }}</p>
                            <p class="mt-1 text-xs text-texto-secundario">BAC vigente: <span class="font-mono font-semibold text-texto">{{ CharterData::formatBudget($report->bacCents) }}</span></p>
                            <p class="mt-1 text-xs text-texto-secundario">Cortes guardados: <span class="font-mono font-semibold text-texto">{{ $snapshotsCount }}</span></p>
                        @else
                            <p class="mt-2 text-sm font-medium text-texto-secundario">Requiere líneas base congeladas.</p>
                        @endif
                    </div>
                    <a href="{{ route('evm.index', $project) }}" class="mt-3 inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-primario no-underline hover:underline">
                        <span>Abrir valor ganado</span>
                        <x-icon name="chevron-right" size="size-4" />
                    </a>
                </article>

                <article class="anim-stagger flex flex-col justify-between rounded-tarjeta border border-borde bg-fondo/45 p-4 transition hover:border-primario/45" style="--stagger: 1;">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold text-texto-secundario">Solicitudes de cambio</h3>
                            <span class="flex size-7 items-center justify-center rounded-lg bg-primario-suave text-primario" aria-hidden="true">
                                <x-icon name="sliders" size="size-3.5" />
                            </span>
                        </div>
                        <p class="mt-2 font-mono text-lg font-bold text-texto">{{ $changeCounts['total'] }} registradas</p>
                        <p class="mt-1 text-xs text-texto-secundario">
                            Pendientes: <span class="font-mono font-semibold text-texto">{{ $changeCounts['pending'] }}</span>,
                            Aprobadas: <span class="font-mono font-semibold text-salud-verde">{{ $changeCounts['approved'] }}</span>,
                            Rechazadas: <span class="font-mono font-semibold text-salud-rojo">{{ $changeCounts['rejected'] }}</span>
                        </p>
                    </div>
                    <a href="{{ route('changes.index', $project) }}" class="mt-3 inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-primario no-underline hover:underline">
                        <span>Gestionar cambios</span>
                        <x-icon name="chevron-right" size="size-4" />
                    </a>
                </article>

                <article class="anim-stagger flex flex-col justify-between rounded-tarjeta border border-borde bg-fondo/45 p-4 transition hover:border-primario/45" style="--stagger: 2;">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold text-texto-secundario">Seguimiento de riesgos</h3>
                            <span class="flex size-7 items-center justify-center rounded-lg bg-fase-ejecucion-fondo text-fase-ejecucion" aria-hidden="true">
                                <x-icon name="alert-triangle" size="size-3.5" />
                            </span>
                        </div>
                        <p class="mt-2 font-mono text-lg font-bold text-texto">{{ $riskSummary['reviewed'] }}/{{ $riskSummary['total'] }} revisados</p>
                        <p class="mt-1 text-xs text-texto-secundario">
                            Materializados: <span class="font-mono font-semibold text-salud-rojo">{{ $riskSummary['by_status']['materialized'] }}</span>,
                            Altos abiertos: <span class="font-mono font-semibold text-texto">{{ $riskSummary['high_open'] }}</span>
                        </p>
                    </div>
                    <a href="{{ route('risk-tracking.index', $project) }}" class="mt-3 inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-primario no-underline hover:underline">
                        <span>Revisar riesgos</span>
                        <x-icon name="chevron-right" size="size-4" />
                    </a>
                </article>

                <article class="anim-stagger flex flex-col justify-between rounded-tarjeta border border-borde bg-fondo/45 p-4 transition hover:border-primario/45" style="--stagger: 3;">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold text-texto-secundario">Lecciones aprendidas</h3>
                            <span class="flex size-7 items-center justify-center rounded-lg bg-fase-planificacion-fondo text-fase-planificacion" aria-hidden="true">
                                <x-icon name="file-text" size="size-3.5" />
                            </span>
                        </div>
                        <p class="mt-2 font-mono text-lg font-bold text-texto">{{ $lessonsCount }} registradas</p>
                        <p class="mt-1 text-xs text-texto-secundario">Clasificadas por dominio PMBOK 7 y categoría.</p>
                    </div>
                    <a href="{{ route('lessons.index', $project) }}" class="mt-3 inline-flex min-h-10 items-center gap-1 text-sm font-semibold text-primario no-underline hover:underline">
                        <span>Ver lecciones</span>
                        <x-icon name="chevron-right" size="size-4" />
                    </a>
                </article>
            </div>
        </section>

        <section aria-labelledby="entregables-seguimiento-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 shadow-2xs sm:p-6">
            <h2 id="entregables-seguimiento-titulo" class="text-lg font-bold text-texto">Entregables obligatorios de la fase</h2>
            <ul class="mt-4 space-y-2.5">
                @foreach ($deliverables as $item)
                    @php($done = ($item['status'] ?? 'pending') === 'completed')
                    <li class="anim-stagger flex flex-wrap items-center justify-between gap-3 rounded-xl border border-borde bg-fondo/40 px-4 py-3 text-sm transition-colors hover:bg-primario-suave/20"
                        style="--stagger: {{ $loop->index }};">
                        <span class="font-semibold text-texto">{{ $item['name'] }}</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $done ? 'border-salud-verde bg-salud-verde-fondo text-salud-verde' : 'border-salud-ambar bg-salud-ambar-fondo text-salud-ambar' }}">
                            <x-icon :name="$done ? 'check-circle' : 'clock'" size="size-3.5" />
                            <span>{{ $done ? 'Completo' : 'Pendiente' }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
