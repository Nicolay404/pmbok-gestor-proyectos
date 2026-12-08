<?php

namespace Database\Seeders;

use App\Enums\BudgetCategory;
use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Enums\RiskStatus;
use App\Models\ChangeRequest;
use App\Models\EvmSnapshot;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\Risk;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\ChangeRequestService;
use App\Services\EarnedValueService;
use App\Services\LessonLearnedService;
use App\Services\MonitoringDeliverableSync;
use App\Services\RiskTrackingService;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración de Seguimiento, control y cambios (spec 008, FR-024, SC-006).
 * Siembra cortes EVM, una solicitud de cambio aprobada (versión 2 de línea base conservando v1),
 * una solicitud rechazada, seguimiento de riesgos con un riesgo materializado y lecciones aprendidas.
 * Idempotente: no vuelve a crear registros si el proyecto ya los tiene sembrados.
 */
class MonitoringDemoSeeder extends Seeder
{
    public function run(): void
    {
        Project::query()
            ->where('current_phase', Phase::MonitoringControl->value)
            ->get()
            ->each(function (Project $project): void {
                if (! $project->status->allowsWork()) {
                    return;
                }

                $manager = User::query()->find($project->getProjectManagerId());
                if ($manager === null) {
                    return;
                }

                self::seedFullFor($project, $manager);
            });
    }

    /**
     * Siembra los artefactos mínimos de Seguimiento y control necesarios para completar los 3 entregables
     * durante `DemoProjectSeeder` sin alterar las líneas base v1 esperadas por `PlanningDemoSeederTest`.
     */
    public static function seedForPhasePass(Project $project, User $manager): void
    {
        $projectId = $project->getProjectId();
        $plan = ProjectPlan::query()->where('project_id', $projectId)->first();
        if ($plan === null || ! $plan->isFrozen()) {
            return;
        }

        if (! EvmSnapshot::query()->where('project_id', $projectId)->exists()) {
            app(EarnedValueService::class)->recordSnapshot(
                $project,
                now()->subDays(14),
                'Primer corte quincenal frente a línea base vigente.',
                $manager,
            );
        }

        $changes = app(ChangeRequestService::class);
        if (! ChangeRequest::query()->where('project_id', $projectId)->exists() && ! $changes->hasNoChangesDeclaration($project)) {
            $changes->declareNoChanges($project, $manager);
        }

        self::seedRiskTracking($project, $manager);
        self::seedLessons($project, $manager);

        app(MonitoringDeliverableSync::class)->sync($project->fresh() ?? $project, $manager);
    }

    /**
     * Siembra el escenario completo de demostración en Seguimiento y control (incluye SC-001 aprobada -> v2 y SC-002 rechazada).
     */
    public static function seedFullFor(Project $project, User $manager): void
    {
        $projectId = $project->getProjectId();
        $plan = ProjectPlan::query()->where('project_id', $projectId)->first();
        if ($plan === null || ! $plan->isFrozen()) {
            return;
        }

        self::seedForPhasePass($project, $manager);

        if (! ChangeRequest::query()->where('project_id', $projectId)->exists()) {
            $sponsor = Stakeholder::query()->where('project_id', $projectId)->where('status', 'active')->first();
            self::seedChangeRequests($project, $plan, $sponsor, $manager);

            app(EarnedValueService::class)->recordSnapshot(
                $project->fresh() ?? $project,
                now()->subDays(2),
                'Corte actualizado tras aprobación de SC-001.',
                $manager,
            );
        }

        app(MonitoringDeliverableSync::class)->sync($project->fresh() ?? $project, $manager);
    }

