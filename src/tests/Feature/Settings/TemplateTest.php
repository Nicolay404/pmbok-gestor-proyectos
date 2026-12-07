<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\DeliverableTemplate;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();
    seedProjectCatalogs();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->manager = User::factory()->manager()->create();
});

function templatePayload(array $overrides = []): array
{
    return array_merge([
        'phase' => 'planning',
        'key' => 'quality_plan',
        'name' => 'Plan de calidad',
        'description' => 'Criterios de aceptación y revisiones.',
        'domains' => ['planning', 'delivery'],
        'mandatory' => '1',
    ], $overrides);
}

it('muestra la plantilla agrupada por fase al Superadmin', function (): void {
    $this->actingAs($this->superadmin)
        ->get(route('templates.index'))
        ->assertOk()
        ->assertSeeInOrder(['Inicio', 'Acta de constitución', 'Planificación', 'Ejecución', 'Seguimiento y control', 'Cierre'])
        ->assertSee('Nuevo entregable tipo');
});

it('da de alta un entregable tipo y lo audita (historia 5, escenario 1)', function (): void {
    $this->actingAs($this->superadmin)
        ->post(route('templates.store'), templatePayload())
        ->assertRedirect(route('templates.index'));

    $template = DeliverableTemplate::query()->where('key', 'quality_plan')->first();
    expect($template)->not->toBeNull()
        ->and($template->phase)->toBe(Phase::Planning)
        ->and($template->mandatory)->toBeTrue()
        ->and($template->active)->toBeTrue()
        ->and($template->domains)->toBe(['planning', 'delivery']);

    expect(AuditLog::query()->where('action', 'deliverable_template.created')->exists())->toBeTrue();
});

it('rechaza un entregable tipo sin dominio PMBOK (historia 5, escenario 2)', function (): void {
    $this->actingAs($this->superadmin)
        ->post(route('templates.store'), templatePayload(['domains' => []]))
        ->assertSessionHasErrors('domains');

    expect(DeliverableTemplate::query()->where('key', 'quality_plan')->exists())->toBeFalse();
});

it('exige una clave única en snake_case', function (string $key): void {
    $this->actingAs($this->superadmin)
        ->post(route('templates.store'), templatePayload(['key' => $key]))
        ->assertSessionHasErrors('key');
})->with([
    'repetida' => ['project_charter'],
    'con espacios' => ['Plan Calidad'],
]);

it('edita un entregable tipo sin cambiar su clave y lo audita', function (): void {
    $template = DeliverableTemplate::query()->where('key', 'project_charter')->firstOrFail();

    $this->actingAs($this->superadmin)
        ->put(route('templates.update', $template), templatePayload([
            'key' => 'otra_clave',
            'phase' => 'initiation',
            'name' => 'Acta del proyecto',
            'active' => '1',
        ]))
        ->assertRedirect(route('templates.index'));

    $template->refresh();
    expect($template->name)->toBe('Acta del proyecto')
        ->and($template->key)->toBe('project_charter');

    $log = AuditLog::query()->where('action', 'deliverable_template.updated')->first();
    expect($log)->not->toBeNull()
        ->and($log->before['name'])->toBe('Acta de constitución');
});

it('desactiva en lugar de borrar y lo audita', function (): void {
    $template = DeliverableTemplate::query()->where('key', 'project_charter')->firstOrFail();

    $this->actingAs($this->superadmin)
        ->put(route('templates.update', $template), templatePayload([
            'phase' => 'initiation',
            'name' => $template->name,
        ]))
        ->assertRedirect(route('templates.index'));

    expect($template->refresh()->active)->toBeFalse()
        ->and(AuditLog::query()->where('action', 'deliverable_template.deactivated')->exists())->toBeTrue();
});

it('aplica los cambios solo a los proyectos nuevos (clarificación 2)', function (): void {
    $existing = createProjectFor($this->manager);

    $this->actingAs($this->superadmin)->post(route('templates.store'), templatePayload());

    $new = createProjectFor($this->manager);

    $keys = fn ($project): array => collect($project->fresh()->deliverables)->pluck('key')->all();
    expect($keys($existing))->not->toContain('quality_plan')
        ->and($keys($new))->toContain('quality_plan');
});

it('impide a un gerente gestionar la plantilla', function (): void {
    $template = DeliverableTemplate::query()->firstOrFail();

    $this->actingAs($this->manager)->get(route('templates.index'))->assertForbidden();
    $this->actingAs($this->manager)->get(route('templates.create'))->assertForbidden();
    $this->actingAs($this->manager)->post(route('templates.store'), templatePayload())->assertForbidden();
    $this->actingAs($this->manager)->get(route('templates.edit', $template))->assertForbidden();
    $this->actingAs($this->manager)->put(route('templates.update', $template), templatePayload())->assertForbidden();
});
