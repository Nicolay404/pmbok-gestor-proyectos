<?php

use App\Data\ApprovalData;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Exceptions\Phases\CannotRetreat;
use App\Exceptions\Phases\MandatoryDeliverablesPending;
use App\Exceptions\Phases\ProjectNotActive;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngine;
use Database\Factories\ProjectFactory;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec003Collections();

    $this->engine = app(PhaseEngine::class);
    $this->manager = User::factory()->manager()->create();
    $this->superadmin = User::factory()->superadmin()->create();
});

function approval(bool $approved = true, string $comment = 'Aprobado en comité'): ApprovalData
{
    return new ApprovalData($approved, 'María Torres', 'Sponsor', now()->startOfDay(), $comment);
}

/**
 * Proyecto en una fase con un obligatorio pendiente, otro completo y un opcional pendiente.
 */
function projectInPhase(User $manager, Phase $phase, bool $allMandatoryDone = false): Project
{
    return Project::factory()->managedBy($manager)->inPhase($phase)->withDeliverables([
        ProjectFactory::deliverable($phase, true, $allMandatoryDone ? 'completed' : 'pending', ['name' => 'Obligatorio A']),
        ProjectFactory::deliverable($phase, true, 'completed', ['name' => 'Obligatorio B']),
        ProjectFactory::deliverable($phase, false, 'pending', ['name' => 'Opcional', 'origin' => 'project']),
    ])->create();
}

it('no avanza con obligatorios pendientes y dice cuáles faltan (FR-012, SC-001)', function (Phase $phase): void {
    $project = projectInPhase($this->manager, $phase);

    try {
        $this->engine->recordApproval($project, 1, approval(), $this->manager);
        $this->fail('Debió impedir el avance');
    } catch (MandatoryDeliverablesPending $exception) {
        expect($exception->missing)->toBe(['Obligatorio A']);
    }

    $fresh = $project->fresh();
    expect($fresh->current_phase)->toBe($phase)
        ->and($fresh->phase_transitions)->toBeEmpty()
        ->and($fresh->version)->toBe(1);
})->with(Phase::ordered());

it('avanza a la fase siguiente con los obligatorios completos y registra el paso (FR-013, FR-015)', function (Phase $phase): void {
    $project = projectInPhase($this->manager, $phase, allMandatoryDone: true);

    $result = $this->engine->recordApproval($project, 1, approval(), $this->manager);

    $transition = $result->phase_transitions[0];
    expect($transition['type'])->toBe('advance')
        ->and($transition['from_phase'])->toBe($phase->value)
        ->and($transition['approver'])->toBe(['name' => 'María Torres', 'role' => 'Sponsor'])
        ->and($transition['comment'])->toBe('Aprobado en comité')
        ->and($transition['recorded_by'])->toBe((string) $this->manager->getKey())
        ->and(Project::toCarbon($transition['approved_on'])?->toDateString())->toBe(now()->toDateString())
        ->and($result->version)->toBe(2);

    if ($phase === Phase::Closing) {
        // FR-014: la aprobación de Cierre deja el proyecto Cerrado.
        expect($result->current_phase)->toBe(Phase::Closing)
            ->and($result->status)->toBe(ProjectStatus::Closed)
            ->and($transition['to_phase'])->toBe(Phase::Closing->value);
    } else {
        expect($result->current_phase)->toBe($phase->next())
            ->and($transition['to_phase'])->toBe($phase->next()?->value);
    }
})->with(Phase::ordered());

it('registra un rechazo sin cambiar de fase', function (): void {
    $project = projectInPhase($this->manager, Phase::Planning);

    $result = $this->engine->recordApproval($project, 1, approval(false, 'Falta detallar el alcance'), $this->manager);

    expect($result->current_phase)->toBe(Phase::Planning)
        ->and($result->phase_transitions[0]['type'])->toBe('rejection')
        ->and($result->phase_transitions[0]['to_phase'])->toBe('planning')
        ->and($result->phase_transitions[0]['comment'])->toBe('Falta detallar el alcance');
});

it('avanza solo con la aprobación si la fase no tiene obligatorios', function (): void {
    $project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->withDeliverables([
        ProjectFactory::deliverable(Phase::Execution, false),
    ])->create();

    expect($this->engine->canAdvance($project))->toBeTrue();
    expect($this->engine->recordApproval($project, 1, approval(), $this->manager)->current_phase)->toBe(Phase::MonitoringControl);
});

