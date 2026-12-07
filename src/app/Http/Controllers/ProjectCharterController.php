<?php

namespace App\Http\Controllers;

use App\Data\CharterData;
use App\Exceptions\Initiation\InitiationException;
use App\Exceptions\Phases\PhaseException;
use App\Http\Requests\RecordCharterDecisionRequest;
use App\Http\Requests\ReopenCharterRequest;
use App\Http\Requests\SaveCharterRequest;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use App\Services\ProjectCharterService;
use App\Services\StakeholderService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Acta de constitución del proyecto y decisión del sponsor (historia 2).
 */
class ProjectCharterController extends Controller
{
    public function __construct(
        private readonly ProjectCharterService $charters,
        private readonly StakeholderService $stakeholders,
    ) {}

    public function show(Project $project): View
    {
        Gate::authorize('view', $project);

        $charter = $this->charters->forProject($project);
        $userIds = collect($charter !== null ? $charter->history : [])->pluck('recorded_by')->filter()->unique()->values()->all();

        return view('projects.charter.show', [
            'project' => $project,
            'charter' => $charter,
            'sponsor' => $charter?->sponsor,
            'candidates' => $this->stakeholders->activeFor($project),
            'people' => User::query()->whereIn('_id', $userIds)->get()->keyBy(fn (User $user): string => (string) $user->getKey()),
            'statuses' => ProjectStatusSetting::catalog(),
        ]);
    }

    public function update(SaveCharterRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($project, $request, function (User $actor) use ($request, $project): string {
            $this->charters->saveDraft($project, (int) $request->input('version'), CharterData::fromInput($request->validated()), $actor);

            return 'Borrador del acta guardado.';
        });
    }

    public function decide(RecordCharterDecisionRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($project, $request, function (User $actor) use ($request, $project): string {
            $approved = $request->input('decision') === 'approved';
            $this->charters->recordDecision(
                $project,
                (int) $request->input('version'),
                $approved,
                Carbon::parse((string) $request->input('decided_on')),
                (string) $request->input('comment'),
                $request->file('attachment'),
                $actor,
            );

            return $approved ? 'Acta aprobada por el sponsor.' : 'Rechazo del sponsor registrado; el acta sigue en borrador.';
        });
    }

    public function reopen(ReopenCharterRequest $request, Project $project): RedirectResponse
    {
        return $this->attempt($project, $request, function (User $actor) use ($request, $project): string {
            $this->charters->reopen($project, (int) $request->input('version'), (string) $request->input('comment'), $actor);

            return 'El acta volvió a borrador. Registra de nuevo la decisión del sponsor cuando esté lista.';
        });
    }

    /**
     * Ejecuta la acción y vuelve al acta; ante un error de dominio conserva el texto del formulario.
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
            return back()->withInput($request->except('attachment'))->with('error', $exception->getMessage());
        }

        return redirect()->route('charter.show', $project)->with('status', $message);
    }
}
