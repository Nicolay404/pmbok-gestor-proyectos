<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectScorecardFilterRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ScorecardExportService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectScorecardExportController extends Controller
{
    public function __construct(
        private readonly ScorecardExportService $exportService,
    ) {}

    public function pdf(ProjectScorecardFilterRequest $request, Project $project): Response
    {
        Gate::authorize('cmi.export-project', $project);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array<string, string|null> $filters */
        $filters = $request->validated();

        return $this->exportService->projectPdf($project, $filters, $actor);
    }

    public function excel(ProjectScorecardFilterRequest $request, Project $project): BinaryFileResponse
    {
        Gate::authorize('cmi.export-project', $project);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array<string, string|null> $filters */
        $filters = $request->validated();

        return $this->exportService->projectExcel($project, $filters, $actor);
    }
}
