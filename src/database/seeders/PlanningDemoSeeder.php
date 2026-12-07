<?php

namespace Database\Seeders;

use App\Enums\Phase;
use App\Enums\PlanStatus;
use App\Models\Communication;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\QualityCriterion;
use App\Models\RaciAssignment;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\Stakeholder;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\BaselineService;
use App\Services\Planning\RaciMatrix;
use App\Services\PlanningDeliverableSync;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use MongoDB\BSON\ObjectId;

/**
 * Planificación de los proyectos de demostración (spec 006, FR-028, research R13). Crea un plan completo, que luego se
 * congela con la aprobación de Planificación, o un plan parcial en el proyecto que sigue en Planificación.
 * Idempotente: no toca un proyecto que ya tiene plan. Escribe con los modelos porque los proyectos En pausa o Cerrados
 * no admiten cambios por los servicios; las líneas base de bases ya sembradas se finalizan con `BaselineService::reconcile`.
 */
class PlanningDemoSeeder extends Seeder
{
    private const string RATIONALE = 'El alcance es estable y los requisitos están bien definidos; el comité pide un plan con hitos de entrega.';

    private const string INCLUDED = "Análisis, diseño, desarrollo y pruebas del sistema.\nPuesta en producción y capacitación a los usuarios clave.";

    private const string EXCLUDED = "Migración de datos históricos anteriores a 2020.\nSoporte posterior a los 30 días de la puesta en producción.";

    /**
     * Elementos de la EDT: nombre, descripción y los paquetes de trabajo que contiene.
     *
     * @var list<array{name: string, description: string, children: list<string>}>
     */
    private const array WBS = [
        ['name' => 'Plataforma web', 'description' => 'Producto principal que usarán los estudiantes y el personal.', 'children' => ['Diseño de la interfaz', 'Desarrollo del servicio']],
        ['name' => 'Despliegue', 'description' => 'Pruebas y puesta en marcha en el entorno real.', 'children' => ['Pruebas de aceptación', 'Puesta en producción']],
    ];

    /**
     * Actividades: clave, nombre, día de inicio y de fin desde el comienzo del proyecto, hito, predecesoras y paquete de trabajo.
     *
     * @var array<string, array{0: string, 1: int, 2: int, 3: bool, 4: list<string>, 5: string|null}>
     */
    private const array ACTIVITIES = [
        'diseno' => ['Diseño de la interfaz', 7, 21, false, [], 'Diseño de la interfaz'],
        'desarrollo' => ['Desarrollo del servicio', 21, 61, false, ['diseno'], 'Desarrollo del servicio'],
        'pruebas' => ['Pruebas de aceptación', 61, 75, false, ['desarrollo'], 'Pruebas de aceptación'],
        'hito' => ['Entrega del MVP', 75, 75, true, ['pruebas'], null],
        'produccion' => ['Puesta en producción', 75, 82, false, ['pruebas'], 'Puesta en producción'],
    ];

    /**
     * Partidas: actividad, categoría, descripción y monto en centavos de dólar (total de US$ 43.000, bajo el preliminar del acta).
     *
     * @var list<array{0: string, 1: string, 2: string, 3: int}>
     */
    private const array LINES = [
        ['diseno', 'personnel', 'Equipo de diseño', 1_100_000],
        ['desarrollo', 'personnel', 'Equipo de desarrollo', 2_200_000],
        ['desarrollo', 'software', 'Licencias de desarrollo', 300_000],
        ['pruebas', 'services', 'Pruebas externas de aceptación', 300_000],
        ['produccion', 'equipment', 'Servidores de producción', 400_000],
    ];

