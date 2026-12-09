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
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-5 text-sm font-semibold text-white shadow-xs transition hover:bg-primario-hover active:scale-[0.985]">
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
            <div class="flex items-start gap-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-4 text-sm text-salud-ambar">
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

        <section aria-labelledby="enfoque-titulo" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-borde bg-gradient-to-r from-fase-planificacion-fondo/60 via-superficie to-superficie p-5 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-fase-planificacion-fondo text-fase-planificacion" aria-hidden="true">
                        <x-icon name="clipboard" size="size-5" />
                    </span>
                    <div>
                        <h2 id="enfoque-titulo" class="text-lg font-bold text-texto">Enfoque de desarrollo</h2>
                        <p class="text-xs text-texto-secundario">Define la estructura del alcance y la cadencia de entrega bajo PMBOK 7.</p>
                    </div>
                </div>
                @if($plan?->approach)
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-primario bg-primario-suave px-3 py-1 text-xs font-semibold text-primario">
                        <x-icon name="check-circle" size="size-3.5" /><span>{{ $plan->approach->label() }}</span>
                    </span>
                @endif
            </div>

            <div class="p-5 sm:p-6">
                @if($plan?->approach)
                    <p class="max-w-prose text-sm text-texto-secundario">{{ $plan->approach->description() }}</p>
                    <p class="mt-3 max-w-prose whitespace-pre-line rounded-xl border border-borde bg-fondo/50 p-3.5 text-sm text-texto">
                        <span class="font-semibold">Justificación:</span> {{ $plan->approach_rationale }}
                    </p>
                @else
                    <div class="rounded-tarjeta border border-dashed border-borde bg-fondo/40 p-6 text-center">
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
            </div>
        </section>

        <section aria-labelledby="entregables-titulo" class="overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
            <div class="border-b border-borde bg-fondo/50 px-5 py-4 sm:px-6">
                <h2 id="entregables-titulo" class="text-lg font-bold text-texto">Entregables de la fase</h2>
                <p class="mt-0.5 max-w-prose text-xs text-texto-secundario">
                    Se completan solos desde su artefacto cuando este cumple su condición. Los que aún no tienen artefacto se completan a mano en la pestaña de la fase.
                </p>
            </div>

            <ul class="divide-y divide-borde">
                @foreach ($deliverables as $item)
                    @php
                        $done = ($item['status'] ?? 'pending') === 'completed';
                        $artifact = $artifacts[$item['key'] ?? ''] ?? null;
                        $hasLink = $artifact !== null && Route::has($artifact[0]);
                    @endphp
                    <li class="anim-stagger flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-primario-suave/20 sm:px-6"
                        style="--stagger: {{ $loop->index }};">
                        <div class="flex items-center gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-xl {{ $done ? 'bg-salud-verde-fondo text-salud-verde' : 'bg-fondo text-texto-secundario' }}" aria-hidden="true">
                                <x-icon :name="$done ? 'check-circle' : 'clock'" size="size-4" />
                            </span>
                            <div>
                                <p class="font-semibold text-texto">{{ $item['name'] }}</p>
                                <p class="mt-0.5 flex items-center gap-1.5 text-xs text-texto-secundario">
                                    <span class="font-semibold {{ $done ? 'text-salud-verde' : 'text-texto-secundario' }}">{{ $done ? 'Completo' : 'Pendiente' }}</span>
                                    @if($artifact === null)
                                        <span>· se completa a mano por ahora</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if($hasLink)
                            <a href="{{ route($artifact[0], $project) }}"
                               class="inline-flex min-h-10 items-center gap-1.5 rounded-full border border-borde bg-superficie px-4 text-xs font-semibold text-primario no-underline transition hover:border-primario hover:bg-primario-suave/60">
                                {{ $artifact[1] }}<span class="sr-only">: {{ $item['name'] }}</span>
                                <x-icon name="chevron-right" size="size-3.5" />
                            </a>
                        @elseif($artifact === null)
                            <a href="{{ route('projects.phase', [$project, 'planning']) }}"
                               class="inline-flex min-h-10 items-center gap-1.5 rounded-full border border-borde bg-superficie px-4 text-xs font-medium text-texto no-underline transition hover:bg-fondo">
                                Ir a la fase<span class="sr-only">: {{ $item['name'] }}</span>
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        <section aria-labelledby="lineas-titulo" class="rounded-tarjeta border border-borde bg-superficie p-5 shadow-2xs sm:p-6">
            <h2 id="lineas-titulo" class="text-lg font-bold text-texto">Líneas base</h2>

            @if($plan?->isFrozen())
                <p class="mt-2 inline-flex items-center gap-2 rounded-full border border-primario/30 bg-primario-suave px-3.5 py-1 text-sm font-semibold text-primario">
                    <x-icon name="lock" size="size-4" /><span>Congeladas, versión {{ $plan->baseline_version }}</span>
                    @if($plan->frozen_at)
                        <span class="font-normal text-texto-secundario">el <time class="font-mono" datetime="{{ $plan->frozen_at->toDateString() }}">{{ $plan->frozen_at->format('d/m/Y') }}</time></span>
                    @endif
                </p>
            @elseif($plan === null && $afterPlanning)
                <p class="mt-2 inline-flex items-center gap-2 text-sm text-texto-secundario">
                    <x-icon name="alert-triangle" size="size-4" /><span>Sin línea base registrada</span>
                </p>
            @else
                <p class="mt-2 inline-flex items-center gap-2 rounded-full border border-borde bg-fondo px-3 py-1 text-xs font-semibold text-texto">
                    <x-icon name="clock" size="size-3.5" class="text-primario" /><span>Abiertas</span>
                </p>
                <p class="mt-2 max-w-prose text-sm text-texto-secundario">
                    Las líneas base de alcance, cronograma y costo se congelan al registrar la aprobación favorable del paso a Ejecución.
                </p>
            @endif
        </section>
    </div>

    @if($editable)
        @include('projects.planning.partials.approach-dialog', ['project' => $project, 'plan' => $plan, 'approaches' => $approaches])
    @endif
@endsection
