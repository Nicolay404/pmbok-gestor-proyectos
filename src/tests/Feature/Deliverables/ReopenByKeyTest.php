<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Services\DeliverableService;
use Database\Factories\ProjectFactory;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();

    $this->service = app(DeliverableService::class);
    $this->manager = User::factory()->manager()->create();
    $this->project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Initiation)->withDeliverables([
        ProjectFactory::deliverable(Phase::Initiation, true, 'completed', ['key' => 'project_charter', 'name' => 'Acta de constitución']),
        ProjectFactory::deliverable(Phase::Initiation, true, 'pending', ['key' => 'stakeholder_register', 'name' => 'Registro de interesados']),
        ProjectFactory::deliverable(Phase::Planning, true, 'completed', ['key' => 'schedule', 'name' => 'Cronograma']),
    ])->create();
});

function keyedDeliverable(Project $project, string $key): array
{
    return collect($project->fresh()->deliverables)->firstWhere('key', $key);
}

it('reabre el entregable de la fase actual con esa clave (contrato del motor, research R3)', function (): void {
    expect($this->service->reopenByKey($this->project, 'project_charter', $this->manager))->toBeTrue();

    $deliverable = keyedDeliverable($this->project, 'project_charter');
    expect($deliverable['status'])->toBe('pending')
        ->and($deliverable['evidence'])->toBeNull()
        ->and($deliverable['completed_by'])->toBeNull();

    $entry = AuditLog::query()->where('action', 'deliverable.reopened')->firstOrFail();
    expect($entry->actor_id)->toBe((string) $this->manager->getKey())
        ->and($entry->before['status'])->toBe('completed')
        ->and($entry->after['status'])->toBe('pending');
});

it('no hace nada si la clave no está en la fase actual o ya está pendiente', function (): void {
    expect($this->service->reopenByKey($this->project, 'schedule', $this->manager))->toBeFalse()
        ->and(keyedDeliverable($this->project, 'schedule')['status'])->toBe('completed');

    expect($this->service->reopenByKey($this->project, 'stakeholder_register', $this->manager))->toBeFalse()
        ->and($this->service->reopenByKey($this->project, 'unknown_key', $this->manager))->toBeFalse()
        ->and(AuditLog::query()->where('action', 'deliverable.reopened')->exists())->toBeFalse();
});

it('admite un actor nulo para las reaperturas del sistema (research R6)', function (): void {
    expect($this->service->reopenByKey($this->project, 'project_charter', null))->toBeTrue();

    $entry = AuditLog::query()->where('action', 'deliverable.reopened')->firstOrFail();
    expect($entry->actor_id)->toBeNull()
        ->and(keyedDeliverable($this->project, 'project_charter')['status'])->toBe('pending');
});
