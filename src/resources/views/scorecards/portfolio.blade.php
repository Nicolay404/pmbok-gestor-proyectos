@extends('layouts.app')

@section('titulo', 'Cuadro de mando del portafolio')
@section('migas', 'Inicio / Cuadro de mando')
@section('encabezado', 'Cuadro de mando del portafolio')

@section('acciones')
    @if (Route::has('scorecards.portfolio.export.pdf'))
        <a href="{{ route('scorecards.portfolio.export.pdf', request()->query()) }}"
           class="inline-flex min-h-11 items-center gap-2 rounded-full border border-borde bg-superficie px-4 py-2 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
            <x-icon name="file-text" size="size-4" />
            <span>Exportar PDF</span>
        </a>
    @endif
    @if (Route::has('scorecards.portfolio.export.excel'))
        <a href="{{ route('scorecards.portfolio.export.excel', request()->query()) }}"
           class="inline-flex min-h-11 items-center gap-2 rounded-full border border-borde bg-superficie px-4 py-2 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
            <x-icon name="clipboard" size="size-4" />
            <span>Exportar Excel</span>
        </a>
    @endif
    @if (Route::has('cmi-settings.index'))
        <a href="{{ route('cmi-settings.index') }}"
           class="inline-flex min-h-11 items-center gap-2 rounded-full border border-borde bg-superficie px-4 py-2 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
            <x-icon name="sliders" size="size-4" />
            <span>Metas y umbrales</span>
        </a>
    @endif
    <a href="{{ route('projects.index') }}"
       class="inline-flex min-h-11 items-center gap-2 rounded-full border border-texto-secundario bg-superficie px-4 py-2 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
        <x-icon name="folder" size="size-4" />
        <span>Ver portafolio</span>
    </a>
@endsection

@section('contenido')
    @if (session('status'))
        <output class="mb-6 block rounded-tarjeta border border-salud-verde/30 bg-salud-verde-fondo px-5 py-3 text-sm font-medium text-salud-verde">
            {{ session('status') }}
        </output>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-tarjeta border border-salud-rojo/30 bg-salud-rojo-fondo px-5 py-3 text-sm text-salud-rojo">
            <p class="font-semibold">Revisa los parámetros de consulta del portafolio:</p>
            <ul class="mt-1 list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section aria-labelledby="filtros-portafolio-bsc" class="mb-6 rounded-tarjeta border border-borde bg-superficie px-5 py-4">
        <h2 id="filtros-portafolio-bsc" class="sr-only">Filtros del cuadro de mando del portafolio</h2>
        <form method="GET" action="{{ route('scorecards.portfolio') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="pf-salud" class="block text-xs font-medium text-texto-secundario">Salud</label>
                <select id="pf-salud" name="salud" class="mt-1 min-h-11 rounded-xl border border-borde bg-fondo px-3 py-2 text-sm text-texto">
                    <option value="">Todas</option>
                    @foreach ($healthOptions as $option)
                        <option value="{{ $option->value }}" @selected(request('salud') === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="pf-fase" class="block text-xs font-medium text-texto-secundario">Fase</label>
                <select id="pf-fase" name="fase" class="mt-1 min-h-11 rounded-xl border border-borde bg-fondo px-3 py-2 text-sm text-texto">
                    <option value="">Todas las fases</option>
                    @foreach ($phases as $phase)
                        <option value="{{ $phase->value }}" @selected(request('fase') === $phase->value)>{{ $phase->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="pf-gerente" class="block text-xs font-medium text-texto-secundario">Gerente</label>
                <select id="pf-gerente" name="gerente" class="mt-1 min-h-11 rounded-xl border border-borde bg-fondo px-3 py-2 text-sm text-texto">
                    <option value="">Todos los gerentes</option>
                    @foreach ($portfolioBsc->managers as $manager)
                        <option value="{{ $manager['id'] }}" @selected(request('gerente') === $manager['id'])>{{ $manager['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="pf-corte" class="block text-xs font-medium text-texto-secundario">Fecha de corte</label>
                <input id="pf-corte"
                       name="corte"
                       type="date"
                       max="{{ now()->toDateString() }}"
                       value="{{ request('corte', $portfolioBsc->cutOffDate) }}"
                       class="mt-1 min-h-11 rounded-xl border border-borde bg-fondo px-3 py-2 text-sm text-texto">
            </div>
            <div>
                <label for="pf-orden" class="block text-xs font-medium text-texto-secundario">Orden del ranking</label>
                <select id="pf-orden" name="orden" class="mt-1 min-h-11 rounded-xl border border-borde bg-fondo px-3 py-2 text-sm text-texto">
                    <option value="best_first" @selected($portfolioBsc->sortDirection === 'best_first')>Mejor salud primero</option>
                    <option value="critical_first" @selected($portfolioBsc->sortDirection === 'critical_first')>Más críticos primero</option>
                </select>
            </div>
            <button type="submit"
                    class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white transition hover:bg-primario-hover">
                Filtrar
            </button>
            @if (request()->hasAny(['salud', 'fase', 'gerente', 'corte', 'orden', 'vista']))
                <a href="{{ route('scorecards.portfolio') }}"
                   class="inline-flex min-h-11 items-center rounded-full border border-borde px-4 py-2 text-sm font-medium text-texto no-underline hover:bg-fondo">
                    Limpiar
                </a>
            @endif
        </form>
    </section>

    @if (isset($layoutData))
        @include('scorecards.partials.saved-views-bar', [
            'scope' => 'portfolio',
            'baseUrl' => route('scorecards.portfolio'),
            'layoutData' => $layoutData,
            'currentFilters' => $portfolioBsc->filters,
        ])
        @include('scorecards.partials.personalization-drawer', [
            'scope' => 'portfolio',
            'layoutData' => $layoutData,
            'returnUrl' => request()->fullUrl(),
        ])
    @endif

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($widgets as $widget)
            <x-dynamic-component
                :component="$widget->component"
                :widget="$widget"
                :portfolio="$portfolio"
                :portfolio-bsc="$portfolioBsc"
                :phases="$phases"
                :health-options="$healthOptions"
            />
        @endforeach
    </div>
@endsection
