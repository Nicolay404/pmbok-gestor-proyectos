<?php

namespace App\Http\Controllers;

use App\Exceptions\Phases\PhaseException;
use App\Http\Requests\RetreatRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngine;
use Illuminate\Http\RedirectResponse;

class PhaseRetreatController extends Controller
{
    public function __construct(
        private readonly PhaseEngine $engine,
    ) {}

    public function store(RetreatRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $result = $this->engine->retreat($project, (int) $request->input('version'), (string) $request->input('reason'), $actor);
        } catch (PhaseException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('projects.phase', [$result, $result->current_phase->value])
            ->with('status', 'El proyecto volvió a '.$result->current_phase->label().'. El retroceso quedó en el historial.');
    }
}
