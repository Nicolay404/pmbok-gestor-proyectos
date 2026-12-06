<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\PortfolioQuery;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->managerA = User::factory()->manager()->create(['name' => 'Gerente A']);
    $this->managerB = User::factory()->manager()->create(['name' => 'Gerente B']);

    $make = fn (User $manager, Phase $phase, ProjectStatus $status, string $name, int $daysAgo) => Project::factory()
        ->managedBy($manager)->inPhase($phase)->withStatus($status)
        ->create(['name' => $name, 'updated_at' => now()->subDays($daysAgo)]);

    $make($this->managerA, Phase::Execution, ProjectStatus::Active, 'A ejecución activo', 3);
    $make($this->managerA, Phase::Execution, ProjectStatus::Paused, 'A ejecución pausado', 1);
    $make($this->managerA, Phase::Initiation, ProjectStatus::Active, 'A inicio', 5);
    $make($this->managerB, Phase::Execution, ProjectStatus::Active, 'B ejecución', 2);
    $make($this->managerB, Phase::Closing, ProjectStatus::Closed, 'B cierre', 4);
});

it('muestra todo al Superadmin ordenado por última modificación', function (): void {
    $result = app(PortfolioQuery::class)->run($this->superadmin, []);

    expect($result->projects->total())->toBe(5)
        ->and($result->projects->getCollection()->pluck('name')->all())
        ->toBe(['A ejecución pausado', 'B ejecución', 'A ejecución activo', 'B cierre', 'A inicio']);
});

it('limita al gerente a sus proyectos e ignora el filtro de gerente', function (): void {
    $result = app(PortfolioQuery::class)->run($this->managerB, ['gerente' => (string) $this->managerA->getKey()]);

    expect($result->projects->getCollection()->pluck('name')->sort()->values()->all())->toBe(['B cierre', 'B ejecución'])
        ->and($result->filters)->not->toHaveKey('gerente');
});

it('combina filtros y cuenta cada opción aplicando los otros filtros (FR-018)', function (): void {
    $result = app(PortfolioQuery::class)->run($this->superadmin, [
        'fase' => 'execution',
        'gerente' => (string) $this->managerA->getKey(),
    ]);

    expect($result->projects->getCollection()->pluck('name')->sort()->values()->all())
        ->toBe(['A ejecución activo', 'A ejecución pausado']);

    // Fases con gerente A; gerentes con fase Ejecución; estados con ambos filtros.
    expect($result->counts['phase'])->toBe(['initiation' => 1, 'execution' => 2])
        ->and($result->counts['manager'])->toBe([(string) $this->managerA->getKey() => 2, (string) $this->managerB->getKey() => 1])
        ->and($result->counts['status'])->toBe(['active' => 1, 'paused' => 1]);
});

it('ignora valores de filtro inválidos', function (): void {
    $result = app(PortfolioQuery::class)->run($this->superadmin, ['fase' => 'nope', 'estado' => 'x', 'gerente' => 'zzz']);

    expect($result->projects->total())->toBe(5)
        ->and($result->filters)->toBe([]);
});
