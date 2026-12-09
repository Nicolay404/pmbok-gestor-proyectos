<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec009Collections();
    seedProjectCatalogs();
});

function runClosingReopenMigration(): void
{
    (require database_path('migrations/2026_12_13_000002_reopen_spec009_closing_deliverables.php'))->up();
}

it('reabre los entregables de Cierre completados a mano en proyectos activos', function (): void {
    $project = closingProject(User::factory()->manager()->create(), [
        'formal_acceptance' => 'completed', 'final_report' => 'completed', 'lessons_learned' => 'completed',
    ]);

    runClosingReopenMigration();

    expect(closingStatuses($project))->toBe(['formal_acceptance' => 'pending', 'final_report' => 'pending', 'lessons_learned' => 'pending']);
});

it('es idempotente y no toca proyectos cerrados ni de otras fases', function (): void {
    $manager = User::factory()->manager()->create();
    $closed = closingProject($manager, ['formal_acceptance' => 'completed'], ProjectStatus::Closed);
    $early = closingProject($manager, ['formal_acceptance' => 'completed'], phase: Phase::Execution);
    $active = closingProject($manager, ['final_report' => 'completed']);

    runClosingReopenMigration();
    runClosingReopenMigration();

    expect(closingStatuses($closed)['formal_acceptance'])->toBe('completed')
        ->and(collect($early->fresh()->deliverablesFor(Phase::Closing))->firstWhere('key', 'formal_acceptance')['status'])->toBe('completed')
        ->and(closingStatuses($active)['final_report'])->toBe('pending');
});
