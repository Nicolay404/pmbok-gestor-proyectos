<?php

namespace Database\Seeders;

use App\Enums\DeliveryStatus;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\Phase;
use App\Enums\TaskStatus;
use App\Models\DeliveryItem;
use App\Models\Incident;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\Stakeholder;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Execution\DeliveryItems;
use App\Services\ExecutionDeliverableSync;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use MongoDB\BSON\ObjectId;

/**
 * Ejecución de los proyectos de demostración (spec 007, research R11). Crea una tarea por actividad del plan, con
 * responsables del equipo y registros de trabajo: todas "Hechas" en los proyectos que ya pasaron por Ejecución, y en
 * varios estados en el que sigue en ella. Inicio y Planificación no reciben nada. Idempotente: no toca un proyecto que ya
 * tiene tareas. Escribe con los modelos porque los proyectos Cerrados no admiten cambios por los servicios.
 */
class ExecutionDemoSeeder extends Seeder
{
    /** Tarifa de demostración por hora, en centavos de dólar. */
    private const int HOURLY_RATE_CENTS = 2500;

    /**
     * Estados de las tareas del proyecto que sigue en Ejecución, por orden de actividad: estado y avance.
     *
     * @var list<array{0: TaskStatus, 1: int}>
     */
    private const array PARTIAL = [
        [TaskStatus::Done, 100],
        [TaskStatus::InProgress, 60],
        [TaskStatus::InReview, 90],
        [TaskStatus::Todo, 0],
    ];

    /**
     * Crea las tareas de un proyecto a partir de las actividades de su plan (sin hitos) y sus registros de trabajo.
     * Con `$complete` todas quedan "Hechas"; si no, en varios estados y con registros solo las que ya empezaron.
     */
    public static function tasksFor(Project $project, bool $complete): void
    {
        $projectId = $project->getProjectId();
        $plan = ProjectPlan::query()->where('project_id', $projectId)->first();
        $team = TeamMember::query()->where('project_id', $projectId)->orderBy('name')->get()->values();

        if ($plan === null || $team->isEmpty()) {
            return;
        }

        $today = Carbon::today();
        $index = 0;

        foreach ($plan->activities as $activity) {
            if ($activity['is_milestone'] ?? false) {
                continue;
            }

            [$status, $progress] = $complete ? [TaskStatus::Done, 100] : self::PARTIAL[$index % count(self::PARTIAL)];
            $member = $team[$index % $team->count()];
            $start = Carbon::instance($activity['start'])->startOfDay();
            $end = Carbon::instance($activity['end'])->startOfDay();
            $started = $status !== TaskStatus::Todo;

            $task = Task::query()->create([
                'project_id' => $projectId,
                'name' => $activity['name'],
                'description' => null,
                'status' => $status->value,
                'progress' => $progress,
                'assignee' => ['type' => 'team_member', 'id' => (string) $member->getKey(), 'name' => $member->name],
                'planned_start' => $start,
                'planned_end' => $end,
                'actual_start' => $started ? $start->copy()->min($today) : null,
                'actual_end' => $status === TaskStatus::Done ? $end->copy()->min($today) : null,
                'activity_id' => (string) $activity['id'],
                'backlog_item_id' => null,
                'created_by' => $project->manager_id,
                'updated_by' => $project->manager_id,
            ]);

            if ($started) {
                self::logsFor($project, $task, $member, $start, $end->copy()->min($today->copy()->subDay()));
            }

            $index++;
        }
    }

    /**
     * Incidentes de un proyecto: todos resueltos en los que ya pasaron por Ejecución y, en el que sigue en ella, uno resuelto
     * y otro abierto de prioridad alta.
     */
    public static function incidentsFor(Project $project, bool $complete): void
    {
        $projectId = $project->getProjectId();
        $team = TeamMember::query()->where('project_id', $projectId)->orderBy('name')->get()->values();
        $tasks = Task::query()->where('project_id', $projectId)->orderBy('planned_start')->get()->values();

        if ($team->isEmpty()) {
            return;
        }

        $today = Carbon::today();
        $definitions = [
            ['Lentitud en la consulta de horarios', IncidentPriority::High, true],
            ['Error al cerrar sesión en el navegador móvil', IncidentPriority::Medium, true],
        ];

        if (! $complete) {
            $definitions[1] = ['Los reportes tardan más de 10 segundos', IncidentPriority::High, false];
        }

        foreach ($definitions as $index => [$title, $priority, $resolved]) {
            $member = $team[$index % $team->count()];
            $task = $tasks[$index] ?? null;
            $reported = ($task?->actual_start ?? $today->copy()->subDays(10))->copy()->startOfDay()->min($today->copy()->subDay());

            Incident::query()->create([
                'project_id' => $projectId,
                'title' => $title,
                'description' => null,
                'priority' => $priority->value,
                'status' => $resolved ? IncidentStatus::Resolved->value : IncidentStatus::Open->value,
                'assignee' => ['type' => 'team_member', 'id' => (string) $member->getKey(), 'name' => $member->name],
                'reported_on' => $reported,
                'resolution' => $resolved ? 'Se corrigió la causa y se verificó con el equipo.' : null,
                'resolved_on' => $resolved ? $reported->copy()->addDays(2)->min($today) : null,
                'task_id' => $task !== null ? (string) $task->getKey() : null,
                'created_by' => $project->manager_id,
                'updated_by' => $project->manager_id,
            ]);
        }
    }

