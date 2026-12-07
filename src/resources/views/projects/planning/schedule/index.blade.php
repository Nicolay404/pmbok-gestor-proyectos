@extends('layouts.app')

@php
    $canEdit = auth()->user()->can('editBaselines', [\App\Models\ProjectPlan::class, $project]);
    $statusSetting = $statuses[$project->status->value];
    $frozen = $plan !== null && ! $plan->isOpen();
    $editable = $canEdit && ! $frozen;
    $version = $plan?->version ?? 0;
    $allWarnings = collect($rows)->flatMap(fn (array $row): array => $warnings[$row['id']] ?? [])->values();
    $action = 'inline-flex min-h-11 items-center gap-1 rounded-full border border-borde bg-superficie px-3 text-xs font-medium text-texto hover:bg-fondo';
    $primary = 'inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover';
    $pill = 'inline-flex min-h-9 items-center gap-1.5 rounded-full px-3.5 text-sm no-underline transition';
@endphp

@section('titulo', $project->name.' | Cronograma')
@section('migas', 'Portafolio / '.$project->name.' / Planificación / Cronograma')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @if($editable)
            <button type="button" data-open-dialog="dlg-activity-new" class="{{ $primary }}">
                <x-icon name="plus" size="size-4" /><span>Añadir actividad</span>
            </button>
            <button type="button" data-open-dialog="dlg-activity-new-milestone" class="{{ $action }}">
                <x-icon name="diamond" size="size-4" /><span>Añadir hito</span>
            </button>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="planning" />
        <x-planning-nav :project="$project" active="schedule" />

        @unless($project->status->allowsWork())
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p><strong>Proyecto {{ $statusSetting->label }}:</strong> el cronograma está en solo lectura.</p>
            </div>
        @endunless

        @if($frozen)
            <div class="flex items-start gap-3 rounded-tarjeta border border-primario bg-primario-suave/40 p-4 text-sm text-texto">
                <x-icon name="lock" size="size-5" class="mt-0.5 text-primario" />
                <p><strong>Línea base de cronograma {{ $plan->status->label() }}:</strong> los cambios se tramitan como solicitud de cambio.</p>
            </div>
        @endif

        <section aria-labelledby="cronograma-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 id="cronograma-titulo" class="text-xl font-bold text-texto">Cronograma con hitos</h2>
                    <p class="mt-1 max-w-prose text-sm text-texto-secundario">
                        {{ $plan?->approach?->value === 'agile' ? 'Las actividades representan iteraciones y los hitos, entregas.' : 'Actividades con sus fechas y dependencias de fin a inicio, e hitos sin duración.' }}
                    </p>
                </div>
                <nav aria-label="Forma de ver el cronograma" class="inline-flex rounded-full border border-borde bg-superficie p-1">
                    @foreach (['gantt' => ['Gantt', 'calendar'], 'tabla' => ['Tabla', 'clipboard']] as $key => [$label, $icon])
                        <a href="{{ route('schedule.index', [$project, 'vista' => $key]) }}"
                           @if($view === $key) aria-current="page" @endif
                           class="{{ $pill }} {{ $view === $key ? 'bg-primario-suave font-semibold text-primario' : 'font-medium text-texto-secundario hover:text-texto' }}">
                            <x-icon :name="$icon" size="size-4" /><span>{{ $label }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            @if($rows === [])
                <p class="mt-6 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-8 text-center text-sm text-texto-secundario">
                    Todavía no hay actividades. Crea las actividades del proyecto con sus fechas y marca los puntos de control como hitos.
                </p>
            @else
                <div class="mt-6">
                    @if($view === 'gantt')
                        <x-gantt-chart :gantt="$gantt" :project="$project" :editable="$editable" />
                    @else
                        @include('projects.planning.schedule.partials.table')
                    @endif
                </div>
            @endif
        </section>

        @if($allWarnings->isNotEmpty())
            <section aria-labelledby="avisos-titulo" class="rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-5">
                <h2 id="avisos-titulo" class="flex items-center gap-2 text-base font-bold text-salud-ambar">
                    <x-icon name="alert-triangle" size="size-5" /><span>Avisos ({{ $allWarnings->count() }})</span>
                </h2>
                <p class="mt-1 text-sm text-texto-secundario">No impiden guardar; revísalos antes de aprobar la planificación.</p>
                <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-texto">
                    @foreach ($allWarnings as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    @if($editable)
        @include('projects.planning.schedule.partials.activity-dialog', ['mode' => 'new', 'milestone' => false, 'activity' => null, 'dialogId' => 'dlg-activity-new', 'open' => false])
        @include('projects.planning.schedule.partials.activity-dialog', ['mode' => 'new', 'milestone' => true, 'activity' => null, 'dialogId' => 'dlg-activity-new-milestone', 'open' => false])
        @if($editing !== null)
            @include('projects.planning.schedule.partials.activity-dialog', ['mode' => 'edit', 'milestone' => $editing['is_milestone'], 'activity' => $editing, 'dialogId' => 'dlg-activity-edit', 'open' => true])
        @endif
    @endif
@endsection
