<?php

namespace Database\Seeders;

use App\Enums\Phase;
use App\Enums\StakeholderStatus;
use App\Enums\UserRole;
use App\Models\DashboardDefault;
use App\Models\KpiSnapshot;
use App\Models\Project;
use App\Models\SponsorSatisfaction;
use App\Models\Stakeholder;
use App\Models\TeamMember;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Services\BalancedScorecardService;
use App\Services\CmiWidgetCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Siembra datos de demostración idempotentes para el CMI completo (spec 010): evaluaciones de satisfacción del sponsor,
 * sesiones de capacitación del equipo, cortes históricos del CMI y diseños predeterminados por rol.
 */
class DemoCmiCompletoSeeder extends Seeder
{
    public function run(): void
    {
        $superadmin = User::query()->where('role', UserRole::Superadmin->value)->first();
        if (! $superadmin instanceof User) {
            return;
        }

        $this->seedRoleDefaults($superadmin);

        $projects = Project::query()->orderBy('name')->get();
        $bscService = app(BalancedScorecardService::class);

        foreach ($projects as $project) {
            if (in_array($project->current_phase, [Phase::Initiation, Phase::Planning], true)) {
                continue;
            }

            $actor = $project->manager ?? $superadmin;
            $this->seedSatisfaction($project, $actor);
            $this->seedTraining($project, $actor);
            $this->seedHistoricalSnapshots($project, $actor, $bscService);
        }
    }

    private function seedRoleDefaults(User $superadmin): void
    {
        $catalog = app(CmiWidgetCatalog::class);

        foreach ([
            ['project', UserRole::Manager->value, ['project_health', 'bsc_financial']],
            ['project', UserRole::Superadmin->value, ['project_health']],
            ['portfolio', UserRole::Superadmin->value, ['portfolio_summary_kpis', 'portfolio_health_ranking']],
        ] as [$scope, $role, $mandatory]) {
            if (DashboardDefault::query()->where('scope', $scope)->where('role', $role)->exists()) {
                continue;
            }

            $layout = array_map(
                static fn ($widget): array => [
                    'id' => $widget->id,
                    'visible' => true,
                    'span' => $widget->span,
                    'order' => $widget->order,
                ],
                $catalog->forScope($scope),
            );

            DashboardDefault::query()->create([
                'scope' => $scope,
                'role' => $role,
                'layout' => $layout,
                'mandatory_widget_ids' => $mandatory,
                'updated_by' => (string) $superadmin->getKey(),
            ]);
        }
    }

    private function seedSatisfaction(Project $project, User $actor): void
    {
        if (SponsorSatisfaction::query()->where('project_id', $project->getProjectId())->exists()) {
            return;
        }

        $stakeholder = Stakeholder::query()
            ->where('project_id', $project->getProjectId())
            ->where('status', StakeholderStatus::Active->value)
            ->orderByDesc('power')
            ->first();

        if (! $stakeholder instanceof Stakeholder) {
            return;
        }

        $entries = $project->current_phase === Phase::Execution
            ? [
                ['days_ago' => 28, 'score' => 3, 'context' => 'Revisión de avance de iteración 1', 'comment' => 'Se requieren ajustes en reportes lentos y guía docente.'],
                ['days_ago' => 14, 'score' => 2, 'context' => 'Revisión tras vencimiento de fecha planificada', 'comment' => 'Preocupación por atraso de cronograma e incidente abierto.'],
            ]
            : [
                ['days_ago' => 28, 'score' => 4, 'context' => 'Revisión de avance de iteración 1', 'comment' => 'Buen ritmo de entregas y comunicación clara.'],
                ['days_ago' => 14, 'score' => 5, 'context' => 'Validación de entregables principales', 'comment' => 'Cumple criterios de calidad y alcance acordados.'],
            ];

        foreach ($entries as $entry) {
            SponsorSatisfaction::query()->create([
                'project_id' => $project->getProjectId(),
                'stakeholder_id' => (string) $stakeholder->getKey(),
                'stakeholder_name' => $stakeholder->name,
                'stakeholder_role' => $stakeholder->role,
                'score' => $entry['score'],
                'evaluated_on' => Carbon::today()->subDays($entry['days_ago']),
                'context' => $entry['context'],
                'comment' => $entry['comment'],
                'recorded_by' => (string) $actor->getKey(),
            ]);
        }
    }

    private function seedTraining(Project $project, User $actor): void
    {
        if (TrainingRecord::query()->where('project_id', $project->getProjectId())->exists()) {
            return;
        }

        $members = TeamMember::query()
            ->where('project_id', $project->getProjectId())
            ->orderBy('name')
            ->take(2)
            ->get();

        foreach ($members as $index => $member) {
            TrainingRecord::query()->create([
                'project_id' => $project->getProjectId(),
                'team_member_id' => (string) $member->getKey(),
                'team_member_name' => $member->name,
                'topic' => $index === 0 ? 'Pruebas automatizadas con Pest y calidad de código' : 'Gestión de valor ganado y métricas PMBOK 7',
                'hours' => $index === 0 ? 12.0 : 10.0,
                'trained_on' => Carbon::today()->subDays(20 - ($index * 7)),
                'notes' => 'Sesión de fortalecimiento técnico del equipo.',
                'recorded_by' => (string) $actor->getKey(),
            ]);
        }
    }

    private function seedHistoricalSnapshots(Project $project, User $actor, BalancedScorecardService $bscService): void
    {
        if (KpiSnapshot::query()->where('project_id', $project->getProjectId())->exists()) {
            return;
        }

        foreach ([
            ['days_ago' => 21, 'note' => 'Corte histórico inicial'],
            ['days_ago' => 14, 'note' => 'Corte quincenal de seguimiento'],
            ['days_ago' => 7, 'note' => 'Corte semanal de control'],
        ] as $entry) {
            $cutOff = Carbon::today()->subDays($entry['days_ago']);
            $report = $bscService->forProject($project, ['corte' => $cutOff->toDateString()]);

            KpiSnapshot::query()->create([
                'project_id' => $project->getProjectId(),
                'cut_off_date' => $cutOff,
                'note' => $entry['note'],
                'metrics' => $report->metricsMap(),
                'health_score' => $report->healthScore,
                'recorded_by' => (string) $actor->getKey(),
            ]);
        }
    }
}
