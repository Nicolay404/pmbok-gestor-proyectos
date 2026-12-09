<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\ClosingReport;
use App\Models\LessonConsolidation;
use App\Models\Project;
use App\Services\Closing\ClosingConditions;
use Database\Seeders\ClosingDemoSeeder;
use Database\Seeders\DatabaseSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    $this->seed(DatabaseSeeder::class);
});

it('deja el proyecto Cerrado con su informe final y sus lecciones consolidadas', function (): void {
    $closed = Project::query()->where('name', 'Repositorio de tesis digitales')->firstOrFail();

    expect($closed->status)->toBe(ProjectStatus::Closed)
        ->and(ClosingReport::query()->where('project_id', $closed->getProjectId())->count())->toBe(1)
        ->and(LessonConsolidation::query()->where('project_id', $closed->getProjectId())->count())->toBe(1)
        ->and(closingStatuses($closed))->toBe(['formal_acceptance' => 'completed', 'final_report' => 'completed', 'lessons_learned' => 'completed']);
});

it('deja un proyecto Activo en Cierre con las condiciones cumplidas y sin informe ni consolidación', function (): void {
    $project = Project::query()->where('name', 'Plataforma de becas universitarias')->firstOrFail();
    $conditions = app(ClosingConditions::class)->forProject($project);

    expect($project->status)->toBe(ProjectStatus::Active)
        ->and($project->current_phase)->toBe(Phase::Closing)
        ->and($conditions['can_close'])->toBeTrue()
        ->and(ClosingReport::query()->where('project_id', $project->getProjectId())->exists())->toBeFalse()
        ->and(closingStatuses($project)['final_report'])->toBe('pending');
});

it('completa un proyecto Cerrado sembrado antes de la spec sin duplicar nada', function (): void {
    ClosingReport::query()->delete();
    LessonConsolidation::query()->delete();

    (new ClosingDemoSeeder)->run();
    (new ClosingDemoSeeder)->run();

    expect(ClosingReport::query()->count())->toBe(1)
        ->and(LessonConsolidation::query()->count())->toBe(1);
});
