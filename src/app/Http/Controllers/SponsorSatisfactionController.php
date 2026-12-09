<?php

namespace App\Http\Controllers;

use App\Exceptions\Initiation\StakeholderInactive;
use App\Exceptions\Phases\ProjectNotActive;
use App\Http\Requests\StoreSponsorSatisfactionRequest;
use App\Models\Project;
use App\Models\SponsorSatisfaction;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\SponsorSatisfactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SponsorSatisfactionController extends Controller
{
    public function __construct(
        private readonly SponsorSatisfactionService $service,
    ) {}

    public function store(StoreSponsorSatisfactionRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{stakeholder_id: string, score: int|string, evaluated_on: string, context: string, comment?: string|null} $validated */
        $validated = $request->validated();

        $stakeholder = Stakeholder::query()
            ->where('project_id', $project->getProjectId())
            ->find($validated['stakeholder_id']);

        if ($stakeholder === null) {
            return redirect()
                ->route('projects.scorecard', $project)
                ->withErrors(['stakeholder_id' => 'Selecciona un interesado activo registrado en este proyecto.'])
                ->withInput();
        }

        try {
            $this->service->record($project, $stakeholder, $validated, $actor);
        } catch (StakeholderInactive) {
            return redirect()
                ->route('projects.scorecard', $project)
                ->withErrors(['stakeholder_id' => 'El interesado seleccionado está inactivo.'])
                ->withInput();
        } catch (ProjectNotActive) {
            return redirect()
                ->route('projects.scorecard', $project)
                ->withErrors(['cmi' => 'El proyecto no está activo; el CMI es de solo lectura.']);
        }

        return redirect()
            ->route('projects.scorecard', $project)
            ->with('status', 'Evaluación de satisfacción del sponsor registrada correctamente.');
    }

    public function destroy(Request $request, Project $project, SponsorSatisfaction $sponsorSatisfaction): RedirectResponse
    {
        Gate::authorize('cmi.record-measurements', $project);

        /** @var User $actor */
        $actor = $request->user();
        $this->service->delete($sponsorSatisfaction, $actor);

        return redirect()
            ->route('projects.scorecard', $project)
            ->with('status', 'Evaluación de satisfacción eliminada.');
    }
}
