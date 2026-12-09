@extends('layouts.app')

@section('titulo', 'CMI · '.$scorecard->project->name)
@section('migas', 'Cuadro de mando / '.$scorecard->project->name)
@section('encabezado', $scorecard->project->name)

@section('acciones')
    @if (Route::has('projects.scorecard.export.pdf'))
        <a href="{{ route('projects.scorecard.export.pdf', array_merge(['project' => $scorecard->project], request()->query())) }}"
           class="inline-flex min-h-11 items-center gap-2 rounded-full border border-borde bg-superficie px-4 py-2 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
            <x-icon name="file-text" size="size-4" />
            <span>Exportar PDF</span>
        </a>
    @endif
    @if (Route::has('projects.scorecard.export.excel'))
        <a href="{{ route('projects.scorecard.export.excel', array_merge(['project' => $scorecard->project], request()->query())) }}"
           class="inline-flex min-h-11 items-center gap-2 rounded-full border border-borde bg-superficie px-4 py-2 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
            <x-icon name="clipboard" size="size-4" />
            <span>Exportar Excel</span>
        </a>
    @endif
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

    @if (session('status'))
        <output class="mb-6 block rounded-tarjeta border border-salud-verde/30 bg-salud-verde-fondo px-5 py-3 text-sm font-medium text-salud-verde">
            {{ session('status') }}
        </output>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-tarjeta border border-salud-rojo/30 bg-salud-rojo-fondo px-5 py-3 text-sm text-salud-rojo">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section aria-labelledby="contexto-proyecto" class="mb-6 overflow-hidden rounded-tarjeta border border-borde bg-superficie shadow-2xs">
        <h2 id="contexto-proyecto" class="sr-only">Contexto del proyecto</h2>
        <dl class="grid gap-4 bg-gradient-to-r from-primario-suave/45 via-superficie to-superficie px-5 py-4 text-sm sm:grid-cols-2 lg:grid-cols-5">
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
            <div>
                <dt class="text-xs font-medium text-texto-secundario">Índice compuesto CMI</dt>
                <dd class="mt-0.5 font-mono text-base font-bold text-primario">
                    {{ number_format($bsc->healthScore, 1, '.', '') }} / 100
                    <span class="block font-sans text-xs font-normal text-texto-secundario">
                        {{ $bsc->kpiCounts['green'] }} en curso · {{ $bsc->kpiCounts['amber'] }} en riesgo · {{ $bsc->kpiCounts['red'] }} críticos
                    </span>
                </dd>
            </div>
        </dl>
    </section>

    <section aria-labelledby="filtros-cmi-proyecto" class="mb-6 rounded-tarjeta border border-borde bg-superficie px-5 py-4">
        <h2 id="filtros-cmi-proyecto" class="sr-only">Filtros del cuadro de mando del proyecto</h2>
        <form method="GET" action="{{ route('projects.scorecard', $scorecard->project) }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="filtro-corte" class="block text-xs font-medium text-texto-secundario">Fecha de corte</label>
                <input id="filtro-corte"
                       name="corte"
                       type="date"
                       max="{{ now()->toDateString() }}"
                       value="{{ request('corte', $bsc->cutOffDate) }}"
                       class="mt-1 min-h-11 rounded-xl border border-borde bg-fondo px-3 py-2 text-sm text-texto">
            </div>
            <div>
                <label for="filtro-desde" class="block text-xs font-medium text-texto-secundario">Tendencia desde</label>
                <input id="filtro-desde"
                       name="desde"
                       type="date"
                       max="{{ now()->toDateString() }}"
                       value="{{ request('desde') }}"
                       class="mt-1 min-h-11 rounded-xl border border-borde bg-fondo px-3 py-2 text-sm text-texto">
            </div>
            <div>
                <label for="filtro-hasta" class="block text-xs font-medium text-texto-secundario">Tendencia hasta</label>
                <input id="filtro-hasta"
                       name="hasta"
                       type="date"
                       max="{{ now()->toDateString() }}"
                       value="{{ request('hasta') }}"
                       class="mt-1 min-h-11 rounded-xl border border-borde bg-fondo px-3 py-2 text-sm text-texto">
            </div>
            <div>
                <label for="filtro-perspectiva" class="block text-xs font-medium text-texto-secundario">Perspectiva</label>
                <select id="filtro-perspectiva"
                        name="perspectiva"
                        class="mt-1 min-h-11 rounded-xl border border-borde bg-fondo px-3 py-2 text-sm text-texto">
                    <option value="">Todas las perspectivas</option>
                    @foreach ($perspectives as $perspective)
                        <option value="{{ $perspective->value }}" @selected(request('perspectiva') === $perspective->value)>
                            {{ $perspective->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit"
                    class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white transition hover:bg-primario-hover">
                Aplicar
            </button>
            @if (request()->hasAny(['corte', 'desde', 'hasta', 'perspectiva', 'vista']))
                <a href="{{ route('projects.scorecard', $scorecard->project) }}"
                   class="inline-flex min-h-11 items-center rounded-full border border-borde px-4 py-2 text-sm font-medium text-texto no-underline hover:bg-fondo">
                    Limpiar filtros
                </a>
            @endif
        </form>
    </section>

    @if (isset($layoutData))
        @include('scorecards.partials.saved-views-bar', [
            'scope' => 'project',
            'baseUrl' => route('projects.scorecard', $scorecard->project),
            'layoutData' => $layoutData,
            'currentFilters' => $bsc->filters,
        ])
        @include('scorecards.partials.personalization-drawer', [
            'scope' => 'project',
            'layoutData' => $layoutData,
            'returnUrl' => request()->fullUrl(),
        ])
    @endif

    <div class="anim-page-enter grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($widgets as $widget)
            <x-dynamic-component
                :component="$widget->component"
                :widget="$widget"
                :scorecard="$scorecard"
                :bsc="$bsc"
                :thresholds="$thresholds"
                :active-stakeholders="$activeStakeholders"
                :team-members="$teamMembers"
                :can-record-measurements="$canRecordMeasurements"
            />
        @endforeach
    </div>
@endsection
