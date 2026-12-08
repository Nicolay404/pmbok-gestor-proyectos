<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\DeliverableService;
use Illuminate\Database\Migrations\Migration;

/**
 * Spec 007 (research R11): el tablero de tareas y el registro de horas y costos reales completados a mano antes de la spec,
 * y que ahora se completan desde su artefacto, vuelven a pendiente en los proyectos Activos en Ejecución. Cada reapertura
 * se audita con actor nulo (sistema). Idempotente: lo pendiente no cambia. Es la parte P1; `issue_log` y
 * `client_acceptance` tendrán su propia migración en el PR 2.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    private const KEYS = ['task_board', 'actuals_log'];

    public function up(): void
    {
        $deliverables = app(DeliverableService::class);

        Project::query()
            ->where('current_phase', Phase::Execution->value)
            ->where('status', ProjectStatus::Active->value)
            ->get()
            ->each(function (Project $project) use ($deliverables): void {
                foreach (self::KEYS as $key) {
                    if ($deliverables->reopenByKey($project, $key, null)) {
                        $project = $project->fresh() ?? $project;
                    }
                }
            });
    }

    public function down(): void
    {
        // Sin vuelta atrás: los entregables se vuelven a completar desde sus artefactos.
    }
};
