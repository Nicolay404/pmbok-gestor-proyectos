<?php

use App\Enums\BaselineKind;
use App\Enums\ChangeRequestStatus;
use App\Enums\RiskStatus;
use App\Models\ChangeRequest;
use App\Models\EvmSnapshot;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\Risk;
use App\Services\BaselineService;
use Database\Seeders\DatabaseSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
});

it('siembra cortes EVM, solicitudes aprobadas y rechazadas con línea base v2, riesgos y lecciones de forma idempotente', function (): void {
    (new DatabaseSeeder)->run();

    $erp = Project::query()->where('name', 'Migración del ERP financiero')->firstOrFail();

    expect(EvmSnapshot::query()->where('project_id', $erp->getProjectId())->count())->toBeGreaterThanOrEqual(1)
        ->and(ChangeRequest::query()->where('project_id', $erp->getProjectId())->where('status', ChangeRequestStatus::Approved->value)->count())->toBeGreaterThanOrEqual(1)
        ->and(ChangeRequest::query()->where('project_id', $erp->getProjectId())->where('status', ChangeRequestStatus::Rejected->value)->count())->toBeGreaterThanOrEqual(1)
        ->and(app(BaselineService::class)->history($erp, BaselineKind::Cost)->pluck('version')->all())->toContain(2, 1)
        ->and(Risk::query()->where('project_id', $erp->getProjectId())->where('status', RiskStatus::Materialized->value)->count())->toBeGreaterThanOrEqual(1)
        ->and(LessonLearned::query()->where('project_id', $erp->getProjectId())->count())->toBeGreaterThanOrEqual(2);

    $snapshotCount = EvmSnapshot::query()->count();
    $changeCount = ChangeRequest::query()->count();
    $lessonCount = LessonLearned::query()->count();

    (new DatabaseSeeder)->run();

    expect(EvmSnapshot::query()->count())->toBe($snapshotCount)
        ->and(ChangeRequest::query()->count())->toBe($changeCount)
        ->and(LessonLearned::query()->count())->toBe($lessonCount);
});
