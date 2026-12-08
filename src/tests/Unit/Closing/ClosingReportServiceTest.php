<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Exceptions\Closing\NotInClosingPhase;
use App\Models\AuditLog;
use App\Models\ClosingReport;
use App\Models\User;
use App\Services\ClosingReportService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = closingProject($this->manager);
    $this->service = app(ClosingReportService::class);
});

it('guarda la versión 1 con las cifras y la conclusión, y la audita', function (): void {
    $report = $this->service->save($this->project, '  Se cumplió el alcance.  ', $this->manager);

    expect($report->version)->toBe(1)
        ->and($report->conclusion)->toBe('Se cumplió el alcance.')
        ->and($report->figures)->toHaveKeys(['scope', 'schedule', 'cost', 'quality', 'evm', 'baseline_versions'])
        ->and($report->created_by)->toBe((string) $this->manager->getKey())
        ->and($report->report_date->toDateString())->toBe(now()->toDateString())
        ->and(AuditLog::query()->where('action', 'closing_report.created')->where('subject_id', (string) $report->getKey())->exists())->toBeTrue();
});

it('guarda una versión nueva y conserva la anterior', function (): void {
    $first = $this->service->save($this->project, 'Primera.', $this->manager);
    $second = $this->service->save($this->project, 'Segunda.', $this->manager);

    expect($second->version)->toBe(2)
        ->and($this->service->latest($this->project)?->getKey())->toBe($second->getKey())
        ->and($this->service->versions($this->project)->pluck('version')->all())->toBe([2, 1])
        ->and($this->service->find($this->project, 1)?->conclusion)->toBe('Primera.')
        ->and($this->service->find($this->project, 3))->toBeNull()
        ->and(ClosingReport::query()->count())->toBe(2)
        ->and($first->conclusion)->toBe('Primera.');
});

it('conserva las cifras congeladas aunque los datos cambien después', function (): void {
    $report = $this->service->save($this->project, 'Cierre.', $this->manager);
    createIncidentFor($this->project);

    expect($this->service->find($this->project, 1)?->figures['quality']['incidents_open'])->toBe(0)
        ->and($report->figures['quality']['incidents_open'])->toBe(0);
});

it('no devuelve informe cuando no hay ninguno', function (): void {
    expect($this->service->latest($this->project))->toBeNull()
        ->and($this->service->versions($this->project))->toBeEmpty();
});

it('rechaza guardar fuera de la fase de Cierre o con el proyecto no activo', function (Phase $phase, ProjectStatus $status): void {
    $project = closingProject($this->manager, phase: $phase, status: $status);

    $this->service->save($project, 'No debería guardarse.', $this->manager);
})->throws(NotInClosingPhase::class)->with([
    'ejecución' => [Phase::Execution, ProjectStatus::Active],
    'cerrado' => [Phase::Closing, ProjectStatus::Closed],
    'pausado' => [Phase::Closing, ProjectStatus::Paused],
]);

it('no mezcla informes de proyectos distintos', function (): void {
    $other = closingProject($this->manager);
    $this->service->save($other, 'Del otro.', $this->manager);

    expect($this->service->latest($this->project))->toBeNull();
});
