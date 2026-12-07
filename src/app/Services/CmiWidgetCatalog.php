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
     * @return list<CmiWidgetDefinition>
     */
    public function forProject(): array
    {
        return [
            new CmiWidgetDefinition(
                id: 'project_health',
                title: 'Salud general',
                scope: 'project',
                span: 1,
                order: 1,
                component: 'cmi.widgets.project-health',
            ),
            new CmiWidgetDefinition(
                id: 'project_phase',
                title: 'Fase actual',
                scope: 'project',
                span: 1,
                order: 2,
                component: 'cmi.widgets.project-phase',
            ),
            new CmiWidgetDefinition(
                id: 'project_phase_days',
                title: 'Tiempo en fase actual',
                scope: 'project',
                span: 1,
                order: 3,
                component: 'cmi.widgets.project-phase-days',
            ),
            new CmiWidgetDefinition(
                id: 'project_deliverables_summary',
                title: 'Entregables de la fase',
                scope: 'project',
                span: 1,
                order: 4,
                component: 'cmi.widgets.project-deliverables-summary',
            ),
            new CmiWidgetDefinition(
                id: 'project_deliverables_chart',
                title: 'Avance de entregables',
                scope: 'project',
                span: 2,
                order: 5,
                component: 'cmi.widgets.project-deliverables-chart',
            ),
            new CmiWidgetDefinition(
                id: 'project_pending_deliverables',
                title: 'Entregables pendientes',
                scope: 'project',
                span: 2,
                order: 6,
                component: 'cmi.widgets.project-pending-deliverables',
            ),
        ];
    }

    /**
     * @return list<CmiWidgetDefinition>
     */
    public function forPortfolio(): array
    {
        return [
            new CmiWidgetDefinition(
                id: 'portfolio_summary_kpis',
                title: 'Resumen de salud del portafolio',
                scope: 'portfolio',
                span: 4,
                order: 1,
                component: 'cmi.widgets.portfolio-summary-kpis',
            ),
            new CmiWidgetDefinition(
                id: 'portfolio_alerts',
                title: 'Proyectos con alertas',
                scope: 'portfolio',
                span: 4,
                order: 2,
                component: 'cmi.widgets.portfolio-alerts',
            ),
            new CmiWidgetDefinition(
                id: 'portfolio_by_phase',
                title: 'Distribución por fase',
                scope: 'portfolio',
                span: 2,
                order: 3,
                component: 'cmi.widgets.portfolio-by-phase',
            ),
            new CmiWidgetDefinition(
                id: 'portfolio_by_manager',
                title: 'Distribución por gerente',
                scope: 'portfolio',
                span: 2,
                order: 4,
                component: 'cmi.widgets.portfolio-by-manager',
            ),
            new CmiWidgetDefinition(
                id: 'portfolio_projects_table',
                title: 'Detalle de proyectos del portafolio',
                scope: 'portfolio',
                span: 4,
                order: 5,
                component: 'cmi.widgets.portfolio-projects-table',
            ),
        ];
    }
}
