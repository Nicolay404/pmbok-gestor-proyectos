<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\DeliveryItem;
use App\Models\Project;
use App\Models\User;
use App\Services\ExecutionDeliverableSync;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec007Collections();
    seedProjectCatalogs();

    $this->sync = app(ExecutionDeliverableSync::class);
    $this->manager = User::factory()->manager()->create();
});

/**
 * @return array<string, mixed>
 */
function executionEvidenceOf(Project $project, string $key): array
{
    return collect($project->fresh()->deliverables)->firstWhere('key', $key)['evidence'];
}

it('deja task_board y actuals_log pendientes sin tareas ni registros (research R7)', function (): void {
    $project = executionProject($this->manager);

    $this->sync->sync($project, $this->manager);

    expect(executionStatuses($project))->toBe([
        'task_board' => 'pending',
        'actuals_log' => 'pending',
        'issue_log' => 'pending',
        'client_acceptance' => 'pending',
    ]);
});

it('completa task_board con una tarea y le deja el enlace al tablero como evidencia', function (): void {
    $project = executionProject($this->manager);
    createTaskFor($project);

    $this->sync->sync($project, $this->manager);

    expect(executionStatuses($project)['task_board'])->toBe('completed')
        ->and(executionStatuses($project)['actuals_log'])->toBe('pending')
        ->and(executionEvidenceOf($project, 'task_board')['url'])->toBe(url('/proyectos/'.$project->getKey().'/ejecucion/tablero'));
});

it('completa actuals_log con un registro de trabajo y le deja el enlace a los registros', function (): void {
    $project = executionProject($this->manager);
    createWorkLogFor(createTaskFor($project));

    $this->sync->sync($project, $this->manager);

    expect(executionStatuses($project)['actuals_log'])->toBe('completed')
        ->and(executionEvidenceOf($project, 'actuals_log')['url'])->toBe(url('/proyectos/'.$project->getKey().'/ejecucion/registros'));
});

it('vuelve a pendiente al eliminar la última tarea o el último registro', function (): void {
    $project = executionProject($this->manager);
    $task = createTaskFor($project);
    $log = createWorkLogFor($task);
    $this->sync->sync($project, $this->manager);

    $log->delete();
    $this->sync->sync($project->fresh(), $this->manager);
    expect(executionStatuses($project)['actuals_log'])->toBe('pending')
        ->and(executionStatuses($project)['task_board'])->toBe('completed');

    $task->delete();
    $this->sync->sync($project->fresh(), $this->manager);
    expect(executionStatuses($project)['task_board'])->toBe('pending');
});

it('es idempotente y no escribe en la auditoría si nada cambia', function (): void {
    $project = executionProject($this->manager);
    createTaskFor($project);

    $this->sync->sync($project, $this->manager);
    $before = AuditLog::query()->count();
    $this->sync->sync($project->fresh(), $this->manager);

    expect(AuditLog::query()->count())->toBe($before);
});

it('no actúa en Seguimiento y control ni con el proyecto no Activo', function (): void {
    $monitoring = executionProject($this->manager, [], ProjectStatus::Active, Phase::MonitoringControl);
    createTaskFor($monitoring);
    $this->sync->sync($monitoring, $this->manager);

    $paused = executionProject($this->manager, [], ProjectStatus::Paused);
    createTaskFor($paused);
    $this->sync->sync($paused, $this->manager);

    expect(executionStatuses($monitoring)['task_board'])->toBe('pending')
        ->and(executionStatuses($paused)['task_board'])->toBe('pending');
});

