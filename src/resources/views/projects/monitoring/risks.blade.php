@extends('layouts.app')

@php
    $statusSetting = $statuses[$project->status->value];
@endphp

@section('titulo', $project->name.' | Seguimiento de riesgos')
@section('migas', 'Portafolio / '.$project->name.' / Seguimiento / Riesgos')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        <a href="{{ route('risks.index', $project) }}"
           class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-4 text-sm font-medium text-texto no-underline hover:bg-fondo">
            Ver registro en Planificación
        </a>
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="monitoring" />
        <x-monitoring-nav :project="$project" active="risks" />

        <section aria-labelledby="riesgos-resumen-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="riesgos-resumen-titulo" class="text-xl font-bold text-texto">Seguimiento de riesgos del proyecto</h2>
            <p class="mt-1 text-sm text-texto-secundario">
                Reutiliza el registro de riesgos de Planificación para actualizar estado, disparadores y riesgos materializados.
            </p>

            <div class="mt-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <div class="rounded-xl border border-borde bg-fondo/40 p-3">
                    <p class="text-xs text-texto-secundario">Total</p>
                    <p class="font-mono text-lg font-bold text-texto">{{ $summary['total'] }}</p>
                </div>
                @foreach ($riskStatuses as $st)
                    <div class="rounded-xl border border-borde bg-fondo/40 p-3">
                        <p class="text-xs text-texto-secundario">{{ $st->label() }}</p>
                        <p class="font-mono text-lg font-bold text-texto">{{ $summary['by_status'][$st->value] ?? 0 }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        @if($risks->isEmpty())
            <section class="rounded-tarjeta border border-dashed border-borde bg-fondo/50 p-8 text-center">
                <p class="text-base font-semibold text-texto">No hay riesgos registrados en Planificación.</p>
                <p class="mt-1 text-sm text-texto-secundario">Registra los riesgos iniciales en la pestaña de Planificación para darles seguimiento aquí.</p>
            </section>
        @else
            <div class="space-y-4">
                @foreach ($risks as $risk)
                    @php($currentStatus = $risk->trackingStatus())
                    <article class="rounded-tarjeta border border-borde bg-superficie p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-texto">{{ $risk->description }}</h3>
                                <p class="mt-1 text-xs text-texto-secundario">
                                    Categoría: <strong>{{ $risk->category_name }}</strong>,
                                    Severidad: <strong class="font-mono text-texto">{{ $risk->severity }}</strong> ({{ $risk->level->label() }}),
                                    Responsable: <strong>{{ $risk->owner['name'] ?? 'Sin asignar' }}</strong>
                                </p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold {{ $currentStatus->badgeClasses() }}">
                                <x-icon :name="$currentStatus->icon()" size="size-3.5" />
                                <span>{{ $currentStatus->label() }}</span>
                            </span>
                        </div>

                        <dl class="mt-3 grid gap-3 rounded-xl bg-fondo/40 p-3.5 text-xs sm:grid-cols-2">
                            <div>
                                <dt class="font-semibold text-texto">Plan de respuesta ({{ $risk->response_strategy->label() }})</dt>
                                <dd class="mt-0.5 text-texto-secundario">{{ $risk->response_plan }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-texto">Disparadores observados</dt>
                                <dd class="mt-0.5 text-texto-secundario">{{ $risk->triggers ?? 'Sin disparadores registrados.' }}</dd>
                            </div>
                        </dl>

                        @if($currentStatus === \App\Enums\RiskStatus::Materialized || $risk->materialized_on !== null)
                            <div class="mt-3 rounded-xl border border-salud-rojo bg-salud-rojo-fondo p-3.5 text-xs text-salud-rojo">
                                <p class="font-bold">
                                    Riesgo materializado el <time class="font-mono">{{ $risk->materialized_on?->format('d/m/Y') ?? 'N/D' }}</time>
                                </p>
                                @if($risk->materialization_notes)
                                    <p class="mt-1">{{ $risk->materialization_notes }}</p>
                                @endif
                            </div>
                        @endif

                        @if($canManage)
                            <details class="mt-4 rounded-xl border border-borde bg-fondo/30 p-3.5">
                                <summary class="cursor-pointer text-sm font-semibold text-primario">Registrar actualización de seguimiento</summary>
                                <form method="POST" action="{{ route('risk-tracking.store', [$project, $risk]) }}" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                    @csrf
                                    <div>
                                        <label for="st-{{ $risk->id }}" class="block text-xs font-semibold text-texto">Estado *</label>
                                        <select id="st-{{ $risk->id }}" name="status" required class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm">
                                            @foreach ($riskStatuses as $st)
                                                <option value="{{ $st->value }}" @selected($currentStatus === $st)>{{ $st->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="prob-{{ $risk->id }}" class="block text-xs font-semibold text-texto">Probabilidad (1 a 5)</label>
                                        <input id="prob-{{ $risk->id }}" type="number" min="1" max="5" name="probability" value="{{ $risk->probability }}"
                                               class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label for="imp-{{ $risk->id }}" class="block text-xs font-semibold text-texto">Impacto (1 a 5)</label>
                                        <input id="imp-{{ $risk->id }}" type="number" min="1" max="5" name="impact" value="{{ $risk->impact }}"
                                               class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label for="mat-date-{{ $risk->id }}" class="block text-xs font-semibold text-texto">Fecha materialización (si aplica)</label>
                                        <input id="mat-date-{{ $risk->id }}" type="date" name="materialized_on" value="{{ $risk->materialized_on?->toDateString() }}"
                                               class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 font-mono text-sm" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="trig-{{ $risk->id }}" class="block text-xs font-semibold text-texto">Disparadores</label>
                                        <input id="trig-{{ $risk->id }}" type="text" name="triggers" value="{{ $risk->triggers }}" maxlength="1000"
                                               class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="note-{{ $risk->id }}" class="block text-xs font-semibold text-texto">Nota de seguimiento *</label>
                                        <input id="note-{{ $risk->id }}" type="text" name="note" required maxlength="1000"
                                               class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm" />
                                    </div>
                                    <div class="sm:col-span-2 lg:col-span-3">
                                        <label for="mat-note-{{ $risk->id }}" class="block text-xs font-semibold text-texto">Notas de materialización (obligatorio si pasa a Materializado)</label>
                                        <input id="mat-note-{{ $risk->id }}" type="text" name="materialization_notes" value="{{ $risk->materialization_notes }}" maxlength="2000"
                                               class="mt-1 block min-h-11 w-full rounded-xl border border-texto-secundario bg-superficie px-3 py-2 text-sm" />
                                    </div>
                                    <div class="flex items-end">
                                        <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-full bg-primario px-4 text-sm font-semibold text-white hover:bg-primario-hover">
                                            Guardar revisión
                                        </button>
                                    </div>
                                </form>
                            </details>
                        @endif

                        @if($risk->followupHistory() !== [])
                            <div class="mt-4 border-t border-borde pt-3">
                                <p class="text-xs font-semibold text-texto-secundario">Historial de seguimientos ({{ count($risk->followupHistory()) }})</p>
                                <ul class="mt-2 space-y-1.5 text-xs text-texto-secundario">
                                    @foreach (array_reverse($risk->followupHistory()) as $entry)
                                        <li>
                                            <span class="font-mono text-texto">{{ \App\Models\Project::toCarbon($entry['recorded_at'] ?? null)?->format('d/m/Y H:i') }}</span>:
                                            <strong class="text-texto">{{ \App\Enums\RiskStatus::tryFrom((string) ($entry['new_status'] ?? ''))?->label() ?? $entry['new_status'] }}</strong>
                                            ({{ $entry['recorded_by_name'] ?? 'Gerente' }}) : {{ $entry['note'] ?? '' }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
