<?php

namespace App\Http\Controllers;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use App\Services\StakeholderService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Carpeta del proyecto: indicador de fases, pestañas, entregables y qué falta para avanzar (historia 3).
 */
class ProjectPhaseController extends Controller
{
    public function __construct(
        private readonly StakeholderService $stakeholders,
    ) {}

    public function show(Project $project, string $phase): View
    {
        Gate::authorize('view', $project);

        $selected = Phase::tryFrom($phase);
        abort_if($selected === null, 404);

        $userIds = collect($project->phase_transitions)->pluck('recorded_by')
            ->merge(collect($project->deliverables)->pluck('completed_by'))
            ->filter()->unique()->values()->all();

        return view('projects.phase', [
            'project' => $project,
            'phase' => $selected,
            'phaseState' => $project->phaseState($selected),
            'deliverables' => $project->deliverablesFor($selected),
            'missing' => $project->missingMandatory($selected),
            'mandatory' => $project->mandatoryFor($selected),
            'transitions' => $project->transitionsFor($selected),
            'statuses' => ProjectStatusSetting::catalog(),
            'people' => User::query()->whereIn('_id', $userIds)->get()->keyBy(fn (User $user): string => (string) $user->getKey()),
            'domains' => PerformanceDomain::cases(),
            'activeStakeholders' => $this->stakeholders->activeFor($project),
        ]);
    }
}
