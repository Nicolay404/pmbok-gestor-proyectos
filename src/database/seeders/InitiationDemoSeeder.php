<?php

namespace Database\Seeders;

use App\Data\CharterData;
use App\Enums\CharterEventType;
use App\Enums\CharterStatus;
use App\Enums\Phase;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\InitiationDeliverableSync;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

/**
 * Completa con interesados y acta los proyectos de demostración ya sembrados antes de la spec 004 (research R11).
 * Idempotente: no toca un proyecto que ya tiene interesados ni crea una segunda acta.
 * Escribe con los modelos porque los proyectos En pausa o Cerrados no admiten cambios por los servicios.
 */
class InitiationDemoSeeder extends Seeder
{
    /**
     * Interesados de demostración, uno por cuadrante. El primero es el sponsor.
     *
     * @var list<array{name: string, role: string, organization: string, email: string, power: int, interest: int, engagement_strategy: string}>
     */
    public const STAKEHOLDERS = [
        ['name' => 'María Torres', 'role' => 'Sponsor', 'organization' => 'Vicerrectorado Académico', 'email' => 'maria.torres@ejemplo.test', 'power' => 5, 'interest' => 5, 'engagement_strategy' => 'Comité quincenal y aprobación de cada fase.'],
        ['name' => 'Jorge Vélez', 'role' => 'Comité de dirección', 'organization' => 'Dirección Financiera', 'email' => 'jorge.velez@ejemplo.test', 'power' => 5, 'interest' => 2, 'engagement_strategy' => 'Informe mensual de presupuesto y riesgos.'],
        ['name' => 'Paola Ríos', 'role' => 'Usuaria líder', 'organization' => 'Secretaría General', 'email' => 'paola.rios@ejemplo.test', 'power' => 2, 'interest' => 5, 'engagement_strategy' => 'Demostraciones al cierre de cada iteración.'],
        ['name' => 'Luis Andrade', 'role' => 'Soporte de TI', 'organization' => 'Dirección de Tecnología', 'email' => 'luis.andrade@ejemplo.test', 'power' => 2, 'interest' => 2, 'engagement_strategy' => 'Aviso por correo antes de cada despliegue.'],
    ];

    /**
     * Contenido del acta de demostración (FR-009), propuesto a partir de los datos del proyecto.
     */
    public static function charterData(Project $project, ?string $sponsorId, bool $complete = true): CharterData
    {
        return new CharterData(
            "Poner en marcha {$project->name}: {$project->description}",
            $complete ? 'Reduce trámites presenciales y el tiempo de atención a estudiantes y docentes.' : null,
            $complete ? 'Análisis, desarrollo, pruebas y puesta en producción del sistema; capacitación a usuarios clave.' : null,
            $complete ? 4_500_000 : null,
            $project->planned_start,
            $project->planned_end,
            $sponsorId,
            $complete ? ['El equipo de desarrollo está asignado durante todo el proyecto.'] : [],
            $complete ? ['El presupuesto no puede ampliarse sin aprobación del comité.'] : [],
        );
    }

    public function run(): void
    {
        foreach (DemoProjectSeeder::projectNames() as $name) {
            $project = Project::query()->where('name', $name)->first();

            if ($project === null || Stakeholder::query()->where('project_id', $project->getProjectId())->exists()) {
                continue;
            }

            $this->complete($project);
        }
    }

    private function complete(Project $project): void
    {
        $managerId = $project->manager_id;
        $sponsor = null;

        foreach (self::STAKEHOLDERS as $index => $definition) {
            $stakeholder = Stakeholder::query()->create($definition + [
                'project_id' => $project->getProjectId(),
                'status' => 'active',
                'used' => $index === 0,
                'created_by' => $managerId,
            ]);
            $sponsor ??= $stakeholder;
        }

        if (! ProjectCharter::query()->where('project_id', $project->getProjectId())->exists()) {
            $inInitiation = $project->current_phase === Phase::Initiation;
            $data = self::charterData($project, (string) $sponsor?->getKey(), ! $inInitiation);

            ProjectCharter::query()->create($data->attributes() + [
                'project_id' => $project->getProjectId(),
                'status' => ($inInitiation ? CharterStatus::Draft : CharterStatus::Approved)->value,
                'version' => $inInitiation ? 1 : 2,
                'history' => $inInitiation || $sponsor === null ? [] : [$this->approval($project, $sponsor, $managerId)],
                'created_by' => $managerId,
                'updated_by' => $managerId,
            ]);
        }

        $manager = $managerId !== null ? User::query()->find($managerId) : null;
        if ($manager instanceof User) {
            app(InitiationDeliverableSync::class)->sync($project, $manager);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function approval(Project $project, Stakeholder $sponsor, ?string $managerId): array
    {
        $decidedOn = Carbon::instance($project->planned_start ?? now())->addDays(5)->startOfDay();

        return [
            'id' => (string) new ObjectId,
            'type' => CharterEventType::Approved->value,
            'sponsor' => ['stakeholder_id' => (string) $sponsor->getKey(), 'name' => $sponsor->name, 'role' => $sponsor->role],
            'decided_on' => new UTCDateTime($decidedOn),
            'comment' => 'Acta aprobada en el comité de proyectos.',
            'attachment' => null,
            'recorded_by' => $managerId,
            'recorded_at' => new UTCDateTime($decidedOn),
        ];
    }
}
