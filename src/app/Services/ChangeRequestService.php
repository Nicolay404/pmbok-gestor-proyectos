<?php

namespace App\Services;

use App\Enums\BaselineKind;
use App\Enums\ChangeRequestStatus;
use App\Exceptions\Initiation\StakeholderInactive;
use App\Exceptions\Monitoring\BaselineNotFrozen;
use App\Exceptions\Monitoring\ChangeRequestAlreadyDecided;
use App\Exceptions\Monitoring\InvalidChangeProposal;
use App\Exceptions\Monitoring\PendingChangesExist;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\ChangeDeclaration;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\Monitoring\BaselineChangeApplier;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Control integrado de cambios (spec 008, FR-009 a FR-016, ADR-002 D1, ADR-006):
 * crea solicitudes correlativas, valida propuestas sobre el plan congelado, registra aprobaciones o rechazos
 * con evidencia de interesado y genera nuevas versiones de línea base al aprobarse.
 */
class ChangeRequestService
{
    /**
     * Orden determinista para aplicar cambios compuestos (primero alcance, luego cronograma, luego costo).
     *
     * @var list<BaselineKind>
     */
    private const array APPLY_ORDER = [
        BaselineKind::Scope,
        BaselineKind::Schedule,
        BaselineKind::Cost,
    ];

    public function __construct(
        private readonly BaselineService $baselines,
        private readonly BaselineChangeApplier $applier,
        private readonly StakeholderService $stakeholders,
        private readonly AuditLogger $audit,
        private readonly MonitoringDeliverableSync $sync,
    ) {}

    /**
     * @return Collection<int, ChangeRequest>
     */
    public function forProject(Project $project, ?string $status = null): Collection
    {
        $query = ChangeRequest::query()->where('project_id', $project->getProjectId());

        if ($status !== null && in_array($status, ChangeRequestStatus::values(), true)) {
            $query->where('status', $status);
        }

        return $query->orderByDesc('sequence')->get()->values();
    }

    public function hasPending(Project $project): bool
    {
        return ChangeRequest::query()
            ->where('project_id', $project->getProjectId())
            ->where('status', ChangeRequestStatus::Pending->value)
            ->exists();
    }

    public function hasNoChangesDeclaration(Project $project): bool
    {
        return ChangeDeclaration::query()
            ->where('project_id', $project->getProjectId())
            ->exists();
    }

    /**
     * Contadores de solicitudes por estado (contrato para spec 009 y spec 010).
     *
     * @return array{total: int, pending: int, approved: int, rejected: int}
     */
    public function countsFor(Project $project): array
    {
        $requests = $this->forProject($project);
        $counts = ['total' => $requests->count(), 'pending' => 0, 'approved' => 0, 'rejected' => 0];

        foreach ($requests as $request) {
            $counts[$request->status->value]++;
        }

        return $counts;
    }

    /**
     * Crea una solicitud de cambio en estado Pendiente validando previamente que sus mutaciones son válidas.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ProjectNotActive
     * @throws BaselineNotFrozen
     * @throws InvalidChangeProposal
     */
    public function create(Project $project, array $data, User $actor): ChangeRequest
    {
        $this->ensureActive($project);
        $plan = $this->frozenPlanFor($project);

        $affected = $this->normalizeAffectedBaselines((array) ($data['affected_baselines'] ?? []));
        $proposed = (array) ($data['proposed_changes'] ?? []);
        $this->dryRunProposal($plan, $affected, $proposed);

        $nextSequence = $this->nextSequence($project);
        $code = sprintf('SC-%03d', $nextSequence);

        $impact = (array) ($data['impact'] ?? []);
        $changeRequest = ChangeRequest::query()->create([
            'project_id' => $project->getProjectId(),
            'sequence' => $nextSequence,
            'code' => $code,
            'title' => trim((string) $data['title']),
            'description' => trim((string) $data['description']),
            'justification' => trim((string) $data['justification']),
            'affected_baselines' => $affected,
            'impact' => [
                'scope' => trim((string) ($impact['scope'] ?? '')),
                'schedule' => trim((string) ($impact['schedule'] ?? '')),
                'cost' => trim((string) ($impact['cost'] ?? '')),
            ],
            'proposed_changes' => $proposed,
            'status' => ChangeRequestStatus::Pending->value,
            'decision' => null,
            'resulting_baselines' => [],
            'created_by' => (string) $actor->getKey(),
            'updated_by' => (string) $actor->getKey(),
        ]);

        ChangeDeclaration::query()->where('project_id', $project->getProjectId())->delete();

        $this->audit->record('change_request.created', 'change_request', (string) $changeRequest->getKey(), null, [
            'project_id' => $project->getProjectId(),
            'code' => $code,
            'title' => $changeRequest->title,
            'affected_baselines' => $affected,
            'status' => ChangeRequestStatus::Pending->value,
        ], $actor);

        $this->sync->sync($project, $actor);

        return $changeRequest;
    }

