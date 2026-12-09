<?php

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Exceptions\Closing\LessonsRequired;
use App\Exceptions\Closing\NotInClosingPhase;
use App\Models\AuditLog;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\User;
use App\Services\LessonConsolidationService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = closingProject($this->manager);
    $this->service = app(LessonConsolidationService::class);
});

it('agrupa las lecciones por dominio y categoría en el orden del catálogo', function (): void {
    LessonLearned::factory()->forProject($this->project)->create(['domain' => PerformanceDomain::Measurement->value, 'category' => LessonCategory::Improvement->value, 'title' => 'B']);
    LessonLearned::factory()->forProject($this->project)->create(['domain' => PerformanceDomain::Team->value, 'category' => LessonCategory::Improvement->value, 'title' => 'A']);
    LessonLearned::factory()->forProject($this->project)->create(['domain' => PerformanceDomain::Team->value, 'category' => LessonCategory::Positive->value, 'title' => 'C']);

    $groups = $this->service->grouped($this->project);

    expect($groups)->toHaveCount(2)
        ->and(array_map(fn (array $group): PerformanceDomain => $group['domain'], $groups))->toBe([PerformanceDomain::Team, PerformanceDomain::Measurement])
        ->and($groups[0]['lessons']->pluck('title')->all())->toBe(['C', 'A']);
});

it('exige al menos una lección para confirmar', function (): void {
    $this->service->confirm($this->project, $this->manager);
})->throws(LessonsRequired::class);

it('confirma la consolidación con autor, fecha y cantidad, y la audita', function (): void {
    LessonLearned::factory()->forProject($this->project)->count(2)->create();

    $consolidation = $this->service->confirm($this->project, $this->manager);

    expect($consolidation->lessons_count)->toBe(2)
        ->and($consolidation->confirmed_by)->toBe((string) $this->manager->getKey())
        ->and($this->service->isCurrent($this->project))->toBeTrue()
        ->and(AuditLog::query()->where('action', 'lesson_consolidation.confirmed')->count())->toBe(1);
});

it('reconfirmar actualiza el mismo registro en lugar de duplicarlo', function (): void {
    LessonLearned::factory()->forProject($this->project)->create();
    $this->service->confirm($this->project, $this->manager);
    LessonLearned::factory()->forProject($this->project)->create();

    expect($this->service->isCurrent($this->project))->toBeFalse();

    $this->service->confirm($this->project, $this->manager);

    expect(LessonConsolidation::query()->count())->toBe(1)
        ->and($this->service->current($this->project)?->lessons_count)->toBe(2)
        ->and($this->service->isCurrent($this->project))->toBeTrue();
});

it('queda desactualizada si se borra una lección tras confirmar', function (): void {
    $lesson = LessonLearned::factory()->forProject($this->project)->create();
    $this->service->confirm($this->project, $this->manager);

    $lesson->delete();

    expect($this->service->isCurrent($this->project))->toBeFalse();
});

it('no considera vigente una consolidación inexistente', function (): void {
    expect($this->service->current($this->project))->toBeNull()
        ->and($this->service->isCurrent($this->project))->toBeFalse();
});

it('rechaza confirmar fuera de la fase de Cierre', function (): void {
    $project = closingProject($this->manager, phase: Phase::Execution);
    LessonLearned::factory()->forProject($project)->create();

    $this->service->confirm($project, $this->manager);
})->throws(NotInClosingPhase::class);
