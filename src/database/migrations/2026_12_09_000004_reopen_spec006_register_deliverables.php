<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\DeliverableService;
use Illuminate\Database\Migrations\Migration;

/**
 * FR-024a de la spec 006 (research R5): los entregables de Planificación completados a mano antes de la spec, y que ahora
 * se completan desde su artefacto, vuelven a pendiente en los proyectos Activos en Planificación. Cada reapertura se
 * audita con actor nulo (sistema). Idempotente: lo pendiente no cambia. Es la parte P2 (equipo, RACI, riesgos,
 * comunicaciones y calidad); la parte P1 tiene su propia migración.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    private const KEYS = ['raci_matrix', 'risk_register', 'communications_plan', 'quality_criteria'];

    public function up(): void
    {
        $deliverables = app(DeliverableService::class);

        Project::query()
            ->where('current_phase', Phase::Planning->value)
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
