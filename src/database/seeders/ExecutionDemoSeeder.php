<?php

namespace Database\Seeders;

use App\Enums\Phase;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\ExecutionDeliverableSync;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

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

    public function run(): void
    {
        foreach (DemoProjectSeeder::projectNames() as $name) {
            $project = Project::query()->where('name', $name)->first();

            if ($project === null || $project->current_phase !== Phase::Execution && ! Phase::Execution->isBefore($project->current_phase)) {
                continue;
            }

            if (Task::query()->where('project_id', $project->getProjectId())->exists()) {
                continue;
            }

            self::tasksFor($project, Phase::Execution->isBefore($project->current_phase));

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
