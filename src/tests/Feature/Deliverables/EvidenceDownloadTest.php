<?php

use App\Enums\Phase;
use App\Models\Project;
use App\Models\User;
use Database\Factories\ProjectFactory;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();

    $this->manager = User::factory()->manager()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Initiation)->withDeliverables([
        ProjectFactory::deliverable(Phase::Initiation, true, 'pending', ['name' => 'Acta']),
    ])->create();
    $this->deliverableId = $this->project->deliverables[0]['id'];

    $this->actingAs($this->manager)->post(route('deliverables.complete', [$this->project, $this->deliverableId]), [
        'evidence_type' => 'file',
        'evidence_file' => UploadedFile::fake()->create('acta.pdf', 120, 'application/pdf'),
    ]);
});

it('permite descargar la evidencia al gerente asignado y al Superadmin', function (): void {
    $this->actingAs($this->manager)
        ->get(route('deliverables.evidence', [$this->project, $this->deliverableId]))
        ->assertOk()
        ->assertDownload('acta.pdf');

    $this->actingAs($this->superadmin)
        ->get(route('deliverables.evidence', [$this->project, $this->deliverableId]))
        ->assertOk();
});

it('responde 403 a otro gerente y no expone el archivo en una URL pública (principio XII)', function (): void {
    $this->actingAs(User::factory()->manager()->create())
        ->get(route('deliverables.evidence', [$this->project, $this->deliverableId]))
        ->assertForbidden();

    $path = $this->project->fresh()->deliverables[0]['evidence']['path'];
    // El disco local solo se sirve con URL firmada: sin firma responde 403 o 404, nunca el archivo.
    expect($this->get('/storage/'.$path)->status())->toBeIn([403, 404]);
    expect(public_path('storage/'.$path))->not->toBeFile();
});

it('responde 404 si el entregable no tiene archivo de evidencia', function (): void {
    $this->actingAs($this->manager)
        ->post(route('deliverables.reopen', [$this->project, $this->deliverableId]));

    $this->actingAs($this->manager)
        ->get(route('deliverables.evidence', [$this->project, $this->deliverableId]))
        ->assertNotFound();
});
