@extends('layouts.app')

@php
    $isCurrent = $phaseState === 'current';
    $canWork = auth()->user()->can('work', $project);
    $editable = $canWork && $isCurrent;
    $statusSetting = $statuses[$project->status->value];
    $previous = $phase->previous();
    $typeLabels = ['advance' => 'Aprobada', 'rejection' => 'Rechazada', 'retreat' => 'Retroceso'];
    $typeStyles = [
        'advance' => 'bg-salud-verde-fondo text-salud-verde border-salud-verde',
        'rejection' => 'bg-salud-rojo-fondo text-salud-rojo border-salud-rojo',
        'retreat' => 'bg-salud-ambar-fondo text-salud-ambar border-salud-ambar',
    ];
    $mandatoryTotal = count($mandatory);
    $mandatoryDone = $mandatoryTotal - count($missing);
    $progress = $mandatoryTotal > 0 ? (int) round(($mandatoryDone / $mandatoryTotal) * 100) : 100;
@endphp

@section('titulo', $project->name.' | '.$phase->label())
@section('migas', 'Portafolio / '.$project->name.' / '.$phase->label())
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @can('update', $project)
            <a href="{{ route('projects.edit', $project) }}"
               class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto no-underline transition hover:bg-fondo">
                Editar proyecto
            </a>
        @endcan
        @can('changeStatus', $project)
            <button type="button" data-open-dialog="dlg-status"
                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto transition hover:bg-fondo">
                Cambiar estado
            </button>
        @endcan
        @can('retreat', $project)
            <button type="button" data-open-dialog="dlg-retreat"
                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto transition hover:bg-fondo">
                Retroceder de fase
            </button>
        @endcan
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="phases" />

        @unless($project->status->allowsWork())
            <div role="status" class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p>
                    <strong>Proyecto {{ $statusSetting->label }}:</strong> no admite cambios de entregables ni de fase.
                    @if($project->status_reason)
                        Motivo: {{ $project->status_reason }}
                    @endif
                </p>
            </div>
        @endunless

        <section aria-labelledby="ciclo-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 id="ciclo-titulo" class="text-sm font-semibold text-texto">Ciclo de vida PMBOK 7</h2>
                @if($project->planned_start && $project->planned_end)
                    <p class="inline-flex items-center gap-1.5 text-xs text-texto-secundario">
                        <x-icon name="calendar" size="size-3.5" />
                        <span>Planificado:</span>
                        <time class="font-mono font-medium text-texto" datetime="{{ $project->planned_start->toDateString() }}">{{ $project->planned_start->format('d/m/Y') }}</time>
                        <span aria-hidden="true">/</span>
                        <time class="font-mono font-medium text-texto" datetime="{{ $project->planned_end->toDateString() }}">{{ $project->planned_end->format('d/m/Y') }}</time>
                    </p>
                @endif
            </div>
            <x-phase-stepper :project="$project" />
            @if(!empty($project->description))
                <p class="mt-3 max-w-prose text-sm text-texto-secundario">{{ $project->description }}</p>
            @endif
        </section>

        <div>
            <x-phase-tabs :project="$project" :selected="$phase" />

            <section aria-labelledby="fase-titulo" class="rounded-b-tarjeta rounded-tr-tarjeta border p-5 sm:p-6 {{ $phase->surfaceClasses() }}">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 id="fase-titulo" class="text-xl font-bold text-texto">{{ $phase->label() }}</h2>
                        <p class="mt-1 text-sm text-texto-secundario">
                            <span class="font-mono font-semibold text-texto">{{ count($deliverables) }}</span> entregables,
                            <span class="font-mono font-semibold text-texto">{{ $mandatoryDone }}/{{ $mandatoryTotal }}</span> obligatorios completos
                            (<span class="font-mono">{{ $progress }}%</span>).
                        </p>
                    </div>

                    @if($editable)
                        <div class="flex flex-wrap gap-2.5">
                            <button type="button" data-open-dialog="dlg-optional"
                                    class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto transition hover:bg-fondo">
                                <x-icon name="plus" size="size-4" />
                                <span>Añadir entregable opcional</span>
                            </button>
                            <button type="button" data-open-dialog="dlg-approval"
                                    class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover">
                                <x-icon name="check-circle" size="size-4" />
                                <span>Registrar aprobación</span>
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Qué falta para avanzar (FR-017). --}}
                @if($isCurrent)
                    <div role="status" class="mt-4 rounded-tarjeta border border-borde bg-superficie p-4 text-texto">
                        @if(count($missing) > 0)
                            <div class="flex items-start gap-2.5">
                                <x-icon name="clock" size="size-5" class="mt-0.5 text-primario" />
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold">
                                        Te faltan {{ count($missing) }} de {{ count($mandatory) }} entregables obligatorios para avanzar
                                    </p>
                                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-texto-secundario">
                                        @foreach ($missing as $item)
                                            <li>{{ $item['name'] }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @else
                            <div class="flex items-start gap-2.5 text-salud-verde">
                                <x-icon name="check-circle" size="size-5" class="mt-0.5" />
                                <div>
                                    <p class="font-semibold">Ya puedes registrar la aprobación para avanzar</p>
                                    <p class="mt-0.5 text-sm text-texto-secundario">Todos los entregables obligatorios de esta fase están completos.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                @elseif($phaseState === 'completed')
                    <div class="mt-4 flex items-center gap-2 rounded-tarjeta border border-borde bg-superficie p-4 font-semibold text-texto">
                        <x-icon name="check-circle" size="size-5" class="text-salud-verde" />
                        <span>Fase completada: solo lectura</span>
                    </div>
                @else
                    <div class="mt-4 flex items-center gap-2 rounded-tarjeta border border-borde bg-superficie p-4 font-semibold text-texto">
                        <x-icon name="lock" size="size-5" class="text-texto-secundario" />
                        <span>Bloqueada hasta aprobar {{ $previous?->label() }}</span>
                    </div>
                @endif

                <div class="mt-5 overflow-hidden rounded-tarjeta border border-borde bg-superficie text-texto">
                    <x-deliverable-table :project="$project" :phase="$phase" :deliverables="$deliverables"
                                         :people="$people" :editable="$editable" />
                </div>
            </section>
        </div>

        {{-- Historial de aprobaciones, rechazos y retrocesos de esta fase (FR-011, FR-006a). --}}
        <section aria-labelledby="historial-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5">
            <h2 id="historial-titulo" class="text-lg font-bold text-texto">Historial de la fase</h2>

            @if(count($transitions) === 0)
                <p class="mt-2 text-sm text-texto-secundario">Todavía no hay decisiones registradas en esta fase.</p>
            @else
                <ol class="mt-4 space-y-4 border-l-2 border-borde pl-5">
                    @foreach ($transitions as $transition)
                        @php
                            $from = \App\Enums\Phase::tryFrom($transition['from_phase'] ?? '');
                            $to = \App\Enums\Phase::tryFrom($transition['to_phase'] ?? '');
                            $recorder = $people[$transition['recorded_by'] ?? ''] ?? null;
                            $approvedOn = \App\Models\Project::toCarbon($transition['approved_on'] ?? null);
                            $recordedAt = \App\Models\Project::toCarbon($transition['recorded_at'] ?? null);
                            $type = $transition['type'] ?? '';
                            $badgeClass = $typeStyles[$type] ?? 'border-borde bg-fondo text-texto';
                        @endphp
                        <li class="relative rounded-tarjeta border border-borde bg-fondo/40 p-4">
                            <span class="absolute -left-[27px] top-5 size-3 rounded-full border-2 border-superficie bg-primario" aria-hidden="true"></span>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                    {{ $typeLabels[$type] ?? $type }}
                                </span>
                                <p class="text-sm font-semibold text-texto">
                                    {{ $from?->label() }}
                                    @if($to && $to !== $from)
                                        <span aria-hidden="true">→</span><span class="sr-only">a</span> {{ $to->label() }}
                                    @endif
                                </p>
                            </div>
                            @if(! empty($transition['approver']))
                                <p class="mt-2 text-sm text-texto">
                                    Decisión de <strong>{{ $transition['approver']['name'] }}</strong> ({{ $transition['approver']['role'] }})
                                    @if($approvedOn) el <time class="font-mono text-xs" datetime="{{ $approvedOn->toDateString() }}">{{ $approvedOn->format('d/m/Y') }}</time>@endif
                                </p>
                            @endif
                            @if(! empty($transition['comment']))
                                <p class="mt-1 text-sm text-texto-secundario">{{ $transition['comment'] }}</p>
                            @endif
                            <p class="mt-2 text-xs text-texto-secundario">
                                Registrado por {{ $recorder?->name ?? 'usuario eliminado' }}
                                @if($recordedAt) el <time class="font-mono" datetime="{{ $recordedAt->toIso8601String() }}">{{ $recordedAt->format('d/m/Y H:i') }}</time>@endif
                            </p>
                            @if(! empty($transition['attachment']))
                                <a href="{{ route('phases.attachment', [$project, $transition['id']]) }}"
                                   class="mt-2 inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-primario underline">
                                    <x-icon name="paperclip" size="size-4" />
                                    <span>Descargar adjunto ({{ $transition['attachment']['original_name'] ?? 'archivo' }})</span>
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    @if($editable)
        @include('projects.partials.approval-dialog', ['project' => $project, 'activeStakeholders' => $activeStakeholders])
        @include('projects.partials.optional-dialog', ['project' => $project, 'phase' => $phase, 'domains' => $domains])
    @endif
    @can('retreat', $project)
        @include('projects.partials.retreat-dialog', ['project' => $project])
    @endcan
    @can('changeStatus', $project)
        @include('projects.partials.status-dialog', ['project' => $project, 'statuses' => $statuses])
    @endcan
@endsection
