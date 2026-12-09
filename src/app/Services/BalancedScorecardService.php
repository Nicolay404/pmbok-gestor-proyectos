<?php

namespace App\Services;

use App\Data\BalancedScorecardReport;
use App\Data\CharterData;
use App\Data\EvmReport;
use App\Data\KpiMetric;
use App\Enums\BaselineKind;
use App\Enums\BscPerspective;
use App\Enums\DeliveryStatus;
use App\Enums\HealthStatus;
use App\Enums\IncidentStatus;
use App\Enums\KpiDirection;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\EvmSnapshot;
use App\Models\KpiSnapshot;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\SponsorSatisfaction;
use App\Models\TeamMember;
use App\Models\TrainingRecord;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Construye el Cuadro de Mando Integral (Balanced Scorecard) completo de un proyecto en 4 perspectivas (spec 010).
 * Reutiliza sin duplicar los servicios de las specs 005, 006, 007 y 008.
 */
class BalancedScorecardService
{
    public function __construct(
        private readonly ProjectScorecardService $projectScorecardService,
        private readonly EarnedValueService $earnedValueService,
        private readonly DeliveryService $deliveryService,
        private readonly IncidentService $incidentService,
        private readonly ExecutionProgress $executionProgress,
        private readonly BaselineService $baselineService,
        private readonly ChangeRequestService $changeRequestService,
        private readonly RiskTrackingService $riskTrackingService,
        private readonly LessonLearnedService $lessonLearnedService,
        private readonly SponsorSatisfactionService $satisfactionService,
        private readonly TeamTrainingService $trainingService,
        private readonly KpiSettingsService $kpiSettingsService,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{corte?: string|null, desde?: string|null, hasta?: string|null, perspectiva?: string|null}  $filters
     */
    public function forProject(Project $project, array $filters = []): BalancedScorecardReport
    {
        $cutOff = ! empty($filters['corte'])
            ? Carbon::parse((string) $filters['corte'])->startOfDay()
            : Carbon::today();
        $dateFrom = ! empty($filters['desde'])
            ? Carbon::parse((string) $filters['desde'])->startOfDay()
            : null;
        $dateTo = ! empty($filters['hasta'])
            ? Carbon::parse((string) $filters['hasta'])->startOfDay()
            : null;
        $perspectiveFilter = ! empty($filters['perspectiva'])
            ? BscPerspective::tryFrom((string) $filters['perspectiva'])
            : null;

        $base = $this->projectScorecardService->forProject(project: $project, asOf: $cutOff);
        $definitions = $this->kpiSettingsService->definitions();
        $settings = $this->kpiSettingsService->all();

        $evm = $this->earnedValueService->calculate($project, $cutOff);
        $evmSnapshots = $this->earnedValueService->snapshotsFor($project);
        $kpiSnapshots = $this->snapshotsFor($project);

        $periodTo = $dateTo ?? $cutOff;
        $satisfactions = $this->satisfactionService->forProject($project, $dateFrom, $periodTo);
        $trainings = $this->trainingService->forProject($project, $dateFrom, $periodTo);
        $members = TeamMember::query()->where('project_id', $project->getProjectId())->get();

        $rawMetrics = $this->computeRawMetrics(
            project: $project,
            evm: $evm,
            cutOff: $cutOff,
            dateFrom: $dateFrom,
            satisfactions: $satisfactions,
            trainings: $trainings,
            members: $members,
        );

        $allMetrics = [];
        $perspectives = [];
        foreach (BscPerspective::ordered() as $perspective) {
            $perspectives[$perspective->value] = [];
        }

        $kpiCounts = ['green' => 0, 'amber' => 0, 'red' => 0, 'no_data' => 0];
        $scores = [$this->healthToScore($base->health)];

        foreach ($definitions as $code => $definition) {
            $setting = $settings[$code];
            $raw = $rawMetrics[$code];
            $value = $raw['value'];
            $status = $this->kpiSettingsService->evaluate($code, $value, $setting);

            if ($status === null) {
                $kpiCounts['no_data']++;
            } else {
                $kpiCounts[$status->value]++;
                $scores[] = $this->healthToScore($status);
            }

            $trend = $this->buildTrendSeries(
                code: $code,
                currentDate: $cutOff->toDateString(),
                currentValue: $value,
                evmSnapshots: $evmSnapshots,
                kpiSnapshots: $kpiSnapshots,
                dateFrom: $dateFrom,
                dateTo: $dateTo ?? $cutOff,
            );

            $perspective = BscPerspective::from($definition['perspective']);
            $metric = new KpiMetric(
                code: $code,
                perspective: $perspective,
                name: $definition['name'],
                description: $definition['description'],
                formula: $definition['formula'],
                source: $definition['source'],
                unit: $definition['unit'],
                direction: KpiDirection::from($definition['direction']),
                value: $value,
                formattedValue: $value !== null ? KpiMetric::formatNumber($value, $definition['unit']) : 'Sin datos',
                auxiliary: $raw['auxiliary'],
                target: $setting->target,
                greenThreshold: $setting->green_threshold,
                amberThreshold: $setting->amber_threshold,
                status: $status,
                trend: $trend,
                missingReason: $value === null ? $raw['missing_reason'] : null,
            );

            $allMetrics[$code] = $metric;
            $perspectives[$perspective->value][] = $metric;
        }

        $healthScore = round(array_sum($scores) / count($scores), 1);

        $cleanFilters = array_filter([
            'corte' => ! empty($filters['corte']) ? $cutOff->toDateString() : null,
            'desde' => $dateFrom?->toDateString(),
            'hasta' => $dateTo?->toDateString(),
            'perspectiva' => $perspectiveFilter?->value,
        ], static fn (?string $item): bool => $item !== null);

        return new BalancedScorecardReport(
            base: $base,
            cutOffDate: $cutOff->toDateString(),
            dateFrom: $dateFrom?->toDateString(),
            dateTo: $dateTo?->toDateString(),
            perspectiveFilter: $perspectiveFilter,
            perspectives: $perspectives,
            allMetrics: $allMetrics,
            healthScore: $healthScore,
            kpiCounts: $kpiCounts,
            snapshots: $kpiSnapshots,
            satisfactionRecords: $satisfactions,
            trainingRecords: $trainings,
            filters: $cleanFilters,
        );
    }

    /**
     * Guarda un corte consolidado de los 13 KPIs en `kpi_snapshots` y lo registra en auditoría.
     *
     * @throws ProjectNotActive
     */
    public function recordSnapshot(Project $project, CarbonInterface $cutOffDate, ?string $note, User $actor): KpiSnapshot
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        $cutOff = Carbon::instance($cutOffDate)->startOfDay();
        $report = $this->forProject($project, ['corte' => $cutOff->toDateString()]);
        $cleanNote = is_string($note) && trim($note) !== '' ? trim($note) : null;

        $snapshot = KpiSnapshot::query()->create([
            'project_id' => $project->getProjectId(),
            'cut_off_date' => $cutOff,
            'note' => $cleanNote,
            'metrics' => $report->metricsMap(),
            'health_score' => $report->healthScore,
            'recorded_by' => (string) $actor->getKey(),
        ]);

        $this->audit->record('kpi_snapshot.created', 'kpi_snapshot', (string) $snapshot->getKey(), null, [
            'project_id' => $project->getProjectId(),
            'cut_off_date' => $cutOff->toDateString(),
            'health_score' => $report->healthScore,
            'note' => $cleanNote,
        ], $actor);

        return $snapshot;
    }

