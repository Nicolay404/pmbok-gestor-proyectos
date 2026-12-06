<?php

namespace App\Http\Controllers;

use App\Data\DeliverableData;
use App\Enums\Phase;
use App\Exceptions\Phases\DeliverableNotFound;
use App\Exceptions\Phases\PhaseException;
use App\Http\Requests\CompleteDeliverableRequest;
use App\Http\Requests\StoreOptionalDeliverableRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\DeliverableService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DeliverableController extends Controller
{
    public function __construct(
        private readonly DeliverableService $service,
    ) {}

    public function complete(CompleteDeliverableRequest $request, Project $project, string $deliverable): RedirectResponse
    {
        return $this->attempt($project, fn (User $actor): string => $this->completeAndDescribe($request, $project, $deliverable, $actor), $request);
    }

    public function reopen(Request $request, Project $project, string $deliverable): RedirectResponse
    {
        Gate::authorize('work', $project);

        return $this->attempt($project, function (User $actor) use ($project, $deliverable): string {
            $this->service->reopen($project, $deliverable, $actor);

            return 'El entregable volvió a pendiente.';
        }, $request);
    }

    public function store(StoreOptionalDeliverableRequest $request, Project $project): RedirectResponse
    {
        /** @var list<string> $domains */
        $domains = array_values((array) $request->input('domains', []));
        $data = new DeliverableData(
            (string) $request->input('name'),
            $request->filled('description') ? (string) $request->input('description') : null,
            $domains,
        );

        return $this->attempt($project, function (User $actor) use ($project, $request, $data): string {
            $this->service->addOptional($project, Phase::from((string) $request->input('phase')), $data, $actor);

            return "Entregable opcional {$data->name} añadido.";
        }, $request);
    }

    public function destroy(Request $request, Project $project, string $deliverable): RedirectResponse
    {
        Gate::authorize('work', $project);

        return $this->attempt($project, function (User $actor) use ($project, $deliverable): string {
            $this->service->removeOptional($project, $deliverable, $actor);

            return 'Entregable opcional quitado.';
        }, $request);
    }

    private function completeAndDescribe(CompleteDeliverableRequest $request, Project $project, string $deliverable, User $actor): string
    {
        $comment = $request->filled('comment') ? (string) $request->input('comment') : null;
        $this->service->complete($project, $deliverable, $request->evidence(), $comment, $actor);

        return 'Entregable marcado como completo.';
    }

    /**
     * Ejecuta la acción y vuelve a la pestaña de la fase actual con el resultado o el error de dominio.
     *
     * @param  Closure(User): string  $action
     */
    private function attempt(Project $project, Closure $action, Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $message = $action($actor);
        } catch (DeliverableNotFound) {
            abort(404);
        } catch (PhaseException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $fresh = $project->fresh() ?? $project;

        return redirect()
            ->route('projects.phase', [$fresh, $fresh->current_phase->value])
            ->with('status', $message);
    }
}
