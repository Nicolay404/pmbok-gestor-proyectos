<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>CMI Proyecto · {{ $bsc->base->project->name }}</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10px; color: #1f1b2e; margin: 16px; }
        h1 { font-size: 16px; margin: 0 0 4px 0; color: #4c1d95; }
        h2 { font-size: 12px; margin: 14px 0 6px 0; color: #4c1d95; border-bottom: 1px solid #d8b4fe; padding-bottom: 3px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta td { padding: 4px 8px; background: #f8f5ff; border: 1px solid #e9d5ff; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th { background: #ede9fe; color: #3b0764; font-weight: bold; text-align: left; padding: 5px 6px; border: 1px solid #d8b4fe; }
        table.data td { padding: 5px 6px; border: 1px solid #e5e7eb; vertical-align: top; }
        .badge-green { color: #065f46; font-weight: bold; }
        .badge-amber { color: #92400e; font-weight: bold; }
        .badge-red { color: #991b1b; font-weight: bold; }
        .badge-muted { color: #6b7280; }
        .small { font-size: 8.5px; color: #5e5873; }
    </style>
</head>
<body>
    @php
        $filterLabels = [
            'corte' => 'Corte',
            'desde' => 'Desde',
            'hasta' => 'Hasta',
            'perspectiva' => 'Perspectiva',
        ];
    @endphp
    <h1>Cuadro de Mando Integral (Balanced Scorecard) · {{ $bsc->base->project->name }}</h1>
    <p class="small">
        Emitido el {{ $generatedAt }} · Fecha de corte: {{ $bsc->cutOffDate }}
        @if ($bsc->filters !== [])
            · Filtros activos:
            @foreach ($bsc->filters as $k => $v)
                {{ $filterLabels[$k] ?? $k }}: {{ $v }}@if (! $loop->last), @endif
            @endforeach
        @endif
    </p>

    <table class="meta">
        <thead>
            <tr>
                <th scope="col">Gerente</th>
                <th scope="col">Fase actual</th>
                <th scope="col">Salud general</th>
                <th scope="col">Índice compuesto CMI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $bsc->base->manager?->name ?? 'Sin gerente asignado' }}</td>
                <td>{{ $bsc->base->currentPhase->label() }} ({{ $bsc->base->daysInCurrentPhase }} días)</td>
                <td>{{ $bsc->base->health->label() }}</td>
                <td>{{ number_format($bsc->healthScore, 1, '.', '') }} / 100</td>
            </tr>
        </tbody>
    </table>

    @foreach ($visiblePerspectives as $perspective)
        <h2>Perspectiva: {{ $perspective->label() }} (PMBOK 7: {{ $perspective->pmbokDomains() }})</h2>
        <table class="data">
            <thead>
                <tr>
                    <th scope="col" style="width: 24%;">Indicador</th>
                    <th scope="col" style="width: 12%;">Valor</th>
                    <th scope="col" style="width: 10%;">Meta</th>
                    <th scope="col" style="width: 18%;">Umbrales</th>
                    <th scope="col" style="width: 10%;">Semáforo</th>
                    <th scope="col" style="width: 26%;">Fórmula y detalle</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bsc->metricsFor($perspective) as $metric)
                    @php
                        $badgeClass = match ($metric->status?->value) {
                            'green' => 'badge-green',
                            'amber' => 'badge-amber',
                            'red' => 'badge-red',
                            default => 'badge-muted',
                        };
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $metric->name }}</strong>
                            <div class="small">{{ $metric->source }}</div>
                        </td>
                        <td><strong>{{ $metric->formattedValue }}</strong></td>
                        <td>{{ $metric->formattedTarget() }}</td>
                        <td class="small">{{ $metric->formattedThresholds() }}</td>
                        <td class="{{ $badgeClass }}">{{ $metric->statusLabel() }}</td>
                        <td class="small">
                            {{ $metric->formula }}
                            @if (! empty($metric->auxiliary['detail']))
                                <br>{{ $metric->auxiliary['detail'] }}
                            @elseif ($metric->missingReason)
                                <br>{{ $metric->missingReason }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    @if ($showTrends && $trendDates !== [])
        <h2>Tendencias históricas ({{ count($trendDates) }} fecha(s))</h2>
        <table class="data">
            <thead>
                <tr>
                    <th scope="col">Indicador</th>
                    @foreach ($trendDates as $date)
                        <th scope="col">{{ $date }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($visibleMetrics as $metric)
                    @php
                        $byDate = [];
                        foreach ($metric->trend as $point) {
                            $byDate[$point['date']] = $point['value'];
                        }
                    @endphp
                    <tr>
                        <td>{{ $metric->name }}</td>
                        @foreach ($trendDates as $date)
                            <td>{{ array_key_exists($date, $byDate) ? \App\Data\KpiMetric::formatNumber($byDate[$date], $metric->unit) : '-' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
