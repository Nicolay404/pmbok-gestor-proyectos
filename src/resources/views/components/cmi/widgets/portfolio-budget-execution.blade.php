@props(['widget', 'portfolioBsc'])

@php
    $summary = $portfolioBsc->budgetSummary;
    $labels = array_map(static fn ($row): string => $row->scorecard->project->name, $portfolioBsc->ranking);
    $plannedValues = array_map(static fn ($row): float => round($row->plannedBudgetCents / 100, 2), $portfolioBsc->ranking);
    $executedValues = array_map(static fn ($row): float => round($row->executedBudgetCents / 100, 2), $portfolioBsc->ranking);

    $budgetChartPayload = [
        'type' => 'bar',
        'showLegend' => true,
        'precision' => 0,
        'data' => [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Presupuesto planificado ($)',
                    'data' => $plannedValues,
                    'backgroundColor' => '#7C3AED',
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Presupuesto ejecutado ($)',
                    'data' => $executedValues,
                    'backgroundColor' => '#14B8A6',
                    'borderRadius' => 6,
                ],
            ],
        ],
    ];
    $budgetChartId = 'portfolio-budget-chart';
@endphp

<section aria-labelledby="widget-{{ $widget->id }}"
         class="{{ $widget->gridSpanClasses() }} rounded-tarjeta border border-borde bg-superficie p-5">
    <div class="border-b border-borde/80 pb-3">
        <h2 id="widget-{{ $widget->id }}" class="text-base font-bold text-texto">
            {{ $widget->title }}
        </h2>
        <p class="mt-0.5 text-xs text-texto-secundario">
            Cobertura presupuestaria: {{ $summary['baseline_count'] }} proyecto(s) con línea base congelada, {{ $summary['preliminary_count'] }} con plan/acta preliminar y {{ $summary['without_budget_count'] }} sin definir.
        </p>
    </div>

    <dl class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl bg-fondo p-4">
            <dt class="text-xs font-medium text-texto-secundario">Presupuesto total del portafolio</dt>
            <dd class="mt-1 font-mono text-xl font-bold text-texto">{{ \App\Data\CharterData::formatBudget($summary['planned_total_cents']) }}</dd>
        </div>
        <div class="rounded-xl bg-fondo p-4">
            <dt class="text-xs font-medium text-texto-secundario">Presupuesto ejecutado (AC)</dt>
            <dd class="mt-1 font-mono text-xl font-bold text-primario">{{ \App\Data\CharterData::formatBudget($summary['executed_total_cents']) }}</dd>
        </div>
        <div class="rounded-xl bg-fondo p-4">
            <dt class="text-xs font-medium text-texto-secundario">Saldo restante</dt>
            <dd class="mt-1 font-mono text-xl font-bold {{ $summary['remaining_cents'] < 0 ? 'text-salud-rojo' : 'text-texto' }}">
                {{ ($summary['remaining_cents'] < 0 ? '-' : '').\App\Data\CharterData::formatBudget(abs($summary['remaining_cents'])) }}
            </dd>
        </div>
        <div class="rounded-xl bg-fondo p-4">
            <dt class="text-xs font-medium text-texto-secundario">Porcentaje ejecutado</dt>
            <dd class="mt-1 font-mono text-xl font-bold text-texto">
                {{ $summary['execution_percent'] !== null ? number_format($summary['execution_percent'], 1, '.', '').' %' : 'Sin datos' }}
            </dd>
        </div>
    </dl>

    @if ($portfolioBsc->ranking !== [])
        <div class="mt-5 h-64 w-full">
            <canvas data-cmi-chart="{{ $budgetChartId }}"
                    role="img"
                    aria-label="Comparación entre presupuesto planificado y ejecutado por proyecto"></canvas>
            <script type="application/json" id="{{ $budgetChartId }}">@json($budgetChartPayload)</script>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-xs">
                <thead class="border-b border-borde text-texto-secundario">
                    <tr>
                        <th scope="col" class="pb-2 pr-3 font-semibold">Proyecto</th>
                        <th scope="col" class="pb-2 pr-3 font-semibold">Origen</th>
                        <th scope="col" class="pb-2 pr-3 font-semibold">Planificado</th>
                        <th scope="col" class="pb-2 pr-3 font-semibold">Ejecutado</th>
                        <th scope="col" class="pb-2 font-semibold">% ejecución</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-borde/60">
                    @foreach ($portfolioBsc->ranking as $row)
                        <tr>
                            <th scope="row" class="py-2 pr-3 font-medium text-texto">{{ $row->scorecard->project->name }}</th>
                            <td class="py-2 pr-3 text-texto-secundario">{{ $row->budgetSourceLabel() }}</td>
                            <td class="py-2 pr-3 font-mono text-texto">{{ \App\Data\CharterData::formatBudget($row->plannedBudgetCents) }}</td>
                            <td class="py-2 pr-3 font-mono text-primario">{{ \App\Data\CharterData::formatBudget($row->executedBudgetCents) }}</td>
                            <td class="py-2 font-mono text-texto">{{ $row->executionPercent !== null ? number_format($row->executionPercent, 1, '.', '').' %' : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
