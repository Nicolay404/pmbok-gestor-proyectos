<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\TaskStatus;
use App\Exceptions\Execution\DeliveryAccepted;
use App\Exceptions\Execution\DeliveryNotReady;
use App\Exceptions\Execution\InvalidDecision;
use App\Exceptions\Execution\NotADelivery;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\DeliveryItem;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\Stakeholder;
use App\Models\Task;
use App\Models\User;
use App\Services\Execution\DeliveryItems;
use App\Services\Execution\TaskRules;
use App\Services\Planning\ScopeTree;
use Illuminate\Support\Carbon;
use MongoDB\BSON\ObjectId;

/**
 * Entregables de la ejecución y aceptación del cliente (historia 4, research R5). Un entregable se deriva del plan y de las
 * tareas; solo se guarda cuando se presenta. El rechazo escribe un evento con id determinista y luego reabre cada tarea
 * "Hecha" (una escritura por tarea), de modo que repetirlo tras un fallo no duplica el evento y termina el trabajo.
 */
class DeliveryService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ExecutionDeliverableSync $sync,
        private readonly PlanningService $planning,
        private readonly QualityService $quality,
    ) {}

    /**
     * Entregables del proyecto en el orden del plan, con su estado, tareas, tareas que faltan, criterios e historial
     * (contrato para la spec 009).
     *
     * @return list<array{id: string, label: string, item: array<string, mixed>, status: DeliveryStatus, tasks: list<array<string, mixed>>, missing: list<array<string, mixed>>, criteria: list<string>, history: list<array<string, mixed>>}>
     */
    public function items(Project $project): array
    {
        $plan = $this->planning->forProject($project);
        $derived = $this->derived($project, $plan);
        $labels = $plan !== null ? ScopeTree::labels($plan->scope_items) : [];
        $documents = $this->documents($project);
        $criteria = $this->quality->forProject($project);
        $rows = [];

        foreach ($derived as $id => $delivery) {
            $document = $documents[$id] ?? null;
            $texts = $criteria->where('scope_item_id', $id)->map(fn ($criterion): string => $criterion->description)->values()->all();

            if (($delivery['item']['acceptance_criterion'] ?? null) !== null && $delivery['item']['acceptance_criterion'] !== '') {
                $texts[] = (string) $delivery['item']['acceptance_criterion'];
            }

            $rows[] = [
                'id' => $id,
                'label' => $labels[$id] ?? (string) $delivery['item']['name'],
                'item' => $delivery['item'],
                'status' => $document !== null ? $document->status : DeliveryStatus::InProgress,
                'tasks' => $delivery['tasks'],
                'missing' => DeliveryItems::tasksOf($delivery, true),
                'criteria' => $texts,
                'history' => $document !== null ? $document->history : [],
            ];
        }

        return $rows;
    }

    /**
     * Devuelve el id si el elemento es un entregable del proyecto, o `null`.
     */
    public function find(Project $project, string $scopeItemId): ?string
    {
        return array_key_exists($scopeItemId, $this->derived($project, $this->planning->forProject($project))) ? $scopeItemId : null;
    }

    /**
     * Id del elemento de alcance al que pertenece una tarea con ese vínculo, si es un paquete de trabajo o un elemento de
     * backlog del plan.
     */
    public function scopeItemFor(Project $project, ?string $activityId, ?string $backlogItemId): ?string
    {
        $plan = $this->planning->forProject($project);

        if ($plan === null) {
            return null;
        }

        if ($backlogItemId !== null) {
            $item = ScopeTree::find($plan->scope_items, $backlogItemId);

            return $item !== null && $item['kind'] === 'backlog' ? $backlogItemId : null;
        }

        $activity = collect($plan->activities)->first(fn (array $row): bool => (string) $row['id'] === (string) $activityId);
        $scopeId = $activity['scope_item_id'] ?? null;

        return $scopeId !== null && ScopeTree::isWorkPackage($plan->scope_items, (string) $scopeId) ? (string) $scopeId : null;
    }

    /**
     * @throws ProjectNotActive
     * @throws NotADelivery
     * @throws DeliveryNotReady
     * @throws InvalidDecision
     */
    public function present(Project $project, string $scopeItemId, User $actor): DeliveryItem
    {
        $this->ensureActive($project);
        $delivery = $this->derived($project, $this->planning->forProject($project))[$scopeItemId] ?? throw new NotADelivery;
        $document = $this->document($project, $scopeItemId);

        if ($document?->status === DeliveryStatus::Accepted) {
            throw new InvalidDecision('Ese entregable ya fue aceptado por el cliente.');
        }

        if ($document?->status === DeliveryStatus::Presented) {
            return $document;
        }

        $missing = DeliveryItems::tasksOf($delivery, true);
        if ($missing !== []) {
            throw new DeliveryNotReady(array_map(fn (array $task): string => (string) $task['name'], $missing));
        }

        $before = $document !== null ? $this->auditView($document) : null;
        $event = $this->event('presented', $this->nextEventId($scopeItemId, 'presented', $document), Carbon::today(), $actor, null, null);
        $document ??= new DeliveryItem(['project_id' => $project->getProjectId(), 'scope_item_id' => $scopeItemId, 'history' => []]);
        $document->fill(['status' => DeliveryStatus::Presented->value, 'history' => [...$document->history, $event]])->save();

        $this->audit->record('delivery.presented', 'delivery_item', (string) $document->getKey(), $before, $this->auditView($document), $actor);
        $this->sync->sync($project, $actor);

        return $document;
    }

    /**
     * Registra la decisión del cliente sobre un entregable presentado. Un rechazo exige el motivo, devuelve el entregable a
     * "En trabajo" y reabre sus tareas "Hechas" con avance 99.
     *
     * @param  string  $decision  `accepted` o `rejected`.
     *
     * @throws ProjectNotActive
     * @throws NotADelivery
     * @throws InvalidDecision
     */
    public function decide(Project $project, string $scopeItemId, string $decision, string $stakeholderId, Carbon $decidedOn, ?string $reason, User $actor): DeliveryItem
    {
        $this->ensureActive($project);
        $delivery = $this->derived($project, $this->planning->forProject($project))[$scopeItemId] ?? throw new NotADelivery;

        if (! in_array($decision, ['accepted', 'rejected'], true)) {
            throw new InvalidDecision;
        }

        $reason = $reason === null ? null : trim($reason);
        if ($decision === 'rejected' && ($reason === null || $reason === '')) {
            throw new InvalidDecision('Escribe el motivo del rechazo.');
        }

        $stakeholder = Stakeholder::query()->where('project_id', $project->getProjectId())->find($stakeholderId);
        if ($stakeholder === null || ! $stakeholder->isActive()) {
            throw new InvalidDecision('Elige un interesado activo de este proyecto.');
        }

        $document = $this->document($project, $scopeItemId);
        $person = ['id' => (string) $stakeholder->getKey(), 'name' => $stakeholder->name];
        $on = $decidedOn->toDateString();

        // Repetir un rechazo ya escrito (por ejemplo tras un fallo a mitad) solo termina de reabrir las tareas.
        $last = $document !== null && $document->history !== [] ? $document->history[array_key_last($document->history)] : null;
        if (
            $decision === 'rejected' && $document?->status === DeliveryStatus::InProgress && $last !== null
            && $last['kind'] === 'rejected' && $last['on'] === $on && ($last['stakeholder']['id'] ?? null) === $person['id'] && $last['reason'] === $reason
        ) {
            $this->reopenTasks($project, $delivery, $actor);
            $this->sync->sync($project, $actor);

            return $document;
        }

        if ($document === null || $document->status !== DeliveryStatus::Presented) {
            throw new InvalidDecision('El entregable debe estar presentado para registrar la decisión del cliente.');
        }

        $before = $this->auditView($document);
        $event = $this->event($decision, $this->nextEventId($scopeItemId, $decision, $document, $on.'|'.$person['id'].'|'.$reason), $decidedOn, $actor, $person, $decision === 'rejected' ? $reason : null);
        $document->fill([
            'status' => ($decision === 'accepted' ? DeliveryStatus::Accepted : DeliveryStatus::InProgress)->value,
            'history' => [...$document->history, $event],
        ])->save();

        $this->audit->record('delivery.'.$decision, 'delivery_item', (string) $document->getKey(), $before, $this->auditView($document), $actor);

        if ($decision === 'rejected') {
            $this->reopenTasks($project, $delivery, $actor);
        }

        $this->sync->sync($project, $actor);

        return $document;
    }

    /**
     * Rechaza cambios en un entregable aceptado: sus tareas no se mueven, no se eliminan ni se añaden (FR-016).
     *
     * @throws DeliveryAccepted
     */
    public function assertEditable(Project $project, ?string $scopeItemId, ?string $message = null): void
    {
        if ($scopeItemId !== null && $this->document($project, $scopeItemId)?->status === DeliveryStatus::Accepted) {
            throw $message === null ? new DeliveryAccepted : new DeliveryAccepted($message);
        }
    }

    /**
     * Un cambio en las tareas de un entregable presentado lo devuelve a "En trabajo" con un evento `returned` (FR-025).
     *
     * @param  list<string|null>  $scopeItemIds
     */
    public function taskChanged(Project $project, array $scopeItemIds, string $reason, User $actor): void
    {
        foreach (array_unique(array_filter($scopeItemIds)) as $scopeItemId) {
            $document = $this->document($project, $scopeItemId);

            if ($document?->status !== DeliveryStatus::Presented) {
                continue;
            }

            $before = $this->auditView($document);
            $document->fill([
                'status' => DeliveryStatus::InProgress->value,
                'history' => [...$document->history, $this->event('returned', (string) new ObjectId, Carbon::today(), $actor, null, $reason)],
            ])->save();

            $this->audit->record('delivery.returned', 'delivery_item', (string) $document->getKey(), $before, $this->auditView($document), $actor);
        }
    }

    /**
     * @param  array{item: array<string, mixed>, tasks: list<array<string, mixed>>}  $delivery
     */
    private function reopenTasks(Project $project, array $delivery, User $actor): void
    {
        foreach (DeliveryItems::tasksOf($delivery) as $row) {
            $task = Task::query()->where('project_id', $project->getProjectId())->find((string) $row['id']);

            if ($task === null || $task->status !== TaskStatus::Done) {
                continue;
            }

            $before = $this->taskView($task);
            $result = TaskRules::transition([
                'status' => $task->status,
                'progress' => $task->progress,
                'actual_start' => $task->actual_start,
                'actual_end' => $task->actual_end,
            ], TaskStatus::InProgress, 99, Carbon::today());

            $task->fill($result + ['updated_by' => (string) $actor->getKey()])->save();
            $this->audit->record('task.moved', 'task', (string) $task->getKey(), $before, $this->taskView($task), $actor);
        }
    }

    /**
     * @return array<string, array{item: array<string, mixed>, tasks: list<array<string, mixed>>}>
     */
    private function derived(Project $project, ?ProjectPlan $plan): array
    {
        if ($plan === null) {
            return [];
        }

        $tasks = Task::query()->where('project_id', $project->getProjectId())->get()->map(fn (Task $task): array => [
            'id' => (string) $task->getKey(),
            'name' => $task->name,
            'status' => $task->status->value,
            'progress' => $task->progress,
            'activity_id' => $task->activity_id,
            'backlog_item_id' => $task->backlog_item_id,
        ])->all();

        return DeliveryItems::derive($plan->scope_items, $plan->activities, $tasks);
    }

    /**
     * @return array<string, DeliveryItem>
     */
    private function documents(Project $project): array
    {
        $documents = [];

        foreach (DeliveryItem::query()->where('project_id', $project->getProjectId())->get() as $document) {
            $documents[$document->scope_item_id] = $document;
        }

        return $documents;
    }

    private function document(Project $project, string $scopeItemId): ?DeliveryItem
    {
        return DeliveryItem::query()->where('project_id', $project->getProjectId())->where('scope_item_id', $scopeItemId)->first();
    }

    /**
     * Id del evento fijado por el servicio: depende del contenido y de la posición en el historial, así que una repetición
     * idéntica produce el mismo id y un segundo rechazo igual, tras presentar de nuevo, produce otro.
     */
    private function nextEventId(string $scopeItemId, string $kind, ?DeliveryItem $document, string $content = ''): string
    {
        return substr(hash('sha256', $scopeItemId.'|'.$kind.'|'.($document !== null ? count($document->history) : 0).'|'.$content), 0, 32);
    }

    /**
     * @param  array{id: string, name: string}|null  $stakeholder
     * @return array<string, mixed>
     */
    private function event(string $kind, string $id, Carbon $on, User $actor, ?array $stakeholder, ?string $reason): array
    {
        return [
            'id' => $id,
            'kind' => $kind,
            'on' => $on->toDateString(),
            'by' => (string) $actor->getKey(),
            'stakeholder' => $stakeholder,
            'reason' => $reason,
        ];
    }

    private function ensureActive(Project $project): void
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditView(DeliveryItem $document): array
    {
        return [
            'project_id' => $document->project_id,
            'scope_item_id' => $document->scope_item_id,
            'status' => $document->status->value,
            'events' => count($document->history),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function taskView(Task $task): array
    {
        return [
            'project_id' => $task->project_id,
            'name' => $task->name,
            'status' => $task->status->value,
            'progress' => $task->progress,
            'actual_end' => $task->actual_end?->toDateString(),
        ];
    }
}
