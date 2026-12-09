<?php

namespace App\Services;

use App\Data\CmiWidgetDefinition;

/**
 * Catálogo centralizado de bloques independientes del CMI (context/design/design-guidelines.md §6, ADR-005 y spec 010).
 * Conserva todos los identificadores de la spec 005 y añade los bloques del Balanced Scorecard completo.
 */
class CmiWidgetCatalog
{
    /**
     * @var list<array{string, string, int, string}> [id, título, span, componente]
     */
    private const array PROJECT_WIDGETS = [
        ['project_health', 'Salud general', 1, 'cmi.widgets.project-health'],
        ['project_phase', 'Fase actual', 1, 'cmi.widgets.project-phase'],
        ['project_phase_days', 'Tiempo en fase actual', 1, 'cmi.widgets.project-phase-days'],
        ['project_deliverables_summary', 'Entregables de la fase', 1, 'cmi.widgets.project-deliverables-summary'],
        ['bsc_financial', 'Perspectiva financiera', 2, 'cmi.widgets.bsc-perspective'],
        ['bsc_client_stakeholders', 'Perspectiva de cliente e interesados', 2, 'cmi.widgets.bsc-perspective'],
        ['bsc_internal_processes', 'Perspectiva de procesos internos', 2, 'cmi.widgets.bsc-perspective'],
        ['bsc_learning_growth', 'Perspectiva de aprendizaje y crecimiento', 2, 'cmi.widgets.bsc-perspective'],
        ['bsc_trends', 'Tendencias históricas de KPIs', 4, 'cmi.widgets.bsc-trends'],
        ['bsc_measurements_capture', 'Satisfacción del sponsor y capacitación', 4, 'cmi.widgets.bsc-measurements-capture'],
        ['project_deliverables_chart', 'Avance de entregables', 2, 'cmi.widgets.project-deliverables-chart'],
        ['project_pending_deliverables', 'Entregables pendientes', 2, 'cmi.widgets.project-pending-deliverables'],
    ];

    /**
     * @var list<array{string, string, int, string}> [id, título, span, componente]
     */
    private const array PORTFOLIO_WIDGETS = [
        ['portfolio_summary_kpis', 'Resumen de salud del portafolio', 4, 'cmi.widgets.portfolio-summary-kpis'],
        ['portfolio_bsc_overview', 'Indicadores generales del portafolio (4 perspectivas)', 4, 'cmi.widgets.portfolio-bsc-overview'],
        ['portfolio_health_ranking', 'Ranking de salud de los proyectos', 4, 'cmi.widgets.portfolio-health-ranking'],
        ['portfolio_budget_execution', 'Presupuesto planificado frente a ejecutado', 4, 'cmi.widgets.portfolio-budget-execution'],
        ['portfolio_alerts', 'Proyectos con alertas', 4, 'cmi.widgets.portfolio-alerts'],
        ['portfolio_by_phase', 'Distribución por fase', 2, 'cmi.widgets.portfolio-by-phase'],
        ['portfolio_by_manager', 'Distribución por gerente', 2, 'cmi.widgets.portfolio-by-manager'],
        ['portfolio_projects_table', 'Detalle de proyectos del portafolio', 4, 'cmi.widgets.portfolio-projects-table'],
    ];

    /**
     * @return list<CmiWidgetDefinition>
     */
    public function forProject(): array
    {
        return $this->buildScope('project', self::PROJECT_WIDGETS);
    }

    /**
     * @return list<CmiWidgetDefinition>
     */
    public function forPortfolio(): array
    {
        return $this->buildScope('portfolio', self::PORTFOLIO_WIDGETS);
    }

    /**
     * @return list<CmiWidgetDefinition>
     */
    public function forScope(string $scope): array
    {
        return $scope === 'portfolio' ? $this->forPortfolio() : $this->forProject();
    }

    /**
     * @return list<string>
     */
    public function idsForScope(string $scope): array
    {
        return array_map(
            static fn (CmiWidgetDefinition $widget): string => $widget->id,
            $this->forScope($scope),
        );
    }

    /**
     * @param  list<array{string, string, int, string}>  $definitions
     * @return list<CmiWidgetDefinition>
     */
    private function buildScope(string $scope, array $definitions): array
    {
        $widgets = [];

        foreach ($definitions as $index => [$id, $title, $span, $component]) {
            $widgets[] = new CmiWidgetDefinition(
                id: $id,
                title: $title,
                scope: $scope,
                span: $span,
                order: $index + 1,
                component: $component,
            );
        }

        return $widgets;
    }
}
