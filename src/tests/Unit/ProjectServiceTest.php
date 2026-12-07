<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Exceptions\Phases\InvalidStatusTransition;
use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Phases\StaleProject;
use App\Models\AuditLog;
use App\Models\DeliverableTemplate;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();
    seedProjectCatalogs();

    $this->service = app(ProjectService::class);
    $this->superadmin = User::factory()->superadmin()->create();
    $this->manager = User::factory()->manager()->create();
});

it('crea el proyecto en Inicio, activo, versión 1 y con la copia de la plantilla vigente (FR-001, FR-008)', function (): void {
    DeliverableTemplate::query()->where('key', 'raci_matrix')->update(['active' => false]);

    $project = createProjectFor($this->manager, ['name' => 'Portal de matrículas'], $this->superadmin);

    expect($project->current_phase)->toBe(Phase::Initiation)
        ->and($project->status)->toBe(ProjectStatus::Active)
        ->and($project->version)->toBe(1)
        ->and($project->manager_id)->toBe((string) $this->manager->getKey())
        ->and($project->created_by)->toBe((string) $this->superadmin->getKey());

    $activeTemplates = DeliverableTemplate::query()->where('active', true)->count();
    expect($project->deliverables)->toHaveCount($activeTemplates);

    $keys = array_column($project->deliverables, 'key');
    expect($keys)->toContain('project_charter')->not->toContain('raci_matrix');

    $charter = collect($project->deliverables)->firstWhere('key', 'project_charter');
    expect($charter['origin'])->toBe('template')
        ->and($charter['status'])->toBe('pending')
        ->and($charter['mandatory'])->toBeTrue()
        ->and($charter['template_id'])->not->toBeNull()
        ->and($charter['id'])->toBeString();

    expect($project->missingMandatory())->toHaveCount(3);

    $log = AuditLog::query()->where('action', 'project.created')->first();
    expect($log)->not->toBeNull()
        ->and($log->subject_id)->toBe($project->getProjectId())
        ->and($log->after['name'])->toBe('Portal de matrículas');
});

it('edita datos y reasigna el gerente auditando el valor anterior y el nuevo (FR-002)', function (): void {
    $project = createProjectFor($this->manager, [], $this->superadmin);
    $newManager = User::factory()->manager()->create();

    $updated = $this->service->update($project, [
        'name' => 'Nombre nuevo',
        'description' => 'Otra descripción',
        'planned_start' => now()->toDateString(),
        'planned_end' => now()->addMonths(4)->toDateString(),
        'manager_id' => (string) $newManager->getKey(),
    ], 1, $this->superadmin);

    expect($updated->name)->toBe('Nombre nuevo')
        ->and($updated->manager_id)->toBe((string) $newManager->getKey())
        ->and($updated->version)->toBe(2);

    $change = AuditLog::query()->where('action', 'project.manager_changed')->first();
    expect($change->before['manager_id'])->toBe((string) $this->manager->getKey())
        ->and($change->after['manager_id'])->toBe((string) $newManager->getKey());
    expect(AuditLog::query()->where('action', 'project.updated')->exists())->toBeTrue();
});

it('rechaza una edición con una versión desactualizada', function (): void {
    $project = createProjectFor($this->manager, [], $this->superadmin);

    $this->service->update($project, ['name' => 'Primera'], 1, $this->superadmin);

    expect(fn () => $this->service->update($project->fresh(), ['name' => 'Segunda'], 1, $this->superadmin))
        ->toThrow(StaleProject::class);
});

it('no edita un proyecto cerrado o cancelado', function (): void {
    $project = Project::factory()->managedBy($this->manager)->withStatus(ProjectStatus::Cancelled)->create();

    expect(fn () => $this->service->update($project, ['name' => 'X'], 1, $this->superadmin))
        ->toThrow(ProjectNotActive::class);
});

it('cambia el estado con motivo y respeta las transiciones permitidas (FR-019)', function (): void {
    $project = createProjectFor($this->manager, [], $this->superadmin);

    $paused = $this->service->changeStatus($project, ProjectStatus::Paused, 'Falta de presupuesto', 1, $this->superadmin);
    expect($paused->status)->toBe(ProjectStatus::Paused)
        ->and($paused->status_reason)->toBe('Falta de presupuesto');

    $active = $this->service->changeStatus($paused, ProjectStatus::Active, 'Presupuesto aprobado', 2, $this->superadmin);
    expect($active->status)->toBe(ProjectStatus::Active);

    $cancelled = $this->service->changeStatus($active, ProjectStatus::Cancelled, 'Fuera de estrategia', 3, $this->superadmin);
    expect($cancelled->status)->toBe(ProjectStatus::Cancelled);

    expect(fn () => $this->service->changeStatus($cancelled, ProjectStatus::Active, 'Reabrir', 4, $this->superadmin))
        ->toThrow(InvalidStatusTransition::class);

    $log = AuditLog::query()->where('action', 'project.status_changed')->orderBy('occurred_at')->first();
    expect($log->before['status'])->toBe('active')
        ->and($log->after['status'])->toBe('paused')
        ->and($log->after['status_reason'])->toBe('Falta de presupuesto');
});
