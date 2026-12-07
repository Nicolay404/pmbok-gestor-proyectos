<?php

use App\Models\AuditLog;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\User;
use Database\Seeders\RiskCategorySeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();

    $this->superadmin = User::factory()->superadmin()->create();
    $this->manager = User::factory()->manager()->create();
    (new RiskCategorySeeder)->run();
});

it('el catálogo inicial tiene 7 categorías y el seeder es idempotente (FR-020)', function (): void {
    (new RiskCategorySeeder)->run();

    expect(RiskCategory::query()->count())->toBe(7)
        ->and(RiskCategory::query()->orderBy('order')->pluck('name')->all())
        ->toBe(['Técnico', 'De cronograma', 'De costo', 'De alcance', 'De calidad', 'Organizacional', 'Externo']);
});

it('el Superadmin ve el catálogo con el estado de cada categoría', function (): void {
    RiskCategory::query()->where('name', 'Externo')->update(['active' => false]);

    $this->actingAs($this->superadmin)
        ->get(route('risk-categories.index'))
        ->assertOk()
        ->assertSee('Técnico')
        ->assertSee('Externo')
        ->assertSee('Inactiva')
        ->assertSee('Activa');
});

it('añade una categoría con su orden y la audita (RiskCategory.name)', function (): void {
    $this->actingAs($this->superadmin)
        ->post(route('risk-categories.store'), ['name' => 'Regulatorio'])
        ->assertRedirect(route('risk-categories.index'))
        ->assertSessionHas('status');

    $category = RiskCategory::query()->where('name', 'Regulatorio')->firstOrFail();
    expect($category->active)->toBeTrue()
        ->and($category->order)->toBe(8)
        ->and($category->name_key)->toBe('regulatorio');

    $entry = AuditLog::query()->where('action', 'risk_category.created')->firstOrFail();
    expect($entry->before)->toBeNull()
        ->and($entry->after['name'])->toBe('Regulatorio');
});

it('rechaza un nombre repetido sin distinguir mayúsculas ni tildes, vacío o largo (RiskCategory.name_key)', function (string $name): void {
    $this->actingAs($this->superadmin)
        ->from(route('risk-categories.index'))
        ->post(route('risk-categories.store'), ['name' => $name])
        ->assertRedirect(route('risk-categories.index'))
        ->assertSessionHasErrors('name');

    expect(RiskCategory::query()->count())->toBe(7);
})->with(['tecnico', 'TÉCNICO', '  de   costo ', '', str_repeat('a', 81)]);

it('renombra una categoría sin cambiar la copia del nombre en los riesgos existentes (FR-020)', function (): void {
    $category = RiskCategory::query()->where('name', 'Externo')->firstOrFail();
    $risk = Risk::factory()->create(['category_id' => (string) $category->getKey(), 'category_name' => 'Externo']);

    $this->actingAs($this->superadmin)
        ->put(route('risk-categories.update', $category), ['name' => 'Del entorno'])
        ->assertRedirect(route('risk-categories.index'));

    expect($category->fresh()->name)->toBe('Del entorno')
        ->and($category->fresh()->name_key)->toBe('del entorno')
        ->and($risk->fresh()->category_name)->toBe('Externo');

    $entry = AuditLog::query()->where('action', 'risk_category.updated')->firstOrFail();
    expect($entry->before['name'])->toBe('Externo')
        ->and($entry->after['name'])->toBe('Del entorno');
});

it('permite conservar el mismo nombre al renombrar (solo cambia el uso de mayúsculas)', function (): void {
    $category = RiskCategory::query()->where('name', 'Externo')->firstOrFail();

    $this->actingAs($this->superadmin)
        ->put(route('risk-categories.update', $category), ['name' => 'EXTERNO'])
        ->assertRedirect(route('risk-categories.index'));

    expect($category->fresh()->name)->toBe('EXTERNO');
});

it('desactiva y reactiva una categoría y lo audita', function (): void {
    $category = RiskCategory::query()->where('name', 'Externo')->firstOrFail();

    $this->actingAs($this->superadmin)->patch(route('risk-categories.deactivate', $category))->assertRedirect(route('risk-categories.index'));
    expect($category->fresh()->active)->toBeFalse();

    $this->actingAs($this->superadmin)->patch(route('risk-categories.reactivate', $category))->assertRedirect(route('risk-categories.index'));
    expect($category->fresh()->active)->toBeTrue()
        ->and(AuditLog::query()->where('action', 'risk_category.deactivated')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'risk_category.reactivated')->exists())->toBeTrue();
});

it('el gerente recibe 403 en todo el catálogo', function (): void {
    $category = RiskCategory::query()->firstOrFail();

    $this->actingAs($this->manager)->get(route('risk-categories.index'))->assertForbidden();
    $this->actingAs($this->manager)->post(route('risk-categories.store'), ['name' => 'Nueva'])->assertForbidden();
    $this->actingAs($this->manager)->put(route('risk-categories.update', $category), ['name' => 'Otra'])->assertForbidden();
    $this->actingAs($this->manager)->patch(route('risk-categories.deactivate', $category))->assertForbidden();
    $this->actingAs($this->manager)->patch(route('risk-categories.reactivate', $category))->assertForbidden();

    expect(RiskCategory::query()->count())->toBe(7);
});

it('el menú de Configuración del Superadmin enlaza al catálogo y el del gerente no', function (): void {
    $this->actingAs($this->superadmin)->get(route('risk-categories.index'))->assertOk()->assertSee('Categorías de riesgo');
    $this->actingAs($this->manager)->get(route('dashboard'))->assertOk()->assertDontSee('Categorías de riesgo');
});
