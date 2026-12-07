<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\LeaveTeamRequest;
use App\Http\Requests\StoreTeamMemberRequest;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\ProjectStatusSetting;
use App\Models\TeamMember;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Equipo del proyecto con su alta y baja (historia 6).
 */
class TeamController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly TeamService $team,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $includeLeft = $request->boolean('bajas');
        $members = $this->team->forProject($project, $includeLeft);

        return view('projects.planning.team.index', [
            'project' => $project,
            'members' => $members,
            'includeLeft' => $includeLeft,
            'editing' => $members->first(fn (TeamMember $member): bool => (string) $member->getKey() === (string) $request->query('miembro', '')),
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }

    public function store(StoreTeamMemberRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($request, $project, 'team.index', function ($actor) use ($request, $project): string {
            $member = $this->team->create($project, $request->validated(), $actor);

            return "{$member->name} se sumó al equipo.";
        });
    }

    public function update(StoreTeamMemberRequest $request, Project $project, TeamMember $member): RedirectResponse
    {
        return $this->attempt($request, $project, 'team.index', function ($actor) use ($request, $member): string {
            $this->team->update($member, $request->validated(), $actor);

            return "Datos de {$member->name} actualizados.";
        });
    }

    public function leave(LeaveTeamRequest $request, Project $project, TeamMember $member): RedirectResponse
    {
        return $this->attempt($request, $project, 'team.index', function ($actor) use ($request, $member): string {
            $this->team->leave($member, Carbon::parse((string) $request->input('left_on')), $actor);

            return "{$member->name} salió del proyecto. Sus asignaciones se conservan.";
        });
    }

    public function destroy(Request $request, Project $project, TeamMember $member): RedirectResponse
    {
        Gate::authorize('manageRegisters', [ProjectPlan::class, $project]);

        return $this->attempt($request, $project, 'team.index', function ($actor) use ($member): string {
            $this->team->delete($member, $actor);

            return "{$member->name} se eliminó del equipo.";
        });
    }
}
