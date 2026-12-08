<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Task;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
});

it('deja gestionar al gerente asignado con el proyecto Activo en Ejecución y en Seguimiento y control (FR-020)', function (Phase $phase): void {
    $project = executionProject($this->manager, [], ProjectStatus::Active, $phase);

    expect($this->manager->can('manage', [Task::class, $project]))->toBeTrue();
})->with([
    'ejecución' => Phase::Execution,
    'seguimiento y control' => Phase::MonitoringControl,
]);

it('deniega la gestión en Inicio, Planificación y Cierre', function (Phase $phase): void {
    $project = executionProject($this->manager, [], ProjectStatus::Active, $phase);

    expect($this->manager->can('manage', [Task::class, $project]))->toBeFalse()
        ->and($this->manager->can('view', $project))->toBeTrue();
})->with([
    'inicio' => Phase::Initiation,
    'planificación' => Phase::Planning,
    'cierre' => Phase::Closing,
]);

it('deniega la gestión con el proyecto En pausa o Cerrado', function (ProjectStatus $status): void {
    $project = executionProject($this->manager, [], $status);

    expect($this->manager->can('manage', [Task::class, $project]))->toBeFalse();
})->with([
    'en pausa' => ProjectStatus::Paused,
    'cerrado' => ProjectStatus::Closed,
]);

it('deja al Superadmin ver y no gestionar, y no deja nada al gerente de otro proyecto', function (): void {
    $project = executionProject($this->manager);
    $superadmin = User::factory()->superadmin()->create();
    $other = User::factory()->manager()->create();

    expect($superadmin->can('view', $project))->toBeTrue()
        ->and($superadmin->can('manage', [Task::class, $project]))->toBeFalse()
        ->and($other->can('view', $project))->toBeFalse()
        ->and($other->can('manage', [Task::class, $project]))->toBeFalse();
});

it('no deja gestionar a un Administrador desactivado', function (): void {
    $inactive = User::factory()->manager()->inactive()->create();
    $project = executionProject($inactive);

    expect($inactive->can('manage', [Task::class, $project]))->toBeFalse();
});
