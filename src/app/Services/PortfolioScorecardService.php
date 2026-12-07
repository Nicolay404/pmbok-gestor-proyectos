<?php

namespace App\Services;

use App\Data\PortfolioScorecard;
use App\Data\ProjectScorecard;
use App\Enums\HealthStatus;
use App\Enums\Phase;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Consolida los indicadores del CMI del portafolio (Superadmin) y el resumen de proyectos de un gerente.
 * Carga usuarios y catálogo de estados en bloque para evitar consultas N+1.
 */
class PortfolioScorecardService
{
    public function __construct(
        private readonly ProjectScorecardService $projectScorecardService,
    ) {}

    /**
     * @param  array{salud?: string|null, fase?: string|null}  $filters
     */
    public function build(array $filters = [], ?CarbonInterface $asOf = null): PortfolioScorecard
    {
        $projects = Project::query()->orderBy('name')->get();
        $statusCatalog = ProjectStatusSetting::catalog();
        $managers = $this->loadManagers($projects->all());

        /** @var list<ProjectScorecard> $allScorecards */
        $allScorecards = [];
        $healthCounts = [
            HealthStatus::Green->value => 0,
            HealthStatus::Amber->value => 0,
            HealthStatus::Red->value => 0,
        ];
        $phaseCounts = $this->initializePhaseCounts();

        /** @var array<string, array{manager_id: string, name: string, active: bool, count: int, critical: int, warning: int}> $managerStats */
        $managerStats = [];

        foreach ($projects as $project) {
            $managerId = $project->getProjectManagerId();
            $manager = $managerId !== null ? ($managers[$managerId] ?? null) : null;
            $statusSetting = $statusCatalog[$project->status->value] ?? ProjectStatusSetting::defaultFor($project->status);

            $scorecard = $this->projectScorecardService->forProject(
                project: $project,
                manager: $manager,
                statusSetting: $statusSetting,
                asOf: $asOf,
                loadCharter: false,
            );

            $allScorecards[] = $scorecard;
            $healthCounts[$scorecard->health->value]++;
            $phaseCounts[$scorecard->currentPhase->value]++;
            $this->recordManagerStat($managerStats, $managerId, $manager, $scorecard->health);
        }

        $activeFilters = $this->normalizeFilters($filters);

        return new PortfolioScorecard(
            totalProjects: count($allScorecards),
            healthCounts: $healthCounts,
            byPhase: $this->buildPhaseDistribution($phaseCounts),
            byManager: $this->sortManagerStats($managerStats),
            alertProjects: $this->buildAlertProjects($allScorecards),
            projects: $this->filterAndSortProjects($allScorecards, $activeFilters),
            filters: $activeFilters,
        );
    }

    /**
     * Resumen de cuadros de mando para un gerente (exclusivamente sus proyectos asignados).
     *
     * @return list<ProjectScorecard>
     */
    public function forManager(User $manager, ?CarbonInterface $asOf = null): array
    {
        $projects = Project::query()
            ->where('manager_id', (string) $manager->getKey())
            ->orderBy('name')
            ->get();

        $statusCatalog = ProjectStatusSetting::catalog();
        $scorecards = [];

        foreach ($projects as $project) {
            $statusSetting = $statusCatalog[$project->status->value] ?? ProjectStatusSetting::defaultFor($project->status);
            $scorecards[] = $this->projectScorecardService->forProject(
                project: $project,
                manager: $manager,
                statusSetting: $statusSetting,
                asOf: $asOf,
                loadCharter: false,
            );
        }

        return $this->sortBySeverityAndName($scorecards);
    }

    /**
     * @return array<string, int>
     */
    private function initializePhaseCounts(): array
    {
        $counts = [];
        foreach (Phase::ordered() as $phase) {
            $counts[$phase->value] = 0;
        }

        return $counts;
    }

    /**
     * @param  array<string, array{manager_id: string, name: string, active: bool, count: int, critical: int, warning: int}>  $managerStats
     */
    private function recordManagerStat(
        array &$managerStats,
        ?string $managerId,
        ?User $manager,
        HealthStatus $health,
    ): void {
        $bucketKey = $managerId ?? 'unassigned';

        if (! isset($managerStats[$bucketKey])) {
            $managerStats[$bucketKey] = [
                'manager_id' => $bucketKey,
                'name' => $manager !== null ? $manager->name : 'Sin gerente asignado',
                'active' => $manager !== null && $manager->isActive(),
                'count' => 0,
                'critical' => 0,
                'warning' => 0,
            ];
        }

        $managerStats[$bucketKey]['count']++;

        if ($health === HealthStatus::Red) {
            $managerStats[$bucketKey]['critical']++;
        } elseif ($health === HealthStatus::Amber) {
            $managerStats[$bucketKey]['warning']++;
        }
    }

