<?php

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectStatusSetting;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();
    seedProjectCatalogs();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->manager = User::factory()->manager()->create();
});

it('muestra los 4 estados con su insignia', function (): void {
    $this->actingAs($this->superadmin)
        ->get(route('statuses.index'))
        ->assertOk()
        ->assertSeeInOrder(['Activo', 'En pausa', 'Cerrado', 'Cancelado']);
});

it('edita nombre, descripción y color, y lo audita (FR-019a)', function (): void {
    $this->actingAs($this->superadmin)
        ->put(route('statuses.update', 'paused'), [
            'label' => 'Suspendido',
            'description' => 'Detenido temporalmente por decisión de la PMO.',
            'color_token' => 'dark',
        ])
        ->assertRedirect(route('statuses.index'));

    $setting = ProjectStatusSetting::query()->where('key', 'paused')->firstOrFail();
    expect($setting->label)->toBe('Suspendido')
        ->and($setting->color_token)->toBe('dark');

    $log = AuditLog::query()->where('action', 'project_status.updated')->first();
    expect($log->before['label'])->toBe('En pausa')
        ->and($log->after['label'])->toBe('Suspendido');
});

it('muestra el nuevo nombre en el portafolio', function (): void {
    Project::factory()->managedBy($this->manager)->create();

    $this->actingAs($this->superadmin)->put(route('statuses.update', 'active'), [
        'label' => 'En marcha',
        'description' => 'Trabajo en curso.',
        'color_token' => 'primary',
    ]);

    $this->actingAs($this->superadmin)->get(route('projects.index'))->assertSee('En marcha');
});

it('solo admite colores de la lista cerrada y no crea estados nuevos', function (): void {
    $this->actingAs($this->superadmin)
        ->put(route('statuses.update', 'active'), ['label' => 'Activo', 'color_token' => '#ff0000'])
        ->assertSessionHasErrors('color_token');

    $this->actingAs($this->superadmin)
        ->put(route('statuses.update', 'archivado'), ['label' => 'Archivado', 'color_token' => 'neutral'])
        ->assertNotFound();

    expect(ProjectStatusSetting::query()->count())->toBe(4);
});

it('impide a un gerente editar el catálogo', function (): void {
    $this->actingAs($this->manager)->get(route('statuses.index'))->assertForbidden();
    $this->actingAs($this->manager)
        ->put(route('statuses.update', 'active'), ['label' => 'X', 'color_token' => 'neutral'])
        ->assertForbidden();
});
