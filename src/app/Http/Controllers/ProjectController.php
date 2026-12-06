<?php

namespace App\Http\Controllers;

use App\Exceptions\Phases\PhaseException;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $service,
    ) {}

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        return view('projects.create', ['managers' => $this->activeManagers()]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{name: string, description?: string|null, planned_start: string, planned_end: string, manager_id: string} $data */
        $data = $request->validated();

        $project = $this->service->create($data, $actor);

        return redirect()
            ->route('projects.phase', [$project, $project->current_phase->value])
            ->with('status', "Proyecto {$project->name} creado en la fase Inicio.");
    }

    public function show(Project $project): RedirectResponse
    {
        Gate::authorize('view', $project);

        return redirect()->route('projects.phase', [$project, $project->current_phase->value]);
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        return view('projects.edit', [
            'project' => $project,
            'managers' => $this->activeManagers(),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        try {
            $updated = $this->service->update($project, $data, (int) $data['version'], $actor);
        } catch (PhaseException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('projects.show', $updated)
            ->with('status', "Cambios guardados en {$updated->name}.");
    }

    /**
     * @return Collection<int, User>
     */
    private function activeManagers(): Collection
    {
        return User::query()->managers()->active()->orderBy('name')->get();
    }
}
