<?php

namespace Database\Seeders;

use App\Data\Evidence;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\DeliverableService;
use App\Services\ExecutionDeliverableSync;
use App\Services\MonitoringDeliverableSync;
use App\Services\PhaseApprovalService;
use App\Services\PlanningDeliverableSync;
use App\Services\ProjectCharterService;
use App\Services\ProjectService;
use App\Services\StakeholderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Datos de demostración (FR-021, SC-006, spec 012): 6 proyectos (cubre las 5 fases y todos los estados de salud:
 * verde, amarillo y rojo), repartidos entre los 3 gerentes de la spec 002, con historial construido por el motor.
 * Idempotente: no vuelve a crear un proyecto con el mismo nombre.
 */
class DemoProjectSeeder extends Seeder
{
    /**
     * @var list<array{name: string, description: string, manager: string, phase: Phase, status: ProjectStatus, planned_months: int}>
     */
    private const PROJECTS = [
        ['name' => 'Portal de matrículas en línea', 'description' => 'Autoservicio de matrícula para estudiantes de pregrado.', 'manager' => 'gerente1@pmbok.local', 'phase' => Phase::Initiation, 'status' => ProjectStatus::Active, 'planned_months' => 8],
        ['name' => 'App móvil de biblioteca', 'description' => 'Reserva y renovación de préstamos desde el teléfono.', 'manager' => 'gerente2@pmbok.local', 'phase' => Phase::Planning, 'status' => ProjectStatus::Paused, 'planned_months' => 8],
        ['name' => 'Sistema de tutorías académicas', 'description' => 'Agenda y seguimiento de tutorías entre docentes y estudiantes.', 'manager' => 'gerente3@pmbok.local', 'phase' => Phase::Execution, 'status' => ProjectStatus::Active, 'planned_months' => 3],
        ['name' => 'Migración del ERP financiero', 'description' => 'Paso del ERP local a la nube con integración contable.', 'manager' => 'gerente1@pmbok.local', 'phase' => Phase::MonitoringControl, 'status' => ProjectStatus::Active, 'planned_months' => 8],
        ['name' => 'Repositorio de tesis digitales', 'description' => 'Publicación y búsqueda de trabajos de titulación.', 'manager' => 'gerente2@pmbok.local', 'phase' => Phase::Closing, 'status' => ProjectStatus::Closed, 'planned_months' => 8],
        ['name' => 'Plataforma de becas universitarias', 'description' => 'Postulación y asignación de becas con seguimiento de requisitos.', 'manager' => 'gerente3@pmbok.local', 'phase' => Phase::Closing, 'status' => ProjectStatus::Active, 'planned_months' => 8],
    ];

    /**
     * Interesado que aprueba cada paso (spec 004, FR-017), por nombre de `InitiationDemoSeeder::STAKEHOLDERS`.
     *
     * @var array<string, string>
     */
    private const APPROVERS = [
        'initiation' => 'María Torres',
        'planning' => 'Jorge Vélez',
        'execution' => 'María Torres',
        'monitoring_control' => 'Paola Ríos',
        'closing' => 'María Torres',
    ];

    /**
     * @return list<string>
     */
    public static function projectNames(): array
    {
        return array_column(self::PROJECTS, 'name');
    }

    public function run(): void
    {
        $pmo = User::query()->where('email', 'pmo@pmbok.local')->first();
        if ($pmo === null) {
            return;
        }

        foreach (self::PROJECTS as $index => $definition) {
            $manager = User::query()->where('email', $definition['manager'])->first();
            if ($manager === null || Project::query()->where('name', $definition['name'])->exists()) {
                continue;
            }

            $this->build($definition, $index, $pmo, $manager);
        }
    }

