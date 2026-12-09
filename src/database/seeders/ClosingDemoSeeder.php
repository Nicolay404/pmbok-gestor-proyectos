<?php

namespace Database\Seeders;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\ClosingReport;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use App\Services\Closing\ClosingReportBuilder;
use App\Services\ClosingDeliverableSync;
use App\Services\ClosingReportService;
use App\Services\LessonConsolidationService;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración de la fase de Cierre (spec 009, FR-022). `DemoProjectSeeder` deja un proyecto Cerrado con su
 * informe final y sus lecciones consolidadas, y otro Activo en Cierre con las condiciones cumplidas a la espera del
 * informe, la consolidación y la aprobación. `run()` completa por su cuenta los proyectos Cerrados sembrados antes de
 * esta spec. Idempotente.
 */
class ClosingDemoSeeder extends Seeder
{
    public function run(): void
    {
        Project::query()
            ->where('current_phase', Phase::Closing->value)
            ->where('status', ProjectStatus::Closed->value)
            ->get()
            ->each(function (Project $project): void {
                $manager = User::query()->find($project->getProjectManagerId());

                if ($manager !== null) {
                    self::backfillClosed($project, $manager);
                }
            });
    }

    /**
     * Deja un proyecto Activo en Cierre listo para aprobar: informe final guardado, lecciones consolidadas y
     * entregables de la fase completos.
     */
    public static function closeFor(Project $project, User $manager): void
    {
        if (LessonLearned::query()->where('project_id', $project->getProjectId())->doesntExist()) {
            return;
        }

        app(ClosingReportService::class)->save($project, self::conclusion(), $manager);
        app(LessonConsolidationService::class)->confirm($project, $manager);
        app(ClosingDeliverableSync::class)->sync($project, $manager);
    }

    /**
     * Un proyecto ya Cerrado no admite el servicio (solo lectura): se escriben los registros directamente.
     */
    private static function backfillClosed(Project $project, User $manager): void
    {
        $projectId = $project->getProjectId();

        if (ClosingReport::query()->where('project_id', $projectId)->doesntExist()) {
            ClosingReport::query()->create([
                'project_id' => $projectId,
                'version' => 1,
                'conclusion' => self::conclusion(),
                'figures' => app(ClosingReportBuilder::class)->build($project, now()->startOfDay()),
                'report_date' => now()->startOfDay(),
                'created_by' => (string) $manager->getKey(),
            ]);
        }

        $lessons = LessonLearned::query()->where('project_id', $projectId)->count();

        if ($lessons > 0 && LessonConsolidation::query()->where('project_id', $projectId)->doesntExist()) {
            LessonConsolidation::query()->create([
                'project_id' => $projectId,
                'lessons_count' => $lessons,
                'confirmed_by' => (string) $manager->getKey(),
                'confirmed_at' => now(),
            ]);
        }
    }

    private static function conclusion(): string
    {
        return 'El proyecto cumplió el alcance acordado y todas las entregas fueron aceptadas por el cliente.';
    }
}
