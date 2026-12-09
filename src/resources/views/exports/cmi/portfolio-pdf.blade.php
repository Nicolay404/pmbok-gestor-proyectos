<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>CMI del portafolio</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10px; color: #1f1b2e; margin: 16px; }
        h1 { font-size: 16px; margin: 0 0 4px 0; color: #4c1d95; }
        h2 { font-size: 12px; margin: 14px 0 6px 0; color: #4c1d95; border-bottom: 1px solid #d8b4fe; padding-bottom: 3px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta td { padding: 5px 8px; background: #f8f5ff; border: 1px solid #e9d5ff; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th { background: #ede9fe; color: #3b0764; font-weight: bold; text-align: left; padding: 5px 6px; border: 1px solid #d8b4fe; }
        table.data td { padding: 5px 6px; border: 1px solid #e5e7eb; }
        .small { font-size: 8.5px; color: #5e5873; }
    </style>
</head>
<body>
    @php
        $filterLabels = [
            'salud' => 'Salud',
            'fase' => 'Fase',
            'gerente' => 'Gerente',
            'corte' => 'Corte',
            'orden' => 'Orden',
        ];
    @endphp
    <h1>Cuadro de Mando Integral del Portafolio</h1>
    <p class="small">
        Emitido el {{ $generatedAt }} · Fecha de corte: {{ $portfolioBsc->cutOffDate }}
        @if ($portfolioBsc->filters !== [])
            · Filtros activos:
            @foreach ($portfolioBsc->filters as $k => $v)
                {{ $filterLabels[$k] ?? $k }}: {{ $v }}@if (! $loop->last), @endif
            @endforeach
        @endif
    </p>

    <table class="meta">
        <thead>
            <tr>
                <th scope="col">Proyectos incluidos</th>
                <th scope="col">Presupuesto planificado</th>
                <th scope="col">Presupuesto ejecutado</th>
                <th scope="col">Ejecución</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ count($portfolioBsc->ranking) }}</td>
                <td>{{ \App\Data\CharterData::formatBudget($portfolioBsc->budgetSummary['planned_total_cents']) }}</td>
                <td>{{ \App\Data\CharterData::formatBudget($portfolioBsc->budgetSummary['executed_total_cents']) }}</td>
                <td>{{ $portfolioBsc->budgetSummary['execution_percent'] !== null ? number_format($portfolioBsc->budgetSummary['execution_percent'], 1, '.', '').' %' : 'Sin datos' }}</td>
            </tr>
        </tbody>
    </table>

    @if (in_array('portfolio_bsc_overview', $visibleWidgetIds, true))
        @php $ov = $portfolioBsc->perspectiveOverview; @endphp
        <h2>Indicadores generales del portafolio (4 perspectivas)</h2>
        <table class="data">
            <thead>
                <tr>
                    <th scope="col">Perspectiva</th>
                    <th scope="col">Indicadores consolidados</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Financiera</strong></td>
                    <td>CPI ponderado: {{ $ov['financial']['weighted_cpi'] ?? 'Sin datos' }} · CV% prom.: {{ $ov['financial']['avg_budget_deviation'] !== null ? $ov['financial']['avg_budget_deviation'].' %' : 'Sin datos' }} · EAC/BAC prom.: {{ $ov['financial']['eac_vs_bac'] !== null ? $ov['financial']['eac_vs_bac'].' %' : 'Sin datos' }}</td>
                </tr>
                <tr>
                    <td><strong>Cliente e interesados</strong></td>
                    <td>Entregables aceptados: {{ $ov['client_stakeholders']['accepted_deliverables_percent'] !== null ? $ov['client_stakeholders']['accepted_deliverables_percent'].' %' : 'Sin datos' }} · Satisfacción sponsor: {{ $ov['client_stakeholders']['avg_sponsor_satisfaction'] ?? 'Sin datos' }} · Incidentes abiertos: {{ $ov['client_stakeholders']['open_incidents_total'] }}</td>
                </tr>
                <tr>
                    <td><strong>Procesos internos</strong></td>
                    <td>SPI ponderado: {{ $ov['internal_processes']['weighted_spi'] ?? 'Sin datos' }} · Hitos cumplidos: {{ $ov['internal_processes']['milestones_percent'] !== null ? $ov['internal_processes']['milestones_percent'].' %' : 'Sin datos' }} · Cambios (aprob./rech.): {{ $ov['internal_processes']['approved_changes_total'] }}/{{ $ov['internal_processes']['rejected_changes_total'] }} · Riesgos altos abiertos: {{ $ov['internal_processes']['high_open_risks_total'] }}</td>
                </tr>
                <tr>
                    <td><strong>Aprendizaje y crecimiento</strong></td>
                    <td>Lecciones aprendidas: {{ $ov['learning_growth']['lessons_total'] }} · Capacitación prom.: {{ $ov['learning_growth']['avg_training_hours'] !== null ? $ov['learning_growth']['avg_training_hours'].' h' : 'Sin datos' }} · Rotación prom.: {{ $ov['learning_growth']['global_rotation_percent'] !== null ? $ov['learning_growth']['global_rotation_percent'].' %' : 'Sin datos' }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    @if (in_array('portfolio_health_ranking', $visibleWidgetIds, true))
        <h2>Ranking de salud de los proyectos</h2>
        <table class="data">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Proyecto</th>
                    <th scope="col">Fase</th>
                    <th scope="col">Gerente</th>
                    <th scope="col">Puntaje</th>
                    <th scope="col">Salud</th>
                    <th scope="col">KPIs (Verde / Ámbar / Rojo)</th>
                    <th scope="col">CPI</th>
                    <th scope="col">SPI</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($portfolioBsc->ranking as $row)
                    <tr>
                        <td>#{{ $row->rank }}</td>
                        <td>{{ $row->scorecard->project->name }}</td>
                        <td>{{ $row->scorecard->currentPhase->label() }}</td>
                        <td>{{ $row->scorecard->manager?->name ?? 'Sin gerente' }}</td>
                        <td>{{ number_format($row->healthScore, 1, '.', '') }}</td>
                        <td>{{ $row->scorecard->health->label() }}</td>
                        <td>{{ $row->kpiCounts['green'] }}/{{ $row->kpiCounts['amber'] }}/{{ $row->kpiCounts['red'] }}</td>
                        <td>{{ $row->cpi !== null ? number_format($row->cpi, 2, '.', '') : '-' }}</td>
                        <td>{{ $row->spi !== null ? number_format($row->spi, 2, '.', '') : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">No hay proyectos para los filtros seleccionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if (in_array('portfolio_budget_execution', $visibleWidgetIds, true))
        <h2>Presupuesto planificado frente a ejecutado por proyecto</h2>
        <table class="data">
            <thead>
                <tr>
                    <th scope="col">Proyecto</th>
                    <th scope="col">Origen presupuestario</th>
                    <th scope="col">Planificado</th>
                    <th scope="col">Ejecutado</th>
                    <th scope="col">% Ejecución</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($portfolioBsc->ranking as $row)
                    <tr>
                        <td>{{ $row->scorecard->project->name }}</td>
                        <td>{{ $row->budgetSourceLabel() }}</td>
                        <td>{{ \App\Data\CharterData::formatBudget($row->plannedBudgetCents) }}</td>
                        <td>{{ \App\Data\CharterData::formatBudget($row->executedBudgetCents) }}</td>
                        <td>{{ $row->executionPercent !== null ? number_format($row->executionPercent, 1, '.', '').' %' : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">Sin proyectos en el filtro actual.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif
</body>
</html>