    private static function seedChangeRequests(Project $project, ProjectPlan $plan, ?Stakeholder $sponsor, User $manager): void
    {
        $changes = app(ChangeRequestService::class);
        $firstLine = $plan->budget_lines[0] ?? null;
        $firstActivity = $plan->activities[0] ?? null;

        if ($sponsor === null || $firstLine === null || $firstActivity === null) {
            return;
        }

        $approvedCr = $changes->create($project, [
            'title' => 'Refuerzo de entorno de integración y pruebas',
            'description' => 'Se añade una partida para infraestructura dedicada de pruebas de integración contable.',
            'justification' => 'Las pruebas en ambiente compartido introdujeron bloqueos en el avance del equipo.',
            'affected_baselines' => ['cost'],
            'impact' => [
                'scope' => 'Mantiene el alcance funcional sin variaciones.',
                'schedule' => 'Evita un retraso estimado de 8 días en la fase de pruebas.',
                'cost' => 'Incrementa la línea base de costo en $2,500.00.',
            ],
            'proposed_changes' => [
                'cost' => [
                    'action' => 'add_line',
                    'activity_id' => (string) $firstActivity['id'],
                    'category' => BudgetCategory::Services->value,
                    'description' => 'Entorno dedicado de pruebas de integración',
                    'amount_cents' => 250_000,
                ],
            ],
        ], $manager);

        $changes->decide(
            changeRequest: $approvedCr,
            approver: $sponsor,
            approved: true,
            decidedOn: now()->subDays(12),
            comment: 'Aprobado en comité de control de cambios para proteger la fecha de salida.',
            attachment: null,
            actor: $manager,
        );

        $rejectedCr = $changes->create($project, [
            'title' => 'Rediseño gráfico no planificado de reportes',
            'description' => 'Propuesta para rehacer la identidad visual de los reportes históricos.',
            'justification' => 'Sugerencia estética fuera del acta de constitución.',
            'affected_baselines' => ['cost'],
            'impact' => [
                'scope' => 'Agrega pantallas no incluidas en el alcance.',
                'schedule' => 'Sumaría 15 días al cronograma vigente.',
                'cost' => 'Incrementaría el presupuesto en $3,000.00.',
            ],
            'proposed_changes' => [
                'cost' => [
                    'action' => 'add_line',
                    'activity_id' => (string) $firstActivity['id'],
                    'category' => BudgetCategory::Other->value,
                    'description' => 'Rediseño estético adicional',
                    'amount_cents' => 300_000,
                ],
            ],
        ], $manager);

        $changes->decide(
            changeRequest: $rejectedCr,
            approver: $sponsor,
            approved: false,
            decidedOn: now()->subDays(6),
            comment: 'Rechazada: fuera del alcance prioritario y con impacto innecesario en presupuesto.',
            attachment: null,
            actor: $manager,
        );
    }

    private static function seedRiskTracking(Project $project, User $manager): void
    {
        $projectId = $project->getProjectId();
        if (Risk::query()->where('project_id', $projectId)->whereNotNull('last_reviewed_at')->exists()) {
            return;
        }

        $tracking = app(RiskTrackingService::class);
        $risks = Risk::query()->where('project_id', $projectId)->orderByDesc('severity')->get()->values();

        if ($risks->isEmpty()) {
            return;
        }

        $tracking->recordFollowup($risks[0], [
            'status' => RiskStatus::Materialized->value,
            'triggers' => 'Demora superior a 5 días en entrega de especificaciones de integración.',
            'materialized_on' => now()->subDays(10)->toDateString(),
            'materialization_notes' => 'Se activó el plan de contingencia con ambiente dedicado aprobado en SC-001.',
            'note' => 'Riesgo materializado y mitigado mediante cambio controlado.',
        ], $manager);

        if ($risks->count() > 1) {
            $tracking->recordFollowup($risks[1], [
                'status' => RiskStatus::Monitoring->value,
                'triggers' => 'Seguimiento semanal de rendimiento en consultas contables.',
                'note' => 'Bajo control dentro de los umbrales de desempeño esperados.',
            ], $manager);
        }
    }

    private static function seedLessons(Project $project, User $manager): void
    {
        if (LessonLearned::query()->where('project_id', $project->getProjectId())->exists()) {
            return;
        }

        $lessons = app(LessonLearnedService::class);

        $lessons->create($project, [
            'title' => 'Cortes quincenales de valor ganado con comité de cambios',
            'domain' => PerformanceDomain::Measurement->value,
            'phase' => Phase::MonitoringControl->value,
            'category' => LessonCategory::Positive->value,
            'situation' => 'Cruzar CPI y SPI cada quince días con el registro de riesgos permitió justificar SC-001 a tiempo.',
            'recommendation' => 'Mantener reuniones quincenales de medición EVM y control integrado de cambios.',
            'recorded_on' => now()->subDays(8)->toDateString(),
        ], $manager);

        $lessons->create($project, [
            'title' => 'Aislamiento temprano de ambientes de pruebas',
            'domain' => PerformanceDomain::Uncertainty->value,
            'phase' => Phase::MonitoringControl->value,
            'category' => LessonCategory::Improvement->value,
            'situation' => 'El ambiente compartido bloqueó las pruebas de integración y materializó un riesgo de cronograma.',
            'recommendation' => 'Presupuestar un entorno dedicado desde la fase de Planificación en proyectos críticos.',
            'recorded_on' => now()->subDays(4)->toDateString(),
        ], $manager);
    }
}
