<?php

namespace App\Services;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Exceptions\Closing\LessonsRequired;
use App\Exceptions\Closing\NotInClosingPhase;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Consolidación de las lecciones aprendidas del proyecto antes del cierre (spec 009, FR-009 y FR-010). Hay un solo
 * registro por proyecto (índice único) y se considera vigente mientras la cantidad de lecciones no cambie (research R6).
 */
class LessonConsolidationService
{
    public function __construct(
        private readonly LessonLearnedService $lessons,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Lecciones del proyecto por dominio de desempeño (orden del catálogo) y, dentro de cada uno, por categoría.
     *
     * @return list<array{domain: PerformanceDomain, lessons: Collection<int, LessonLearned>}>
     */
    public function grouped(Project $project): array
    {
        $all = $this->lessons->forProject($project);
        $groups = [];

        foreach (PerformanceDomain::cases() as $domain) {
            $inDomain = $all->filter(fn (LessonLearned $lesson): bool => $lesson->domain === $domain);

            if ($inDomain->isNotEmpty()) {
                $groups[] = [
                    'domain' => $domain,
                    'lessons' => $inDomain->sortBy(fn (LessonLearned $lesson): int => array_search($lesson->category, LessonCategory::cases(), true))->values(),
                ];
            }
        }

        return $groups;
    }

    public function current(Project $project): ?LessonConsolidation
    {
        return LessonConsolidation::query()->where('project_id', $project->getProjectId())->first();
    }

    /**
     * Vigente: existe y refleja la cantidad actual de lecciones.
     */
    public function isCurrent(Project $project): bool
    {
        $consolidation = $this->current($project);

        return $consolidation !== null
            && $consolidation->lessons_count > 0
            && $consolidation->lessons_count === $this->lessons->forProject($project)->count();
    }

    /**
     * @throws NotInClosingPhase
     * @throws LessonsRequired
     */
    public function confirm(Project $project, User $actor): LessonConsolidation
    {
        if ($project->current_phase !== Phase::Closing || ! $project->status->allowsWork()) {
            throw new NotInClosingPhase;
        }

        $count = $this->lessons->forProject($project)->count();

        if ($count === 0) {
            throw new LessonsRequired;
        }

        $consolidation = LessonConsolidation::query()->updateOrCreate(
            ['project_id' => $project->getProjectId()],
            ['lessons_count' => $count, 'confirmed_by' => (string) $actor->getKey(), 'confirmed_at' => now()],
        );

        $this->audit->record('lesson_consolidation.confirmed', 'lesson_consolidation', (string) $consolidation->getKey(), null, [
            'project_id' => $project->getProjectId(),
            'lessons_count' => $count,
        ], $actor);

        return $consolidation;
    }
}
