<?php

namespace App\Http\Controllers;

use App\Exceptions\Monitoring\BaselineNotFrozen;
use App\Exceptions\Phases\ProjectNotActive;
use App\Http\Requests\StoreEvmSnapshotRequest;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use App\Services\EarnedValueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

/**
 * Valor ganado (EVM), semáforos y cortes históricos del proyecto (spec 008, US1 y US2).
 */
class EarnedValueController extends Controller
{
    public function __construct(
        private readonly EarnedValueService $evm,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('monitoring.view', $project);

        $cutOff = $this->parseCutOff($request->query('fecha_corte'));
        $report = $this->evm->calculate($project, $cutOff);
        $snapshots = $this->evm->snapshotsFor($project);

        return view('projects.monitoring.evm', [
            'project' => $project,
            'statuses' => ProjectStatusSetting::catalog(),
            'cutOff' => $cutOff->toDateString(),
            'report' => $report,
            'snapshots' => $snapshots,
            'thresholds' => config('monitoring.evm_thresholds'),
            'canManage' => Gate::allows('monitoring.manage-evm', $project),
        ]);
    }

    public function store(StoreEvmSnapshotRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('monitoring.manage-evm', $project);

        /** @var User $actor */
        $actor = $request->user();
        $cutOff = Carbon::parse((string) $request->validated('cut_off_date'))->startOfDay();

        try {
            $this->evm->recordSnapshot($project, $cutOff, $request->validated('note'), $actor);
        } catch (BaselineNotFrozen|ProjectNotActive $exception) {
            return back()->withErrors(['cut_off_date' => $exception->getMessage()])->withInput();
        }

        return redirect()
            ->route('evm.index', ['project' => $project, 'fecha_corte' => $cutOff->toDateString()])
            ->with('status', 'Corte de valor ganado guardado correctamente.');
    }

    private function parseCutOff(mixed $raw): Carbon
    {
        if (is_string($raw) && trim($raw) !== '') {
            try {
                return Carbon::parse($raw)->startOfDay();
            } catch (Throwable) {
                return now()->startOfDay();
            }
        }

        return now()->startOfDay();
    }
}
