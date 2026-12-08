<?php

namespace App\Http\Controllers;

use App\Enums\BaselineKind;
use App\Enums\BudgetCategory;
use App\Enums\ChangeRequestStatus;
use App\Exceptions\Initiation\StakeholderInactive;
use App\Exceptions\Monitoring\BaselineNotFrozen;
use App\Exceptions\Monitoring\ChangeRequestAlreadyDecided;
use App\Exceptions\Monitoring\InvalidChangeProposal;
use App\Exceptions\Monitoring\PendingChangesExist;
use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Planning\StalePlan;
use App\Http\Requests\DecideChangeRequest;
use App\Http\Requests\StoreChangeRequest;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\ChangeRequestService;
use App\Services\PlanningService;
use App\Services\StakeholderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Solicitudes de cambio y control integrado sobre líneas base (spec 008, US3).
 */
class ChangeRequestController extends Controller
{
    public function __construct(
        private readonly ChangeRequestService $changes,
        private readonly PlanningService $planning,
        private readonly StakeholderService $stakeholders,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('monitoring.view', $project);

        $statusFilter = is_string($request->query('estado')) ? $request->query('estado') : null;
        $plan = $this->planning->forProject($project);

        return view('projects.monitoring.changes', [
            'project' => $project,
            'statuses' => ProjectStatusSetting::catalog(),
            'plan' => $plan,
            'changeRequests' => $this->changes->forProject($project, $statusFilter),
            'counts' => $this->changes->countsFor($project),
            'statusFilter' => $statusFilter,
            'statusOptions' => ChangeRequestStatus::cases(),
            'baselineKinds' => BaselineKind::cases(),
            'budgetCategories' => BudgetCategory::cases(),
            'activeStakeholders' => $this->stakeholders->activeFor($project),
            'hasNoChangesDeclaration' => $this->changes->hasNoChangesDeclaration($project),
            'canManage' => Gate::allows('monitoring.manage-changes', $project),
        ]);
    }

    public function store(StoreChangeRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('monitoring.manage-changes', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $created = $this->changes->create($project, $request->toServicePayload(), $actor);
        } catch (BaselineNotFrozen|InvalidChangeProposal|ProjectNotActive $exception) {
            return back()->withErrors(['proposed_changes' => $exception->getMessage()])->withInput();
        }

        return redirect()
            ->route('changes.index', $project)
            ->with('status', "Solicitud de cambio {$created->code} registrada en estado pendiente.");
    }

    public function decide(DecideChangeRequest $request, Project $project, ChangeRequest $changeRequest): RedirectResponse
    {
        Gate::authorize('monitoring.manage-changes', $project);

        /** @var User $actor */
        $actor = $request->user();
        $approver = Stakeholder::query()
            ->where('project_id', $project->getProjectId())
            ->findOrFail((string) $request->validated('stakeholder_id'));

        $approved = $request->validated('decision') === 'approve';

        try {
            $decided = $this->changes->decide(
                changeRequest: $changeRequest,
                approver: $approver,
                approved: $approved,
                decidedOn: Carbon::parse((string) $request->validated('decided_on')),
                comment: $request->validated('comment'),
                attachment: $request->file('attachment'),
                actor: $actor,
            );
        } catch (ChangeRequestAlreadyDecided|InvalidChangeProposal|ProjectNotActive|StakeholderInactive|StalePlan $exception) {
            return back()->withErrors(['decision' => $exception->getMessage()])->withInput();
        }

        $message = $approved
            ? "Solicitud {$decided->code} aprobada y nueva versión de línea base generada."
            : "Solicitud {$decided->code} rechazada sin modificar las líneas base.";

        return redirect()->route('changes.index', $project)->with('status', $message);
    }

    public function declareNone(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('monitoring.manage-changes', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->changes->declareNoChanges($project, $actor);
        } catch (PendingChangesExist|ProjectNotActive $exception) {
            return back()->withErrors(['declaration' => $exception->getMessage()]);
        }

        return redirect()
            ->route('changes.index', $project)
            ->with('status', 'Declaración "Sin solicitudes de cambio pendientes" registrada.');
    }

    public function attachment(Project $project, ChangeRequest $changeRequest): StreamedResponse
    {
        Gate::authorize('monitoring.view', $project);

        $attachment = $changeRequest->decision['attachment'] ?? null;
        abort_if(! is_array($attachment) || empty($attachment['path']) || ! Storage::disk('local')->exists((string) $attachment['path']), 404);

        return Storage::disk('local')->download(
            (string) $attachment['path'],
            (string) ($attachment['original_name'] ?? 'evidencia-cambio'),
        );
    }
}
