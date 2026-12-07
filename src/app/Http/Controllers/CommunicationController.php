<?php

namespace App\Http\Controllers;

use App\Enums\CommunicationFrequency;
use App\Enums\CommunicationMedium;
use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\StoreCommunicationRequest;
use App\Models\Communication;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\ProjectStatusSetting;
use App\Models\Stakeholder;
use App\Services\CommunicationService;
use App\Services\StakeholderService;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Plan de comunicaciones del proyecto (historia 8).
 */
class CommunicationController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly CommunicationService $communications,
        private readonly StakeholderService $stakeholders,
        private readonly TeamService $team,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $items = $this->communications->forProject($project);
        $everyone = Stakeholder::query()->where('project_id', $project->getProjectId())->get();

        return view('projects.planning.communications.index', [
            'project' => $project,
            'communications' => $items,
            'editing' => $items->first(fn (Communication $item): bool => (string) $item->getKey() === (string) $request->query('comunicacion', '')),
            'stakeholderNames' => $everyone->mapWithKeys(fn (Stakeholder $stakeholder): array => [(string) $stakeholder->getKey() => $stakeholder])->all(),
            'activeStakeholders' => $this->stakeholders->activeFor($project),
            'members' => $this->team->activeFor($project),
            'frequencies' => CommunicationFrequency::cases(),
            'media' => CommunicationMedium::cases(),
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }

    public function store(StoreCommunicationRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'communications.index', function ($actor) use ($request, $project): string {
            $this->communications->create($project, $request->validated(), $actor);

            return 'Comunicación añadida al plan.';
        });
    }

    public function update(StoreCommunicationRequest $request, Project $project, Communication $communication): RedirectResponse
    {
        return $this->attempt($request, $project, 'communications.index', function ($actor) use ($request, $communication): string {
            $this->communications->update($communication, $request->validated(), $actor);

            return 'Comunicación actualizada.';
        });
    }

    public function destroy(Request $request, Project $project, Communication $communication): RedirectResponse
    {
        Gate::authorize('manageRegisters', [ProjectPlan::class, $project]);

        return $this->attempt($request, $project, 'communications.index', function ($actor) use ($communication): string {
            $this->communications->delete($communication, $actor);

            return 'Comunicación eliminada del plan.';
        });
    }
}
