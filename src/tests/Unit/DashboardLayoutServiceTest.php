<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\DashboardLayoutService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
});

it('resuelve el diseño del tablero combinando catálogo, diseño del rol e indicadores obligatorios no ocultables', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();
    $service = app(DashboardLayoutService::class);

    // Superadmin fija bsc_financial como obligatorio y define orden por defecto para Administrador
    $service->saveRoleDefault(
        scope: 'project',
        role: UserRole::Manager,
        items: [
            ['id' => 'bsc_financial', 'visible' => true, 'span' => 4, 'order' => 1],
            ['id' => 'project_health', 'visible' => true, 'span' => 2, 'order' => 2],
        ],
        mandatoryIds: ['bsc_financial'],
        actor: $superadmin,
    );

    $resolved = $service->resolve($manager, 'project');
    expect($resolved['mandatory_ids'])->toBe(['bsc_financial'])
        ->and($resolved['widgets'][0]->id())->toBe('bsc_financial')
        ->and($resolved['widgets'][0]->span)->toBe(4)
        ->and($resolved['widgets'][0]->mandatory)->toBeTrue()
        ->and($resolved['widgets'][1]->id())->toBe('project_health');

    // Intento de ocultar un indicador obligatorio se rechaza
    expect(fn () => $service->saveUserLayout($manager, 'project', [
        ['id' => 'bsc_financial', 'visible' => false, 'span' => 2, 'order' => 1],
    ]))->toThrow(InvalidArgumentException::class);

    // Personalización válida (oculta opcional, reordena, cambia tamaño)
    $service->saveUserLayout($manager, 'project', [
        ['id' => 'project_phase', 'visible' => true, 'span' => 2, 'order' => 1],
        ['id' => 'bsc_financial', 'visible' => true, 'span' => 2, 'order' => 2],
        ['id' => 'project_pending_deliverables', 'visible' => false, 'span' => 2, 'order' => 3],
    ]);

    $freshManager = $manager->fresh();
    $after = $service->resolve($freshManager, 'project');

    expect($after['widgets'][0]->id())->toBe('project_phase')
        ->and($after['widgets'][0]->span)->toBe(2)
        ->and($after['widgets'][1]->id())->toBe('bsc_financial')
        ->and($after['widgets'][1]->visible)->toBeTrue();

    $hiddenPending = collect($after['widgets'])->first(fn ($w) => $w->id() === 'project_pending_deliverables');
    expect($hiddenPending->visible)->toBeFalse();

    // Si luego el Superadmin marca otro indicador como obligatorio, aparece visible incluso en personalización previa
    $service->saveRoleDefault(
        scope: 'project',
        role: UserRole::Manager,
        items: [
            ['id' => 'project_pending_deliverables', 'visible' => true, 'span' => 2, 'order' => 1],
        ],
        mandatoryIds: ['bsc_financial', 'project_pending_deliverables'],
        actor: $superadmin,
    );

    $enforced = $service->resolve($manager->fresh(), 'project');
    $nowMandatory = collect($enforced['widgets'])->first(fn ($w) => $w->id() === 'project_pending_deliverables');
    expect($nowMandatory->visible)->toBeTrue()
        ->and($nowMandatory->mandatory)->toBeTrue();
});

it('guarda vistas personalizadas con filtros (máximo 10), las carga, las elimina y restablece el diseño', function (): void {
    $manager = User::factory()->manager()->create();
    $service = app(DashboardLayoutService::class);

    $view = $service->saveUserView(
        user: $manager,
        scope: 'project',
        name: 'Revisión financiera',
        filters: ['perspectiva' => 'financial'],
        items: [
            ['id' => 'bsc_financial', 'visible' => true, 'span' => 4, 'order' => 1],
            ['id' => 'project_health', 'visible' => false, 'span' => 1, 'order' => 2],
        ],
    );

    $loaded = $service->resolve($manager->fresh(), 'project', $view['id']);
    expect($loaded['active_view_id'])->toBe($view['id'])
        ->and($loaded['active_filters'])->toBe(['perspectiva' => 'financial'])
        ->and($loaded['widgets'][0]->id())->toBe('bsc_financial')
        ->and($loaded['widgets'][0]->span)->toBe(4);

    // Nombre duplicado falla
    expect(fn () => $service->saveUserView(
        user: $manager->fresh(),
        scope: 'project',
        name: 'revisión financiera',
        filters: [],
        items: [['id' => 'bsc_financial', 'visible' => true, 'span' => 2, 'order' => 1]],
    ))->toThrow(InvalidArgumentException::class);

    // Límite máximo de 10 vistas
    for ($i = 2; $i <= 10; $i++) {
        $service->saveUserView(
            user: $manager->fresh(),
            scope: 'project',
            name: "Vista {$i}",
            filters: [],
            items: [['id' => 'bsc_financial', 'visible' => true, 'span' => 2, 'order' => 1]],
        );
    }

    expect(fn () => $service->saveUserView(
        user: $manager->fresh(),
        scope: 'project',
        name: 'Vista 11',
        filters: [],
        items: [['id' => 'bsc_financial', 'visible' => true, 'span' => 2, 'order' => 1]],
    ))->toThrow(InvalidArgumentException::class);

    $service->deleteUserView($manager->fresh(), 'project', $view['id']);
    $service->resetUserLayout($manager->fresh(), 'project');

    expect(AuditLog::query()->where('action', 'dashboard_view.saved')->count())->toBe(10)
        ->and(AuditLog::query()->where('action', 'dashboard_view.deleted')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'dashboard_preferences.reset')->count())->toBe(1);
});
