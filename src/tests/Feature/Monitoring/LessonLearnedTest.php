<?php

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Models\LessonLearned;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
    seedProjectCatalogs();
});

it('permite crear, filtrar, actualizar y eliminar lecciones aprendidas del proyecto', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);

    $this->actingAs($manager)
        ->post(route('lessons.store', $project), [
            'title' => 'Revisiones semanales con finanzas',
            'domain' => PerformanceDomain::Measurement->value,
            'phase' => Phase::MonitoringControl->value,
            'category' => LessonCategory::Positive->value,
            'situation' => 'Las sesiones breves evitaron acumular dudas contables.',
            'recommendation' => 'Replicar el formato en próximos proyectos ERP.',
            'recorded_on' => '2026-02-10',
        ])
        ->assertRedirect(route('lessons.index', $project));

    $lesson = LessonLearned::query()->where('project_id', $project->getProjectId())->firstOrFail();

    $this->actingAs($manager)
        ->get(route('lessons.index', ['project' => $project, 'dominio' => PerformanceDomain::Measurement->value]))
        ->assertOk()
        ->assertSee('Revisiones semanales con finanzas');

    $this->actingAs($manager)
        ->put(route('lessons.update', [$project, $lesson]), [
            'title' => 'Revisiones quincenales con finanzas',
            'domain' => PerformanceDomain::Uncertainty->value,
            'phase' => Phase::MonitoringControl->value,
            'category' => LessonCategory::Improvement->value,
            'situation' => 'Se ajustó la frecuencia para alinear con el corte EVM.',
            'recommendation' => 'Cruzar riesgos y EVM en la misma acta.',
            'recorded_on' => '2026-02-12',
        ])
        ->assertRedirect(route('lessons.index', $project));

    expect($lesson->fresh()->title)->toBe('Revisiones quincenales con finanzas');

    $this->actingAs($manager)
        ->delete(route('lessons.destroy', [$project, $lesson]))
        ->assertRedirect(route('lessons.index', $project));

    expect(LessonLearned::query()->where('project_id', $project->getProjectId())->count())->toBe(0);
});
