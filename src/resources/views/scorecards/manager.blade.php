@extends('layouts.app')

@section('titulo', 'Mis cuadros de mando')
@section('migas', 'Inicio / Cuadro de mando')
@section('encabezado', 'Mis cuadros de mando')

@section('acciones')
    <a href="{{ route('projects.index') }}"
       class="inline-flex min-h-11 items-center gap-2 rounded-full border border-texto-secundario bg-superficie px-4 py-2 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
        <x-icon name="folder" size="size-4" />
        <span>Mis proyectos</span>
    </a>
@endsection

@section('contenido')
    @if ($scorecards === [])
        <section aria-labelledby="sin-proyectos-cmi" class="rounded-tarjeta border border-borde bg-superficie p-8 text-center">
            <h2 id="sin-proyectos-cmi" class="text-lg font-bold text-texto">Aún no tienes proyectos asignados</h2>
            <p class="mt-2 text-sm text-texto-secundario">
                Cuando la PMO te asigne un proyecto, verás aquí su semáforo de salud, fase actual, días en fase y avance de entregables.
            </p>
            <div class="mt-5">
                <a href="{{ route('projects.index') }}"
                   class="inline-flex min-h-11 items-center gap-2 rounded-full bg-primario px-5 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover">
                    <x-icon name="folder" size="size-4" />
                    <span>Ir a mis proyectos</span>
                </a>
            </div>
        </section>
    @else
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ($scorecards as $item)
                <article class="flex flex-col justify-between rounded-tarjeta border border-borde bg-superficie p-5">
                    <div>
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <span class="inline-flex items-center rounded-full border px-3 py-0.5 text-xs font-semibold {{ $item->currentPhase->surfaceClasses() }}">
                                {{ $item->currentPhase->label() }}
                            </span>
                            <x-cmi.health-badge :health="$item->health" />
                        </div>

                        <h2 class="mt-3 text-lg font-bold text-texto">
                            {{ $item->project->name }}
                        </h2>

                        <dl class="mt-4 grid grid-cols-3 gap-3 rounded-xl bg-fondo p-3 text-center">
                            <div>
                                <dt class="text-xs font-medium text-texto-secundario">Días en fase</dt>
                                <dd class="mt-0.5 font-mono text-lg font-bold text-texto">{{ $item->daysInCurrentPhase }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-texto-secundario">Obligatorios</dt>
                                <dd class="mt-0.5 font-mono text-lg font-bold text-texto">{{ $item->mandatoryCompleted }}/{{ $item->mandatoryTotal }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-texto-secundario">Ciclo</dt>
                                <dd class="mt-0.5 font-mono text-lg font-bold text-primario">{{ $item->lifecycleProgressPercent }}%</dd>
                            </div>
                        </dl>

                        @if ($item->alerts !== [])
                            <p class="mt-3 text-xs text-texto-secundario">
                                {{ $item->alerts[0]->message }}
                            </p>
                        @endif
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-borde pt-4">
                        <x-status-badge :setting="$item->statusSetting" />
                        <a href="{{ route('projects.scorecard', $item->project) }}"
                           class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-4 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover">
                            <x-icon name="bar-chart" size="size-4" />
                            <span>Ver CMI del proyecto<span class="sr-only">: {{ $item->project->name }}</span></span>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