    /**
     * Registra la decisión (aprobación o rechazo) sobre una solicitud pendiente (ADR-002 D1, ADR-006).
     *
     * @throws ProjectNotActive
     * @throws ChangeRequestAlreadyDecided
     * @throws StakeholderInactive
     * @throws InvalidChangeProposal
     */
    public function decide(
        ChangeRequest $changeRequest,
        Stakeholder $approver,
        bool $approved,
        CarbonInterface $decidedOn,
        ?string $comment,
        ?UploadedFile $attachment,
        User $actor,
    ): ChangeRequest {
        $project = $changeRequest->project;
        if ($project === null) {
            throw new ProjectNotActive;
        }

        $this->ensureActive($project);

        if (! $changeRequest->isPending()) {
            throw new ChangeRequestAlreadyDecided;
        }

        if ($approver->getProjectId() !== $project->getProjectId() || ! $approver->isActive()) {
            throw new StakeholderInactive;
        }

        $cleanComment = is_string($comment) && trim($comment) !== '' ? trim($comment) : null;
        if (! $approved && $cleanComment === null) {
            throw new InvalidChangeProposal('Debes indicar el motivo del rechazo de la solicitud de cambio.');
        }

        $before = ['status' => $changeRequest->status->value, 'resulting_baselines' => $changeRequest->resulting_baselines];
        $decidedDate = Carbon::instance($decidedOn)->toDateString();
        $approverCopy = [
            'stakeholder_id' => (string) $approver->getKey(),
            'name' => $approver->name,
            'role' => $approver->role,
        ];

        $resultingBaselines = $approved
            ? $this->applyBaselines($project, $changeRequest, $approverCopy, $decidedDate, $actor)
            : [];

        $storedAttachment = $attachment !== null ? $this->storeAttachment($project, $changeRequest, $attachment) : null;
        $newStatus = $approved ? ChangeRequestStatus::Approved : ChangeRequestStatus::Rejected;

        $changeRequest->fill([
            'status' => $newStatus->value,
            'decision' => [
                'approver' => $approverCopy,
                'decided_on' => $decidedDate,
                'comment' => $cleanComment,
                'attachment' => $storedAttachment,
                'decided_by' => (string) $actor->getKey(),
                'decided_at' => now()->toIso8601String(),
            ],
            'resulting_baselines' => $resultingBaselines,
            'updated_by' => (string) $actor->getKey(),
        ])->save();

        $this->stakeholders->markUsed($approver);

        $action = $approved ? 'change_request.approved' : 'change_request.rejected';
        $this->audit->record($action, 'change_request', (string) $changeRequest->getKey(), $before, [
            'code' => $changeRequest->code,
            'status' => $newStatus->value,
            'approver' => $approverCopy,
            'decided_on' => $decidedDate,
            'comment' => $cleanComment,
            'resulting_baselines' => $resultingBaselines,
        ], $actor);

        $this->sync->sync($project, $actor);

        return $changeRequest->fresh() ?? $changeRequest;
    }

