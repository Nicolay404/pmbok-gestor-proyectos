<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\DeliverableService;
use Illuminate\Database\Migrations\Migration;

/**
 * Spec 009: los entregables de Cierre completados a mano antes de esta spec vuelven a pendiente en proyectos
 * Activos en dicha fase para derivarse únicamente de sus artefactos. Idempotente y auditado con actor nulo (sistema).
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    /**
     * @var list<string>
     */
    private const array KEYS = ['formal_acceptance', 'final_report', 'lessons_learned'];

    public function up(): void
    {
        $deliverables = app(DeliverableService::class);

        Project::query()
            ->where('current_phase', Phase::Closing->value)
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
        // Sin vuelta atrás: los entregables se completan desde los artefactos de Cierre.
    }
};