    /**
     * Entregas de un proyecto, a partir de los entregables derivados del plan: todas aceptadas en los que ya pasaron por
     * Ejecución y, en el que sigue en ella, el primero presentado tras un rechazo (con su historial) y el resto en trabajo.
     */
    public static function deliveriesFor(Project $project, bool $complete): void
    {
        $projectId = $project->getProjectId();
        $plan = ProjectPlan::query()->where('project_id', $projectId)->first();
        $client = Stakeholder::query()->where('project_id', $projectId)->orderBy('created_at')->get()->first(fn (Stakeholder $stakeholder): bool => $stakeholder->isActive());

        if ($plan === null || $client === null) {
            return;
        }

        $tasks = Task::query()->where('project_id', $projectId)->get()->map(fn (Task $task): array => [
            'id' => (string) $task->getKey(),
            'status' => $task->status->value,
            'activity_id' => $task->activity_id,
            'backlog_item_id' => $task->backlog_item_id,
        ])->all();

        $person = ['id' => (string) $client->getKey(), 'name' => $client->name];
        $today = Carbon::today();
        $event = static fn (string $kind, int $daysAgo, ?string $reason = null): array => [
            'id' => (string) new ObjectId,
            'kind' => $kind,
            'on' => $today->copy()->subDays($daysAgo)->toDateString(),
            'by' => $project->manager_id,
            'stakeholder' => in_array($kind, ['accepted', 'rejected'], true) ? $person : null,
            'reason' => $reason,
        ];

        $first = true;
        foreach (DeliveryItems::derive($plan->scope_items, $plan->activities, $tasks) as $id => $delivery) {
            if ($complete) {
                $document = ['status' => DeliveryStatus::Accepted->value, 'history' => [$event('presented', 4), $event('accepted', 3)]];
            } elseif ($first && DeliveryItems::tasksOf($delivery, true) === []) {
                $document = [
                    'status' => DeliveryStatus::Presented->value,
                    'history' => [$event('presented', 6), $event('rejected', 5, 'Falta la guía de uso para los docentes.'), $event('presented', 1)],
                ];
            } else {
                continue;
            }

            $first = false;
            DeliveryItem::query()->create(['project_id' => $projectId, 'scope_item_id' => $id] + $document);
        }
    }

    public function run(): void
    {
        foreach (DemoProjectSeeder::projectNames() as $name) {
            $project = Project::query()->where('name', $name)->first();

            if ($project === null || ($project->current_phase !== Phase::Execution && ! Phase::Execution->isBefore($project->current_phase))) {
                continue;
            }

            $complete = Phase::Execution->isBefore($project->current_phase);
            $projectId = $project->getProjectId();

            if (! Task::query()->where('project_id', $projectId)->exists()) {
                self::tasksFor($project, $complete);
            }

            if (! Incident::query()->where('project_id', $projectId)->exists()) {
                self::incidentsFor($project, $complete);
            }

            if (! DeliveryItem::query()->where('project_id', $projectId)->exists()) {
                self::deliveriesFor($project, $complete);
            }

            $manager = $project->manager_id !== null ? User::query()->find($project->manager_id) : null;
            if ($project->current_phase === Phase::Execution && $manager instanceof User) {
                app(ExecutionDeliverableSync::class)->sync($project, $manager);
            }
        }
    }

    /**
     * Dos registros por tarea: uno al inicio y otro al final del periodo de trabajo, sin fechas futuras.
     */
    private static function logsFor(Project $project, Task $task, TeamMember $member, Carbon $from, Carbon $to): void
    {
        $to = $to->lt($from) ? $from->copy() : $to;

        foreach ([[$from, 8.0], [$to, 6.5]] as [$day, $hours]) {
            WorkLog::query()->create([
                'project_id' => $project->getProjectId(),
                'task_id' => (string) $task->getKey(),
                'worked_on' => $day->copy()->min(Carbon::today()->subDay()),
                'member' => ['id' => (string) $member->getKey(), 'name' => $member->name],
                'hours' => $hours,
                'amount_cents' => (int) round($hours * self::HOURLY_RATE_CENTS),
                'note' => null,
                'created_by' => $project->manager_id,
                'updated_by' => $project->manager_id,
            ]);
        }
    }
}