    /**
     * Registra la declaración explícita de "Sin solicitudes de cambio pendientes" (FR-016).
     *
     * @throws ProjectNotActive
     * @throws PendingChangesExist
     */
    public function declareNoChanges(Project $project, User $actor): ChangeDeclaration
    {
        $this->ensureActive($project);

        if ($this->hasPending($project)) {
            throw new PendingChangesExist;
        }

        $existing = ChangeDeclaration::query()->where('project_id', $project->getProjectId())->first();
        if ($existing !== null) {
            return $existing;
        }

        $declaration = ChangeDeclaration::query()->create([
            'project_id' => $project->getProjectId(),
            'declared_by' => (string) $actor->getKey(),
            'declared_at' => now(),
        ]);

        $this->audit->record('change_declaration.created', 'change_declaration', (string) $declaration->getKey(), null, [
            'project_id' => $project->getProjectId(),
        ], $actor);

        $this->sync->sync($project, $actor);

        return $declaration;
    }

    /**
     * @param  array<string, string>  $approverCopy
     * @return array<string, int>
     */
    private function applyBaselines(
        Project $project,
        ChangeRequest $changeRequest,
        array $approverCopy,
        string $decidedDate,
        User $actor,
    ): array {
        $affected = (array) $changeRequest->affected_baselines;
        $proposed = (array) $changeRequest->proposed_changes;
        $resulting = [];

        foreach (self::APPLY_ORDER as $kind) {
            if (! in_array($kind->value, $affected, true)) {
                continue;
            }

            $payload = (array) ($proposed[$kind->value] ?? []);
            $payload['source_meta'] = [
                'code' => $changeRequest->code,
                'title' => $changeRequest->title,
                'approved_on' => $decidedDate,
                'approver' => $approverCopy,
            ];

            $baseline = $this->baselines->applyApprovedChange($project, $kind, $payload, (string) $changeRequest->getKey(), $actor);
            $resulting[$kind->value] = $baseline->version;
        }

        return $resulting;
    }

    /**
     * @param  list<string>  $affected
     * @param  array<string, mixed>  $proposed
     */
    private function dryRunProposal(ProjectPlan $plan, array $affected, array $proposed): void
    {
        $simulated = clone $plan;

        foreach (self::APPLY_ORDER as $kind) {
            if (! in_array($kind->value, $affected, true)) {
                continue;
            }

            $payload = $proposed[$kind->value] ?? null;
            if (! is_array($payload)) {
                throw new InvalidChangeProposal("Debes especificar la modificación propuesta para la línea base de {$kind->label()}.");
            }

            $fields = $this->applier->apply($simulated, $kind, $payload);
            $simulated->fill($fields);
        }
    }

    /**
     * @param  array<int, mixed>  $raw
     * @return list<string>
     */
    private function normalizeAffectedBaselines(array $raw): array
    {
        $valid = array_map(static fn (BaselineKind $kind): string => $kind->value, BaselineKind::cases());
        $selected = array_values(array_unique(array_filter(
            array_map('strval', $raw),
            static fn (string $value): bool => in_array($value, $valid, true),
        )));

        if ($selected === []) {
            throw new InvalidChangeProposal('Selecciona al menos una línea base afectada (alcance, cronograma o costo).');
        }

        return $selected;
    }

    private function frozenPlanFor(Project $project): ProjectPlan
    {
        $this->baselines->reconcile($project);
        $plan = ProjectPlan::query()->where('project_id', $project->getProjectId())->first();

        if ($plan === null || ! $plan->isFrozen()) {
            throw new BaselineNotFrozen;
        }

        return $plan;
    }

    private function nextSequence(Project $project): int
    {
        $last = ChangeRequest::query()
            ->where('project_id', $project->getProjectId())
            ->orderByDesc('sequence')
            ->first();

        return ($last !== null ? (int) $last->sequence : 0) + 1;
    }

    /**
     * @return array{path: string, original_name: string, mime: string, size: int}
     */
    private function storeAttachment(Project $project, ChangeRequest $changeRequest, UploadedFile $file): array
    {
        $path = Storage::disk('local')->putFile(
            'change-requests/'.$project->getProjectId().'/'.$changeRequest->code,
            $file,
        );

        return [
            'path' => (string) $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => (string) ($file->getClientMimeType() ?? 'application/octet-stream'),
            'size' => (int) $file->getSize(),
        ];
    }

    private function ensureActive(Project $project): void
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }
    }
}
