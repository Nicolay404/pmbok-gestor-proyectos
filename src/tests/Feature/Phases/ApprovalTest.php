<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use Database\Factories\ProjectFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();

    $this->manager = User::factory()->manager()->create();
    $this->superadmin = User::factory()->superadmin()->create();
});

/**
 * Desde la spec 004 la persona que aprueba es un interesado activo del proyecto (FR-017).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function approvalPayload(Project $project, array $overrides = []): array
{
    $approver = Stakeholder::query()->where('project_id', $project->getKey())->where('status', 'active')->first()
        ?? createStakeholderFor($project, ['name' => 'María Torres', 'role' => 'Sponsor']);

    return array_merge([
        'version' => 1,
        'decision' => 'approved',
        'stakeholder_id' => (string) $approver->getKey(),
        'approved_on' => now()->toDateString(),
        'comment' => 'Aprobado en el comité de dirección',
    ], $overrides);
}

function readyProject(User $manager, bool $ready = true): Project
{
    return Project::factory()->managedBy($manager)->inPhase(Phase::Initiation)->withDeliverables([
        ProjectFactory::deliverable(Phase::Initiation, true, $ready ? 'completed' : 'pending', ['name' => 'Acta de constitución']),
    ])->create();
}

it('avanza de fase con la aprobación y adjunto, y lo audita (historia 2, escenario 2)', function (): void {
    $project = readyProject($this->manager);

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $project), approvalPayload($project, [
            'attachment' => UploadedFile::fake()->create('acta-firmada.pdf', 200, 'application/pdf'),
        ]))
        ->assertRedirect(route('projects.phase', [$project, 'planning']))
        ->assertSessionHas('status');

    $fresh = $project->fresh();
    expect($fresh->current_phase)->toBe(Phase::Planning);

    $attachment = $fresh->phase_transitions[0]['attachment'];
    expect($attachment['original_name'])->toBe('acta-firmada.pdf');
    Storage::disk('local')->assertExists($attachment['path']);

    $log = AuditLog::query()->where('action', 'project.phase_advanced')->first();
    expect($log->before['current_phase'])->toBe('initiation')
        ->and($log->after['current_phase'])->toBe('planning');
});

it('lista los entregables que faltan si se intenta avanzar (historia 2, escenario 1)', function (): void {
    $project = readyProject($this->manager, ready: false);

    $this->actingAs($this->manager)
        ->from(route('projects.phase', [$project, 'initiation']))
        ->post(route('phases.approve', $project), approvalPayload($project))
        ->assertRedirect(route('projects.phase', [$project, 'initiation']))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Acta de constitución'));

    expect($project->fresh()->current_phase)->toBe(Phase::Initiation);
});

it('registra un rechazo y lo audita (historia 2, escenario 3)', function (): void {
    $project = readyProject($this->manager);

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $project), approvalPayload($project, ['decision' => 'rejected', 'comment' => 'Falta el presupuesto']))
        ->assertRedirect(route('projects.phase', [$project, 'initiation']));

    expect($project->fresh()->current_phase)->toBe(Phase::Initiation)
        ->and(AuditLog::query()->where('action', 'project.phase_rejected')->exists())->toBeTrue();
});

it('valida el formulario de aprobación (FR-011)', function (array $override, string $field): void {
    $project = readyProject($this->manager);

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $project), approvalPayload($project, $override))
        ->assertSessionHasErrors($field);

    expect($project->fresh()->current_phase)->toBe(Phase::Initiation);
})->with([
    'comentario vacío' => [['comment' => ''], 'comment'],
    'sin persona que aprueba' => [['stakeholder_id' => ''], 'stakeholder_id'],
    'decisión inválida' => [['decision' => 'quizas'], 'decision'],
    'fecha futura' => [['approved_on' => '2999-01-01'], 'approved_on'],
]);

it('rechaza adjuntos de tipo o tamaño no permitidos (research R6)', function (): void {
    $project = readyProject($this->manager);

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $project), approvalPayload($project, ['attachment' => UploadedFile::fake()->create('script.exe', 10)]))
        ->assertSessionHasErrors('attachment');

    $this->actingAs($this->manager)
        ->post(route('phases.approve', $project), approvalPayload($project, ['attachment' => UploadedFile::fake()->create('enorme.pdf', 6 * 1024, 'application/pdf')]))
        ->assertSessionHasErrors('attachment');
});

it('impide registrar aprobaciones al Superadmin y a otro gerente (historia 2, escenarios 6 y 7)', function (): void {
    $project = readyProject($this->manager);
    $other = User::factory()->manager()->create();

    $this->actingAs($this->superadmin)->post(route('phases.approve', $project), approvalPayload($project))->assertForbidden();
    $this->actingAs($other)->post(route('phases.approve', $project), approvalPayload($project))->assertForbidden();

    expect($project->fresh()->current_phase)->toBe(Phase::Initiation);
});

it('descarga el adjunto de una aprobación solo con permiso de ver el proyecto', function (): void {
    $project = readyProject($this->manager);
    $this->actingAs($this->manager)->post(route('phases.approve', $project), approvalPayload($project, [
        'attachment' => UploadedFile::fake()->create('acta.pdf', 50, 'application/pdf'),
    ]));
    $transitionId = $project->fresh()->phase_transitions[0]['id'];

    $this->actingAs($this->superadmin)->get(route('phases.attachment', [$project, $transitionId]))->assertOk();
    $this->actingAs(User::factory()->manager()->create())->get(route('phases.attachment', [$project, $transitionId]))->assertForbidden();
    $this->actingAs($this->manager)->get(route('phases.attachment', [$project, 'no-existe']))->assertNotFound();
});
