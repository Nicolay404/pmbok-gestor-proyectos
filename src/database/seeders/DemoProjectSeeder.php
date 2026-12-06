<?php

namespace Database\Seeders;

use App\Data\ApprovalData;
use App\Data\Evidence;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\DeliverableService;
use App\Services\PhaseEngine;
use App\Services\ProjectService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Datos de demostración (FR-021, SC-006): 5 proyectos, uno por fase, repartidos entre los gerentes
 * de la spec 002, con un historial construido con el propio motor para que sea coherente.
 * Idempotente: no vuelve a crear un proyecto con el mismo nombre.
 */
class DemoProjectSeeder extends Seeder
{
    /**
     * @var list<array{name: string, description: string, manager: string, phase: Phase, status: ProjectStatus}>
     */
    private const PROJECTS = [
        ['name' => 'Portal de matrículas en línea', 'description' => 'Autoservicio de matrícula para estudiantes de pregrado.', 'manager' => 'gerente1@pmbok.local', 'phase' => Phase::Initiation, 'status' => ProjectStatus::Active],
        ['name' => 'App móvil de biblioteca', 'description' => 'Reserva y renovación de préstamos desde el teléfono.', 'manager' => 'gerente2@pmbok.local', 'phase' => Phase::Planning, 'status' => ProjectStatus::Paused],
        ['name' => 'Sistema de tutorías académicas', 'description' => 'Agenda y seguimiento de tutorías entre docentes y estudiantes.', 'manager' => 'gerente3@pmbok.local', 'phase' => Phase::Execution, 'status' => ProjectStatus::Active],
        ['name' => 'Migración del ERP financiero', 'description' => 'Paso del ERP local a la nube con integración contable.', 'manager' => 'gerente1@pmbok.local', 'phase' => Phase::MonitoringControl, 'status' => ProjectStatus::Active],
        ['name' => 'Repositorio de tesis digitales', 'description' => 'Publicación y búsqueda de trabajos de titulación.', 'manager' => 'gerente2@pmbok.local', 'phase' => Phase::Closing, 'status' => ProjectStatus::Closed],
    ];

    /**
     * @var array<string, array{0: string, 1: string}>
     */
    private const APPROVERS = [
        'initiation' => ['María Torres', 'Sponsor'],
        'planning' => ['Jorge Vélez', 'Comité de dirección'],
        'execution' => ['María Torres', 'Sponsor'],
        'monitoring_control' => ['Paola Ríos', 'Usuaria líder'],
        'closing' => ['María Torres', 'Sponsor'],
    ];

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
     * @param  array{name: string, description: string, manager: string, phase: Phase, status: ProjectStatus}  $definition
     */
    private function build(array $definition, int $index, User $pmo, User $manager): void
    {
        $projects = app(ProjectService::class);
        $engine = app(PhaseEngine::class);
        $deliverables = app(DeliverableService::class);

        $start = now()->subMonths(2 + $index)->startOfDay();
        $project = $projects->create([
            'name' => $definition['name'],
            'description' => $definition['description'],
            'planned_start' => $start->toDateString(),
            'planned_end' => $start->copy()->addMonths(8)->toDateString(),
            'manager_id' => (string) $manager->getKey(),
        ], $pmo);

        $target = $definition['phase'];
        $closes = $definition['status'] === ProjectStatus::Closed;
        $day = 0;

        foreach (Phase::ordered() as $phase) {
            $passes = $phase->isBefore($target) || ($closes && $phase === $target);

            if (! $passes) {
                // Fase actual: deja el primer obligatorio completo para que la demo muestre avance parcial.
                $first = $project->missingMandatory()[0] ?? null;
                if ($first !== null && $definition['status'] === ProjectStatus::Active) {
                    $project = $deliverables->complete($project, (string) $first['id'], Evidence::link($this->url($first)), 'Primera versión revisada.', $manager);
                }
                break;
            }

            foreach ($project->missingMandatory() as $item) {
                $project = $deliverables->complete($project, (string) $item['id'], Evidence::link($this->url($item)), null, $manager);
            }

            [$approver, $role] = self::APPROVERS[$phase->value];
            $day += 7;
            $project = $engine->recordApproval($project, $project->version, new ApprovalData(
                true,
                $approver,
                $role,
                $start->copy()->addDays($day),
                "Entregables de {$phase->label()} revisados y aprobados.",
            ), $manager);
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
}
