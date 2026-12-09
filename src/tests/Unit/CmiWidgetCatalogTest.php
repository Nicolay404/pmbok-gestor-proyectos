<?php

use App\Data\CmiWidgetDefinition;
use App\Services\CmiWidgetCatalog;

it('declara widgets únicos y ordenados con anchos válidos para proyecto y portafolio conservando los IDs de la spec 005', function (): void {
    $catalog = new CmiWidgetCatalog;

    $projectWidgets = $catalog->forProject();
    $portfolioWidgets = $catalog->forPortfolio();

    expect($projectWidgets)->toHaveCount(12)
        ->and($portfolioWidgets)->toHaveCount(8);

    foreach (['project' => $projectWidgets, 'portfolio' => $portfolioWidgets] as $scope => $widgets) {
        $ids = [];
        $previousOrder = 0;

        foreach ($widgets as $widget) {
            expect($widget)->toBeInstanceOf(CmiWidgetDefinition::class)
                ->and($widget->scope)->toBe($scope)
                ->and($widget->span)->toBeIn([1, 2, 4])
                ->and($widget->order)->toBeGreaterThan($previousOrder)
                ->and($widget->component)->toStartWith('cmi.widgets.');

            $ids[] = $widget->id;
            $previousOrder = $widget->order;
        }

        expect(count($ids))->toBe(count(array_unique($ids)));
    }

    expect($catalog->idsForScope('project'))->toContain(
        'project_health',
        'project_phase',
        'project_phase_days',
        'project_deliverables_summary',
        'project_deliverables_chart',
        'project_pending_deliverables',
        'bsc_financial',
        'bsc_client_stakeholders',
        'bsc_internal_processes',
        'bsc_learning_growth',
        'bsc_trends',
        'bsc_measurements_capture',
    )->and($catalog->idsForScope('portfolio'))->toContain(
        'portfolio_summary_kpis',
        'portfolio_alerts',
        'portfolio_by_phase',
        'portfolio_by_manager',
        'portfolio_projects_table',
        'portfolio_bsc_overview',
        'portfolio_health_ranking',
        'portfolio_budget_execution',
    );
});
