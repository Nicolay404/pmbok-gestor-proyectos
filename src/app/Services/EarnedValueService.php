<?php

namespace App\Services;

use App\Data\EvmReport;
use App\Enums\BaselineKind;
use App\Enums\HealthStatus;
use App\Exceptions\Monitoring\BaselineNotFrozen;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\EvmSnapshot;
use App\Models\PlanBaseline;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Calcula los indicadores de valor ganado (EVM) a una fecha de corte, evalúa semáforos según umbrales
 * y persiste cortes formales de seguimiento (spec 008, FR-001 a FR-008, research R1 y R2).
 */
class EarnedValueService
{
    private float $greenMin;

    private float $amberMin;

    public function __construct(
        private readonly BaselineService $baselines,
        private readonly ExecutionProgress $executionProgress,
        private readonly AuditLogger $audit,
        private readonly MonitoringDeliverableSync $sync,
        ?float $greenMin = null,
        ?float $amberMin = null,
    ) {
        $this->greenMin = $greenMin ?? (float) config('monitoring.evm_thresholds.green_min', 0.95);
        $this->amberMin = $amberMin ?? (float) config('monitoring.evm_thresholds.amber_min', 0.85);
    }

    /**
     * Calcula el informe EVM vigente del proyecto para la fecha de corte indicada (hoy por defecto).
     * Devuelve null si aún no existen líneas base congeladas de cronograma y costo.
     */
    public function calculate(Project $project, ?CarbonInterface $cutOffDate = null): ?EvmReport
    {
        $scheduleBaseline = $this->baselines->current($project, BaselineKind::Schedule);
        $costBaseline = $this->baselines->current($project, BaselineKind::Cost);

        if ($scheduleBaseline === null || $costBaseline === null) {
            return null;
        }

        $scopeBaseline = $this->baselines->current($project, BaselineKind::Scope);
        $cutOff = ($cutOffDate !== null ? Carbon::instance($cutOffDate) : now())->startOfDay();

        $budgetByActivity = $this->groupBudgetByActivity($costBaseline);
        $progressByActivity = $this->executionProgress->forProject($project)['activities'];
        [$acByActivity, $unlinkedAc] = $this->actualCostsUpTo($project, $cutOff);

        $rows = [];
        $pvCents = 0;
        $evCents = 0;
        $acCents = $unlinkedAc;

        foreach ($this->orderedActivities($scheduleBaseline) as $activity) {
            $activityId = (string) ($activity['id'] ?? '');
            $start = Project::toCarbon($activity['start'] ?? null) ?? $cutOff->copy();
            $end = Project::toCarbon($activity['end'] ?? null) ?? $start->copy();
            $isMilestone = (bool) ($activity['is_milestone'] ?? false);

            $actBac = $budgetByActivity[$activityId] ?? 0;
            $plannedRatio = $this->plannedRatio($start, $end, $cutOff, $isMilestone);
            $actPv = (int) round($actBac * $plannedRatio);
            $actProgress = (float) ($progressByActivity[$activityId]['progress'] ?? 0.0);
            $actEv = (int) round($actBac * ($actProgress / 100.0));
            $actAc = $acByActivity[$activityId] ?? 0;

            $pvCents += $actPv;
            $evCents += $actEv;
            $acCents += $actAc;

            $rows[] = [
                'activity_id' => $activityId,
                'name' => (string) ($activity['name'] ?? 'Actividad'),
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'is_milestone' => $isMilestone,
                'bac_cents' => $actBac,
                'planned_ratio' => round($plannedRatio, 4),
                'pv_cents' => $actPv,
                'progress' => round($actProgress, 2),
                'ev_cents' => $actEv,
                'ac_cents' => $actAc,
            ];
        }

        $bacCents = (int) ($costBaseline->snapshot['total_cents'] ?? array_sum($budgetByActivity));
        $cvCents = $evCents - $acCents;
        $svCents = $evCents - $pvCents;
        $cpi = $acCents > 0 ? round($evCents / $acCents, 4) : null;
        $spi = $pvCents > 0 ? round($evCents / $pvCents, 4) : null;

        $eacCents = ($cpi !== null && $cpi > 0.0) ? (int) round($bacCents / ($evCents / $acCents)) : null;
        $etcCents = $eacCents !== null ? $eacCents - $acCents : null;
        $vacCents = $eacCents !== null ? $bacCents - $eacCents : null;

        $cpiStatus = $this->evaluateIndex($cpi);
        $spiStatus = $this->evaluateIndex($spi);

        return new EvmReport(
            cutOffDate: $cutOff->toDateString(),
            bacCents: $bacCents,
            pvCents: $pvCents,
            evCents: $evCents,
            acCents: $acCents,
            cvCents: $cvCents,
            svCents: $svCents,
            cpi: $cpi,
            spi: $spi,
            eacCents: $eacCents,
            etcCents: $etcCents,
            vacCents: $vacCents,
            cpiStatus: $cpiStatus,
            spiStatus: $spiStatus,
            overallStatus: $this->combineStatuses($cpiStatus, $spiStatus),
            baselineVersions: [
                'scope' => $scopeBaseline?->version,
                'schedule' => $scheduleBaseline->version,
                'cost' => $costBaseline->version,
            ],
            activities: $rows,
            unlinkedActualCostCents: $unlinkedAc,
        );
    }

