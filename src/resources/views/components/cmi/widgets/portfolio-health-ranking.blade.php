@props(['widget', 'portfolioBsc'])

@php
    $nextOrder = $portfolioBsc->sortDirection === 'best_first' ? 'critical_first' : 'best_first';
    $toggleLabel = $portfolioBsc->sortDirection === 'best_first' ? 'Ver más críticos primero' : 'Ver mejor salud primero';
@endphp

<section aria-labelledby="widget-{{ $widget->id }}"
         class="{{ $widget->gridSpanClasses() }} rounded-tarjeta border border-borde bg-superficie p-5">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-borde/80 pb-3">
        <div>
            <h2 id="widget-{{ $widget->id }}" class="text-base font-bold text-texto">
                {{ $widget->title }}
            </h2>
            <p class="mt-0.5 text-xs text-texto-secundario">
                Puntaje compuesto (0 a 100) combinando semáforo operativo y KPIs evaluables del Balanced Scorecard.
            </p>
        </div>

        <a href="{{ route('scorecards.portfolio', array_merge(request()->query(), ['orden' => $nextOrder])) }}"
           class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-borde bg-fondo px-4 py-2 text-xs font-semibold text-texto no-underline transition hover:bg-primario-suave hover:text-primario">
            <span>{{ $toggleLabel }}</span>
        </a>
    </div>

    @if ($portfolioBsc->ranking === [])
        <div class="mt-4 rounded-xl bg-fondo p-4 text-sm text-texto-secundario">
            <p>No hay proyectos que coincidan con los filtros activos para construir el ranking.</p>
            @if ($portfolioBsc->filters !== [])
                <a href="{{ route('scorecards.portfolio') }}"
                   class="mt-3 inline-flex min-h-11 items-center rounded-full border border-borde bg-superficie px-4 text-xs font-semibold text-texto no-underline hover:bg-primario-suave hover:text-primario">
                    Limpiar filtros
                </a>
            @endif
        </div>
    @else
        <div role="region"
             tabindex="0"
             aria-label="Tabla de ranking de salud de los proyectos"
             class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[780px] text-left text-sm">
                <caption class="sr-only">Ranking de proyectos ordenado por puntaje compuesto de salud del Balanced Scorecard</caption>
                <thead class="border-b border-borde text-xs uppercase tracking-wide text-texto-secundario">
                    <tr>
                        <th scope="col" class="pb-3 pr-3 font-semibold">#</th>
                        <th scope="col" class="pb-3 pr-3 font-semibold">Proyecto</th>
                        <th scope="col" class="pb-3 pr-3 font-semibold">Fase</th>
                        <th scope="col" class="pb-3 pr-3 font-semibold">Gerente</th>
                        <th scope="col" class="pb-3 pr-3 font-semibold">Puntaje</th>
                        <th scope="col" class="pb-3 pr-3 font-semibold">Salud</th>
                        <th scope="col" class="pb-3 pr-3 font-semibold">KPIs (Verde / Ámbar / Rojo)</th>
                        <th scope="col" class="pb-3 pr-3 font-semibold">CPI</th>
                        <th scope="col" class="pb-3 font-semibold">SPI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-borde/70">
                    @foreach ($portfolioBsc->ranking as $row)
                        <tr>
                            <td class="py-3 pr-3 font-mono text-xs font-bold text-primario">#{{ $row->rank }}</td>
                            <th scope="row" class="py-3 pr-3 font-semibold text-texto">
                                <a href="{{ route('projects.scorecard', $row->scorecard->project) }}"
                                   class="text-texto underline decoration-primario/40 underline-offset-2 hover:text-primario">
                                    {{ $row->scorecard->project->name }}
                                </a>
                            </th>
                            <td class="py-3 pr-3 text-xs text-texto-secundario">{{ $row->scorecard->currentPhase->label() }}</td>
                            <td class="py-3 pr-3 text-xs text-texto">{{ $row->scorecard->manager?->name ?? 'Sin gerente' }}</td>
                            <td class="py-3 pr-3 font-mono font-bold text-texto">{{ number_format($row->healthScore, 1, '.', '') }}</td>
                            <td class="py-3 pr-3">
                                <x-cmi.health-badge :health="$row->scorecard->health" />
                            </td>
                            <td class="py-3 pr-3 font-mono text-xs text-texto-secundario">
                                <span aria-hidden="true">{{ $row->kpiCounts['green'] }} / {{ $row->kpiCounts['amber'] }} / {{ $row->kpiCounts['red'] }}</span>
                                <span class="sr-only">{{ $row->kpiCounts['green'] }} en verde, {{ $row->kpiCounts['amber'] }} en ámbar, {{ $row->kpiCounts['red'] }} en rojo</span>
                            </td>
                            <td class="py-3 pr-3 font-mono text-xs text-texto">
                                {{ $row->cpi !== null ? number_format($row->cpi, 2, '.', '') : '-' }}
                            </td>
                            <td class="py-3 font-mono text-xs text-texto">
                                {{ $row->spi !== null ? number_format($row->spi, 2, '.', '') : '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
