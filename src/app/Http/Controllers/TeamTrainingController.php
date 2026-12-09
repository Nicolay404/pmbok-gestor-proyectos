<?php

namespace App\Http\Controllers;

use App\Exceptions\Execution\MemberNotAssignable;
use App\Exceptions\Phases\ProjectNotActive;
use App\Http\Requests\StoreTeamTrainingRequest;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Services\TeamTrainingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamTrainingController extends Controller
{
    public function __construct(
        private readonly TeamTrainingService $service,
    ) {}

    public function store(StoreTeamTrainingRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{team_member_id: string, topic: string, hours: float|int|string, trained_on: string, notes?: string|null} $validated */
        $validated = $request->validated();

        $member = TeamMember::query()
            ->where('project_id', $project->getProjectId())
            ->find($validated['team_member_id']);

        if ($member === null) {
            return redirect()
                ->route('projects.scorecard', $project)
                ->withErrors(['team_member_id' => 'Selecciona un miembro registrado en el equipo de este proyecto.'])
                ->withInput();
        }

        try {
            $this->service->record($project, $member, $validated, $actor);
        } catch (MemberNotAssignable) {
            return redirect()
                ->route('projects.scorecard', $project)
                ->withErrors(['team_member_id' => 'El miembro seleccionado no pertenece a este proyecto.'])
                ->withInput();
        } catch (ProjectNotActive) {
            return redirect()
                ->route('projects.scorecard', $project)
                ->withErrors(['cmi' => 'El proyecto no está activo; el CMI es de solo lectura.']);
        }

        return redirect()
            ->route('projects.scorecard', $project)
            ->with('status', 'Registro de capacitación guardado correctamente.');
    }

    public function destroy(Request $request, Project $project, TrainingRecord $trainingRecord): RedirectResponse
    {
        Gate::authorize('cmi.record-measurements', $project);

        /** @var User $actor */
        $actor = $request->user();
        $this->service->delete($trainingRecord, $actor);

        return redirect()
            ->route('projects.scorecard', $project)
            ->with('status', 'Registro de capacitación eliminado.');
    }
}
