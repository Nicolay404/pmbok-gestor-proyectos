<?php

use App\Data\CmiWidgetDefinition;
use App\Services\CmiWidgetCatalog;

it('declara widgets únicos y ordenados con anchos válidos para proyecto y portafolio', function (): void {
    $catalog = new CmiWidgetCatalog;

    $projectWidgets = $catalog->forProject();
    $portfolioWidgets = $catalog->forPortfolio();

    expect($projectWidgets)->toHaveCount(6)
        ->and($portfolioWidgets)->toHaveCount(5);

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
});
