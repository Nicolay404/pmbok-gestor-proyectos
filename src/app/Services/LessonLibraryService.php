<?php

namespace App\Services;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\ProjectStatus;
use App\Models\LessonLearned;
use App\Models\Project;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Biblioteca de lecciones aprendidas de proyectos Cerrados (spec 009, FR-011, FR-017 y FR-018, research R7).
 * La publicación es derivada: una lección está disponible para otros proyectos cuando su proyecto está Cerrado.
 */
class LessonLibraryService
{
    /**
     * @return Collection<int, array{lesson: LessonLearned, project: Project}>
     */
    public function search(?string $domain = null, ?string $category = null, ?string $text = null): Collection
    {
        $projects = Project::query()->where('status', ProjectStatus::Closed->value)->get()->keyBy(fn (Project $project): string => $project->getProjectId());

        if ($projects->isEmpty()) {
            return collect();
        }

        $query = LessonLearned::query()->whereIn('project_id', $projects->keys()->all());

        if ($domain !== null && PerformanceDomain::tryFrom($domain) !== null) {
            $query->where('domain', $domain);
        }

        if ($category !== null && LessonCategory::tryFrom($category) !== null) {
            $query->where('category', $category);
        }

        $needle = $text !== null ? Str::lower(trim($text)) : '';

        return $query->orderByDesc('recorded_on')->orderByDesc('created_at')->get()
            ->map(fn (LessonLearned $lesson): array => ['lesson' => $lesson, 'project' => $projects[$lesson->getProjectId()]])
            ->filter(fn (array $row): bool => $needle === '' || Str::contains(Str::lower(implode(' ', [
                $row['lesson']->title, $row['lesson']->situation, $row['lesson']->recommendation, $row['project']->name,
            ])), $needle))
            ->values();
    }
}