    /**
     * @return Collection<int, KpiSnapshot>
     */
    public function snapshotsFor(Project $project): Collection
    {
        return KpiSnapshot::query()
            ->where('project_id', $project->getProjectId())
            ->orderByDesc('cut_off_date')
            ->orderByDesc('created_at')
            ->get()
            ->values();
    }

    /**
     * @param  Collection<int, SponsorSatisfaction>  $satisfactions
     * @param  Collection<int, TrainingRecord>  $trainings
     * @param  Collection<int, TeamMember>  $members
     * @return array<string, array{value: float|null, auxiliary: array<string, string|int|float|null>, missing_reason: string|null}>
     */
    private function computeRawMetrics(
        Project $project,
        ?EvmReport $evm,
        Carbon $cutOff,
        ?Carbon $dateFrom,
        Collection $satisfactions,
        Collection $trainings,
        Collection $members,
    ): array {
        return array_merge(
            $this->computeFinancialMetrics($evm),
            $this->computeClientMetrics($project, $cutOff, $satisfactions),
            $this->computeInternalMetrics($project, $evm),
            $this->computeLearningMetrics($project, $cutOff, $dateFrom, $trainings, $members),
        );
    }

    /**
     * @return array<string, array{value: float|null, auxiliary: array<string, string|int|float|null>, missing_reason: string|null}>
     */
    private function computeFinancialMetrics(?EvmReport $evm): array
    {
        $noBaseline = 'Requiere líneas base congeladas y avance registrado en seguimiento EVM.';

        $budgetDeviation = ($evm !== null && $evm->evCents > 0)
            ? round(($evm->cvCents / $evm->evCents) * 100, 2)
            : null;

        $eacVsBac = ($evm !== null && $evm->bacCents > 0 && $evm->eacCents !== null)
            ? round(($evm->eacCents / $evm->bacCents) * 100, 2)
            : null;

        return [
            'cpi' => [
                'value' => $evm?->cpi,
                'auxiliary' => [
                    'ev' => $evm !== null ? CharterData::formatBudget($evm->evCents) : null,
                    'ac' => $evm !== null ? CharterData::formatBudget($evm->acCents) : null,
                ],
                'missing_reason' => $evm === null ? $noBaseline : 'Sin costo real registrado (AC = 0).',
            ],
            'budget_deviation' => [
                'value' => $budgetDeviation,
                'auxiliary' => [
                    'cv' => $evm !== null ? $this->formatSignedCents($evm->cvCents) : null,
                    'ev' => $evm !== null ? CharterData::formatBudget($evm->evCents) : null,
                ],
                'missing_reason' => $evm === null ? $noBaseline : 'Sin valor ganado acumulado (EV = 0).',
            ],
            'eac_vs_bac' => [
                'value' => $eacVsBac,
                'auxiliary' => [
                    'eac' => $evm?->eacCents !== null ? CharterData::formatBudget($evm->eacCents) : null,
                    'bac' => $evm !== null ? CharterData::formatBudget($evm->bacCents) : null,
                    'vac' => $evm?->vacCents !== null ? $this->formatSignedCents($evm->vacCents) : null,
                ],
                'missing_reason' => $evm === null ? $noBaseline : 'Requiere BAC mayor a cero y CPI válido para proyectar EAC.',
            ],
        ];
    }

