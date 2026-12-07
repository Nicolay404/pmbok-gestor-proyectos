@extends('layouts.app')

@php
    $canEdit = auth()->user()->can('editBaselines', [\App\Models\ProjectPlan::class, $project]);
    $statusSetting = $statuses[$project->status->value];
    $frozen = $plan !== null && ! $plan->isOpen();
    $editable = $canEdit && ! $frozen;
    $afterPlanning = $project->current_phase->value !== 'initiation' && $project->current_phase !== \App\Enums\Phase::Planning;
@endphp

@section('titulo', $project->name.' | Planificación')
@section('migas', 'Portafolio / '.$project->name.' / Planificación')
@section('encabezado', $project->name)

@section('acciones')
    <div class="flex flex-wrap items-center gap-2.5">
        <x-status-badge :setting="$statusSetting" />
        @if($editable)
            <button type="button" data-open-dialog="dlg-approach"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover">
                <x-icon name="pencil" size="size-4" />
                <span>{{ $plan?->approach ? 'Cambiar el enfoque' : 'Elegir el enfoque' }}</span>
            </button>
        @endif
    </div>
@endsection

@section('contenido')
    <div class="space-y-6">
        <x-project-nav :project="$project" active="planning" />
        <x-planning-nav :project="$project" active="summary" />

        @unless($project->status->allowsWork())
            <div role="status" class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
                <x-icon name="lock" size="size-5" class="mt-0.5" />
                <p><strong>Proyecto {{ $statusSetting->label }}:</strong> la planificación está en solo lectura.</p>
            </div>
        @endunless

        @if($frozen)
            <div class="flex items-start gap-3 rounded-tarjeta border border-primario bg-primario-suave/40 p-4 text-sm text-texto">
                <x-icon name="lock" size="size-5" class="mt-0.5 text-primario" />
                <p><strong>Planificación {{ $plan->status->label() }}:</strong> las líneas base de alcance, cronograma y costo no se editan directamente; los cambios se tramitan como solicitud de cambio.</p>
            </div>
        @endif

        <section aria-labelledby="enfoque-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="enfoque-titulo" class="text-xl font-bold text-texto">Enfoque de desarrollo</h2>

            @if($plan?->approach)
                <p class="mt-3 inline-flex items-center gap-2 rounded-full border border-primario bg-primario-suave px-3 py-1 text-sm font-semibold text-primario">
                    <x-icon name="check-circle" size="size-4" /><span>{{ $plan->approach->label() }}</span>
                </p>
                <p class="mt-2 max-w-prose text-sm text-texto-secundario">{{ $plan->approach->description() }}</p>
                <p class="mt-3 max-w-prose whitespace-pre-line text-sm text-texto"><span class="font-semibold">Justificación:</span> {{ $plan->approach_rationale }}</p>
            @else
                <div class="mt-4 rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-6 text-center">
                    <x-icon name="clipboard" size="size-8" class="mx-auto text-texto-secundario" />
                    <p class="mt-3 font-semibold text-texto">Todavía no elegiste el enfoque</p>
                    <p class="mt-1 text-sm text-texto-secundario">Es la primera decisión de la planificación: define si el alcance se describe con una EDT, con un backlog o con ambos.</p>
                    @if($editable)
                        <button type="button" data-open-dialog="dlg-approach"
                                class="mt-4 inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white transition hover:bg-primario-hover">
                            <x-icon name="pencil" size="size-4" />
                            <span>Elegir el enfoque</span>
                        </button>
                    @endif
                </div>
            @endif
        </section>

        <section aria-labelledby="entregables-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="entregables-titulo" class="text-xl font-bold text-texto">Entregables de la fase</h2>
            <p class="mt-1 max-w-prose text-sm text-texto-secundario">
                Se completan solos desde su artefacto cuando este cumple su condición. Los que aún no tienen artefacto se completan a mano en la pestaña de la fase.
            </p>

            <ul class="mt-4 divide-y divide-borde rounded-tarjeta border border-borde">
                @foreach ($deliverables as $item)
                    @php
                        $done = ($item['status'] ?? 'pending') === 'completed';
                        $artifact = $artifacts[$item['key'] ?? ''] ?? null;
                        $hasLink = $artifact !== null && Route::has($artifact[0]);
                    @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="flex items-center gap-2.5">
                            <x-icon :name="$done ? 'check-circle' : 'clock'" size="size-5" class="{{ $done ? 'text-salud-verde' : 'text-texto-secundario' }}" />
                            <div>
                                <p class="font-medium text-texto">{{ $item['name'] }}</p>
                                <p class="text-xs text-texto-secundario">
                                    <span class="font-semibold">{{ $done ? 'Completo' : 'Pendiente' }}</span>
                                    @if($artifact === null)
                                        · se completa a mano por ahora
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if($hasLink)
                            <a href="{{ route($artifact[0], $project) }}"
                               class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-texto-secundario bg-superficie px-4 text-xs font-medium text-texto no-underline transition hover:bg-fondo">
                                {{ $artifact[1] }}<span class="sr-only">: {{ $item['name'] }}</span>
                                <x-icon name="chevron-right" size="size-3.5" />
                            </a>
                        @elseif($artifact === null)
                            <a href="{{ route('projects.phase', [$project, 'planning']) }}"
                               class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-borde bg-superficie px-4 text-xs font-medium text-texto no-underline transition hover:bg-fondo">
                                Ir a la fase<span class="sr-only">: {{ $item['name'] }}</span>
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        <section aria-labelledby="lineas-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 sm:p-6">
            <h2 id="lineas-titulo" class="text-xl font-bold text-texto">Líneas base</h2>

            @if($plan?->isFrozen())
                <p class="mt-2 inline-flex items-center gap-2 text-sm font-semibold text-texto">
                    <x-icon name="lock" size="size-4" /><span>Congeladas, versión {{ $plan->baseline_version }}</span>
                    @if($plan->frozen_at)
                        <span class="font-normal text-texto-secundario">el <time datetime="{{ $plan->frozen_at->toDateString() }}">{{ $plan->frozen_at->format('d/m/Y') }}</time></span>
                    @endif
                </p>
            @elseif($plan === null && $afterPlanning)
                <p class="mt-2 inline-flex items-center gap-2 text-sm text-texto-secundario">
                    <x-icon name="alert-triangle" size="size-4" /><span>Sin línea base registrada</span>
                </p>
            @else
                <p class="mt-2 inline-flex items-center gap-2 text-sm font-semibold text-texto">
                    <x-icon name="clock" size="size-4" /><span>Abiertas</span>
                </p>
                <p class="mt-1 max-w-prose text-sm text-texto-secundario">
                    Las líneas base de alcance, cronograma y costo se congelan al registrar la aprobación favorable del paso a Ejecución.
                </p>
            @endif
        </section>
    </div>

    @if($editable)
        @include('projects.planning.partials.approach-dialog', ['project' => $project, 'plan' => $plan, 'approaches' => $approaches])
    @endif
@endsection
