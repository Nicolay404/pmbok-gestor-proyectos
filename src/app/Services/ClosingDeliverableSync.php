<?php

namespace App\Services;

use App\Data\Evidence;
use App\Enums\Phase;
use App\Models\Project;
use App\Models\User;
use App\Services\Closing\ClosingConditions;

/**
 * Sincroniza de forma idempotente los tres entregables obligatorios de la fase de Cierre (spec 009, FR-021 y research R2):
 * aceptación formal, informe final y lecciones aprendidas. Solo actúa con el proyecto Activo en dicha fase.
 */
class ClosingDeliverableSync
{
    public const string FORMAL_ACCEPTANCE = 'formal_acceptance';

    public const string FINAL_REPORT = 'final_report';

    public const string LESSONS_LEARNED = 'lessons_learned';

    public function __construct(
        private readonly DeliverableService $deliverables,
        private readonly ClosingConditions $conditions,
        private readonly ClosingReportService $reports,
        private readonly LessonConsolidationService $consolidation,
    ) {}

    public function sync(Project $project, User $actor): void
    {
        $project = $project->fresh() ?? $project;

        if ($project->current_phase !== Phase::Closing || ! $project->status->allowsWork()) {
            return;
        }

        $base = url('/proyectos/'.$project->getProjectId().'/cierre');

        $desired = [
            self::FORMAL_ACCEPTANCE => [$this->conditions->forProject($project)['can_close'], $base],
            self::FINAL_REPORT => [$this->reports->latest($project) !== null, $base.'/informe'],
            self::LESSONS_LEARNED => [$this->consolidation->isCurrent($project), $base.'/lecciones'],
        ];

        foreach ($desired as $key => [$completed, $url]) {
            $project = $this->apply($project, $key, $completed, $url, $actor);
        }
    }

    private function apply(Project $project, string $key, bool $completed, string $url, User $actor): Project
    {
        $current = $this->statusOf($project, $key);

        if ($current === null || $current === ($completed ? 'completed' : 'pending')) {
            return $project;
        }

        $changed = $completed
            ? $this->deliverables->completeByKey($project, $key, Evidence::link($url), $actor)
            : $this->deliverables->reopenByKey($project, $key, $actor);

        return $changed ? ($project->fresh() ?? $project) : $project;
    }

    private function statusOf(Project $project, string $key): ?string
    {
        foreach ($project->deliverablesFor(Phase::Closing) as $item) {
            if (($item['key'] ?? null) === $key) {
                return (string) ($item['status'] ?? 'pending');
            }
        }

        return null;
    }
}