    /**
     * @param  Collection<int, SponsorSatisfaction>  $satisfactions
     * @return array<string, array{value: float|null, auxiliary: array<string, string|int|float|null>, missing_reason: string|null}>
     */
    private function computeClientMetrics(Project $project, Carbon $cutOff, Collection $satisfactions): array
    {
        [$totalDeliveries, $acceptedDeliveries, $clientRejections] = $this->summarizeDeliveries($project);
        $acceptedPercent = $totalDeliveries > 0
            ? round(($acceptedDeliveries / $totalDeliveries) * 100, 2)
            : null;

        $satisfactionCount = $satisfactions->count();
        $satisfactionAvg = $satisfactionCount > 0
            ? round((float) $satisfactions->avg('score'), 2)
            : null;

        [$openIncidents, $resolvedIncidents] = $this->summarizeIncidents($project, $cutOff);

        return [
            'accepted_deliverables' => [
                'value' => $acceptedPercent,
                'auxiliary' => [
                    'accepted' => $acceptedDeliveries,
                    'total' => $totalDeliveries,
                    'detail' => "{$acceptedDeliveries} de {$totalDeliveries} aceptado(s)",
                ],
                'missing_reason' => 'Aún no existen entregables derivados con tareas en ejecución.',
            ],
            'sponsor_satisfaction' => [
                'value' => $satisfactionAvg,
                'auxiliary' => [
                    'count' => $satisfactionCount,
                    'detail' => "{$satisfactionCount} evaluación(es) registradas",
                ],
                'missing_reason' => 'Aún no se han registrado evaluaciones de satisfacción del sponsor.',
            ],
            'client_incidents' => [
                'value' => (float) $openIncidents,
                'auxiliary' => [
                    'open' => $openIncidents,
                    'resolved' => $resolvedIncidents,
                    'client_rejections' => $clientRejections,
                    'detail' => "{$resolvedIncidents} resuelto(s) · {$clientRejections} rechazo(s) de entregas",
                ],
                'missing_reason' => null,
            ],
        ];
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function summarizeDeliveries(Project $project): array
    {
        $deliveries = $this->deliveryService->items($project);
        $accepted = 0;
        $rejections = 0;

        foreach ($deliveries as $delivery) {
            if ($delivery['status'] === DeliveryStatus::Accepted) {
                $accepted++;
            }

            $rejections += count(array_filter(
                $delivery['history'],
                static fn (array $event): bool => ($event['kind'] ?? null) === 'rejected',
            ));
        }

        return [count($deliveries), $accepted, $rejections];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function summarizeIncidents(Project $project, Carbon $cutOff): array
    {
        $open = 0;
        $resolved = 0;

        foreach ($this->incidentService->forProject($project) as $incident) {
            if ($incident->reported_on->greaterThan($cutOff)) {
                continue;
            }

            $resolvedByCutOff = $incident->status === IncidentStatus::Resolved
                && ($incident->resolved_on === null || $incident->resolved_on->lessThanOrEqualTo($cutOff));

            if ($resolvedByCutOff) {
                $resolved++;
            } else {
                $open++;
            }
        }

        return [$open, $resolved];
    }

    /**
     * @return array<string, array{value: float|null, auxiliary: array<string, string|int|float|null>, missing_reason: string|null}>
     */
    private function computeInternalMetrics(Project $project, ?EvmReport $evm): array
    {
        $milestones = $this->computeMilestones($project);
        $changeCounts = $this->changeRequestService->countsFor($project);
        $decidedChanges = $changeCounts['approved'] + $changeCounts['rejected'];
        $approvalRate = $decidedChanges > 0
            ? round(($changeCounts['approved'] / $decidedChanges) * 100, 1)
            : null;
        $riskSummary = $this->riskTrackingService->summaryFor($project);

        return [
            'spi' => [
                'value' => $evm?->spi,
                'auxiliary' => [
                    'ev' => $evm !== null ? CharterData::formatBudget($evm->evCents) : null,
                    'pv' => $evm !== null ? CharterData::formatBudget($evm->pvCents) : null,
                ],
                'missing_reason' => $evm === null
                    ? 'Requiere líneas base congeladas de cronograma y costo.'
                    : 'Sin valor planificado a la fecha de corte (PV = 0).',
            ],
            'milestones_completed' => [
                'value' => $milestones['percent'],
                'auxiliary' => [
                    'completed' => $milestones['completed'],
                    'total' => $milestones['total'],
                    'detail' => "{$milestones['completed']} de {$milestones['total']} hito(s) cumplidos",
                ],
                'missing_reason' => 'El cronograma no tiene hitos marcados todavía.',
            ],
            'changes_ratio' => [
                'value' => (float) $changeCounts['approved'],
                'auxiliary' => [
                    'approved' => $changeCounts['approved'],
                    'rejected' => $changeCounts['rejected'],
                    'pending' => $changeCounts['pending'],
                    'approval_rate' => $approvalRate,
                    'detail' => "{$changeCounts['approved']} aprob. · {$changeCounts['rejected']} rech. · {$changeCounts['pending']} pend.",
                ],
                'missing_reason' => null,
            ],
            'high_open_risks' => [
                'value' => (float) $riskSummary['high_open'],
                'auxiliary' => [
                    'total_risks' => $riskSummary['total'],
                    'reviewed' => $riskSummary['reviewed'],
                    'materialized' => $riskSummary['by_status']['materialized'] ?? 0,
                    'detail' => "{$riskSummary['reviewed']} de {$riskSummary['total']} riesgo(s) revisados",
                ],
                'missing_reason' => null,
            ],
        ];
    }

    /**
     * @param  Collection<int, TrainingRecord>  $trainings
     * @param  Collection<int, TeamMember>  $members
     * @return array<string, array{value: float|null, auxiliary: array<string, string|int|float|null>, missing_reason: string|null}>
     */
    private function computeLearningMetrics(
        Project $project,
        Carbon $cutOff,
        ?Carbon $dateFrom,
        Collection $trainings,
        Collection $members,
    ): array {
        $lessons = $this->lessonLearnedService->forProject($project)
            ->filter(static fn (LessonLearned $lesson): bool => $lesson->recorded_on->lessThanOrEqualTo($cutOff));

        $activeMembersAtCutOff = $members->filter(
            static fn (TeamMember $member): bool => $member->joined_on->lessThanOrEqualTo($cutOff)
                && ($member->left_on === null || $member->left_on->greaterThan($cutOff)),
        )->count();

        $totalTrainingHours = round((float) $trainings->sum('hours'), 2);
        $trainedMembers = $trainings->pluck('team_member_id')->unique()->count();
        $hoursPerMember = $activeMembersAtCutOff > 0
            ? round($totalTrainingHours / $activeMembersAtCutOff, 2)
            : null;

        $rotation = $this->computeRotation($project, $members, $dateFrom, $cutOff);

        return [
            'lessons_learned' => [
                'value' => (float) $lessons->count(),
                'auxiliary' => [
                    'count' => $lessons->count(),
                    'detail' => "{$lessons->count()} lección(es) documentada(s)",
                ],
                'missing_reason' => null,
            ],
            'team_training' => [
                'value' => $hoursPerMember,
                'auxiliary' => [
                    'total_hours' => $totalTrainingHours,
                    'active_members' => $activeMembersAtCutOff,
                    'trained_members' => $trainedMembers,
                    'detail' => number_format($totalTrainingHours, 1, '.', '')." h totales · {$activeMembersAtCutOff} miembro(s) activo(s)",
                ],
                'missing_reason' => 'No hay miembros activos registrados en el equipo del proyecto.',
            ],
            'team_rotation' => [
                'value' => $rotation['percent'],
                'auxiliary' => [
                    'leavers' => $rotation['leavers'],
                    'avg_headcount' => $rotation['avg_headcount'],
                    'active_end' => $activeMembersAtCutOff,
                    'detail' => "{$rotation['leavers']} baja(s) · prom. ".number_format($rotation['avg_headcount'], 1, '.', '').' miembro(s)',
                ],
                'missing_reason' => 'No hay miembros registrados en el equipo del proyecto.',
            ],
        ];
    }

    /**
     * @return array{completed: int, total: int, percent: float|null}
     */
    private function computeMilestones(Project $project): array
    {
        $scheduleBaseline = $this->baselineService->current($project, BaselineKind::Schedule);
        if ($scheduleBaseline !== null) {
            $activities = (array) ($scheduleBaseline->snapshot['activities'] ?? []);
        } else {
            $plan = ProjectPlan::query()->where('project_id', $project->getProjectId())->first();
            $activities = $plan !== null ? (array) ($plan->activities ?? []) : [];
        }

        $milestones = array_values(array_filter(
            $activities,
            static fn (array $row): bool => (bool) ($row['is_milestone'] ?? false),
        ));

        $total = count($milestones);
        if ($total === 0) {
            return ['completed' => 0, 'total' => 0, 'percent' => null];
        }

        $progressByActivity = $this->executionProgress->forProject($project)['activities'];
        $completed = 0;

        foreach ($milestones as $milestone) {
            $id = (string) ($milestone['id'] ?? '');
            $stats = $progressByActivity[$id] ?? null;
            if ($stats !== null && $stats['tasks_count'] > 0 && $stats['progress'] >= 100.0) {
                $completed++;
            }
        }

        return [
            'completed' => $completed,
            'total' => $total,
            'percent' => round(($completed / $total) * 100, 2),
        ];
    }

    /**
     * @param  Collection<int, TeamMember>  $members
     * @return array{leavers: int, avg_headcount: float, percent: float|null}
     */
    private function computeRotation(Project $project, Collection $members, ?Carbon $dateFrom, Carbon $cutOff): array
    {
        if ($members->isEmpty()) {
            return ['leavers' => 0, 'avg_headcount' => 0.0, 'percent' => null];
        }

        $earliestJoin = $members->min('joined_on');
        $projectStart = Project::toCarbon($project->getAttribute('planned_start'));
        $periodStart = $dateFrom
            ?? ($earliestJoin instanceof CarbonInterface ? Carbon::instance($earliestJoin)->startOfDay() : null)
            ?? $projectStart?->copy()->startOfDay()
            ?? $cutOff->copy();

        $leavers = $members->filter(
            static fn (TeamMember $member): bool => $member->left_on !== null
                && $member->left_on->greaterThanOrEqualTo($periodStart)
                && $member->left_on->lessThanOrEqualTo($cutOff),
        )->count();

        $activeStart = $members->filter(
            static fn (TeamMember $member): bool => $member->joined_on->lessThanOrEqualTo($periodStart)
                && ($member->left_on === null || $member->left_on->greaterThanOrEqualTo($periodStart)),
        )->count();

        $activeEnd = $members->filter(
            static fn (TeamMember $member): bool => $member->joined_on->lessThanOrEqualTo($cutOff)
                && ($member->left_on === null || $member->left_on->greaterThan($cutOff)),
        )->count();

        $avgHeadcount = ($activeStart + $activeEnd) / 2.0;

        if ($avgHeadcount <= 0.0) {
            $joinedInPeriod = $members->filter(
                static fn (TeamMember $member): bool => $member->joined_on->lessThanOrEqualTo($cutOff),
            )->count();

            if ($joinedInPeriod === 0) {
                return ['leavers' => 0, 'avg_headcount' => 0.0, 'percent' => null];
            }

            $avgHeadcount = (float) $joinedInPeriod;
        }

        return [
            'leavers' => $leavers,
            'avg_headcount' => round($avgHeadcount, 2),
            'percent' => round(($leavers / $avgHeadcount) * 100, 2),
        ];
    }

    /**
     * Combina cortes EVM (Spec 008), cortes CMI (Spec 010) y el punto actual en una serie cronológica deduplicada por fecha.
     *
     * @param  Collection<int, EvmSnapshot>  $evmSnapshots
     * @param  Collection<int, KpiSnapshot>  $kpiSnapshots
     * @return list<array{date: string, value: float}>
     */
    private function buildTrendSeries(
        string $code,
        string $currentDate,
        ?float $currentValue,
        Collection $evmSnapshots,
        Collection $kpiSnapshots,
        ?Carbon $dateFrom,
        Carbon $dateTo,
    ): array {
        $byDate = $this->collectHistoricalPoints($code, $evmSnapshots, $kpiSnapshots);

        if ($currentValue !== null) {
            $byDate[$currentDate] = $currentValue;
        }

        ksort($byDate);

        return $this->filterTrendRange($byDate, $dateFrom?->toDateString(), $dateTo->toDateString());
    }

    /**
     * @param  Collection<int, EvmSnapshot>  $evmSnapshots
     * @param  Collection<int, KpiSnapshot>  $kpiSnapshots
     * @return array<string, float>
     */
    private function collectHistoricalPoints(string $code, Collection $evmSnapshots, Collection $kpiSnapshots): array
    {
        /** @var array<string, float> $byDate */
        $byDate = [];

        if (in_array($code, ['cpi', 'budget_deviation', 'eac_vs_bac', 'spi'], true)) {
            foreach ($evmSnapshots->reverse() as $snapshot) {
                $val = $this->extractEvmSnapshotMetric($code, $snapshot);
                if ($val !== null) {
                    $byDate[$snapshot->cut_off_date->toDateString()] = $val;
                }
            }
        }

        foreach ($kpiSnapshots->reverse() as $snapshot) {
            $raw = $snapshot->metrics[$code] ?? null;
            if (is_numeric($raw)) {
                $byDate[$snapshot->cut_off_date->toDateString()] = (float) $raw;
            }
        }

        return $byDate;
    }

    /**
     * @param  array<string, float>  $byDate
     * @return list<array{date: string, value: float}>
     */
    private function filterTrendRange(array $byDate, ?string $fromStr, string $toStr): array
    {
        $series = [];

        foreach ($byDate as $date => $value) {
            if (($fromStr !== null && $date < $fromStr) || $date > $toStr) {
                continue;
            }

            $series[] = ['date' => $date, 'value' => round($value, 4)];
        }

        return $series;
    }

    private function extractEvmSnapshotMetric(string $code, EvmSnapshot $snapshot): ?float
    {
        return match ($code) {
            'cpi' => $snapshot->cpi !== null ? (float) $snapshot->cpi : null,
            'spi' => $snapshot->spi !== null ? (float) $snapshot->spi : null,
            'budget_deviation' => $snapshot->ev_cents > 0
                ? round(($snapshot->cv_cents / $snapshot->ev_cents) * 100, 2)
                : null,
            'eac_vs_bac' => ($snapshot->bac_cents > 0 && $snapshot->eac_cents !== null)
                ? round(($snapshot->eac_cents / $snapshot->bac_cents) * 100, 2)
                : null,
            default => null,
        };
    }

    private function healthToScore(HealthStatus $status): float
    {
        return match ($status) {
            HealthStatus::Green => 100.0,
            HealthStatus::Amber => 50.0,
            HealthStatus::Red => 0.0,
        };
    }

    private function formatSignedCents(int $cents): string
    {
        $prefix = '';
        if ($cents < 0) {
            $prefix = '-';
        } elseif ($cents > 0) {
            $prefix = '+';
        }

        return $prefix.CharterData::formatBudget(abs($cents));
    }
}
