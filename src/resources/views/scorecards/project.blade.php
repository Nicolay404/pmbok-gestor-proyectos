@extends('layouts.app')

@section('titulo', 'CMI · '.$scorecard->project->name)
@section('migas', 'Cuadro de mando / '.$scorecard->project->name)
@section('encabezado', $scorecard->project->name)

@section('acciones')
    <a href="{{ route('projects.phase', [$scorecard->project, $scorecard->currentPhase->value]) }}"
       class="inline-flex min-h-11 items-center gap-2 rounded-full border border-texto-secundario bg-superficie px-4 py-2 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
        <x-icon name="folder" size="size-4" />
        <span>Ir a la fase actual</span>
    </a>
    @if (auth()->user()?->isSuperadmin() && Route::has('scorecards.portfolio'))
        <a href="{{ route('scorecards.portfolio') }}"
           class="inline-flex min-h-11 items-center gap-2 rounded-full bg-primario px-4 py-2 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover">
            <x-icon name="bar-chart" size="size-4" />
            <span>CMI del portafolio</span>
        </a>
    @endif
@endsection

@section('contenido')
    <x-project-nav :project="$scorecard->project" active="scorecard" class="mb-6" />

    <section aria-labelledby="contexto-proyecto" class="mb-6 overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
        <h2 id="contexto-proyecto" class="sr-only">Contexto del proyecto</h2>
        <dl class="grid gap-4 bg-gradient-to-r from-primario-suave/45 via-superficie to-superficie px-5 py-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-medium text-texto-secundario">Gerente responsable</dt>
                <dd class="mt-0.5 font-semibold text-texto">
                    {{ $scorecard->manager?->name ?? 'Sin gerente asignado' }}
                    @if ($scorecard->manager && ! $scorecard->manager->isActive())
                        <span class="text-xs font-normal text-salud-rojo">(desactivado)</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-texto-secundario">Ventana planificada</dt>
                <dd class="mt-0.5 font-mono text-xs font-medium text-texto">
                    {{ $scorecard->project->planned_start?->format('d/m/Y') ?? 'Sin definir' }}
                    a
                    {{ $scorecard->project->planned_end?->format('d/m/Y') ?? 'Sin definir' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-texto-secundario">Acta de constitución</dt>
                <dd class="mt-0.5 font-medium text-texto">
                    @if ($scorecard->charterSummary !== null)
                        {{ $scorecard->charterSummary['status_label'] }}
                        @if ($scorecard->charterSummary['sponsor_name'])
                            <span class="block text-xs text-texto-secundario">Sponsor: {{ $scorecard->charterSummary['sponsor_name'] }}</span>
                        @endif
                    @else
                        <span class="text-texto-secundario">Sin redactar</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-texto-secundario">Presupuesto preliminar</dt>
                <dd class="mt-0.5 font-mono text-sm font-semibold text-texto">
                    {{ $scorecard->charterSummary['budget_formatted'] ?? 'Sin definir' }}
                </dd>
            </div>
        </dl>
    </section>

    <div class="anim-page-enter grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($widgets as $widget)
            <x-dynamic-component
                :component="$widget->component"
                :widget="$widget"
                :scorecard="$scorecard"
                :thresholds="$thresholds"
            />
        @endforeach
    </div>
@endsection
