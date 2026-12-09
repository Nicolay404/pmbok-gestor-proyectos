@props(['widget', 'portfolio'])

@php
    $chartId = 'chart-portfolio-manager';
    $labels = array_map(static fn (array $row): string => $row['name'], $portfolio->byManager);
    $counts = array_map(static fn (array $row): int => $row['count'], $portfolio->byManager);

    $summaryParts = array_map(
        static fn (array $row): string => $row['name'].': '.$row['count'],
        $portfolio->byManager,
    );

    $chartConfig = [
        'type' => 'bar',
        'indexAxis' => 'y',
        'showLegend' => false,
        'data' => [
            'labels' => $labels,
            'datasets' => [[
                'label' => 'Proyectos asignados',
                'data' => $counts,
                'backgroundColor' => '#6D28D9',
                'borderRadius' => 8,
                'maxBarThickness' => 28,
            ]],
        ],
    ];
@endphp

<x-cmi.widget-card :widget="$widget" subtitle="Carga de proyectos asignados por gerente">
    @if ($portfolio->byManager === [])
        <p class="rounded-xl bg-fondo px-4 py-6 text-center text-sm text-texto-secundario">
            Aún no hay proyectos asignados a gerentes.
        </p>
    @else
        <figure>
            <div class="relative h-56 w-full">
                <canvas
                    data-cmi-chart="{{ $chartId }}"
                    aria-label="Distribución de proyectos por gerente"
                    aria-describedby="{{ $chartId }}-summary"
                >Distribución de proyectos por gerente: {{ implode(', ', $summaryParts) }}</canvas>
                <script id="{{ $chartId }}" type="application/json">@json($chartConfig)</script>
            </div>
            <figcaption id="{{ $chartId }}-summary" class="mt-2 text-xs text-texto-secundario">
                Resumen por gerente: {{ implode(', ', $summaryParts) }}.
            </figcaption>
        </figure>

        <div role="region" tabindex="0" aria-label="Tabla de distribución por gerente" class="table-region mt-4">
            <table class="w-full border-collapse text-left text-xs">
                <caption class="sr-only">Cantidad de proyectos asignados y alertas activas por gerente</caption>
                <thead>
                    <tr class="border-b border-borde text-texto-secundario">
                        <th scope="col" class="py-2 pr-3 font-semibold">Gerente</th>
                        <th scope="col" class="py-2 pr-3 text-right font-semibold">Proyectos</th>
                        <th scope="col" class="py-2 text-right font-semibold">Con alertas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-borde">
                    @foreach ($portfolio->byManager as $row)
                        @php($alertCount = $row['critical'] + $row['warning'])
                        <tr>
                            <th scope="row" class="py-2 pr-3 font-medium text-texto">
                                {{ $row['name'] }}
                                @if (! $row['active'])
                                    <span class="ml-1 text-xs font-semibold text-salud-rojo">(desactivado)</span>
                                @endif
                            </th>
                            <td class="py-2 pr-3 text-right font-mono font-semibold text-texto">{{ $row['count'] }}</td>
                            <td class="py-2 text-right font-mono font-semibold {{ $alertCount > 0 ? 'text-salud-ambar' : 'text-texto-secundario' }}">
                                {{ $alertCount }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-cmi.widget-card>
