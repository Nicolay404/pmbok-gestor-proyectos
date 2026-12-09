<?php

namespace App\Http\Controllers;

use App\Enums\HealthStatus;
use App\Enums\Phase;
use App\Http\Requests\PortfolioScorecardFilterRequest;
use App\Models\User;
use App\Services\DashboardLayoutService;
use App\Services\PortfolioBscService;
use Illuminate\View\View;

class PortfolioScorecardController extends Controller
{
    public function __construct(
        private readonly PortfolioBscService $portfolioBscService,
        private readonly DashboardLayoutService $layoutService,
    ) {}

    public function show(PortfolioScorecardFilterRequest $request): View
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{salud?: string|null, fase?: string|null, gerente?: string|null, corte?: string|null, orden?: string|null, vista?: string|null} $validated */
        $validated = $request->validated();

        $layoutData = $this->layoutService->resolve($user, 'portfolio', $validated['vista'] ?? null);
        $effectiveFilters = array_merge($layoutData['active_filters'], array_filter(
            $validated,
            static fn (mixed $v, string $k): bool => $k !== 'vista' && $v !== null && $v !== '',
            ARRAY_FILTER_USE_BOTH,
        ));

        $portfolioBsc = $this->portfolioBscService->build($effectiveFilters);

        return view('scorecards.portfolio', [
            'portfolio' => $portfolioBsc->base,
            'portfolioBsc' => $portfolioBsc,
            'widgets' => $layoutData['visible_definitions'],
            'layoutData' => $layoutData,
            'phases' => Phase::ordered(),
            'healthOptions' => HealthStatus::cases(),
        ]);
    }
}
