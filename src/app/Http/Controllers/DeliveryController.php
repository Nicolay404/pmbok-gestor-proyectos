<?php

namespace App\Http\Controllers;

use App\Enums\Phase;
use App\Http\Controllers\Concerns\HandlesPlanningActions;
use App\Http\Requests\DecideDeliveryRequest;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\Task;
use App\Services\DeliveryService;
use App\Services\StakeholderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Entregables de la ejecución y aceptación del cliente (historia 4). La ruta sigue llamándose `entregas`; la vista se titula
 * "Entregables".
 */
class DeliveryController extends Controller
{
    use HandlesPlanningActions;

    public function __construct(
        private readonly DeliveryService $deliveries,
        private readonly StakeholderService $stakeholders,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $items = $this->deliveries->items($project);
        $selected = (string) $request->query('entrega', '');

        return view('projects.execution.deliveries', [
            'project' => $project,
            'editable' => $request->user()?->can('manage', [Task::class, $project]) ?? false,
            'beforeExecution' => $project->current_phase->isBefore(Phase::Execution),
            'statuses' => ProjectStatusSetting::catalog(),
            'items' => $items,
            'deciding' => collect($items)->first(fn (array $row): bool => $row['id'] === $selected),
            'stakeholders' => $this->stakeholders->activeFor($project),
        ]);
    }

    public function present(Request $request, Project $project, string $delivery): RedirectResponse
    {
        Gate::authorize('manage', [Task::class, $project]);

        return $this->attempt($request, $project, 'deliveries.index', function ($actor) use ($project, $delivery): string {
            $this->deliveries->present($project, $delivery, $actor);

            return 'Entregable presentado al cliente.';
        });
    }

    public function decide(DecideDeliveryRequest $request, Project $project, string $delivery): RedirectResponse
    {
        return $this->attempt($request, $project, 'deliveries.index', function ($actor) use ($request, $project, $delivery): string {
            $decision = (string) $request->input('decision');
            $this->deliveries->decide($project, $delivery, $decision, (string) $request->input('stakeholder_id'), Carbon::parse((string) $request->input('decided_on')), $request->input('reason'), $actor);

            return $decision === 'accepted' ? 'Entregable aceptado por el cliente.' : 'Entregable rechazado: vuelve a «En trabajo».';
        });
    }
}