describe('issue_log', function (): void {
    it('queda completo con todo resuelto y al menos un incidente, y le deja el enlace a los incidentes', function (): void {
        $project = executionProject($this->manager);
        createIncidentFor($project, ['status' => 'resolved', 'resolution' => 'Corregido.', 'resolved_on' => now()->startOfDay()]);

        $this->sync->sync($project, $this->manager);

        expect(executionStatuses($project)['issue_log'])->toBe('completed')
            ->and(executionEvidenceOf($project, 'issue_log')['url'])->toBe(url('/proyectos/'.$project->getKey().'/ejecucion/incidentes'));
    });

    it('queda completo con la declaración "Sin incidentes por ahora" y sin incidentes', function (): void {
        $project = executionProject($this->manager);
        declareNoIncidentsFor($project, $this->manager);

        $this->sync->sync($project, $this->manager);

        expect(executionStatuses($project)['issue_log'])->toBe('completed');
    });

    it('sigue pendiente sin incidentes ni declaración o con alguno sin resolver', function (): void {
        $project = executionProject($this->manager);
        $this->sync->sync($project, $this->manager);
        expect(executionStatuses($project)['issue_log'])->toBe('pending');

        createIncidentFor($project, ['status' => 'resolving']);
        $this->sync->sync($project->fresh(), $this->manager);
        expect(executionStatuses($project)['issue_log'])->toBe('pending');
    });

    it('vuelve a pendiente al registrar o reabrir un incidente sin resolver', function (): void {
        $project = executionProject($this->manager);
        $incident = createIncidentFor($project, ['status' => 'resolved', 'resolution' => 'Corregido.', 'resolved_on' => now()->startOfDay()]);
        $this->sync->sync($project, $this->manager);
        expect(executionStatuses($project)['issue_log'])->toBe('completed');

        $incident->update(['status' => 'resolving', 'resolved_on' => null]);
        $this->sync->sync($project->fresh(), $this->manager);
        expect(executionStatuses($project)['issue_log'])->toBe('pending');

        $incident->update(['status' => 'resolved', 'resolved_on' => now()->startOfDay()]);
        createIncidentFor($project);
        $this->sync->sync($project->fresh(), $this->manager);
        expect(executionStatuses($project)['issue_log'])->toBe('pending');
    });
});

describe('client_acceptance', function (): void {
    beforeEach(function (): void {
        $this->plan = executionPlanFor($this->project = executionProject($this->manager));
        $this->package = $this->plan->scope_items[0];
        $this->story = $this->plan->scope_items[1];
        createTaskFor($this->project, ['activity_id' => $this->plan->activities[0]['id'], 'status' => 'done', 'progress' => 100]);
        createTaskFor($this->project, ['backlog_item_id' => $this->story['id'], 'status' => 'done', 'progress' => 100]);
    });

    it('queda pendiente con entregables sin aceptar y completo cuando todos están aceptados', function (): void {
        $this->sync->sync($this->project, $this->manager);
        expect(executionStatuses($this->project)['client_acceptance'])->toBe('pending');

        DeliveryItem::factory()->forProject($this->project, $this->package['id'])->accepted()->create();
        $this->sync->sync($this->project->fresh(), $this->manager);
        expect(executionStatuses($this->project)['client_acceptance'])->toBe('pending');

        DeliveryItem::factory()->forProject($this->project, $this->story['id'])->accepted()->create();
        $this->sync->sync($this->project->fresh(), $this->manager);

        expect(executionStatuses($this->project)['client_acceptance'])->toBe('completed')
            ->and(executionEvidenceOf($this->project, 'client_acceptance')['url'])->toBe(url('/proyectos/'.$this->project->getKey().'/ejecucion/entregas'));
    });

    it('vuelve a pendiente al rechazar uno o al aparecer uno nuevo sin aceptar', function (): void {
        $first = DeliveryItem::factory()->forProject($this->project, $this->package['id'])->accepted()->create();
        DeliveryItem::factory()->forProject($this->project, $this->story['id'])->accepted()->create();
        $this->sync->sync($this->project, $this->manager);
        expect(executionStatuses($this->project)['client_acceptance'])->toBe('completed');

        $first->update(['status' => 'in_progress']);
        $this->sync->sync($this->project->fresh(), $this->manager);
        expect(executionStatuses($this->project)['client_acceptance'])->toBe('pending');

        $first->update(['status' => 'accepted']);
        $this->sync->sync($this->project->fresh(), $this->manager);
        createTaskFor($this->project, ['activity_id' => $this->plan->activities[0]['id']]);
        $extra = planScopeItem(['kind' => 'backlog', 'name' => 'Nuevo requisito', 'position' => 2]);
        $this->plan->update(['scope_items' => [...$this->plan->scope_items, $extra]]);
        createTaskFor($this->project, ['backlog_item_id' => $extra['id']]);
        $this->sync->sync($this->project->fresh(), $this->manager);

        expect(executionStatuses($this->project)['client_acceptance'])->toBe('pending');
    });

    it('sigue pendiente sin entregables', function (): void {
        $project = executionProject($this->manager);
        $this->sync->sync($project, $this->manager);

        expect(executionStatuses($project)['client_acceptance'])->toBe('pending');
    });
});
