<?php

namespace Database\Seeders;

use App\Enums\Phase;
use App\Enums\PlanStatus;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\BaselineService;
use App\Services\PlanningDeliverableSync;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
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

    public function run(): void
    {
        foreach (DemoProjectSeeder::projectNames() as $name) {
            $project = Project::query()->where('name', $name)->first();

            if ($project === null || $project->current_phase === Phase::Initiation || ProjectPlan::query()->where('project_id', $project->getProjectId())->exists()) {
                continue;
            }

            $passed = Phase::Planning->isBefore($project->current_phase);
            $plan = self::planFor($project, $passed);

            if ($passed) {
                $this->freeze($project, $plan);

                continue;
            }

            $manager = $project->manager_id !== null ? User::query()->find($project->manager_id) : null;
            if ($manager instanceof User) {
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
