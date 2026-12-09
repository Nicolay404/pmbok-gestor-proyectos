<?php

use App\Enums\ProjectStatus;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use App\Services\LessonLibraryService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $manager = User::factory()->manager()->create();
    $this->closedA = Project::factory()->managedBy($manager)->withStatus(ProjectStatus::Closed)->create(['name' => 'Portal de matrículas']);
    $this->closedB = Project::factory()->managedBy($manager)->withStatus(ProjectStatus::Closed)->create(['name' => 'App de biblioteca']);
    $this->active = Project::factory()->managedBy($manager)->create(['name' => 'Proyecto en curso']);
    $this->service = app(LessonLibraryService::class);
});

function libraryLesson(Project $project, array $overrides = []): LessonLearned
{
    return LessonLearned::factory()->forProject($project)->create($overrides);
}

it('devuelve solo las lecciones de proyectos cerrados con su proyecto de origen', function (): void {
    libraryLesson($this->closedA, ['title' => 'Validar integraciones']);
    libraryLesson($this->closedB, ['title' => 'Cuidar al equipo']);
    libraryLesson($this->active, ['title' => 'Aún no se comparte']);

    $rows = $this->service->search();

    expect($rows->pluck('lesson.title')->sort()->values()->all())->toBe(['Cuidar al equipo', 'Validar integraciones'])
        ->and($rows->pluck('project.name')->sort()->values()->all())->toBe(['App de biblioteca', 'Portal de matrículas']);
});

it('filtra por dominio y por categoría', function (): void {
    libraryLesson($this->closedA, ['title' => 'A', 'domain' => 'team', 'category' => 'positive']);
    libraryLesson($this->closedA, ['title' => 'B', 'domain' => 'measurement', 'category' => 'improvement']);

    expect($this->service->search('team')->pluck('lesson.title')->all())->toBe(['A'])
        ->and($this->service->search(null, 'improvement')->pluck('lesson.title')->all())->toBe(['B'])
        ->and($this->service->search('team', 'improvement'))->toBeEmpty();
});

it('busca por texto sin distinguir mayúsculas en título, situación, recomendación y proyecto', function (): void {
    libraryLesson($this->closedA, ['title' => 'Pruebas de carga', 'situation' => 'Sin hallazgos.', 'recommendation' => 'Repetir.']);
    libraryLesson($this->closedB, ['title' => 'Otra', 'situation' => 'El ERP cambió el formato.', 'recommendation' => 'Contrato.']);

    expect($this->service->search(null, null, 'CARGA')->pluck('lesson.title')->all())->toBe(['Pruebas de carga'])
        ->and($this->service->search(null, null, 'erp')->pluck('lesson.title')->all())->toBe(['Otra'])
        ->and($this->service->search(null, null, 'biblioteca')->pluck('lesson.title')->all())->toBe(['Otra'])
        ->and($this->service->search(null, null, 'inexistente'))->toBeEmpty();
});

it('ignora filtros con valores no válidos', function (): void {
    libraryLesson($this->closedA, ['title' => 'A']);

    expect($this->service->search('no-existe', 'tampoco'))->toHaveCount(1);
});

it('ordena de la más reciente a la más antigua', function (): void {
    libraryLesson($this->closedA, ['title' => 'Vieja', 'recorded_on' => now()->subDays(10)->toDateString()]);
    libraryLesson($this->closedA, ['title' => 'Nueva', 'recorded_on' => now()->toDateString()]);

    expect($this->service->search()->pluck('lesson.title')->all())->toBe(['Nueva', 'Vieja']);
});

it('no devuelve nada si no hay proyectos cerrados', function (): void {
    Project::query()->where('status', 'closed')->delete();
    libraryLesson($this->active);

    expect($this->service->search())->toBeEmpty();
});
