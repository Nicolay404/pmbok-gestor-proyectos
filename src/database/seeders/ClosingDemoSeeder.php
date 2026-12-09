<?php

namespace Database\Seeders;

use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use App\Services\ClosingDeliverableSync;
use App\Services\ClosingReportService;
use App\Services\LessonConsolidationService;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración de la fase de Cierre (spec 009, FR-022). `closeFor()` deja un proyecto en Cierre listo para
 * aprobar el cierre: informe final guardado, lecciones consolidadas y entregables de la fase completos.
 */
class ClosingDemoSeeder extends Seeder
{
    public function run(): void
    {
        // El resto de escenarios de demostración se añade en el PR 2 (tasks.md T037).
    }

    public static function closeFor(Project $project, User $manager): void
    {
        if (LessonLearned::query()->where('project_id', $project->getProjectId())->doesntExist()) {
            return;
        }

        app(ClosingReportService::class)->save($project, 'El proyecto cumplió el alcance acordado y todas las entregas fueron aceptadas por el cliente.', $manager);
        app(LessonConsolidationService::class)->confirm($project, $manager);
        app(ClosingDeliverableSync::class)->sync($project, $manager);
    }
}
