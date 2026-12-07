@extends('layouts.app')

@php
    $isCurrent = $phaseState === 'current';
    $canWork = auth()->user()->can('work', $project);
    $editable = $canWork && $isCurrent;
    $statusSetting = $statuses[$project->status->value];
    $previous = $phase->previous();
    $typeLabels = ['advance' => 'Aprobada', 'rejection' => 'Rechazada', 'retreat' => 'Retroceso'];
@endphp

@section('titulo', $project->name.' · '.$phase->label())
@section('migas', 'Portafolio / '.$project->name.' / '.$phase->label())
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-3">
        <x-status-badge :setting="$statusSetting" />
        @can('update', $project)
            <a href="{{ route('projects.edit', $project) }}"
               class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto no-underline hover:bg-fondo">
                Editar proyecto
            </a>
        @endcan
        @can('changeStatus', $project)
            <button type="button" data-open-dialog="dlg-status"
                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto hover:bg-fondo">
                Cambiar estado
            </button>
        @endcan
        @can('retreat', $project)
            <button type="button" data-open-dialog="dlg-retreat"
                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto hover:bg-fondo">
                Retroceder de fase
            </button>
        @endcan
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        @unless($project->status->allowsWork())
            <p role="status" class="rounded-tarjeta border border-borde bg-superficie p-4 text-sm">
                <strong>Proyecto {{ $statusSetting->label }}:</strong> no admite cambios de entregables ni de fase.
                @if($project->status_reason)
                    Motivo: {{ $project->status_reason }}
                @endif
            </p>
        @endunless

        <section aria-labelledby="ciclo-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5">
            <h2 id="ciclo-titulo" class="sr-only">Ciclo de vida</h2>
            <x-phase-stepper :project="$project" />
        </section>

        <div>
            <x-phase-tabs :project="$project" :selected="$phase" />

            <section aria-labelledby="fase-titulo" class="rounded-b-tarjeta rounded-tr-tarjeta border p-5 {{ $phase->surfaceClasses() }}">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 id="fase-titulo" class="text-xl font-semibold">{{ $phase->label() }}</h2>
                        <p class="mt-1 text-sm text-texto-secundario">
                            {{ count($deliverables) }} entregables, {{ count($mandatory) }} obligatorios.
                        </p>
                    </div>

                    @if($editable)
                        <div class="flex flex-wrap gap-3">
                            <button type="button" data-open-dialog="dlg-optional"
                                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto hover:bg-fondo">
                                Añadir entregable opcional
                            </button>
                            <button type="button" data-open-dialog="dlg-approval"
                                    class="inline-flex min-h-11 items-center rounded-full bg-primario px-4 text-sm font-semibold text-white hover:bg-primario-hover">
                                Registrar aprobación
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Qué falta para avanzar (FR-017). --}}
                @if($isCurrent)
                    <div role="status" class="mt-4 rounded-xl border border-borde bg-superficie p-4">
                        @if(count($missing) > 0)
                            <p class="font-semibold">
                                Te faltan {{ count($missing) }} de {{ count($mandatory) }} entregables obligatorios para avanzar
                            </p>
                            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                                @foreach ($missing as $item)
                                    <li>{{ $item['name'] }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="font-semibold">Ya puedes registrar la aprobación para avanzar</p>
                            <p class="mt-1 text-sm text-texto-secundario">Todos los entregables obligatorios de esta fase están completos.</p>
                        @endif
                    </div>
                @elseif($phaseState === 'completed')
                    <p class="mt-4 rounded-xl border border-borde bg-superficie p-4 font-semibold">
                        <x-icon name="check-circle" class="mr-1 align-[-3px]" /> Fase completada: solo lectura
                    </p>
                @else
                    <p class="mt-4 rounded-xl border border-borde bg-superficie p-4 font-semibold">
                        <x-icon name="lock" class="mr-1 align-[-3px]" /> Bloqueada hasta aprobar {{ $previous?->label() }}
                    </p>
                @endif

                <div class="mt-5 rounded-xl border border-borde bg-superficie">
                    <x-deliverable-table :project="$project" :phase="$phase" :deliverables="$deliverables"
                                         :people="$people" :editable="$editable" />
                </div>
            </section>
        </div>

        {{-- Historial de aprobaciones, rechazos y retrocesos de esta fase (FR-011, FR-006a). --}}
        <section aria-labelledby="historial-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5">
            <h2 id="historial-titulo" class="text-lg font-semibold">Historial de la fase</h2>

            @if(count($transitions) === 0)
                <p class="mt-2 text-sm text-texto-secundario">Todavía no hay decisiones registradas en esta fase.</p>
            @else
                <ol class="mt-3 space-y-4">
                    @foreach ($transitions as $transition)
                        @php
                            $from = \App\Enums\Phase::tryFrom($transition['from_phase'] ?? '');
                            $to = \App\Enums\Phase::tryFrom($transition['to_phase'] ?? '');
                            $recorder = $people[$transition['recorded_by'] ?? ''] ?? null;
                            $approvedOn = \App\Models\Project::toCarbon($transition['approved_on'] ?? null);
                            $recordedAt = \App\Models\Project::toCarbon($transition['recorded_at'] ?? null);
                        @endphp
                        <li class="rounded-xl border border-borde p-4">
                            <p class="font-semibold">
                                {{ $typeLabels[$transition['type']] ?? $transition['type'] }}:
                                {{ $from?->label() }}
                                @if($to && $to !== $from)
                                    <span aria-hidden="true">→</span><span class="sr-only">a</span> {{ $to->label() }}
                                @endif
                            </p>
                            @if(! empty($transition['approver']))
                                <p class="mt-1 text-sm">
                                    Decisión de <strong>{{ $transition['approver']['name'] }}</strong> ({{ $transition['approver']['role'] }})
                                    @if($approvedOn) el <time datetime="{{ $approvedOn->toDateString() }}">{{ $approvedOn->format('d/m/Y') }}</time>@endif
                                </p>
                            @endif
                            @if(! empty($transition['comment']))
                                <p class="mt-1 text-sm">{{ $transition['comment'] }}</p>
                            @endif
                            <p class="mt-1 text-xs text-texto-secundario">
                                Registrado por {{ $recorder?->name ?? 'usuario eliminado' }}
                                @if($recordedAt) el <time datetime="{{ $recordedAt->toIso8601String() }}">{{ $recordedAt->format('d/m/Y H:i') }}</time>@endif
                            </p>
                            @if(! empty($transition['attachment']))
                                <a href="{{ route('phases.attachment', [$project, $transition['id']]) }}" class="mt-2 inline-flex min-h-11 items-center text-sm font-medium">
                                    Descargar adjunto ({{ $transition['attachment']['original_name'] ?? 'archivo' }})
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    @if($editable)
        @include('projects.partials.approval-dialog', ['project' => $project])
        @include('projects.partials.optional-dialog', ['project' => $project, 'phase' => $phase, 'domains' => $domains])
    @endif
    @can('retreat', $project)
        @include('projects.partials.retreat-dialog', ['project' => $project])
    @endcan
    @can('changeStatus', $project)
        @include('projects.partials.status-dialog', ['project' => $project, 'statuses' => $statuses])
    @endcan
@endsection
