<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\DeliverableService;
use Illuminate\Database\Migrations\Migration;

/**
 * FR-016a de la spec 004 (research R6): los entregables de Inicio completados a mano antes de la spec
 * vuelven a pendiente en los proyectos Activos en Inicio, para que solo se completen desde sus artefactos.
 * Cada reapertura se audita con actor nulo (sistema). Idempotente: lo pendiente no cambia.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    private const KEYS = ['project_charter', 'stakeholder_register', 'sponsor_approval'];

    public function up(): void
    {
        $deliverables = app(DeliverableService::class);

        Project::query()
            ->where('current_phase', Phase::Initiation->value)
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
        // Sin vuelta atrás: los entregables se vuelven a completar desde el registro de interesados y el acta.
    }
};
