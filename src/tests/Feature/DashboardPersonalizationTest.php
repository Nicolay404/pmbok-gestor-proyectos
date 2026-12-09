<?php

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\DashboardLayoutService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
});

it('permite al Superadmin configurar diseños predeterminados por rol y fijar indicadores obligatorios', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();
    $project = Project::factory()->managedBy($manager)->create();

    $this->actingAs($superadmin)
        ->get(route('cmi-defaults.index'))
        ->assertOk()
        ->assertSee('Diseños predeterminados por rol');

    $this->actingAs($superadmin)
        ->put(route('cmi-defaults.update', ['scope' => 'project', 'role' => UserRole::Manager->value]), [
            'widgets' => [
                ['id' => 'bsc_financial', 'visible' => true, 'span' => 4, 'order' => 1],
                ['id' => 'project_health', 'visible' => true, 'span' => 2, 'order' => 2],
            ],
            'mandatory_widget_ids' => ['bsc_financial'],
        ])
        ->assertRedirect(route('cmi-defaults.index'));

    // El Administrador no puede ocultar bsc_financial ni siquiera manipulando el payload
    $this->actingAs($manager)
        ->put(route('scorecards.preferences.update', 'project'), [
            'widgets' => [
                ['id' => 'bsc_financial', 'visible' => false, 'span' => 2, 'order' => 1],
            ],
        ])
        ->assertSessionHasErrors(['widgets']);

    // El Administrador sí puede personalizar bloques opcionales y ver los controles de teclado
    $this->actingAs($manager)
        ->put(route('scorecards.preferences.update', 'project'), [
            'widgets' => [
                ['id' => 'bsc_financial', 'visible' => true, 'span' => 4, 'order' => 1],
                ['id' => 'project_pending_deliverables', 'visible' => false, 'span' => 2, 'order' => 2],
            ],
        ])
        ->assertRedirect();

    $this->actingAs($manager)
        ->get(route('projects.scorecard', $project))
        ->assertOk()
        ->assertSee('Personalizar tablero')
        ->assertSee('Mover antes')
        ->assertSee('Mover después')
        ->assertSee('Obligatorio');
});

it('permite guardar una vista personalizada con filtros, cargarla, eliminarla y restablecer el tablero', function (): void {
    $manager = User::factory()->manager()->create();
    $project = Project::factory()->managedBy($manager)->create();

    $this->actingAs($manager)
        ->post(route('scorecards.views.store', 'project'), [
            'name' => 'Solo financiera',
            'filters' => ['perspectiva' => 'financial'],
            'widgets' => [
                ['id' => 'bsc_financial', 'visible' => true, 'span' => 4, 'order' => 1],
            ],
        ])
        ->assertRedirect();

    $resolved = app(DashboardLayoutService::class)->resolve($manager->fresh(), 'project');
    expect($resolved['saved_views'])->toHaveCount(1);
    $viewId = $resolved['saved_views'][0]['id'];

    $this->actingAs($manager)
        ->get(route('projects.scorecard', ['project' => $project, 'vista' => $viewId]))
        ->assertOk()
        ->assertSee('Solo financiera');

    $this->actingAs($manager)
        ->delete(route('scorecards.views.destroy', ['scope' => 'project', 'viewId' => $viewId]))
        ->assertRedirect();

    $this->actingAs($manager)
        ->post(route('scorecards.preferences.reset', 'project'))
        ->assertRedirect();

    expect(app(DashboardLayoutService::class)->resolve($manager->fresh(), 'project')['saved_views'])->toBe([]);
});

it('bloquea con 403 al Administrador en diseños por rol y en personalización del portafolio', function (): void {
    $manager = User::factory()->manager()->create();

    $this->actingAs($manager)->get(route('cmi-defaults.index'))->assertForbidden();
    $this->actingAs($manager)->put(route('cmi-defaults.update', ['scope' => 'project', 'role' => 'manager']), [])->assertForbidden();
    $this->actingAs($manager)->put(route('scorecards.preferences.update', 'portfolio'), [
        'widgets' => [['id' => 'portfolio_summary_kpis', 'visible' => true, 'span' => 4, 'order' => 1]],
    ])->assertForbidden();
});