    /**
     * @param  array<string, int>  $phaseCounts
     * @return list<array{phase: Phase, count: int}>
     */
    private function buildPhaseDistribution(array $phaseCounts): array
    {
        return array_map(
            static fn (Phase $phase): array => [
                'phase' => $phase,
                'count' => $phaseCounts[$phase->value] ?? 0,
            ],
            Phase::ordered(),
        );
    }

    /**
     * @param  array<string, array{manager_id: string, name: string, active: bool, count: int, critical: int, warning: int}>  $managerStats
     * @return list<array{manager_id: string, name: string, active: bool, count: int, critical: int, warning: int}>
     */
    private function sortManagerStats(array $managerStats): array
    {
        $rows = array_values($managerStats);
        usort(
            $rows,
            static fn (array $a, array $b): int => [$b['count'], $a['name']] <=> [$a['count'], $b['name']],
        );

        return $rows;
    }

    /**
     * @param  list<ProjectScorecard>  $scorecards
     * @return list<ProjectScorecard>
     */
    private function buildAlertProjects(array $scorecards): array
    {
        $alerts = array_values(array_filter(
            $scorecards,
            static fn (ProjectScorecard $item): bool => $item->health->isAlert(),
        ));

        usort(
            $alerts,
            static fn (ProjectScorecard $a, ProjectScorecard $b): int => [
                $a->health->severityOrder(),
                -$a->daysInCurrentPhase,
                $a->project->name,
            ] <=> [
                $b->health->severityOrder(),
                -$b->daysInCurrentPhase,
                $b->project->name,
            ],
        );

        return $alerts;
    }

    /**
     * @param  list<ProjectScorecard>  $scorecards
     * @param  array{salud?: string, fase?: string}  $activeFilters
     * @return list<ProjectScorecard>
     */
    private function filterAndSortProjects(array $scorecards, array $activeFilters): array
    {
        $filtered = array_values(array_filter(
            $scorecards,
            fn (ProjectScorecard $item): bool => $this->matchesFilters($item, $activeFilters),
        ));

        return $this->sortBySeverityAndName($filtered);
    }

    /**
     * @param  array{salud?: string, fase?: string}  $activeFilters
     */
    private function matchesFilters(ProjectScorecard $item, array $activeFilters): bool
    {
        $matchesHealth = ! isset($activeFilters['salud']) || $item->health->value === $activeFilters['salud'];
        $matchesPhase = ! isset($activeFilters['fase']) || $item->currentPhase->value === $activeFilters['fase'];

        return $matchesHealth && $matchesPhase;
    }

    /**
     * @param  list<ProjectScorecard>  $scorecards
     * @return list<ProjectScorecard>
     */
    private function sortBySeverityAndName(array $scorecards): array
    {
        usort(
            $scorecards,
            static fn (ProjectScorecard $a, ProjectScorecard $b): int => [
                $a->health->severityOrder(),
                $a->project->name,
            ] <=> [
                $b->health->severityOrder(),
                $b->project->name,
            ],
        );

        return $scorecards;
    }

    /**
     * @param  list<Project>  $projects
     * @return array<string, User>
     */
    private function loadManagers(array $projects): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn (Project $project): ?string => $project->getProjectManagerId(),
            $projects,
        ))));

        if ($ids === []) {
            return [];
        }

        return User::query()
            ->whereIn('_id', $ids)
            ->get()
            ->keyBy(static fn (User $user): string => (string) $user->getKey())
            ->all();
    }

    /**
     * @param  array{salud?: string|null, fase?: string|null}  $filters
     * @return array{salud?: string, fase?: string}
     */
    private function normalizeFilters(array $filters): array
    {
        $clean = [];

        if (! empty($filters['salud']) && in_array($filters['salud'], HealthStatus::values(), true)) {
            $clean['salud'] = (string) $filters['salud'];
        }

        if (! empty($filters['fase']) && in_array($filters['fase'], Phase::values(), true)) {
            $clean['fase'] = (string) $filters['fase'];
        }

        return $clean;
    }
}
