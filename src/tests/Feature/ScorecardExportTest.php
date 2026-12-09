<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
});

it('permite exportar a PDF y Excel el CMI del proyecto al gerente asignado y al Superadmin con auditoría', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();
    $project = Project::factory()->managedBy($manager)->create([
        'name' => 'Sistema Facturación',
        'current_phase' => Phase::Execution->value,
    ]);

    $pdf = $this->actingAs($manager)
        ->get(route('projects.scorecard.export.pdf', $project))
        ->assertOk();
    expect($pdf->headers->get('content-type'))->toContain('application/pdf')
        ->and(str_starts_with((string) $pdf->getContent(), '%PDF-'))->toBeTrue();

    $xlsx = $this->actingAs($superadmin)
        ->get(route('projects.scorecard.export.excel', $project))
        ->assertOk();
    expect($xlsx->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    expect(AuditLog::query()->where('action', 'scorecard.exported')->count())->toBe(2);
});

it('permite al Superadmin exportar el CMI del portafolio a PDF y Excel y bloquea con 403 al Administrador', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $managerA = User::factory()->manager()->create();
    $managerB = User::factory()->manager()->create();
    $foreignProject = Project::factory()->managedBy($managerB)->create();

    $this->actingAs($superadmin)
        ->get(route('scorecards.portfolio.export.pdf', ['fase' => Phase::Initiation->value]))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($superadmin)
        ->get(route('scorecards.portfolio.export.excel'))
        ->assertOk();

    // Administrador bloqueado en portafolio y proyectos ajenos
    $this->actingAs($managerA)->get(route('scorecards.portfolio.export.pdf'))->assertForbidden();
    $this->actingAs($managerA)->get(route('scorecards.portfolio.export.excel'))->assertForbidden();
    $this->actingAs($managerA)->get(route('projects.scorecard.export.pdf', $foreignProject))->assertForbidden();
    $this->actingAs($managerA)->get(route('projects.scorecard.export.excel', $foreignProject))->assertForbidden();
});
