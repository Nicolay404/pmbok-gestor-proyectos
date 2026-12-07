<?php

use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = initiationProject($this->manager);
});

function matrixUrl($project, array $query = []): string
{
    return route('stakeholders.index', [$project, 'vista' => 'matriz', ...$query]);
}

it('ubica a cada interesado bajo el encabezado de su cuadrante, en el orden de la matriz (FR-002, FR-007)', function (): void {
    createStakeholderFor($this->project, ['name' => 'Ana Satisfecha', 'power' => 5, 'interest' => 2]);
    createStakeholderFor($this->project, ['name' => 'Beto Cercano', 'power' => 4, 'interest' => 5]);
    createStakeholderFor($this->project, ['name' => 'Carla Monitoreo', 'power' => 1, 'interest' => 3]);
    createStakeholderFor($this->project, ['name' => 'Dani Informado', 'power' => 3, 'interest' => 5]);

    $this->actingAs($this->manager)
        ->get(matrixUrl($this->project))
        ->assertOk()
        ->assertSee('Matriz de poder e interés')
        ->assertSeeInOrder([
            'Mantener satisfecho', 'Consultar y atender sus necesidades.', 'Ana Satisfecha', 'P5 · I2',
            'Gestionar de cerca', 'Beto Cercano', 'P4 · I5',
            'Monitorear', 'Carla Monitoreo', 'P1 · I3',
            'Mantener informado', 'Dani Informado', 'P3 · I5',
        ]);
});

it('ordena dentro del cuadrante de mayor a menor poder más interés', function (): void {
    createStakeholderFor($this->project, ['name' => 'Menor', 'power' => 4, 'interest' => 4]);
    createStakeholderFor($this->project, ['name' => 'Mayor', 'power' => 5, 'interest' => 5]);
    createStakeholderFor($this->project, ['name' => 'Medio', 'power' => 5, 'interest' => 4]);

    $this->actingAs($this->manager)
        ->get(matrixUrl($this->project))
        ->assertSeeInOrder(['Mayor', 'Medio', 'Menor']);
});

it('muestra a los inactivos solo con el filtro y lo conserva al cambiar de vista', function (): void {
    createStakeholderFor($this->project, ['name' => 'Activo Uno', 'power' => 2, 'interest' => 2]);
    createStakeholderFor($this->project, ['name' => 'Retirado', 'power' => 2, 'interest' => 2, 'status' => 'inactive', 'deactivated_on' => now()->startOfDay(), 'deactivation_reason' => 'Salió']);

    $this->actingAs($this->manager)->get(matrixUrl($this->project))->assertDontSee('Retirado');

    $this->actingAs($this->manager)
        ->get(matrixUrl($this->project, ['inactivos' => 1]))
        ->assertSee('Retirado')
        ->assertSee('(inactivo)')
        ->assertSee('href="'.e(route('stakeholders.index', [$this->project, 'inactivos' => 1])).'"', false);
});

it('indica los cuadrantes vacíos y el estado vacío de la matriz', function (): void {
    $this->actingAs($this->manager)->get(matrixUrl($this->project))->assertSee('Todavía no hay interesados');

    createStakeholderFor($this->project, ['name' => 'Solo', 'power' => 5, 'interest' => 5]);

    $this->actingAs($this->manager)
        ->get(matrixUrl($this->project))
        ->assertSee('Sin interesados en este cuadrante');
});

it('mueve al interesado de cuadrante al cambiar su poder (historia 3)', function (): void {
    $stakeholder = createStakeholderFor($this->project, ['name' => 'Movible', 'power' => 2, 'interest' => 5]);

    $this->actingAs($this->manager)->get(matrixUrl($this->project))
        ->assertSeeInOrder(['Mantener informado', 'Movible']);

    $this->actingAs($this->manager)->put(route('stakeholders.update', [$this->project, $stakeholder]), [
        'name' => 'Movible', 'role' => $stakeholder->role, 'power' => 5, 'interest' => 5, 'engagement_strategy' => 'Involucrar.',
    ]);

    $this->actingAs($this->manager)->get(matrixUrl($this->project))
        ->assertSeeInOrder(['Gestionar de cerca', 'Movible', 'Monitorear']);
});

it('marca la vista activa con aria-current y enlaza cada interesado con su fila de la tabla', function (): void {
    $stakeholder = createStakeholderFor($this->project, ['name' => 'Enlazado', 'power' => 5, 'interest' => 5]);

    $this->actingAs($this->manager)
        ->get(matrixUrl($this->project))
        ->assertSee('aria-current="page"', false)
        ->assertSee('#interesado-'.$stakeholder->getKey(), false);
});
