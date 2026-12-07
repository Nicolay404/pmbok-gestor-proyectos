<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PortfolioScorecardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ScorecardController extends Controller
{
    public function __construct(
        private readonly PortfolioScorecardService $portfolioService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('cmi.view-index');

        /** @var User $user */
        $user = $request->user();

        if ($user->isSuperadmin()) {
            return redirect()->route('scorecards.portfolio');
        }

        return view('scorecards.manager', [
            'user' => $user,
            'scorecards' => $this->portfolioService->forManager($user),
        ]);
    }
}