it('no registra aprobaciones en un proyecto que no está activo', function (ProjectStatus $status): void {
    $project = Project::factory()->managedBy($this->manager)->inPhase(Phase::Planning)->withStatus($status)->create();

    expect($this->engine->canAdvance($project))->toBeFalse();
    expect(fn () => $this->engine->recordApproval($project, 1, approval(), $this->manager))->toThrow(ProjectNotActive::class);
})->with([ProjectStatus::Paused, ProjectStatus::Closed, ProjectStatus::Cancelled]);

it('retrocede a la fase anterior con motivo y conserva el historial (FR-006a)', function (): void {
    $project = projectInPhase($this->manager, Phase::Initiation, allMandatoryDone: true);
    $advanced = $this->engine->recordApproval($project, 1, approval(), $this->manager);
    $firstRecord = $advanced->phase_transitions[0];

    $result = $this->engine->retreat($advanced, 2, 'El sponsor pidió revisar el acta', $this->superadmin);

    expect($result->current_phase)->toBe(Phase::Initiation)
        ->and($result->phase_transitions)->toHaveCount(2)
        ->and($result->phase_transitions[0])->toEqual($firstRecord)
        ->and($result->phase_transitions[1]['type'])->toBe('retreat')
        ->and($result->phase_transitions[1]['from_phase'])->toBe('planning')
        ->and($result->phase_transitions[1]['to_phase'])->toBe('initiation')
        ->and($result->phase_transitions[1]['comment'])->toBe('El sponsor pidió revisar el acta')
        ->and($result->phase_transitions[1]['approver'])->toBeNull()
        ->and($result->phase_transitions[1]['recorded_by'])->toBe((string) $this->superadmin->getKey());
});

it('no retrocede desde Inicio ni en un proyecto que no está activo', function (): void {
    $initiation = projectInPhase($this->manager, Phase::Initiation);
    expect(fn () => $this->engine->retreat($initiation, 1, 'Motivo', $this->superadmin))->toThrow(CannotRetreat::class);

    $paused = Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->withStatus(ProjectStatus::Paused)->create();
    expect(fn () => $this->engine->retreat($paused, 1, 'Motivo', $this->superadmin))->toThrow(ProjectNotActive::class);
});

it('mantiene el historial de fases como solo anexado y sin rutas que lo editen (FR-015)', function (): void {
    $project = projectInPhase($this->manager, Phase::Initiation, allMandatoryDone: true);
    $project = $this->engine->recordApproval($project, 1, approval(false, 'Primero se rechaza'), $this->manager);
    $snapshot = $project->phase_transitions;

    $project = $this->engine->recordApproval($project, 2, approval(), $this->manager);

    expect(array_slice($project->phase_transitions, 0, count($snapshot)))->toEqual($snapshot)
        ->and($project->phase_transitions)->toHaveCount(2);

    $editingRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => str_contains($route->uri(), 'pasos') && array_intersect($route->methods(), ['PUT', 'PATCH', 'DELETE']) !== []);
    expect($editingRoutes)->toBeEmpty();
});

it('guarda la referencia al interesado que aprueba junto a la copia de su nombre y rol (spec 004, FR-017)', function (): void {
    $project = projectInPhase($this->manager, Phase::Initiation, allMandatoryDone: true);
    $data = new ApprovalData(true, 'María Torres', 'Sponsor', now()->startOfDay(), 'Aprobado en comité', stakeholderId: 'abc123');

    $result = $this->engine->recordApproval($project, 1, $data, $this->manager);

    expect($result->phase_transitions[0]['approver'])->toBe([
        'stakeholder_id' => 'abc123',
        'name' => 'María Torres',
        'role' => 'Sponsor',
    ]);
});

it('sin interesado guarda la persona que aprueba como antes de la spec 004 (FR-018)', function (): void {
    $project = projectInPhase($this->manager, Phase::Initiation, allMandatoryDone: true);

    $result = $this->engine->recordApproval($project, 1, approval(), $this->manager);

    expect($result->phase_transitions[0]['approver'])->toBe(['name' => 'María Torres', 'role' => 'Sponsor']);
});
