<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\DeliverableService;
use Illuminate\Database\Migrations\Migration;

/**
 * Spec 008 (research R6): los entregables de Seguimiento y control completados a mano antes de esta spec
 * vuelven a pendiente en proyectos Activos en dicha fase para derivarse únicamente de sus artefactos.
 * Idempotente: lo pendiente no cambia y cada reapertura se audita con actor nulo (sistema).
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    /**
     * @var list<string>
     */
    private const array KEYS = ['earned_value_report', 'change_log', 'risk_followup'];

    public function up(): void
    {
        $deliverables = app(DeliverableService::class);

        Project::query()
            ->where('current_phase', Phase::MonitoringControl->value)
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
        // Sin vuelta atrás: los entregables se completan desde los artefactos de Seguimiento y control.
    }
};
