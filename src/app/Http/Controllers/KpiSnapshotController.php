<?php

namespace App\Http\Controllers;

use App\Exceptions\Phases\ProjectNotActive;
use App\Http\Requests\StoreKpiSnapshotRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\BalancedScorecardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;

class KpiSnapshotController extends Controller
{
    public function __construct(
        private readonly BalancedScorecardService $service,
    ) {}

    public function store(StoreKpiSnapshotRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{cut_off_date: string, note?: string|null} $validated */
        $validated = $request->validated();

        try {
            $this->service->recordSnapshot(
                project: $project,
                cutOffDate: Carbon::parse($validated['cut_off_date']),
                note: $validated['note'] ?? null,
                actor: $actor,
            );
        } catch (ProjectNotActive) {
            return redirect()
                ->route('projects.scorecard', $project)
                ->withErrors(['cmi' => 'El proyecto no está activo; no admite nuevos cortes manuales.']);
        }

        return redirect()
            ->route('projects.scorecard', $project)
            ->with('status', 'Corte histórico del CMI registrado y añadido a las tendencias.');
    }
}
