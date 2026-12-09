@props(['widget', 'bsc', 'canRecordMeasurements' => false])

@php
    $evmMetrics = array_filter([
        'cpi' => $bsc->allMetrics['cpi'] ?? null,
        'spi' => $bsc->allMetrics['spi'] ?? null,
    ]);

    $allDates = [];
    foreach ($bsc->allMetrics as $metric) {
        foreach ($metric->trend as $point) {
            $allDates[$point['date']] = true;
        }
    }
    $dates = array_keys($allDates);
    sort($dates);

    $seriesFor = static function (\App\Data\KpiMetric $metric, array $dates): array {
        $map = [];
        foreach ($metric->trend as $point) {
            $map[$point['date']] = $point['value'];
        }

        return array_map(static fn (string $date): ?float => $map[$date] ?? null, $dates);
    };

    $chartPayload = [
        'type' => 'line',
        'showLegend' => true,
        'beginAtZero' => false,
        'precision' => 2,
        'data' => [
            'labels' => $dates,
            'datasets' => array_values(array_map(
                static fn (\App\Data\KpiMetric $metric, string $color): array => [
                    'label' => $metric->name,
                    'data' => $seriesFor($metric, $dates),
                    'borderColor' => $color,
                    'backgroundColor' => $color,
                    'tension' => 0.25,
                    'spanGaps' => true,
                ],
                array_values($evmMetrics),
                ['#6D28D9', '#0F766E'],
            )),
        ],
    ];
    $chartId = 'cmi-trend-chart-'.$bsc->base->project->getProjectId();
    $trendSummaryParts = [];
    foreach ($evmMetrics as $metric) {
        $trendSummaryParts[] = $metric->name.': '.$metric->formattedValue;
    }
    $trendSummaryText = count($dates).' fecha(s) registradas hasta '.$bsc->cutOffDate
        .($trendSummaryParts !== [] ? '. Últimos valores: '.implode('; ', $trendSummaryParts).'.' : '.');
@endphp

