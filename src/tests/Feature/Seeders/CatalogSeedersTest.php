<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\DeliverableTemplate;
use App\Models\ProjectStatusSetting;
use Database\Seeders\DeliverableTemplateSeeder;
use Database\Seeders\ProjectStatusSeeder;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();
});

it('siembra la plantilla inicial con al menos un entregable obligatorio por fase (FR-009)', function (): void {
    $this->seed(DeliverableTemplateSeeder::class);

    foreach (Phase::ordered() as $phase) {
        $mandatory = DeliverableTemplate::query()
            ->where('phase', $phase->value)
            ->where('mandatory', true)
            ->where('active', true)
            ->count();

        expect($mandatory)->toBeGreaterThanOrEqual(1, "La fase {$phase->label()} no tiene obligatorios");
    }

    $initiationKeys = DeliverableTemplate::query()
        ->where('phase', Phase::Initiation->value)
        ->pluck('key')
        ->all();

    expect($initiationKeys)->toContain('project_charter', 'stakeholder_register', 'sponsor_approval');

    DeliverableTemplate::query()->get()->each(function (DeliverableTemplate $template): void {
        expect($template->domains)->not->toBeEmpty();
    });
});

it('es idempotente al ejecutarse dos veces', function (): void {
    $this->seed(DeliverableTemplateSeeder::class);
    $this->seed(ProjectStatusSeeder::class);
    $templates = DeliverableTemplate::query()->count();

    $this->seed(DeliverableTemplateSeeder::class);
    $this->seed(ProjectStatusSeeder::class);

    expect(DeliverableTemplate::query()->count())->toBe($templates)
        ->and(ProjectStatusSetting::query()->count())->toBe(4);
});

it('siembra los 4 estados fijos con nombre y color por defecto', function (): void {
    $this->seed(ProjectStatusSeeder::class);

    $catalog = ProjectStatusSetting::catalog();

    expect(array_keys($catalog))->toEqualCanonicalizing(array_map(
        fn (ProjectStatus $status): string => $status->value,
        ProjectStatus::cases(),
    ));
    expect($catalog['paused']->label)->toBe('En pausa')
        ->and($catalog['active']->color_token)->toBe('primary');
});

it('no pisa los cambios del Superadmin al volver a sembrar', function (): void {
    $this->seed(ProjectStatusSeeder::class);
    ProjectStatusSetting::query()->where('key', 'paused')->update(['label' => 'Suspendido']);

    $this->seed(ProjectStatusSeeder::class);

    expect(ProjectStatusSetting::catalog()['paused']->label)->toBe('Suspendido');
});
