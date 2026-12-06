<?php

use App\Models\Project;
use App\Models\User;
use App\Services\ProjectService;
use Database\Seeders\DeliverableTemplateSeeder;
use Database\Seeders\ProjectStatusSeeder;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Unit');

/*
| Ayudas de la spec 003: catálogos sembrados y proyectos creados con el servicio real.
*/

function seedProjectCatalogs(): void
{
    (new DeliverableTemplateSeeder)->run();
    (new ProjectStatusSeeder)->run();
}

/**
 * @param  array<string, mixed>  $overrides
 */
function createProjectFor(User $manager, array $overrides = [], ?User $superadmin = null): Project
{
    $superadmin ??= User::factory()->superadmin()->create();

    return app(ProjectService::class)->create(array_merge([
        'name' => 'Proyecto de prueba',
        'description' => 'Descripción de prueba',
        'planned_start' => now()->toDateString(),
        'planned_end' => now()->addMonths(3)->toDateString(),
        'manager_id' => (string) $manager->getKey(),
    ], $overrides), $superadmin);
}
