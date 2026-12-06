<?php

namespace App\Http\Controllers;

use App\Exceptions\Phases\PhaseException;
use App\Http\Requests\ChangeProjectStatusRequest;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;

/**
 * Pausar, reactivar o cancelar un proyecto (FR-019).
 */
class ProjectStatusController extends Controller
{
    public function __construct(
        private readonly ProjectService $service,
    ) {}

    public function store(ChangeProjectStatusRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $updated = $this->service->changeStatus($project, $request->target(), (string) $request->input('reason'), (int) $request->input('version'), $actor);
        } catch (PhaseException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $label = ProjectStatusSetting::catalog()[$updated->status->value]->label;

        return redirect()
            ->route('projects.phase', [$updated, $updated->current_phase->value])
            ->with('status', "El proyecto quedó en estado {$label}.");
    }
}
