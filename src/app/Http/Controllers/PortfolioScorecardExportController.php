<?php

namespace App\Http\Controllers;

use App\Http\Requests\PortfolioScorecardFilterRequest;
use App\Models\User;
use App\Services\ScorecardExportService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PortfolioScorecardExportController extends Controller
{
    public function __construct(
        private readonly ScorecardExportService $exportService,
    ) {}

    public function pdf(PortfolioScorecardFilterRequest $request): Response
    {
        Gate::authorize('cmi.export-portfolio');

        /** @var User $actor */
        $actor = $request->user();
        /** @var array<string, string|null> $filters */
        $filters = $request->validated();

        return $this->exportService->portfolioPdf($filters, $actor);
    }

    public function excel(PortfolioScorecardFilterRequest $request): BinaryFileResponse
    {
        Gate::authorize('cmi.export-portfolio');

        /** @var User $actor */
        $actor = $request->user();
        /** @var array<string, string|null> $filters */
        $filters = $request->validated();

        return $this->exportService->portfolioExcel($filters, $actor);
    }
}
