<?php

namespace App\Services;

use App\Data\CmiWidgetDefinition;

/**
 * Catálogo centralizado de bloques independientes del CMI (context/design/design-guidelines.md §6, ADR-005).
 * En la spec 005 el orden es fijo; la spec 010 reutiliza estos identificadores para la personalización por usuario.
 */
class CmiWidgetCatalog
{
    /**
     * @var list<array{string, string, int}>
     */
    private const array PROJECT_WIDGETS = [
        ['project_health', 'Salud general', 1],
        ['project_phase', 'Fase actual', 1],
        ['project_phase_days', 'Tiempo en fase actual', 1],
        ['project_deliverables_summary', 'Entregables de la fase', 1],
        ['project_deliverables_chart', 'Avance de entregables', 2],
        ['project_pending_deliverables', 'Entregables pendientes', 2],
    ];

    /**
     * @var list<array{string, string, int}>
     */
    private const array PORTFOLIO_WIDGETS = [
        ['portfolio_summary_kpis', 'Resumen de salud del portafolio', 4],
        ['portfolio_alerts', 'Proyectos con alertas', 4],
        ['portfolio_by_phase', 'Distribución por fase', 2],
        ['portfolio_by_manager', 'Distribución por gerente', 2],
        ['portfolio_projects_table', 'Detalle de proyectos del portafolio', 4],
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
     * @param  list<array{string, string, int}>  $definitions
     * @return list<CmiWidgetDefinition>
     */
    private function buildScope(string $scope, array $definitions): array
    {
        $widgets = [];

        foreach ($definitions as $index => [$id, $title, $span]) {
            $widgets[] = new CmiWidgetDefinition(
                id: $id,
                title: $title,
                scope: $scope,
                span: $span,
                order: $index + 1,
                component: 'cmi.widgets.'.str_replace('_', '-', $id),
            );
        }

        return $widgets;
    }
}
