<?php

use App\Data\Evidence;
use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Services\DeliverableService;
use Database\Factories\ProjectFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();

    $this->manager = User::factory()->manager()->create();
    $this->project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Planning)->withDeliverables([
        ProjectFactory::deliverable(Phase::Initiation, true, 'completed', ['name' => 'Acta', 'key' => 'project_charter']),
        ProjectFactory::deliverable(Phase::Planning, true, 'pending', ['name' => 'Cronograma', 'key' => 'manual_schedule']),
        ProjectFactory::deliverable(Phase::Planning, false, 'pending', ['name' => 'Glosario']),
        ProjectFactory::deliverable(Phase::Execution, true, 'pending', ['name' => 'Kanban', 'key' => 'task_board']),
    ])->create();
});

function deliverableNamed(Project $project, string $name): array
{
    return collect($project->fresh()->deliverables)->firstWhere('name', $name);
}

it('rechaza completar un obligatorio sin evidencia (FR-010)', function (): void {
    $schedule = deliverableNamed($this->project, 'Cronograma');

    $this->actingAs($this->manager)
        ->post(route('deliverables.complete', [$this->project, $schedule['id']]), ['comment' => 'Listo'])
        ->assertSessionHasErrors('evidence_type');

    expect(deliverableNamed($this->project, 'Cronograma')['status'])->toBe('pending');
});

it('completa un obligatorio con un enlace como evidencia', function (): void {
    $schedule = deliverableNamed($this->project, 'Cronograma');

    $this->actingAs($this->manager)
        ->post(route('deliverables.complete', [$this->project, $schedule['id']]), [
            'evidence_type' => 'link',
            'evidence_url' => 'https://docs.ejemplo.test/cronograma',
            'comment' => 'Versión aprobada',
        ])
        ->assertRedirect(route('projects.phase', [$this->project, 'planning']));

    $done = deliverableNamed($this->project, 'Cronograma');
    expect($done['status'])->toBe('completed')
        ->and($done['evidence'])->toBe(['type' => 'link', 'url' => 'https://docs.ejemplo.test/cronograma'])
        ->and($done['comment'])->toBe('Versión aprobada')
        ->and($done['completed_by'])->toBe((string) $this->manager->getKey());

    expect(AuditLog::query()->where('action', 'deliverable.completed')->exists())->toBeTrue();
});

it('completa un obligatorio con un archivo guardado en el disco privado', function (): void {
    $schedule = deliverableNamed($this->project, 'Cronograma');

    $this->actingAs($this->manager)
        ->post(route('deliverables.complete', [$this->project, $schedule['id']]), [
            'evidence_type' => 'file',
            'evidence_file' => UploadedFile::fake()->create('cronograma.xlsx', 100, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ])
        ->assertRedirect();

    $evidence = deliverableNamed($this->project, 'Cronograma')['evidence'];
    expect($evidence['type'])->toBe('file')
        ->and($evidence['path'])->toStartWith('evidence/'.$this->project->getKey().'/');
    Storage::disk('local')->assertExists($evidence['path']);
});

it('completa un opcional sin evidencia', function (): void {
    $glossary = deliverableNamed($this->project, 'Glosario');

    $this->actingAs($this->manager)
        ->post(route('deliverables.complete', [$this->project, $glossary['id']]))
        ->assertRedirect();

    expect(deliverableNamed($this->project, 'Glosario')['status'])->toBe('completed');
});

it('solo completa o reabre entregables de la fase actual', function (): void {
    $kanban = deliverableNamed($this->project, 'Kanban');
    $charter = deliverableNamed($this->project, 'Acta');

    $this->actingAs($this->manager)
        ->post(route('deliverables.complete', [$this->project, $kanban['id']]), ['evidence_type' => 'link', 'evidence_url' => 'https://x.test'])
        ->assertSessionHas('error');
    $this->actingAs($this->manager)
        ->post(route('deliverables.reopen', [$this->project, $charter['id']]))
        ->assertSessionHas('error');

    expect(deliverableNamed($this->project, 'Kanban')['status'])->toBe('pending')
        ->and(deliverableNamed($this->project, 'Acta')['status'])->toBe('completed');
});

it('reabre un entregable, limpia la evidencia y audita el valor anterior', function (): void {
    $schedule = deliverableNamed($this->project, 'Cronograma');
    $this->actingAs($this->manager)->post(route('deliverables.complete', [$this->project, $schedule['id']]), [
        'evidence_type' => 'link', 'evidence_url' => 'https://docs.ejemplo.test/v1',
    ]);

    $this->actingAs($this->manager)
        ->post(route('deliverables.reopen', [$this->project, $schedule['id']]))
        ->assertRedirect();

    $reopened = deliverableNamed($this->project, 'Cronograma');
    expect($reopened['status'])->toBe('pending')
        ->and($reopened['evidence'])->toBeNull()
        ->and($reopened['completed_by'])->toBeNull();

    $log = AuditLog::query()->where('action', 'deliverable.reopened')->first();
    expect($log->before['evidence']['url'])->toBe('https://docs.ejemplo.test/v1');
});

it('completa por clave el entregable de la fase actual para las specs 004 a 009 (contracts/motor-fases.md)', function (): void {
    $service = app(DeliverableService::class);

    expect($service->completeByKey($this->project->fresh(), 'manual_schedule', Evidence::link('https://app.test/cronograma'), $this->manager))->toBeTrue()
        ->and(deliverableNamed($this->project, 'Cronograma')['status'])->toBe('completed');

    expect($service->completeByKey($this->project->fresh(), 'task_board', Evidence::link('https://app.test/kanban'), $this->manager))->toBeFalse()
        ->and(deliverableNamed($this->project, 'Kanban')['status'])->toBe('pending');
});
