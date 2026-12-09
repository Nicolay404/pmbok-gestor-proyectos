<?php

namespace App\Services;

use App\Data\BalancedScorecardReport;
use App\Data\CharterData;
use App\Data\KpiMetric;
use App\Data\PortfolioBscReport;
use App\Enums\BscPerspective;
use App\Models\Project;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Genera exportaciones en PDF (DomPDF) y Excel `.xlsx` (OpenSpout) desde los mismos servicios de cálculo y resolución
 * de layout que alimentan las vistas web (spec 010, ADR-007, SC-003).
 */
class ScorecardExportService
{
    private const string XLSX_EXTENSION = '.xlsx';

    private const string NO_DATA_LABEL = 'Sin datos';

    public function __construct(
        private readonly BalancedScorecardService $bscService,
        private readonly PortfolioBscService $portfolioBscService,
        private readonly DashboardLayoutService $layoutService,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, string|null>  $filters
     */
    public function projectPdf(Project $project, array $filters, User $actor): Response
    {
        [$bsc, $visiblePerspectives, $visibleMetrics, $showTrends, $trendDates] = $this->resolveProjectExportContext($project, $filters, $actor);

        $pdf = Pdf::loadView('exports.cmi.project-pdf', [
            'bsc' => $bsc,
            'visiblePerspectives' => $visiblePerspectives,
            'visibleMetrics' => $visibleMetrics,
            'showTrends' => $showTrends,
            'trendDates' => $trendDates,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        $this->auditExport('pdf', 'project', $actor, $project, $bsc->filters);

        $filename = 'cmi-proyecto-'.Str::slug($project->name).'-'.$bsc->cutOffDate.'.pdf';

        return $pdf->download($filename);
    }

    /**
     * @param  array<string, string|null>  $filters
     */
    public function projectExcel(Project $project, array $filters, User $actor): BinaryFileResponse
    {
        $path = $this->buildProjectExcelFile($project, $filters, $actor);
        $cutOff = ! empty($filters['corte']) ? (string) $filters['corte'] : now()->toDateString();
        $filename = 'cmi-proyecto-'.Str::slug($project->name).'-'.$cutOff.self::XLSX_EXTENSION;

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Genera el archivo temporal `.xlsx` del CMI de proyecto (también utilizable en pruebas unitarias de lectura).
     *
     * @param  array<string, string|null>  $filters
     */
    public function buildProjectExcelFile(Project $project, array $filters, User $actor): string
    {
        [$bsc, $visiblePerspectives, $visibleMetrics, , $trendDates] = $this->resolveProjectExportContext($project, $filters, $actor);

        $tempPath = tempnam(sys_get_temp_dir(), 'cmi-proj-').self::XLSX_EXTENSION;
        $writer = new Writer;
        $writer->openToFile($tempPath);

        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Resumen y KPIs');

        $writer->addRow(Row::fromValues(['Cuadro de Mando Integral (Balanced Scorecard)', $project->name]));
        $writer->addRow(Row::fromValues(['Fecha de corte', $bsc->cutOffDate, 'Fase actual', $bsc->base->currentPhase->label(), 'Índice compuesto', $bsc->healthScore]));
        $writer->addRow(Row::fromValues(['Filtros activos', $this->formatFilters($bsc->filters)]));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues(['Perspectiva', 'Indicador', 'Valor', 'Valor numérico', 'Meta', 'Umbrales', 'Semáforo', 'Fórmula', 'Fuente']));

        foreach ($visiblePerspectives as $perspective) {
            foreach ($bsc->metricsFor($perspective) as $metric) {
                $writer->addRow(Row::fromValues([
                    $perspective->label(),
                    $metric->name,
                    $metric->formattedValue,
                    $metric->value ?? '',
                    $metric->formattedTarget(),
                    $metric->formattedThresholds(),
                    $metric->statusLabel(),
                    $metric->formula,
                    $metric->source,
                ]));
            }
        }

        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Tendencias históricas');
        $writer->addRow(Row::fromValues(array_merge(['Indicador'], $trendDates)));

        foreach ($visibleMetrics as $metric) {
            $byDate = [];
            foreach ($metric->trend as $point) {
                $byDate[$point['date']] = $point['value'];
            }
            $rowValues = [$metric->name];
            foreach ($trendDates as $date) {
                $rowValues[] = $byDate[$date] ?? '';
            }
            $writer->addRow(Row::fromValues($rowValues));
        }

        $writer->close();
        $this->auditExport('xlsx', 'project', $actor, $project, $bsc->filters);

        return $tempPath;
    }

    /**
     * @param  array<string, string|null>  $filters
     */
    public function portfolioPdf(array $filters, User $actor): Response
    {
        [$portfolioBsc, $visibleWidgetIds] = $this->resolvePortfolioExportContext($filters, $actor);

        $pdf = Pdf::loadView('exports.cmi.portfolio-pdf', [
            'portfolioBsc' => $portfolioBsc,
            'visibleWidgetIds' => $visibleWidgetIds,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        $this->auditExport('pdf', 'portfolio', $actor, null, $portfolioBsc->filters);

        return $pdf->download('cmi-portafolio-'.$portfolioBsc->cutOffDate.'.pdf');
    }

    /**
     * @param  array<string, string|null>  $filters
     */
    public function portfolioExcel(array $filters, User $actor): BinaryFileResponse
    {
        $path = $this->buildPortfolioExcelFile($filters, $actor);
        $cutOff = ! empty($filters['corte']) ? (string) $filters['corte'] : now()->toDateString();

        return response()->download($path, 'cmi-portafolio-'.$cutOff.self::XLSX_EXTENSION, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Genera el archivo temporal `.xlsx` del CMI de portafolio.
     *
     * @param  array<string, string|null>  $filters
     */
    public function buildPortfolioExcelFile(array $filters, User $actor): string
    {
        [$portfolioBsc] = $this->resolvePortfolioExportContext($filters, $actor);

        $tempPath = tempnam(sys_get_temp_dir(), 'cmi-port-').self::XLSX_EXTENSION;
        $writer = new Writer;
        $writer->openToFile($tempPath);

        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Resumen y perspectivas');
        $ov = $portfolioBsc->perspectiveOverview;
        $budget = $portfolioBsc->budgetSummary;
        $financial = BscPerspective::Financial->label();
        $client = BscPerspective::ClientStakeholders->label();
        $internal = BscPerspective::InternalProcesses->label();
        $learning = BscPerspective::LearningGrowth->label();

        $writer->addRow(Row::fromValues(['Cuadro de Mando Integral del Portafolio']));
        $writer->addRow(Row::fromValues(['Fecha de corte', $portfolioBsc->cutOffDate, 'Filtros activos', $this->formatFilters($portfolioBsc->filters)]));
        $writer->addRow(Row::fromValues(['Presupuesto planificado', CharterData::formatBudget($budget['planned_total_cents']), 'Presupuesto ejecutado', CharterData::formatBudget($budget['executed_total_cents']), '% Ejecución', $budget['execution_percent'] ?? self::NO_DATA_LABEL]));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues(['Perspectiva', 'Indicador consolidado', 'Valor']));
        $writer->addRow(Row::fromValues([$financial, 'CPI ponderado', $ov['financial']['weighted_cpi'] ?? self::NO_DATA_LABEL]));
        $writer->addRow(Row::fromValues([$financial, 'Desviación presupuesto CV% prom.', $ov['financial']['avg_budget_deviation'] ?? self::NO_DATA_LABEL]));
        $writer->addRow(Row::fromValues([$client, 'Entregables aceptados %', $ov['client_stakeholders']['accepted_deliverables_percent'] ?? self::NO_DATA_LABEL]));
        $writer->addRow(Row::fromValues([$client, 'Satisfacción promedio del sponsor', $ov['client_stakeholders']['avg_sponsor_satisfaction'] ?? self::NO_DATA_LABEL]));
        $writer->addRow(Row::fromValues([$client, 'Incidentes abiertos totales', $ov['client_stakeholders']['open_incidents_total']]));
        $writer->addRow(Row::fromValues([$internal, 'SPI ponderado', $ov['internal_processes']['weighted_spi'] ?? self::NO_DATA_LABEL]));
        $writer->addRow(Row::fromValues([$internal, 'Hitos cumplidos %', $ov['internal_processes']['milestones_percent'] ?? self::NO_DATA_LABEL]));
        $writer->addRow(Row::fromValues([$internal, 'Cambios aprobados / rechazados', $ov['internal_processes']['approved_changes_total'].' / '.$ov['internal_processes']['rejected_changes_total']]));
        $writer->addRow(Row::fromValues([$internal, 'Riesgos altos abiertos', $ov['internal_processes']['high_open_risks_total']]));
        $writer->addRow(Row::fromValues([$learning, 'Lecciones aprendidas totales', $ov['learning_growth']['lessons_total']]));
        $writer->addRow(Row::fromValues([$learning, 'Capacitación promedio (h/miembro)', $ov['learning_growth']['avg_training_hours'] ?? self::NO_DATA_LABEL]));
        $writer->addRow(Row::fromValues([$learning, 'Rotación promedio %', $ov['learning_growth']['global_rotation_percent'] ?? self::NO_DATA_LABEL]));

        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Ranking de salud');
        $writer->addRow(Row::fromValues(['Posición', 'Proyecto', 'Fase', 'Gerente', 'Puntaje', 'Salud', 'KPIs Verde', 'KPIs Ámbar', 'KPIs Rojo', 'CPI', 'SPI']));
        foreach ($portfolioBsc->ranking as $row) {
            $writer->addRow(Row::fromValues([
                $row->rank,
                $row->scorecard->project->name,
                $row->scorecard->currentPhase->label(),
                $row->scorecard->manager !== null ? $row->scorecard->manager->name : 'Sin gerente',
                $row->healthScore,
                $row->scorecard->health->label(),
                $row->kpiCounts['green'],
                $row->kpiCounts['amber'],
                $row->kpiCounts['red'],
                $row->cpi ?? '',
                $row->spi ?? '',
            ]));
        }

        $sheet3 = $writer->addNewSheetAndMakeItCurrent();
        $sheet3->setName('Presupuesto por proyecto');
        $writer->addRow(Row::fromValues(['Proyecto', 'Origen presupuestario', 'Planificado ($)', 'Ejecutado ($)', '% Ejecución']));
        foreach ($portfolioBsc->ranking as $row) {
            $writer->addRow(Row::fromValues([
                $row->scorecard->project->name,
                $row->budgetSourceLabel(),
                round($row->plannedBudgetCents / 100, 2),
                round($row->executedBudgetCents / 100, 2),
                $row->executionPercent ?? '',
            ]));
        }

        $writer->close();
        $this->auditExport('xlsx', 'portfolio', $actor, null, $portfolioBsc->filters);

        return $tempPath;
    }

    /**
     * @param  array<string, string|null>  $filters
     * @return array{0: BalancedScorecardReport, 1: list<BscPerspective>, 2: list<KpiMetric>, 3: bool, 4: list<string>}
     */
    private function resolveProjectExportContext(Project $project, array $filters, User $actor): array
    {
        $layoutData = $this->layoutService->resolve($actor, 'project', $filters['vista'] ?? null);
        $effectiveFilters = array_merge($layoutData['active_filters'], array_filter(
            $filters,
            static fn (?string $v, string $k): bool => $k !== 'vista' && $v !== null && $v !== '',
            ARRAY_FILTER_USE_BOTH,
        ));

        $bsc = $this->bscService->forProject($project, $effectiveFilters);
        $visibleIds = array_map(static fn ($w): string => $w->id, $layoutData['visible_definitions']);

        $visiblePerspectives = [];
        foreach (BscPerspective::ordered() as $perspective) {
            if ($bsc->perspectiveFilter !== null && $bsc->perspectiveFilter !== $perspective) {
                continue;
            }
            if (in_array($perspective->widgetId(), $visibleIds, true)) {
                $visiblePerspectives[] = $perspective;
            }
        }

        $visibleMetrics = [];
        $allDates = [];
        foreach ($visiblePerspectives as $perspective) {
            foreach ($bsc->metricsFor($perspective) as $metric) {
                $visibleMetrics[] = $metric;
                foreach ($metric->trend as $point) {
                    $allDates[$point['date']] = true;
                }
            }
        }
        $trendDates = array_keys($allDates);
        sort($trendDates);

        $showTrends = in_array('bsc_trends', $visibleIds, true);

        return [$bsc, $visiblePerspectives, $visibleMetrics, $showTrends, $trendDates];
    }

    /**
     * @param  array<string, string|null>  $filters
     * @return array{0: PortfolioBscReport, 1: list<string>}
     */
    private function resolvePortfolioExportContext(array $filters, User $actor): array
    {
        $layoutData = $this->layoutService->resolve($actor, 'portfolio', $filters['vista'] ?? null);
        $effectiveFilters = array_merge($layoutData['active_filters'], array_filter(
            $filters,
            static fn (?string $v, string $k): bool => $k !== 'vista' && $v !== null && $v !== '',
            ARRAY_FILTER_USE_BOTH,
        ));

        $portfolioBsc = $this->portfolioBscService->build($effectiveFilters);
        $visibleWidgetIds = array_map(static fn ($w): string => $w->id, $layoutData['visible_definitions']);

        return [$portfolioBsc, $visibleWidgetIds];
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function auditExport(string $format, string $scope, User $actor, ?Project $project, array $filters): void
    {
        $this->audit->record('scorecard.exported', 'scorecard', $project !== null ? $project->getProjectId() : 'portfolio', null, [
            'format' => $format,
            'scope' => $scope,
            'project_id' => $project?->getProjectId(),
            'filters' => $filters,
        ], $actor);
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function formatFilters(array $filters): string
    {
        if ($filters === []) {
            return 'Sin filtros';
        }

        $parts = [];
        foreach ($filters as $key => $val) {
            $parts[] = "{$key}={$val}";
        }

        return implode(', ', $parts);
    }
}