    /**
     * @param  array{name: string, description: string, manager: string, phase: Phase, status: ProjectStatus, planned_months: int}  $definition
     */
    private function build(array $definition, int $index, User $pmo, User $manager): void
    {
        $projects = app(ProjectService::class);
        $approvals = app(PhaseApprovalService::class);
        $deliverables = app(DeliverableService::class);

        $start = now()->subMonths(2 + $index)->startOfDay();
        $project = $projects->create([
            'name' => $definition['name'],
            'description' => $definition['description'],
            'planned_start' => $start->toDateString(),
            'planned_end' => $start->copy()->addMonths($definition['planned_months'])->toDateString(),
            'manager_id' => (string) $manager->getKey(),
        ], $pmo);

        $target = $definition['phase'];
        $closes = $definition['status'] === ProjectStatus::Closed;
        $day = 0;

        foreach (Phase::ordered() as $phase) {
            $passes = $phase->isBefore($target) || ($closes && $phase === $target);

            if ($phase === Phase::Initiation) {
                // Spec 004: los entregables de Inicio se completan desde el registro de interesados y el acta.
                $project = $this->initiate($project, $manager, $passes, $start->copy()->addDays($day + 5));
            }

            if ($phase === Phase::Planning) {
                // Spec 006: los ocho entregables de Planificación se completan desde sus artefactos.
                PlanningDemoSeeder::planFor($project, $passes);
                PlanningDemoSeeder::registersFor($project, $passes);
                app(PlanningDeliverableSync::class)->sync($project, $manager);
                $project = $project->fresh() ?? $project;
            }

            if ($phase === Phase::Execution) {
                // Spec 007: el tablero, los registros de horas y costos y los incidentes se completan desde sus artefactos.
                ExecutionDemoSeeder::tasksFor($project, $passes);
                ExecutionDemoSeeder::incidentsFor($project, $passes);
                ExecutionDemoSeeder::deliveriesFor($project, $passes);
                app(ExecutionDeliverableSync::class)->sync($project, $manager);
                $project = $project->fresh() ?? $project;
            }

            if ($phase === Phase::MonitoringControl) {
                // Spec 008: valor ganado, seguimiento de riesgos y lecciones completan los entregables de seguimiento.
                MonitoringDemoSeeder::seedForPhasePass($project, $manager);
                app(MonitoringDeliverableSync::class)->sync($project, $manager);
                $project = $project->fresh() ?? $project;
            }

            if ($phase === Phase::Closing && $passes) {
                // Spec 009: el informe final, la consolidación de lecciones y la aceptación se completan desde sus artefactos.
                ClosingDemoSeeder::closeFor($project, $manager);
                $project = $project->fresh() ?? $project;
            }

            if (! $passes) {
                // Fase actual: deja el primer obligatorio completo para que la demo muestre avance parcial.
                $first = $this->firstManual($project);
                if ($first !== null && $definition['status'] === ProjectStatus::Active) {
                    $project = $deliverables->complete($project, (string) $first['id'], Evidence::link($this->url($first)), 'Primera versión revisada.', $manager);
                }
                break;
            }

            foreach ($project->missingMandatory() as $item) {
                $project = $deliverables->complete($project, (string) $item['id'], Evidence::link($this->url($item)), null, $manager);
            }

            $day += 7;
            $project = $approvals->record(
                $project,
                $project->version,
                $this->stakeholder($project, self::APPROVERS[$phase->value]),
                true,
                $start->copy()->addDays($day),
                "Entregables de {$phase->label()} revisados y aprobados.",
                null,
                $manager,
            );
        }

        if ($definition['status'] === ProjectStatus::Paused) {
            $projects->changeStatus($project, ProjectStatus::Paused, 'En espera de la asignación de presupuesto del siguiente semestre.', $project->version, $pmo);
        }
    }

    /**
     * @param  array<string, mixed>  $deliverable
     */
    private function url(array $deliverable): string
    {
        return 'https://docs.ejemplo.test/'.Str::slug((string) ($deliverable['key'] ?? $deliverable['name']));
    }

    /**
     * Registra a los interesados y redacta el acta; si el proyecto pasa de Inicio, el sponsor la aprueba.
     */
    private function initiate(Project $project, User $manager, bool $approve, Carbon $decidedOn): Project
    {
        $stakeholders = app(StakeholderService::class);
        $charters = app(ProjectCharterService::class);

        // El primero de la lista es el sponsor.
        $created = array_map(
            static fn (array $definition): Stakeholder => $stakeholders->create($project, $definition, $manager),
            InitiationDemoSeeder::STAKEHOLDERS,
        );
        $sponsorId = (string) $created[0]->getKey();

        $fresh = $project->fresh() ?? $project;
        $charter = $charters->saveDraft($fresh, 0, InitiationDemoSeeder::charterData($fresh, $sponsorId, $approve), $manager);

        if ($approve) {
            $charters->recordDecision($fresh, $charter->version, true, $decidedOn, 'Acta aprobada en el comité de proyectos.', null, $manager);
        }

        return $project->fresh() ?? $project;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function firstManual(Project $project): ?array
    {
        foreach ($project->missingMandatory() as $item) {
            if (config('deliverables.managed_keys.'.($item['key'] ?? '')) === null) {
                return $item;
            }
        }

        return null;
    }

    private function stakeholder(Project $project, string $name): Stakeholder
    {
        return Stakeholder::query()
            ->where('project_id', $project->getProjectId())
            ->where('name', $name)
            ->firstOrFail();
    }
}