<section aria-labelledby="widget-{{ $widget->id }}"
         class="{{ $widget->gridSpanClasses() }} rounded-tarjeta border border-borde bg-superficie p-5">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-borde/80 pb-4">
        <div>
            <h2 id="widget-{{ $widget->id }}" class="text-base font-bold text-texto">
                {{ $widget->title }}
            </h2>
            <p class="mt-1 text-xs text-texto-secundario">
                Evolución cronológica construida exclusivamente con cortes reales (EVM y CMI) hasta {{ $bsc->cutOffDate }}.
            </p>
        </div>

        @if ($canRecordMeasurements)
            <form method="POST"
                  action="{{ route('projects.scorecard.snapshots.store', $bsc->base->project) }}"
                  class="flex flex-wrap items-end gap-2">
                @csrf
                <div>
                    <label for="snapshot-cutoff" class="block text-xs font-medium text-texto-secundario">Fecha de corte</label>
                    <input id="snapshot-cutoff"
                           name="cut_off_date"
                           type="date"
                           max="{{ now()->toDateString() }}"
                           value="{{ old('cut_off_date', $bsc->cutOffDate) }}"
                           required
                           @error('cut_off_date') aria-invalid="true" aria-describedby="snapshot-cutoff-error" @enderror
                           class="mt-1 min-h-11 rounded-xl border border-borde bg-fondo px-3 py-1.5 text-sm text-texto">
                    @error('cut_off_date')
                        <p id="snapshot-cutoff-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="snapshot-note" class="block text-xs font-medium text-texto-secundario">Nota del corte (opcional)</label>
                    <input id="snapshot-note"
                           name="note"
                           type="text"
                           maxlength="300"
                           placeholder="Ej. Cierre sprint 2"
                           value="{{ old('note') }}"
                           @error('note') aria-invalid="true" aria-describedby="snapshot-note-error" @enderror
                           class="mt-1 min-h-11 rounded-xl border border-borde bg-fondo px-3 py-1.5 text-sm text-texto">
                    @error('note')
                        <p id="snapshot-note-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-4 py-2 text-sm font-semibold text-white transition hover:bg-primario-hover">
                    <x-icon name="plus" size="size-4" />
                    <span>Registrar corte CMI</span>
                </button>
            </form>
        @endif
    </div>

    @if ($dates === [])
        <div class="mt-4 rounded-xl bg-fondo p-4 text-sm text-texto-secundario">
            <p>
                Todavía no existen cortes históricos en el rango seleccionado. Registra un corte de valor ganado o un corte de CMI para construir la tendencia en el tiempo.
            </p>
            @if (request()->hasAny(['desde', 'hasta']))
                <a href="{{ route('projects.scorecard', $bsc->base->project) }}"
                   class="mt-3 inline-flex min-h-11 items-center rounded-full border border-borde bg-superficie px-4 text-xs font-semibold text-texto no-underline hover:bg-primario-suave hover:text-primario">
                    Quitar filtros de fechas
                </a>
            @endif
        </div>
    @else
        <figure class="mt-4">
            <div class="h-64 w-full">
                <canvas data-cmi-chart="{{ $chartId }}"
                        aria-label="Tendencia histórica de CPI y SPI para {{ $bsc->base->project->name }}"
                        aria-describedby="{{ $chartId }}-summary">Tendencia histórica de CPI y SPI para {{ $bsc->base->project->name }}. {{ $trendSummaryText }}</canvas>
                <script type="application/json" id="{{ $chartId }}">@json($chartPayload)</script>
            </div>
            <figcaption id="{{ $chartId }}-summary" class="mt-2 text-xs text-texto-secundario">
                Resumen del gráfico: {{ $trendSummaryText }} Los valores completos por indicador están en la tabla inferior.
            </figcaption>
        </figure>

        <details class="mt-4 rounded-xl border border-borde/80 bg-fondo/50 p-4" open>
            <summary class="flex min-h-11 cursor-pointer items-center text-sm font-semibold text-texto">
                Tabla de datos históricos ({{ count($dates) }} fecha(s) registradas)
            </summary>
            <div role="region"
                 tabindex="0"
                 aria-label="Tabla de datos históricos de indicadores de {{ $bsc->base->project->name }}"
                 class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-xs">
                    <caption class="sr-only">Evolución histórica por fecha de corte de los indicadores del Balanced Scorecard</caption>
                    <thead class="border-b border-borde text-texto-secundario">
                        <tr>
                            <th scope="col" class="pb-2 pr-3 font-semibold">Indicador</th>
                            @foreach ($dates as $date)
                                <th scope="col" class="pb-2 px-2 font-mono font-semibold">{{ $date }}</th>
                            @endforeach
                            <th scope="col" class="pb-2 pl-2 font-semibold">Tendencia</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-borde/60">
                        @foreach ($bsc->allMetrics as $metric)
                            @php
                                $valuesByDate = [];
                                foreach ($metric->trend as $point) {
                                    $valuesByDate[$point['date']] = $point['value'];
                                }
                                $dirText = match ($metric->trendDirection()) {
                                    'improving' => 'Mejora',
                                    'worsening' => 'Empeora',
                                    'stable' => 'Estable',
                                    default => 'Sin serie suficiente',
                                };
                            @endphp
                            <tr>
                                <th scope="row" class="py-2 pr-3 font-medium text-texto">{{ $metric->name }}</th>
                                @foreach ($dates as $date)
                                    <td class="py-2 px-2 font-mono text-texto">
                                        {{ array_key_exists($date, $valuesByDate) ? \App\Data\KpiMetric::formatNumber($valuesByDate[$date], $metric->unit) : '-' }}
                                    </td>
                                @endforeach
                                <td class="py-2 pl-2 text-texto-secundario">{{ $dirText }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</section>
