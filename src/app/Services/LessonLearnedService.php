<?php

namespace App\Services;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Gestión de lecciones aprendidas en curso vinculadas al proyecto (spec 008, FR-019 y FR-020).
 */
class LessonLearnedService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly MonitoringDeliverableSync $sync,
    ) {}

    /**
     * @return Collection<int, LessonLearned>
     */
    public function forProject(Project $project, ?string $domain = null, ?string $category = null): Collection
    {
        $query = LessonLearned::query()->where('project_id', $project->getProjectId());

        if ($domain !== null && PerformanceDomain::tryFrom($domain) !== null) {
            $query->where('domain', $domain);
        }

        if ($category !== null && LessonCategory::tryFrom($category) !== null) {
            $query->where('category', $category);
        }

        return $query->orderByDesc('recorded_on')->orderByDesc('created_at')->get()->values();
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ProjectNotActive
     */
    public function create(Project $project, array $data, User $actor): LessonLearned
    {
        $this->ensureActive($project);

        $lesson = LessonLearned::query()->create($this->attributes($data, $project) + [
            'project_id' => $project->getProjectId(),
            'created_by' => (string) $actor->getKey(),
            'updated_by' => (string) $actor->getKey(),
        ]);

        $this->audit->record('lesson_learned.created', 'lesson_learned', (string) $lesson->getKey(), null, $this->auditView($lesson), $actor);
        $this->sync->sync($project, $actor);

        return $lesson;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ProjectNotActive
     */
    public function update(LessonLearned $lesson, array $data, User $actor): LessonLearned
    {
        $project = $lesson->project;
        if ($project === null) {
            throw new ProjectNotActive;
        }

        $this->ensureActive($project);
        $before = $this->auditView($lesson);

        $lesson->fill($this->attributes($data, $project) + [
            'updated_by' => (string) $actor->getKey(),
        ])->save();

        $fresh = $lesson->fresh() ?? $lesson;
        $this->audit->record('lesson_learned.updated', 'lesson_learned', (string) $fresh->getKey(), $before, $this->auditView($fresh), $actor);

        return $fresh;
    }

    /**
     * @throws ProjectNotActive
     */
    public function delete(LessonLearned $lesson, User $actor): void
    {
        $project = $lesson->project;
        if ($project === null) {
            throw new ProjectNotActive;
        }

        $this->ensureActive($project);
        $before = $this->auditView($lesson);
        $id = (string) $lesson->getKey();

        $lesson->delete();

        $this->audit->record('lesson_learned.deleted', 'lesson_learned', $id, $before, null, $actor);
        $this->sync->sync($project, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, Project $project): array
    {
        return [
            'title' => trim((string) $data['title']),
            'domain' => PerformanceDomain::from((string) $data['domain'])->value,
            'phase' => Phase::from((string) ($data['phase'] ?? $project->current_phase->value))->value,
            'category' => LessonCategory::from((string) $data['category'])->value,
            'situation' => trim((string) $data['situation']),
            'recommendation' => trim((string) $data['recommendation']),
            'recorded_on' => Carbon::parse((string) ($data['recorded_on'] ?? now()->toDateString()))->startOfDay(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function auditView(LessonLearned $lesson): array
    {
        return [
            'project_id' => $lesson->getProjectId(),
            'title' => $lesson->title,
            'domain' => $lesson->domain->value,
            'phase' => $lesson->phase->value,
            'category' => $lesson->category->value,
            'recorded_on' => $lesson->recorded_on->toDateString(),
        ];
    }

    private function ensureActive(Project $project): void
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }
    }
}
