<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\DeliverableService;
use Illuminate\Database\Migrations\Migration;

/**
 * Spec 007 (research R11): el registro de incidentes y la aceptación del cliente completados a mano antes del PR 2,
 * y que ahora se completan desde su artefacto, vuelven a pendiente en los proyectos Activos en Ejecución. Cada reapertura
 * se audita con actor nulo (sistema). Idempotente: lo pendiente no cambia. Es la parte P2; la parte P1
 * (`task_board` y `actuals_log`) tiene su propia migración.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    private const KEYS = ['issue_log', 'client_acceptance'];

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
