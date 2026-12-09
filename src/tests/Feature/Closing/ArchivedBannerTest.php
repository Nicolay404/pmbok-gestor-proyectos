<?php

use App\Enums\ProjectStatus;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
});

it('avisa que un proyecto Cerrado está archivado en solo lectura en sus pantallas', function (): void {
    $project = closingProject($this->manager, status: ProjectStatus::Closed);

    foreach ([
        route('closing.index', $project),
        route('closing.report', $project),
        route('closing.lessons', $project),
        route('projects.phase', [$project, 'closing']),
        route('tasks.index', $project),
        route('charter.show', $project),
    ] as $url) {
        $this->actingAs($this->manager)->get($url)->assertOk()->assertSee('Proyecto archivado en modo de solo lectura');
    }
});

it('no muestra el aviso en un proyecto activo', function (): void {
    $project = closingProject($this->manager);

    $this->actingAs($this->manager)->get(route('closing.index', $project))->assertOk()->assertDontSee('Proyecto archivado en modo de solo lectura');
});