    /**
     * Crea el plan de un proyecto de demostración: completo (para congelarlo) o parcial (enfoque, alcance y dos actividades).
     */
    public static function planFor(Project $project, bool $complete): ProjectPlan
    {
        $start = Carbon::instance($project->planned_start ?? now())->startOfDay();

        $items = [];
        $ids = [];
        foreach (self::WBS as $position => $root) {
            if (! $complete && $position > 0) {
                continue;
            }

            $rootId = (string) new ObjectId;
            $items[] = self::item($rootId, null, $position + 1, $root['name'], $root['description']);
            $ids[$root['name']] = $rootId;

            foreach ($root['children'] as $index => $child) {
                $childId = (string) new ObjectId;
                $items[] = self::item($childId, $rootId, $index + 1, $child, null);
                $ids[$child] = $childId;
            }
        }

        $activities = [];
        $activityIds = [];
        $order = 0;
        foreach (self::ACTIVITIES as $key => [$name, $from, $to, $milestone, $predecessors, $scope]) {
            if (! $complete && ! in_array($key, ['diseno', 'desarrollo'], true)) {
                continue;
            }

            $id = (string) new ObjectId;
            $activityIds[$key] = $id;
            $activities[] = [
                'id' => $id,
                'name' => $name,
                'is_milestone' => $milestone,
                'start' => $start->copy()->addDays($from),
                'end' => $start->copy()->addDays($to),
                'scope_item_id' => $scope !== null ? ($ids[$scope] ?? null) : null,
                'predecessor_ids' => array_map(static fn (string $dependency): string => $activityIds[$dependency], $predecessors),
                'order' => ++$order,
            ];
        }

        $lines = $complete ? array_map(static fn (array $line): array => [
            'id' => (string) new ObjectId,
            'activity_id' => $activityIds[$line[0]],
            'category' => $line[1],
            'description' => $line[2],
            'amount_cents' => $line[3],
        ], self::LINES) : [];

        return ProjectPlan::query()->create([
            'project_id' => $project->getProjectId(),
            'approach' => 'predictive',
            'approach_rationale' => self::RATIONALE,
            'scope_statement' => ['included' => self::INCLUDED, 'excluded' => self::EXCLUDED],
            'scope_items' => $items,
            'activities' => $activities,
            'budget_lines' => $lines,
            'status' => PlanStatus::Open->value,
            'version' => 1,
            'baseline_version' => 0,
            'created_by' => $project->manager_id,
            'updated_by' => $project->manager_id,
        ]);
    }

    /**
     * Miembros del equipo de demostración: nombre, rol y dedicación. Los dos primeros bastan para el plan parcial.
     *
     * @var list<array{0: string, 1: string, 2: int}>
     */
    private const array TEAM = [
        ['Ana Paredes', 'Líder técnica', 100],
        ['Luis Andrade', 'Desarrollador', 100],
        ['Carla Mena', 'Analista de calidad', 60],
        ['Diego Salas', 'Diseñador de interfaz', 50],
    ];

    /**
     * Riesgos de demostración: descripción, categoría, probabilidad, impacto, estrategia, plan de respuesta y miembro responsable.
     * Cubren los tres niveles (alto 20 y 15, medio 12 y 9, bajo 4).
     *
     * @var list<array{0: string, 1: string, 2: int, 3: int, 4: string, 5: string, 6: int}>
     */
    private const array RISKS = [
        ['El proveedor de pagos podría retrasar la integración.', 'Externo', 4, 5, 'mitigate', 'Acordar una API simulada y fechas de entrega por escrito.', 0],
        ['Los requisitos de matrícula podrían cambiar a mitad del desarrollo.', 'De alcance', 3, 4, 'mitigate', 'Revisar el alcance con el sponsor en cada hito.', 0],
        ['Una persona clave del equipo podría ausentarse.', 'Organizacional', 2, 2, 'accept', 'Documentar el trabajo y repartir el conocimiento.', 1],
        ['Los servidores de producción podrían no estar listos a tiempo.', 'Técnico', 5, 3, 'transfer', 'Contratar la capacidad en la nube con un acuerdo de nivel de servicio.', 1],
        ['El presupuesto de licencias podría quedarse corto.', 'De costo', 3, 3, 'avoid', 'Cotizar alternativas de código abierto antes de comprar.', 0],
    ];

