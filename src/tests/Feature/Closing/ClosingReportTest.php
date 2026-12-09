<?php

use App\Models\AuditLog;
use App\Models\ClosingReport;
use App\Models\User;
use App\Services\ClosingReportService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = closingProject($this->manager);
    executionPlanFor($this->project);
});

it('muestra el informe con las cuatro dimensiones aunque aún no haya versión guardada', function (): void {
    $this->actingAs($this->manager)->get(route('closing.report', $this->project))
        ->assertOk()
        ->assertSee('Informe final')
        ->assertSee('Alcance')
        ->assertSee('Cronograma')
        ->assertSee('Costo')
        ->assertSee('Calidad')
        ->assertSee('Todavía no hay versiones guardadas')
        ->assertSee('Conclusión del gerente');
});

it('guarda una versión con la conclusión y vuelve al informe', function (): void {
    $this->actingAs($this->manager)->post(route('closing.report.store', $this->project), ['conclusion' => 'El proyecto cumplió lo acordado.'])
        ->assertRedirect(route('closing.report', $this->project))
        ->assertSessionHas('status');

    $report = ClosingReport::query()->where('project_id', (string) $this->project->getKey())->first();
    expect($report->version)->toBe(1)
        ->and($report->conclusion)->toBe('El proyecto cumplió lo acordado.');

    $this->actingAs($this->manager)->get(route('closing.report', $this->project))
        ->assertSee('Versión 1')->assertSee('El proyecto cumplió lo acordado.');
});

it('valida que la conclusión sea obligatoria y suficiente', function (string $value): void {
    $this->actingAs($this->manager)->post(route('closing.report.store', $this->project), ['conclusion' => $value])
        ->assertSessionHasErrors('conclusion');

    expect(ClosingReport::query()->count())->toBe(0);
})->with(['vacía' => [''], 'muy corta' => ['Ok'], 'muy larga' => [str_repeat('a', 4001)]]);

it('muestra una versión anterior con sus cifras congeladas', function (): void {
    app(ClosingReportService::class)->save($this->project, 'Primera conclusión.', $this->manager);
    app(ClosingReportService::class)->save($this->project, 'Segunda conclusión.', $this->manager);

    $this->actingAs($this->manager)->get(route('closing.report.show', [$this->project, 1]))
        ->assertOk()->assertSee('Versión 1')->assertSee('Primera conclusión.')->assertDontSee('Segunda conclusión.');

    $this->actingAs($this->manager)->get(route('closing.report.show', [$this->project, 9]))->assertNotFound();
});

it('niega al Superadmin guardar pero le deja consultar', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)->get(route('closing.report', $this->project))->assertOk();
    $this->actingAs($superadmin)->post(route('closing.report.store', $this->project), ['conclusion' => 'No debería guardarse.'])->assertForbidden();
});

it('niega a un gerente ajeno ver y guardar', function (): void {
    $other = User::factory()->manager()->create();

    $this->actingAs($other)->get(route('closing.report', $this->project))->assertForbidden();
    $this->actingAs($other)->get(route('closing.report.show', [$this->project, 1]))->assertForbidden();
    $this->actingAs($other)->post(route('closing.report.store', $this->project), ['conclusion' => 'No debería guardarse.'])->assertForbidden();
    expect(ClosingReport::query()->count())->toBe(0);
});

it('registra la auditoría al guardar', function (): void {
    $this->actingAs($this->manager)->post(route('closing.report.store', $this->project), ['conclusion' => 'Conclusión suficiente.']);

    expect(AuditLog::query()->where('action', 'closing_report.created')->count())->toBe(1);
});
