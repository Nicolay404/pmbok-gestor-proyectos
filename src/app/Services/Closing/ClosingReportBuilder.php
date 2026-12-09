<?php

namespace App\Services\Closing;

use App\Enums\BaselineKind;
use App\Enums\DeliveryStatus;
use App\Enums\HealthStatus;
use App\Models\Project;
use App\Models\Task;
use App\Services\BaselineService;
use App\Services\DeliveryService;
use App\Services\EarnedValueService;
use App\Services\IncidentService;
use App\Services\QualityService;
use Illuminate\Support\Carbon;

/**
 * Calcula las cifras del informe final de cierre (spec 009, FR-004, FR-005 y FR-008, research R4): alcance, cronograma,
 * costo y calidad frente a las líneas base vigentes. Un valor no calculable queda en `null` ("Sin datos").
 */
class ClosingReportBuilder
{
    public function __construct(
        private readonly BaselineService $baselines,
        private readonly EarnedValueService $earnedValue,
        private readonly DeliveryService $deliveries,
        private readonly QualityService $quality,
        private readonly IncidentService $incidents,
    ) {}

    /**
     * @return array{
     *     scope: array{planned: int, accepted: int, rejected_events: int, status: string|null},
     *     schedule: array<string, mixed>,
     *     cost: array<string, mixed>,
     *     quality: array{criteria: int, incidents_open: int, incidents_resolved: int, status: string|null},
     *     evm: array<string, int|null>,
     *     baseline_versions: array{scope: int|null, schedule: int|null, cost: int|null}
     * }
     */
    public function build(Project $project, Carbon $on): array
    {
        $evm = $this->earnedValue->calculate($project, $on);

        return [
            'scope' => $this->scope($project),
            'schedule' => $this->schedule($project),
            'cost' => [
                'bac_cents' => $evm?->bacCents,
                'ac_cents' => $evm?->acCents,
                'eac_cents' => $evm?->eacCents,
                'cpi' => $evm?->cpi,
                'status' => $evm?->cpiStatus?->value,
            ],
            'quality' => $this->quality($project),
            'evm' => [
                'pv_cents' => $evm?->pvCents,
                'ev_cents' => $evm?->evCents,
                'cv_cents' => $evm?->cvCents,
                'sv_cents' => $evm?->svCents,
                'etc_cents' => $evm?->etcCents,
                'vac_cents' => $evm?->vacCents,
            ],
            'baseline_versions' => [
                'scope' => $this->baselines->current($project, BaselineKind::Scope)?->version,
                'schedule' => $this->baselines->current($project, BaselineKind::Schedule)?->version,
                'cost' => $this->baselines->current($project, BaselineKind::Cost)?->version,
            ],
        ];
    }

    /**
     * @return array{planned: int, accepted: int, rejected_events: int, status: string|null}
     */
    private function scope(Project $project): array
    {
        $items = $this->deliveries->items($project);
        $accepted = 0;
        $rejected = 0;

        foreach ($items as $item) {
            $accepted += $item['status'] === DeliveryStatus::Accepted ? 1 : 0;
            $rejected += count(array_filter($item['history'], static fn (array $event): bool => ($event['kind'] ?? null) === 'rejected'));
        }

        $planned = count($items);

        return [
            'planned' => $planned,
            'accepted' => $accepted,
            'rejected_events' => $rejected,
            'status' => $planned === 0 ? null : ($accepted === $planned ? HealthStatus::Green->value : HealthStatus::Red->value),
        ];
    }

    /**
     * La razón entre la duración planificada y la real se evalúa con los umbrales del semáforo de la spec 008.
     *
     * @return array<string, mixed>
     */
    private function schedule(Project $project): array
    {
        $baseline = $this->baselines->current($project, BaselineKind::Schedule);
        $starts = [];
        $ends = [];

        foreach ($baseline !== null ? ($baseline->snapshot['activities'] ?? []) : [] as $activity) {
            $start = Project::toCarbon($activity['start'] ?? null);
            $end = Project::toCarbon($activity['end'] ?? null);
            $start !== null && $starts[] = $start;
            $end !== null && $ends[] = $end;
        }

        $plannedStart = $starts === [] ? null : min($starts)->startOfDay();
        $plannedEnd = $ends === [] ? null : max($ends)->startOfDay();

        $tasks = Task::query()->where('project_id', $project->getProjectId())->get();
        $actualEnds = $tasks->pluck('actual_end')->filter()->all();
        $actualStarts = $tasks->pluck('actual_start')->filter()->all();
        $actualEnd = $actualEnds === [] ? null : max($actualEnds)->copy()->startOfDay();
        $actualStart = $actualStarts === [] ? $plannedStart : min($actualStarts)->copy()->startOfDay();

        $plannedDays = ($plannedStart !== null && $plannedEnd !== null) ? (int) $plannedStart->diffInDays($plannedEnd) + 1 : null;
        $actualDays = ($actualStart !== null && $actualEnd !== null) ? (int) $actualStart->diffInDays($actualEnd) + 1 : null;
        $comparable = $plannedDays !== null && $actualDays !== null && $actualDays > 0;

        return [
            'planned_start' => $plannedStart?->toDateString(),
            'planned_end' => $plannedEnd?->toDateString(),
            'actual_end' => $actualEnd?->toDateString(),
            'planned_days' => $plannedDays,
            'actual_days' => $actualDays,
            'variance_days' => ($plannedEnd !== null && $actualEnd !== null) ? (int) $plannedEnd->diffInDays($actualEnd, false) : null,
            'status' => $comparable ? $this->earnedValue->evaluateIndex($plannedDays / $actualDays)?->value : null,
        ];
    }

    /**
     * @return array{criteria: int, incidents_open: int, incidents_resolved: int, status: string|null}
     */
    private function quality(Project $project): array
    {
        $criteria = $this->quality->forProject($project)->count();
        $open = $this->incidents->unresolvedCount($project);
        $resolved = $this->incidents->forProject($project)->count() - $open;

        return [
            'criteria' => $criteria,
            'incidents_open' => $open,
            'incidents_resolved' => $resolved,
            'status' => $criteria === 0 ? null : ($open > 0 ? HealthStatus::Amber->value : HealthStatus::Green->value),
        ];
    }
}