    /**
     * Crea el equipo, la matriz RACI, los riesgos, las comunicaciones y los criterios de calidad de un proyecto de demostración:
     * completos (para el que pasó de Planificación) o parciales (equipo y un riesgo, para el que sigue en Planificación).
     */
    public static function registersFor(Project $project, bool $complete): void
    {
        (new RiskCategorySeeder)->run();

        $projectId = $project->getProjectId();
        $start = Carbon::instance($project->planned_start ?? now())->startOfDay();
        $plan = ProjectPlan::query()->where('project_id', $projectId)->first();
        $rows = $plan !== null ? RaciMatrix::rowsFor($plan->scope_items) : [];

        $team = [];
        foreach (array_slice(self::TEAM, 0, $complete ? count(self::TEAM) : 2) as [$name, $role, $allocation]) {
            $team[] = TeamMember::query()->create([
                'project_id' => $projectId,
                'name' => $name,
                'role' => $role,
                'email' => Str::slug($name, '.').'@ejemplo.test',
                'allocation' => $allocation,
                'joined_on' => $start,
                'left_on' => null,
                'created_by' => $project->manager_id,
            ]);
        }

        $owner = static fn (int $index): array => ['type' => 'team_member', 'id' => (string) $team[$index]->getKey(), 'name' => $team[$index]->name];

        foreach (array_slice(self::RISKS, 0, $complete ? count(self::RISKS) : 1) as [$description, $categoryName, $probability, $impact, $strategy, $response, $ownerIndex]) {
            $category = RiskCategory::query()->where('name_key', RiskCategory::keyFor($categoryName))->first();

            Risk::query()->create([
                'project_id' => $projectId,
                'description' => $description,
                'category_id' => (string) $category?->getKey(),
                'category_name' => $categoryName,
                'probability' => $probability,
                'impact' => $impact,
                'severity' => Risk::severityFor($probability, $impact),
                'response_strategy' => $strategy,
                'response_plan' => $response,
                'owner' => $owner($ownerIndex),
                'created_by' => $project->manager_id,
                'updated_by' => $project->manager_id,
            ]);
        }

        if (! $complete) {
            return;
        }

        foreach ($rows as $index => $row) {
            foreach ([[$team[0], 'A'], [$team[1 + ($index % 3)], 'R']] as [$member, $role]) {
                RaciAssignment::query()->create([
                    'project_id' => $projectId,
                    'scope_item_id' => $row['id'],
                    'member_id' => (string) $member->getKey(),
                    'role' => $role,
                ]);
            }
        }

        $audience = Stakeholder::query()->where('project_id', $projectId)->where('status', 'active')->get()->map(fn (Stakeholder $s): string => (string) $s->getKey())->all();
        $communications = [
            ['Informe semanal de avance y riesgos abiertos.', array_slice($audience, 0, 2), 'weekly', 'meeting', 0],
            ['Informe mensual de costos y cronograma.', array_slice($audience, 0, 1), 'monthly', 'report', 0],
            ['Demostración de cada entregable al terminar un hito.', $audience, 'per_milestone', 'meeting', 1],
        ];
        foreach ($communications as [$information, $recipients, $frequency, $medium, $ownerIndex]) {
            Communication::query()->create([
                'project_id' => $projectId,
                'information' => $information,
                'stakeholder_ids' => $recipients,
                'frequency' => $frequency,
                'medium' => $medium,
                'owner' => $owner($ownerIndex),
                'created_by' => $project->manager_id,
                'updated_by' => $project->manager_id,
            ]);
        }

        $criteria = [
            [null, 'La interfaz cumple WCAG 2.2 AA.', 'Cero fallos críticos en la auditoría de accesibilidad', 'Auditoría con lector de pantalla antes del cierre'],
            [$rows[0]['id'] ?? null, 'El diseño de la interfaz está aprobado por la usuaria líder.', 'Aprobación escrita sin cambios pendientes', 'Revisión en la demostración del diseño'],
            [$rows[1]['id'] ?? null, 'El servicio aprueba las pruebas automáticas.', 'Cobertura de al menos 80 % en la lógica de negocio', 'Informe de cobertura del pipeline de calidad'],
        ];
        foreach ($criteria as [$scopeItemId, $description, $metric, $verification]) {
            QualityCriterion::query()->create([
                'project_id' => $projectId,
                'scope_item_id' => $scopeItemId,
                'description' => $description,
                'metric' => $metric,
                'verification_method' => $verification,
                'created_by' => $project->manager_id,
                'updated_by' => $project->manager_id,
            ]);
        }
    }

    public function run(): void
    {
        foreach (DemoProjectSeeder::projectNames() as $name) {
            $project = Project::query()->where('name', $name)->first();

            if ($project === null || $project->current_phase === Phase::Initiation) {
                continue;
            }

            $passed = Phase::Planning->isBefore($project->current_phase);

            if (! ProjectPlan::query()->where('project_id', $project->getProjectId())->exists()) {
                $plan = self::planFor($project, $passed);

                if ($passed) {
                    $this->freeze($project, $plan);
                }
            }

            // Las bases sembradas con la parte P1 tienen plan pero ningún registro.
            if (! TeamMember::query()->where('project_id', $project->getProjectId())->exists()) {
                self::registersFor($project, $passed);
            }

            $manager = $project->manager_id !== null ? User::query()->find($project->manager_id) : null;
            if (! $passed && $manager instanceof User) {
                app(PlanningDeliverableSync::class)->sync($project, $manager);
            }
        }
    }

    /**
     * Finaliza las líneas base a partir de la aprobación de Planificación que ya figura en el historial del proyecto.
     */
    private function freeze(Project $project, ProjectPlan $plan): void
    {
        $plan->update(['status' => PlanStatus::Freezing->value, 'freezing_at' => Carbon::create(2000, 1, 1)]);

        app(BaselineService::class)->reconcile($project);
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(string $id, ?string $parent, int $position, string $name, ?string $description): array
    {
        return [
            'id' => $id,
            'kind' => 'wbs',
            'parent_id' => $parent,
            'position' => $position,
            'name' => $name,
            'description' => $description,
            'acceptance_criterion' => null,
            'estimate' => null,
        ];
    }
}
