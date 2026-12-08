<?php

namespace App\Http\Controllers;

use App\Enums\BaselineKind;
use App\Enums\BudgetCategory;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Services\BaselineService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Historial completo e inmutable de versiones de líneas base (spec 008, FR-015).
 */
class BaselineHistoryController extends Controller
{
    public function __construct(
        private readonly BaselineService $baselines,
    ) {}

    public function index(Project $project): View
    {
        Gate::authorize('monitoring.view', $project);

        $histories = [];
        foreach (BaselineKind::cases() as $kind) {
            $histories[$kind->value] = $this->baselines->history($project, $kind);
        }

        return view('projects.monitoring.baselines', [
            'project' => $project,
            'statuses' => ProjectStatusSetting::catalog(),
            'histories' => $histories,
            'kinds' => BaselineKind::cases(),
            'categoryLabels' => collect(BudgetCategory::cases())
                ->mapWithKeys(static fn (BudgetCategory $cat): array => [$cat->value => $cat->label()])
                ->all(),
        ]);
    }
}
