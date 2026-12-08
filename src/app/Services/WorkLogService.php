<?php

namespace App\Services;

use App\Data\CharterData;
use App\Exceptions\Execution\ExecutionLimitReached;
use App\Exceptions\Execution\InvalidWorkLog;
use App\Exceptions\Execution\MemberNotAssignable;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\Project;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\WorkLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Registros de trabajo de las tareas (historia 2, FR-008 y FR-009): horas y monto por registro, de última escritura y con
 * auditoría. El costo real de una tarea es la suma exacta de los montos en centavos.
 */
class WorkLogService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ExecutionDeliverableSync $sync,
    ) {}

    /**
     * Registros del proyecto, el más reciente primero, con filtro opcional por tarea.
     *
     * @return Collection<int, WorkLog>
     */
    public function forProject(Project $project, ?string $taskId = null): Collection
    {
        $query = WorkLog::query()->where('project_id', $project->getProjectId());

        if ($taskId !== null && $taskId !== '') {
            $query->where('task_id', $taskId);
        }

        return $query->orderBy('worked_on', 'desc')->orderBy('created_at', 'desc')->get()->values();
    }

    /**
     * @param  array<string, mixed>  $data  `worked_on`, `member_id`, `hours`, `amount` (texto) y `note`.
     *
     * @throws ProjectNotActive
     * @throws ExecutionLimitReached
     * @throws MemberNotAssignable
     * @throws InvalidWorkLog
     */
    public function create(Project $project, Task $task, array $data, User $actor): WorkLog
    {
        $this->ensureActive($project);

        if (WorkLog::query()->where('project_id', $project->getProjectId())->count() >= (int) config('execution.limits.work_logs')) {
            throw new ExecutionLimitReached('Se alcanzó el máximo de registros de trabajo del proyecto.');
        }

        $log = WorkLog::query()->create($this->attributes($project, $data) + [
            'project_id' => $project->getProjectId(),
            'task_id' => (string) $task->getKey(),
            'created_by' => (string) $actor->getKey(),
            'updated_by' => (string) $actor->getKey(),
        ]);

        $this->audit->record('worklog.created', 'work_log', (string) $log->getKey(), null, $this->auditView($log), $actor);
        $this->sync->sync($project, $actor);

        return $log;
    }

    /**
     * @param  array<string, mixed>  $data  Los mismos campos que el alta.
     */
    public function update(WorkLog $log, array $data, User $actor): WorkLog
    {
        $project = $this->projectOf($log);
        $before = $this->auditView($log);

        $log->fill($this->attributes($project, $data) + ['updated_by' => (string) $actor->getKey()])->save();

        $this->audit->record('worklog.updated', 'work_log', (string) $log->getKey(), $before, $this->auditView($log), $actor);
        $this->sync->sync($project, $actor);

        return $log;
    }

    public function delete(WorkLog $log, User $actor): void
    {
        $project = $this->projectOf($log);
        $id = (string) $log->getKey();
        $before = $this->auditView($log);

        $log->delete();

        $this->audit->record('worklog.deleted', 'work_log', $id, $before, null, $actor);
        $this->sync->sync($project, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws MemberNotAssignable
     * @throws InvalidWorkLog
     */
    private function attributes(Project $project, array $data): array
    {
        $workedOn = Carbon::parse((string) $data['worked_on'])->startOfDay();
        $hours = (float) str_replace(',', '.', trim((string) ($data['hours'] ?? '')) === '' ? '0' : (string) $data['hours']);
        $cents = $this->cents((string) ($data['amount'] ?? ''));

        if ($workedOn->isFuture()) {
            throw new InvalidWorkLog('La fecha de trabajo no puede ser futura.');
        }

        if ($hours < 0 || $hours > (float) config('execution.max_hours') || fmod($hours * 4, 1.0) !== 0.0) {
            throw new InvalidWorkLog('Las horas van de 0 a '.config('execution.max_hours').' en múltiplos de 0,25.');
        }

        if ($hours <= 0 && $cents <= 0) {
            throw new InvalidWorkLog('Indica horas o un monto mayor que cero.');
        }

        $note = isset($data['note']) ? trim((string) $data['note']) : '';

        return [
            'worked_on' => $workedOn,
            'member' => $this->member($project, (string) ($data['member_id'] ?? ''), $workedOn),
            'hours' => $hours,
            'amount_cents' => $cents,
            'note' => $note === '' ? null : $note,
        ];
    }

    /**
     * Convierte el importe a centavos; vacío o cero valen 0 porque `budgetToCents()` rechaza el cero.
     *
     * @throws InvalidWorkLog
     */
    private function cents(string $amount): int
    {
        $amount = trim($amount);

        if ($amount === '' || preg_match('/^0+(?:[.,]0{1,2})?$/', $amount) === 1) {
            return 0;
        }

        try {
            return CharterData::budgetToCents($amount);
        } catch (InvalidArgumentException) {
            throw new InvalidWorkLog('El monto no es válido: usa hasta 2 decimales.');
        }
    }

    /**
     * @return array{id: string, name: string}
     *
     * @throws MemberNotAssignable
     */
    private function member(Project $project, string $memberId, Carbon $workedOn): array
    {
        $member = TeamMember::query()->where('project_id', $project->getProjectId())->find($memberId);

        if ($member === null || ($member->left_on !== null && ! $workedOn->lt($member->left_on))) {
            throw new MemberNotAssignable('Elige un miembro del equipo que estuviera activo en la fecha del trabajo.');
        }

        return ['id' => (string) $member->getKey(), 'name' => $member->name];
    }

    private function projectOf(WorkLog $log): Project
    {
        $project = Project::query()->find($log->project_id);

        if ($project === null) {
            throw new ProjectNotActive;
        }

        $this->ensureActive($project);

        return $project;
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
    private function auditView(WorkLog $log): array
    {
        return [
            'project_id' => $log->project_id,
            'task_id' => $log->task_id,
            'worked_on' => $log->worked_on->toDateString(),
            'member_id' => $log->member['id'] ?? null,
            'member_name' => $log->member['name'] ?? null,
            'hours' => $log->hours,
            'amount_cents' => $log->amount_cents,
            'note' => $log->note,
        ];
    }
}
