<?php

namespace App\Services;

use App\Enums\Phase;
use App\Exceptions\Closing\NotInClosingPhase;
use App\Models\ClosingReport;
use App\Models\Project;
use App\Models\User;
use App\Services\Closing\ClosingReportBuilder;
use Illuminate\Support\Collection;
use MongoDB\Driver\Exception\RuntimeException as MongoRuntimeException;

/**
 * Informe final de cierre versionado (spec 009, FR-004 a FR-008). Cada guardado inserta una versión nueva e inmutable
 * con las cifras congeladas. El índice único `(project_id, version)` resuelve la carrera sin transacciones (research R5).
 */
class ClosingReportService
{
    private const int DUPLICATE_KEY = 11000;

    public function __construct(
        private readonly ClosingReportBuilder $builder,
        private readonly AuditLogger $audit,
    ) {}

    public function latest(Project $project): ?ClosingReport
    {
        return ClosingReport::query()
            ->where('project_id', $project->getProjectId())
            ->orderByDesc('version')
            ->first();
    }

    /**
     * @return Collection<int, ClosingReport>
     */
    public function versions(Project $project): Collection
    {
        return ClosingReport::query()
            ->where('project_id', $project->getProjectId())
            ->orderByDesc('version')
            ->get()
            ->values();
    }

    public function find(Project $project, int $version): ?ClosingReport
    {
        return ClosingReport::query()
            ->where('project_id', $project->getProjectId())
            ->where('version', $version)
            ->first();
    }

    /**
     * @throws NotInClosingPhase
     */
    public function save(Project $project, string $conclusion, User $actor): ClosingReport
    {
        if ($project->current_phase !== Phase::Closing || ! $project->status->allowsWork()) {
            throw new NotInClosingPhase;
        }

        $today = now()->startOfDay();
        $figures = $this->builder->build($project, $today);

        for ($attempt = 1; ; $attempt++) {
            try {
                $latest = $this->latest($project);
                $report = ClosingReport::query()->create([
                    'project_id' => $project->getProjectId(),
                    'version' => $latest !== null ? $latest->version + 1 : 1,
                    'conclusion' => trim($conclusion),
                    'figures' => $figures,
                    'report_date' => $today,
                    'created_by' => (string) $actor->getKey(),
                ]);

                break;
            } catch (MongoRuntimeException $exception) {
                if ($exception->getCode() !== self::DUPLICATE_KEY || $attempt >= 3) {
                    throw $exception;
                }
            }
        }

        $this->audit->record('closing_report.created', 'closing_report', (string) $report->getKey(), null, [
            'project_id' => $project->getProjectId(),
            'version' => $report->version,
        ], $actor);

        return $report;
    }
}
