@props(['widget', 'portfolio'])

@php
    $chartId = 'chart-portfolio-phase';
    $phaseColors = [
        'initiation' => '#5B21B6',
        'planning' => '#1D4ED8',
        'execution' => '#9A3412',
        'monitoring_control' => '#047857',
        'closing' => '#4B5563',
    ];

    $labels = array_map(static fn (array $row): string => $row['phase']->label(), $portfolio->byPhase);
    $counts = array_map(static fn (array $row): int => $row['count'], $portfolio->byPhase);
    $colors = array_map(static fn (array $row): string => $phaseColors[$row['phase']->value] ?? '#6D28D9', $portfolio->byPhase);

    $summaryParts = array_map(
        static fn (array $row): string => $row['phase']->label().': '.$row['count'],
        $portfolio->byPhase,
    );

    $chartConfig = [
        'type' => 'bar',
        'showLegend' => false,
        'data' => [
            'labels' => $labels,
            'datasets' => [[
                'label' => 'Proyectos',
                'data' => $counts,
                'backgroundColor' => $colors,
                'borderRadius' => 8,
                'maxBarThickness' => 42,
            ]],
        ],
    ];
@endphp

<x-cmi.widget-card :widget="$widget" subtitle="Proyectos activos y cerrados por etapa del ciclo de vida PMBOK 7">
    <figure>
        <div class="relative h-56 w-full">
            <canvas
                data-cmi-chart="{{ $chartId }}"
                aria-label="Distribución de proyectos por fase"
                aria-describedby="{{ $chartId }}-summary"
            >Distribución de proyectos por fase: {{ implode(', ', $summaryParts) }}</canvas>
            <script id="{{ $chartId }}" type="application/json">@json($chartConfig)</script>
        </div>
        <figcaption id="{{ $chartId }}-summary" class="mt-2 text-xs text-texto-secundario">
            Resumen por fase: {{ implode(', ', $summaryParts) }}.
        </figcaption>
    </figure>

    <div role="region" tabindex="0" aria-label="Tabla de distribución por fase" class="table-region mt-4">
        <table class="w-full border-collapse text-left text-xs">
            <caption class="sr-only">Cantidad de proyectos por fase del ciclo de vida PMBOK 7</caption>
            <thead>
                <tr class="border-b border-borde text-texto-secundario">
                    <th scope="col" class="py-2 pr-3 font-semibold">Fase</th>
                    <th scope="col" class="py-2 text-right font-semibold">Proyectos</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-borde">
                @foreach ($portfolio->byPhase as $row)
                    <tr>
                        <th scope="row" class="py-2 pr-3 font-medium text-texto">
                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 {{ $row['phase']->surfaceClasses() }}">
                                {{ $row['phase']->label() }}
                            </span>
                        </th>
                        <td class="py-2 text-right font-mono font-semibold text-texto">{{ $row['count'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-cmi.widget-card>
