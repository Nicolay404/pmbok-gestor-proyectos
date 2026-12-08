<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\ClosingReport;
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
    LessonLearned::factory()->forProject($this->project)->create();
});

function closingReadRoutes(object $test): array
{
    return [
        route('closing.index', $test->project),
        route('closing.report', $test->project),
        route('closing.lessons', $test->project),
    ];
}

/**
 * @return array<string, array{0: string, 1: array<string, mixed>}>
 */
function closingWriteRoutes(object $test): array
{
    return [
        'informe' => [route('closing.report.store', $test->project), ['conclusion' => 'Conclusión suficiente.']],
        'consolidación' => [route('closing.lessons.confirm', $test->project), []],
        'lección' => [route('closing.lessons.store', $test->project), [
            'title' => 'Título', 'domain' => 'delivery', 'phase' => 'closing', 'category' => 'positive',
            'situation' => 'Situación observada.', 'recommendation' => 'Recomendación útil.', 'recorded_on' => now()->toDateString(),
        ]],
    ];
}

it('redirige a iniciar sesión a quien no ha entrado', function (): void {
    foreach (closingReadRoutes($this) as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
    foreach (closingWriteRoutes($this) as [$url, $data]) {
        $this->post($url, $data)->assertRedirect(route('login'));
    }
});

it('niega todas las pantallas y acciones de Cierre a un gerente ajeno', function (): void {
    $other = User::factory()->manager()->create();

    foreach (closingReadRoutes($this) as $url) {
        $this->actingAs($other)->get($url)->assertForbidden();
    }
    foreach (closingWriteRoutes($this) as [$url, $data]) {
        $this->actingAs($other)->post($url, $data)->assertForbidden();
    }

    expect(ClosingReport::query()->count())->toBe(0)
        ->and(LessonConsolidation::query()->count())->toBe(0);
});

it('deja al Superadmin en solo lectura', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    foreach (closingReadRoutes($this) as $url) {
        $this->actingAs($superadmin)->get($url)->assertOk();
    }
    foreach (closingWriteRoutes($this) as [$url, $data]) {
        $this->actingAs($superadmin)->post($url, $data)->assertForbidden();
    }
});

it('rechaza las acciones de escritura antes de llegar a Cierre', function (): void {
    $early = closingProject($this->manager, phase: Phase::Execution);

    foreach ([
        route('closing.report.store', $early) => ['conclusion' => 'Conclusión suficiente.'],
        route('closing.lessons.confirm', $early) => [],
    ] as $url => $data) {
        $this->actingAs($this->manager)->post($url, $data)->assertForbidden();
    }
});

it('audita cada acción de cierre con su autor', function (): void {
    $this->actingAs($this->manager)->post(route('closing.report.store', $this->project), ['conclusion' => 'Conclusión suficiente.']);
    $this->actingAs($this->manager)->post(route('closing.lessons.confirm', $this->project));

    foreach (['closing_report.created', 'lesson_consolidation.confirmed'] as $action) {
        $entry = AuditLog::query()->where('action', $action)->first();
        expect($entry)->not->toBeNull()
            ->and((string) $entry->actor_id)->toBe((string) $this->manager->getKey());
    }
});
