<?php

use App\Contracts\ProjectScoped;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec002Collections();
});

function registerProjectIsolationProbeRoutes(ProjectScoped $projectA, ProjectScoped $projectB): void
{
    $projects = [
        $projectA->getProjectId() => $projectA,
        $projectB->getProjectId() => $projectB,
    ];

    Route::middleware(['web', 'auth', 'active'])->group(function () use ($projects): void {
        Route::get('/_test-aislamiento/{projectId}', function (string $projectId) use ($projects) {
            Gate::authorize('view', $projects[$projectId]);

            return response('lectura-permitida:'.$projectId, 200);
        });

        Route::post('/_test-aislamiento/{projectId}/gestionar', function (string $projectId) use ($projects) {
            Gate::authorize('manage', $projects[$projectId]);

            return response('gestion-permitida:'.$projectId, 200);
        });
    });
}

it('bloquea con HTTP 403 en español cuando un gerente intenta ver o modificar un proyecto ajeno', function (): void {
    $managerA = User::factory()->manager()->create();
    $managerB = User::factory()->manager()->create();

    $makeScoped = static fn (string $id, string $ownerId): ProjectScoped => new class($id, $ownerId) implements ProjectScoped
    {
        public function __construct(
            private readonly string $id,
            private readonly string $ownerId,
        ) {}

        public function getProjectId(): string
        {
            return $this->id;
        }

        public function getProjectManagerId(): ?string
        {
            return $this->ownerId;
        }
    };

    $projectA = $makeScoped('proj-a', (string) $managerA->getKey());
    $projectB = $makeScoped('proj-b', (string) $managerB->getKey());

    registerProjectIsolationProbeRoutes($projectA, $projectB);

    // Gerente A accede a su proyecto propio (lectura y gestión)
    $this->actingAs($managerA)
        ->get('/_test-aislamiento/proj-a')
        ->assertOk()
        ->assertSee('lectura-permitida:proj-a');

    $this->actingAs($managerA)
        ->post('/_test-aislamiento/proj-a/gestionar')
        ->assertOk()
        ->assertSee('gestion-permitida:proj-a');

    // Gerente A intenta acceder al proyecto del Gerente B: 403 con vista en español
    $this->actingAs($managerA)
        ->get('/_test-aislamiento/proj-b')
        ->assertForbidden()
        ->assertSee('Acceso denegado');

    $this->actingAs($managerA)
        ->post('/_test-aislamiento/proj-b/gestionar')
        ->assertForbidden()
        ->assertSee('Acceso denegado');
});

it('permite al Superadmin lectura de todos los proyectos y le niega acciones exclusivas del gerente', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $managerA = User::factory()->manager()->create();
    $managerB = User::factory()->manager()->create();

    $makeScoped = static fn (string $id, string $ownerId): ProjectScoped => new class($id, $ownerId) implements ProjectScoped
    {
        public function __construct(
            private readonly string $id,
            private readonly string $ownerId,
        ) {}

        public function getProjectId(): string
        {
            return $this->id;
        }

        public function getProjectManagerId(): ?string
        {
            return $this->ownerId;
        }
    };

    registerProjectIsolationProbeRoutes(
        $makeScoped('proj-a', (string) $managerA->getKey()),
        $makeScoped('proj-b', (string) $managerB->getKey()),
    );

    $this->actingAs($superadmin)
        ->get('/_test-aislamiento/proj-a')
        ->assertOk();

    $this->actingAs($superadmin)
        ->get('/_test-aislamiento/proj-b')
        ->assertOk();

    $this->actingAs($superadmin)
        ->post('/_test-aislamiento/proj-a/gestionar')
        ->assertForbidden()
        ->assertSee('Acceso denegado');
});
