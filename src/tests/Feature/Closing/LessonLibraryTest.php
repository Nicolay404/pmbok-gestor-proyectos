<?php

use App\Enums\ProjectStatus;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $this->owner = User::factory()->manager()->create();
    $this->other = User::factory()->manager()->create();
    $this->closed = Project::factory()->managedBy($this->owner)->withStatus(ProjectStatus::Closed)->create(['name' => 'Portal de matrículas', 'description' => 'Descripción interna reservada']);
    $this->active = Project::factory()->managedBy($this->owner)->create(['name' => 'Proyecto en curso']);
    LessonLearned::factory()->forProject($this->closed)->create(['title' => 'Validar integraciones', 'domain' => 'measurement', 'category' => 'improvement']);
    LessonLearned::factory()->forProject($this->closed)->create(['title' => 'Cuidar al equipo', 'domain' => 'team', 'category' => 'positive']);
    LessonLearned::factory()->forProject($this->active)->create(['title' => 'Lección aún privada']);
});

it('muestra a cualquier usuario activo las lecciones de proyectos cerrados con su origen', function (): void {
    foreach ([$this->other, User::factory()->superadmin()->create()] as $user) {
        $this->actingAs($user)->get(route('lessons.library'))
            ->assertOk()
            ->assertSee('Biblioteca de lecciones aprendidas')
            ->assertSee('Validar integraciones')
            ->assertSee('Cuidar al equipo')
            ->assertSee('Portal de matrículas')
            ->assertDontSee('Lección aún privada')
            ->assertDontSee('Descripción interna reservada');
    }
});

it('filtra por dominio, categoría y texto', function (): void {
    $this->actingAs($this->other)->get(route('lessons.library', ['dominio' => 'team']))
        ->assertSee('Cuidar al equipo')->assertDontSee('Validar integraciones');

    $this->actingAs($this->other)->get(route('lessons.library', ['categoria' => 'improvement']))
        ->assertSee('Validar integraciones')->assertDontSee('Cuidar al equipo');

    $this->actingAs($this->other)->get(route('lessons.library', ['q' => 'INTEGRACIONES']))
        ->assertSee('Validar integraciones')->assertDontSee('Cuidar al equipo');

    $this->actingAs($this->other)->get(route('lessons.library', ['q' => 'nada coincide']))
        ->assertOk()->assertSee('No hay lecciones que coincidan');
});

it('enlaza al proyecto de origen solo a quien puede verlo', function (): void {
    $url = route('projects.phase', [$this->closed, 'closing']);

    $this->actingAs($this->owner)->get(route('lessons.library'))->assertSee(route('closing.index', $this->closed), false);
    $this->actingAs($this->other)->get(route('lessons.library'))->assertDontSee(route('closing.index', $this->closed), false)->assertDontSee($url, false);
});

it('muestra un estado vacío cuando todavía no hay proyectos cerrados', function (): void {
    Project::query()->where('status', 'closed')->delete();

    $this->actingAs($this->other)->get(route('lessons.library'))->assertOk()->assertSee('Todavía no hay lecciones');
});

it('exige iniciar sesión y una cuenta activa', function (): void {
    $this->get(route('lessons.library'))->assertRedirect(route('login'));

    $inactive = User::factory()->manager()->inactive()->create();
    $this->actingAs($inactive)->get(route('lessons.library'))->assertRedirect();
});
