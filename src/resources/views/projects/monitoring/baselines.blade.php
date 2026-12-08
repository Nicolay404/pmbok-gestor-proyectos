@extends('layouts.app')

@php
    use App\Data\CharterData;
    use App\Models\Project as ProjectModel;

    $statusSetting = $statuses[$project->status->value];
    $formatDate = static fn ($value): string => ProjectModel::toCarbon($value)?->format('d/m/Y') ?? 'N/D';
@endphp

@section('titulo', $project->name.' | Versiones de líneas base')
@section('migas', 'Portafolio / '.$project->name.' / Seguimiento / Versiones de líneas base')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="monitoring" />
        <x-monitoring-nav :project="$project" active="baselines" />

        @foreach ($kinds as $kind)
            @php($versions = $histories[$kind->value])
            <section aria-labelledby="hist-{{ $kind->value }}" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
                <h2 id="hist-{{ $kind->value }}" class="text-xl font-bold text-texto">Historial de línea base de {{ mb_strtolower($kind->label()) }}</h2>

                @if($versions->isEmpty())
                    <p class="mt-2 text-sm text-texto-secundario">Aún no existen versiones congeladas para esta línea base.</p>
                @else
                    <div class="mt-4 space-y-4">
                        @foreach ($versions as $index => $baseline)
                            @php($source = (array) ($baseline->source ?? []))
                            @php($approver = $source['approver'] ?? null)
                            <article class="rounded-xl border {{ $index === 0 ? 'border-primario bg-primario-suave/30' : 'border-borde bg-fondo/40' }} p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center gap-1 rounded-full border border-primario bg-primario-suave px-3 py-0.5 text-xs font-semibold text-primario">
                                            <x-icon name="lock" size="size-3.5" />
                                            <span>Versión {{ $baseline->version }}</span>
                                        </span>
                                        @if($index === 0)
                                            <span class="rounded-full bg-primario px-2.5 py-0.5 text-xs font-semibold text-white">Vigente</span>
                                        @else
                                            <span class="rounded-full border border-borde bg-superficie px-2.5 py-0.5 text-xs font-medium text-texto-secundario">Histórica</span>
                                        @endif
                                    </div>
                                    <span class="font-mono text-xs text-texto-secundario">{{ $baseline->frozen_at?->format('d/m/Y H:i') }}</span>
                                </div>

                                <p class="mt-2 text-sm text-texto">
                                    @if(($source['type'] ?? '') === 'change_request')
                                        Origen: solicitud de cambio <strong class="font-mono">{{ $source['code'] ?? $source['change_request_id'] }}</strong>
                                        @if(! empty($source['title'])) ({{ $source['title'] }})@endif.
                                    @else
                                        Origen: aprobación inicial de la fase de Planificación.
                                    @endif
                                    @if(is_array($approver))
                                        Aprobada por <strong>{{ $approver['name'] }}</strong> ({{ $approver['role'] }}).
                                    @endif
                                </p>

                                @if($kind->value === 'cost')
                                    <p class="mt-2 text-sm text-texto-secundario">
                                        Presupuesto total: <strong class="font-mono text-texto">{{ CharterData::formatBudget((int) ($baseline->snapshot['total_cents'] ?? 0)) }}</strong>
                                        ({{ count((array) ($baseline->snapshot['lines'] ?? [])) }} partidas).
                                    </p>
                                @elseif($kind->value === 'schedule')
                                    <ul class="mt-2 space-y-1 text-xs text-texto-secundario">
                                        @foreach ((array) ($baseline->snapshot['activities'] ?? []) as $activity)
                                            <li>
                                                <strong class="text-texto">{{ $activity['name'] }}</strong>:
                                                <span class="font-mono">{{ $formatDate($activity['start'] ?? null) }}</span> a
                                                <span class="font-mono">{{ $formatDate($activity['end'] ?? null) }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="mt-2 text-xs text-texto-secundario">
                                        Elementos de alcance congelados: <strong class="font-mono text-texto">{{ count((array) ($baseline->snapshot['items'] ?? [])) }}</strong>.
                                    </p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </div>
@endsection
