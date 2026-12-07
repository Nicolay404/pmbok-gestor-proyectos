<?php

namespace App\Http\Controllers;

use App\Exceptions\Initiation\InitiationException;
use App\Exceptions\Phases\PhaseException;
use App\Http\Requests\DeactivateStakeholderRequest;
use App\Http\Requests\StoreStakeholderRequest;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\ProjectStatusSetting;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\StakeholderService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Registro de interesados del proyecto (historia 1) y su matriz de poder e interés (historia 3).
 */
class StakeholderController extends Controller
{
    public function __construct(
        private readonly StakeholderService $service,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $showInactive = $request->boolean('inactivos');
        $view = $request->query('vista') === 'matriz' ? 'matriz' : 'tabla';

        $query = Stakeholder::query()->where('project_id', $project->getProjectId())->orderBy('name');
        if (! $showInactive) {
            $query->where('status', 'active');
        }

        return view('projects.stakeholders.index', [
            'project' => $project,
            'stakeholders' => $query->get(),
            'showInactive' => $showInactive,
            'view' => $view,
            'sponsorId' => ProjectCharter::query()->where('project_id', $project->getProjectId())->value('sponsor_id'),
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }

    public function store(StoreStakeholderRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($project, $request, function (User $actor) use ($request, $project): string {
            $stakeholder = $this->service->create($project, $request->validated(), $actor);

            return "Interesado {$stakeholder->name} registrado.";
        });
    }

    public function update(StoreStakeholderRequest $request, Project $project, Stakeholder $stakeholder): RedirectResponse
    {
        return $this->attempt($project, $request, function (User $actor) use ($request, $stakeholder): string {
            $this->service->update($stakeholder, $request->validated(), $actor);

            return "Datos de {$stakeholder->name} actualizados.";
        });
    }

    public function deactivate(DeactivateStakeholderRequest $request, Project $project, Stakeholder $stakeholder): RedirectResponse
    {
        return $this->attempt($project, $request, function (User $actor) use ($request, $stakeholder): string {
            $on = Carbon::parse((string) $request->input('deactivated_on'));
            $this->service->deactivate($stakeholder, $on, (string) $request->input('deactivation_reason'), $actor);

            return "{$stakeholder->name} quedó inactivo.";
        });
    }

    public function reactivate(Request $request, Project $project, Stakeholder $stakeholder): RedirectResponse
    {
        Gate::authorize('reactivate', $stakeholder);

        return $this->attempt($project, $request, function (User $actor) use ($stakeholder): string {
            $this->service->reactivate($stakeholder, $actor);

            return "{$stakeholder->name} vuelve a estar activo.";
        });
    }

    public function destroy(Request $request, Project $project, Stakeholder $stakeholder): RedirectResponse
    {
        Gate::authorize('delete', $stakeholder);

        return $this->attempt($project, $request, function (User $actor) use ($stakeholder): string {
            $this->service->delete($stakeholder, $actor);

            return "Interesado {$stakeholder->name} eliminado.";
        });
    }

    /**
     * Ejecuta la acción y vuelve al registro con el resultado, o con el error de dominio y los datos del formulario.
     *
     * @param  Closure(User): string  $action
     */
    private function attempt(Project $project, Request $request, Closure $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $message = $action($actor);
        } catch (InitiationException|PhaseException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('stakeholders.index', $project)->with('status', $message);
    }
}
