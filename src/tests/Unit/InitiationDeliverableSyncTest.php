<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use App\Services\InitiationDeliverableSync;
use Database\Factories\ProjectFactory;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();

    $this->sync = app(InitiationDeliverableSync::class);
    $this->manager = User::factory()->manager()->create();
});

/**
 * Proyecto con los tres entregables de Inicio de la plantilla en el estado indicado.
 */
function initiationProject(User $manager, string $status = 'pending', Phase $phase = Phase::Initiation, ProjectStatus $projectStatus = ProjectStatus::Active): Project
{
    return Project::factory()->managedBy($manager)->inPhase($phase)->withStatus($projectStatus)->withDeliverables([
        ProjectFactory::deliverable(Phase::Initiation, true, $status, ['key' => 'project_charter', 'name' => 'Acta de constitución']),
        ProjectFactory::deliverable(Phase::Initiation, true, $status, ['key' => 'stakeholder_register', 'name' => 'Registro de interesados']),
        ProjectFactory::deliverable(Phase::Initiation, true, $status, ['key' => 'sponsor_approval', 'name' => 'Aprobación del sponsor']),
    ])->create();
}

/**
 * @return array<string, string>
 */
function initiationStatuses(Project $project): array
{
    return collect($project->fresh()->deliverables)->mapWithKeys(
        fn (array $item): array => [$item['key'] => $item['status']],
    )->all();
}

it('completa el registro de interesados con al menos un interesado activo (FR-006)', function (): void {
    $project = initiationProject($this->manager);
    createStakeholderFor($project);

    $this->sync->sync($project, $this->manager);

    expect(initiationStatuses($project))->toBe([
        'project_charter' => 'pending',
        'stakeholder_register' => 'completed',
        'sponsor_approval' => 'pending',
    ]);

    $evidence = collect($project->fresh()->deliverables)->firstWhere('key', 'stakeholder_register')['evidence'];
    expect($evidence['type'])->toBe('link')
        ->and($evidence['url'])->toEndWith('/proyectos/'.$project->getKey().'/interesados');
});

it('reabre el registro de interesados si no queda ningún interesado activo (FR-006)', function (): void {
    $project = initiationProject($this->manager, 'completed');
    createStakeholderFor($project, ['status' => 'inactive', 'deactivated_on' => now()->startOfDay(), 'deactivation_reason' => 'Dejó la empresa']);

    $this->sync->sync($project, $this->manager);

    expect(initiationStatuses($project)['stakeholder_register'])->toBe('pending');
});

it('completa el acta y la aprobación del sponsor con el acta aprobada (FR-012)', function (): void {
    $project = initiationProject($this->manager);
    $sponsor = createStakeholderFor($project);
    approvedCharterFor($project, $sponsor);

    $this->sync->sync($project, $this->manager);

    expect(initiationStatuses($project))->toBe([
        'project_charter' => 'completed',
        'stakeholder_register' => 'completed',
        'sponsor_approval' => 'completed',
    ]);

    $evidence = collect($project->fresh()->deliverables)->firstWhere('key', 'project_charter')['evidence'];
    expect($evidence['url'])->toEndWith('/proyectos/'.$project->getKey().'/acta');
});

it('reabre el acta y la aprobación del sponsor con el acta en borrador (FR-014)', function (): void {
    $project = initiationProject($this->manager, 'completed');
    $sponsor = createStakeholderFor($project);
    ProjectCharter::factory()->forProject($project)->create(['sponsor_id' => (string) $sponsor->getKey()]);

    $this->sync->sync($project, $this->manager);

    expect(initiationStatuses($project))->toBe([
        'project_charter' => 'pending',
        'stakeholder_register' => 'completed',
        'sponsor_approval' => 'pending',
    ]);
});

it('es idempotente: si nada cambia no escribe ni audita otra vez (research R3)', function (): void {
    $project = initiationProject($this->manager);
    $sponsor = createStakeholderFor($project);
    approvedCharterFor($project, $sponsor);

    $this->sync->sync($project, $this->manager);
    $version = $project->fresh()->updated_at;
    $entries = AuditLog::query()->count();

    $this->sync->sync($project->fresh(), $this->manager);

    expect(AuditLog::query()->count())->toBe($entries)
        ->and($project->fresh()->updated_at)->toEqual($version);
});

it('no toca los entregables si el proyecto no está en Inicio o no está Activo', function (Phase $phase, ProjectStatus $status): void {
    $project = initiationProject($this->manager, 'pending', $phase, $status);
    $sponsor = createStakeholderFor($project);
    approvedCharterFor($project, $sponsor);

    $this->sync->sync($project, $this->manager);

    expect(initiationStatuses($project))->each->toBe('pending')
        ->and(AuditLog::query()->count())->toBe(0);
})->with([
    'en Planificación' => [Phase::Planning, ProjectStatus::Active],
    'en pausa' => [Phase::Initiation, ProjectStatus::Paused],
]);
