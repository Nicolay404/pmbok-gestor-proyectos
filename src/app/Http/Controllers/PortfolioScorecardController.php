<?php

namespace App\Http\Controllers;

use App\Enums\HealthStatus;
use App\Enums\Phase;
use App\Http\Requests\PortfolioScorecardFilterRequest;
use App\Services\CmiWidgetCatalog;
use App\Services\PortfolioScorecardService;
use Illuminate\View\View;

class PortfolioScorecardController extends Controller
{
    public function __construct(
        private readonly PortfolioScorecardService $portfolioService,
        private readonly CmiWidgetCatalog $widgetCatalog,
    ) {}

    public function show(PortfolioScorecardFilterRequest $request): View
    {
        /** @var array{salud?: string|null, fase?: string|null} $filters */
        $filters = $request->validated();

        return view('scorecards.portfolio', [
            'portfolio' => $this->portfolioService->build($filters),
            'widgets' => $this->widgetCatalog->forPortfolio(),
            'phases' => Phase::ordered(),
            'healthOptions' => HealthStatus::cases(),
        ]);
    }
}
