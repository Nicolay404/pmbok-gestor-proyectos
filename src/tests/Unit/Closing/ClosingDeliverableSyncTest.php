<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\ChangeRequest;
use App\Models\LessonLearned;
use App\Models\User;
use App\Services\ClosingDeliverableSync;
use App\Services\ClosingReportService;
use App\Services\DeliveryService;
use App\Services\LessonConsolidationService;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = closingProject($this->manager);
    $this->sync = app(ClosingDeliverableSync::class);
});

function closingAccepted(object $test): void
{
    $plan = executionPlanFor($test->project);
    createTaskFor($test->project, ['activity_id' => $plan->activities[0]['id'], 'status' => 'done', 'progress' => 100]);
    $client = createStakeholderFor($test->project, ['name' => 'María Torres']);
    $service = app(DeliveryService::class);
    $service->present($test->project, $plan->scope_items[0]['id'], $test->manager);
    $service->decide($test->project, $plan->scope_items[0]['id'], 'accepted', (string) $client->getKey(), now(), null, $test->manager);
    $test->plan = $plan;
}

it('completa la aceptación formal cuando todo está aceptado y no hay cambios pendientes', function (): void {
    closingAccepted($this);

    $this->sync->sync($this->project, $this->manager);

    expect(closingStatuses($this->project)['formal_acceptance'])->toBe('completed');
});

it('deja la aceptación formal pendiente con una entrega sin aceptar', function (): void {
    $plan = executionPlanFor($this->project);
    createTaskFor($this->project, ['activity_id' => $plan->activities[0]['id'], 'status' => 'done', 'progress' => 100]);

    $this->sync->sync($this->project, $this->manager);

    expect(closingStatuses($this->project)['formal_acceptance'])->toBe('pending');
});

it('reabre la aceptación formal cuando aparece una solicitud de cambio pendiente', function (): void {
    closingAccepted($this);
    $this->sync->sync($this->project, $this->manager);

    ChangeRequest::factory()->forProject($this->project)->create();
    $this->sync->sync($this->project, $this->manager);

    expect(closingStatuses($this->project)['formal_acceptance'])->toBe('pending');
});

it('completa el informe final al guardar una versión', function (): void {
    expect(closingStatuses($this->project)['final_report'])->toBe('pending');

    app(ClosingReportService::class)->save($this->project, 'Conclusión suficiente.', $this->manager);
    $this->sync->sync($this->project, $this->manager);

    expect(closingStatuses($this->project)['final_report'])->toBe('completed');
});

it('completa las lecciones al confirmar y las reabre si cambian después', function (): void {
    LessonLearned::factory()->forProject($this->project)->create();
    app(LessonConsolidationService::class)->confirm($this->project, $this->manager);

    $this->sync->sync($this->project, $this->manager);
    expect(closingStatuses($this->project)['lessons_learned'])->toBe('completed');

    LessonLearned::factory()->forProject($this->project)->create();
    $this->sync->sync($this->project, $this->manager);

    expect(closingStatuses($this->project)['lessons_learned'])->toBe('pending');
});

it('es idempotente', function (): void {
    closingAccepted($this);

    $this->sync->sync($this->project, $this->manager);
    $before = closingStatuses($this->project);
    $this->sync->sync($this->project, $this->manager);

    expect(closingStatuses($this->project))->toBe($before);
});

it('no actúa fuera de la fase de Cierre ni con el proyecto no activo', function (Phase $phase, ProjectStatus $status): void {
    $project = closingProject($this->manager, phase: $phase, status: $status);

    $this->sync->sync($project, $this->manager);

    expect(closingStatuses($project)['formal_acceptance'])->toBe('pending');
})->with([
    'ejecución' => [Phase::Execution, ProjectStatus::Active],
    'cerrado' => [Phase::Closing, ProjectStatus::Closed],
    'pausado' => [Phase::Closing, ProjectStatus::Paused],
]);