    /**
     * Evalúa un índice EVM (CPI o SPI) con los umbrales predeterminados (research R2).
     */
    public function evaluateIndex(?float $index): ?HealthStatus
    {
        if ($index === null) {
            return null;
        }

        if ($index >= $this->greenMin) {
            return HealthStatus::Green;
        }

        return $index >= $this->amberMin ? HealthStatus::Amber : HealthStatus::Red;
    }

    /**
     * Guarda un corte formal de valor ganado en `evm_snapshots`, lo audita y sincroniza entregables.
     *
     * @throws ProjectNotActive
     * @throws BaselineNotFrozen
     */
    public function recordSnapshot(Project $project, CarbonInterface $cutOffDate, ?string $note, User $actor): EvmSnapshot
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        $report = $this->calculate($project, $cutOffDate);
        if ($report === null) {
            throw new BaselineNotFrozen('El proyecto necesita líneas base congeladas para registrar un informe de valor ganado.');
        }

        $cleanNote = is_string($note) && trim($note) !== '' ? trim($note) : null;

        $snapshot = EvmSnapshot::query()->create($report->toSnapshotAttributes() + [
            'project_id' => $project->getProjectId(),
            'note' => $cleanNote,
            'recorded_by' => (string) $actor->getKey(),
        ]);

        $this->audit->record('evm_snapshot.created', 'evm_snapshot', (string) $snapshot->getKey(), null, [
            'project_id' => $project->getProjectId(),
            'cut_off_date' => $report->cutOffDate,
            'bac_cents' => $report->bacCents,
            'pv_cents' => $report->pvCents,
            'ev_cents' => $report->evCents,
            'ac_cents' => $report->acCents,
            'cpi' => $report->cpi,
            'spi' => $report->spi,
            'overall_status' => $report->overallStatus?->value,
        ], $actor);

        $this->sync->sync($project, $actor);

        return $snapshot;
    }

    /**
     * Cortes guardados del proyecto ordenados del más reciente al más antiguo.
     *
     * @return Collection<int, EvmSnapshot>
     */
    public function snapshotsFor(Project $project): Collection
    {
        return EvmSnapshot::query()
            ->where('project_id', $project->getProjectId())
            ->orderByDesc('cut_off_date')
            ->orderByDesc('created_at')
            ->get()
            ->values();
    }

    /**
     * @return array<string, int>
     */
    private function groupBudgetByActivity(PlanBaseline $costBaseline): array
    {
        $totals = [];
        foreach ((array) ($costBaseline->snapshot['lines'] ?? []) as $line) {
            $activityId = (string) ($line['activity_id'] ?? '');
            $totals[$activityId] = ($totals[$activityId] ?? 0) + (int) ($line['amount_cents'] ?? 0);
        }

        return $totals;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function orderedActivities(PlanBaseline $scheduleBaseline): array
    {
        $activities = array_values((array) ($scheduleBaseline->snapshot['activities'] ?? []));
        usort(
            $activities,
            static fn (array $a, array $b): int => ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0)),
        );

        return $activities;
    }

    /**
     * Costos reales acumulados hasta la fecha de corte inclusive, agrupados por actividad y sin vínculo.
     *
     * @return array{0: array<string, int>, 1: int}
     */
    private function actualCostsUpTo(Project $project, Carbon $cutOff): array
    {
        $projectId = $project->getProjectId();
        $taskToActivity = [];

        foreach (Task::query()->where('project_id', $projectId)->get() as $task) {
            $taskToActivity[(string) $task->getKey()] = $task->activity_id;
        }

        $byActivity = [];
        $unlinked = 0;

        $logs = WorkLog::query()
            ->where('project_id', $projectId)
            ->where('worked_on', '<=', $cutOff->copy()->endOfDay())
            ->get();

        foreach ($logs as $log) {
            $activityId = $taskToActivity[$log->task_id] ?? null;
            if ($activityId === null || $activityId === '') {
                $unlinked += $log->amount_cents;

                continue;
            }

            $byActivity[$activityId] = ($byActivity[$activityId] ?? 0) + $log->amount_cents;
        }

        return [$byActivity, $unlinked];
    }

    private function plannedRatio(Carbon $start, Carbon $end, Carbon $cutOff, bool $isMilestone): float
    {
        $startDay = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();

        if ($cutOff->lessThan($startDay)) {
            return 0.0;
        }

        if ($isMilestone || $cutOff->greaterThanOrEqualTo($endDay)) {
            return 1.0;
        }

        $totalDays = (int) $startDay->diffInDays($endDay) + 1;
        $elapsedDays = (int) $startDay->diffInDays($cutOff) + 1;

        return min(1.0, max(0.0, $elapsedDays / $totalDays));
    }

    private function combineStatuses(?HealthStatus $cpiStatus, ?HealthStatus $spiStatus): ?HealthStatus
    {
        $candidates = array_values(array_filter([$cpiStatus, $spiStatus]));
        if ($candidates === []) {
            return null;
        }

        usort(
            $candidates,
            static fn (HealthStatus $a, HealthStatus $b): int => $a->severityOrder() <=> $b->severityOrder(),
        );

        return $candidates[0];
    }
}
