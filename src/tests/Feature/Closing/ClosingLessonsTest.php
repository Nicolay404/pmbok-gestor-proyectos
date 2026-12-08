<?php

use App\Models\AuditLog;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = closingProject($this->manager);
});

function closingLessonPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Cerrar con evidencias',
        'domain' => 'delivery',
        'phase' => 'closing',
        'category' => 'positive',
        'situation' => 'Las actas de aceptación estuvieron listas a tiempo.',
        'recommendation' => 'Preparar las actas desde la presentación del entregable.',
        'recorded_on' => now()->toDateString(),
    ], $overrides);
}

it('muestra las lecciones agrupadas por dominio con su categoría', function (): void {
    LessonLearned::factory()->forProject($this->project)->create(['title' => 'Validar integraciones', 'domain' => 'measurement']);
    LessonLearned::factory()->forProject($this->project)->create(['title' => 'Cuidar al equipo', 'domain' => 'team', 'category' => 'positive']);

    $this->actingAs($this->manager)->get(route('closing.lessons', $this->project))
        ->assertOk()
        ->assertSee('Lecciones aprendidas')
        ->assertSee('Validar integraciones')
        ->assertSee('Cuidar al equipo')
        ->assertSee('Todavía no se ha confirmado la consolidación');
});

it('registra una lección nueva durante el cierre y la audita', function (): void {
    $this->actingAs($this->manager)->post(route('closing.lessons.store', $this->project), closingLessonPayload())
        ->assertRedirect(route('closing.lessons', $this->project))
        ->assertSessionHas('status');

    expect(LessonLearned::query()->where('title', 'Cerrar con evidencias')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'lesson_learned.created')->count())->toBe(1);
});

it('valida los datos de la lección', function (): void {
    $this->actingAs($this->manager)->post(route('closing.lessons.store', $this->project), closingLessonPayload(['title' => '']))
        ->assertSessionHasErrors('title');
});

it('confirma la consolidación y lo muestra', function (): void {
    LessonLearned::factory()->forProject($this->project)->create();

    $this->actingAs($this->manager)->post(route('closing.lessons.confirm', $this->project))
        ->assertRedirect(route('closing.lessons', $this->project))
        ->assertSessionHas('status');

    expect(LessonConsolidation::query()->count())->toBe(1);

    $this->actingAs($this->manager)->get(route('closing.lessons', $this->project))->assertSee('Consolidación confirmada');
});

it('exige al menos una lección para confirmar', function (): void {
    $this->actingAs($this->manager)->post(route('closing.lessons.confirm', $this->project))
        ->assertSessionHas('error');

    expect(LessonConsolidation::query()->count())->toBe(0);
});

it('niega al Superadmin y al gerente ajeno registrar y confirmar', function (): void {
    LessonLearned::factory()->forProject($this->project)->create();
    $superadmin = User::factory()->superadmin()->create();
    $other = User::factory()->manager()->create();

    $this->actingAs($superadmin)->get(route('closing.lessons', $this->project))->assertOk();
    $this->actingAs($superadmin)->post(route('closing.lessons.confirm', $this->project))->assertForbidden();
    $this->actingAs($superadmin)->post(route('closing.lessons.store', $this->project), closingLessonPayload())->assertForbidden();
    $this->actingAs($other)->get(route('closing.lessons', $this->project))->assertForbidden();
    $this->actingAs($other)->post(route('closing.lessons.confirm', $this->project))->assertForbidden();
    $this->actingAs($other)->post(route('closing.lessons.store', $this->project), closingLessonPayload())->assertForbidden();

    expect(LessonConsolidation::query()->count())->toBe(0);
});
