<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\SponsorSatisfaction;
use App\Models\Stakeholder;
use App\Models\TeamMember;
use App\Models\TrainingRecord;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoCmiCompletoSeeder;
use Illuminate\Support\Carbon;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
});

it('impide accesos cruzados entre proyectos (403 y 404 en recursos hijos de CMI)', function (): void {
    $managerA = User::factory()->manager()->create();
    $managerB = User::factory()->manager()->create();

    $projectA = Project::factory()->managedBy($managerA)->create(['current_phase' => Phase::Execution->value]);
    $projectB = Project::factory()->managedBy($managerB)->create(['current_phase' => Phase::Execution->value]);

    $stakeholderB = Stakeholder::query()->create([
        'project_id' => $projectB->getProjectId(),
        'name' => 'Sponsor B',
        'role' => 'Sponsor',
        'power' => 5,
        'interest' => 5,
        'status' => 'active',
    ]);
    $memberB = TeamMember::query()->create([
        'project_id' => $projectB->getProjectId(),
        'name' => 'Dev B',
        'role' => 'Dev',
        'allocation' => 100,
        'joined_on' => Carbon::today()->subDays(5),
    ]);

    $satisfactionB = SponsorSatisfaction::factory()->forProject($projectB, $stakeholderB, $managerB)->create();
    $trainingB = TrainingRecord::factory()->forProject($projectB, $memberB, $managerB)->create();

    // Manager A no puede consultar, exportar ni escribir en Proyecto B
    $this->actingAs($managerA)->get(route('projects.scorecard', $projectB))->assertForbidden();
    $this->actingAs($managerA)->get(route('projects.scorecard.export.pdf', $projectB))->assertForbidden();
    $this->actingAs($managerA)->get(route('projects.scorecard.export.excel', $projectB))->assertForbidden();
    $this->actingAs($managerA)->post(route('projects.scorecard.satisfaction.store', $projectB), [
        'stakeholder_id' => (string) $stakeholderB->getKey(),
        'score' => 5,
        'evaluated_on' => Carbon::today()->toDateString(),
        'context' => 'Intento ajeno',
    ])->assertForbidden();
    $this->actingAs($managerA)->post(route('projects.scorecard.training.store', $projectB), [
        'team_member_id' => (string) $memberB->getKey(),
        'topic' => 'Intento ajeno',
        'hours' => 4,
        'trained_on' => Carbon::today()->toDateString(),
    ])->assertForbidden();
    $this->actingAs($managerA)->post(route('projects.scorecard.snapshots.store', $projectB), [
        'cut_off_date' => Carbon::today()->toDateString(),
    ])->assertForbidden();

    // Binding acotado a project_id: ID de recurso hijo del Proyecto B en ruta del Proyecto A responde 404
    $this->actingAs($managerA)->delete(route('projects.scorecard.satisfaction.destroy', [$projectA, $satisfactionB]))->assertNotFound();
    $this->actingAs($managerA)->delete(route('projects.scorecard.training.destroy', [$projectA, $trainingB]))->assertNotFound();
});

it('mantiene proyectos cerrados y cancelados consultables y exportables pero en modo solo lectura para capturas', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();

    $closedProject = Project::factory()->managedBy($manager)->create([
        'name' => 'Proyecto Archivado',
        'current_phase' => Phase::Closing->value,
        'status' => ProjectStatus::Closed->value,
    ]);
    $stakeholder = Stakeholder::query()->create([
        'project_id' => $closedProject->getProjectId(),
        'name' => 'Sponsor Cerrado',
        'role' => 'Sponsor',
        'power' => 5,
        'interest' => 5,
        'status' => 'active',
    ]);
    $member = TeamMember::query()->create([
        'project_id' => $closedProject->getProjectId(),
        'name' => 'Dev Cerrado',
        'role' => 'Dev',
        'allocation' => 100,
        'joined_on' => Carbon::today()->subDays(30),
    ]);

    // Lectura y exportación permitidas en proyecto cerrado
    $this->actingAs($manager)->get(route('projects.scorecard', $closedProject))->assertOk();
    $this->actingAs($manager)->get(route('projects.scorecard.export.pdf', $closedProject))->assertOk();
    $this->actingAs($manager)->get(route('projects.scorecard.export.excel', $closedProject))->assertOk();
    $this->actingAs($superadmin)->get(route('projects.scorecard', $closedProject))->assertOk();

    // Escrituras bloqueadas en proyecto cerrado (y para Superadmin incluso en proyecto activo)
    $this->actingAs($manager)->post(route('projects.scorecard.satisfaction.store', $closedProject), [
        'stakeholder_id' => (string) $stakeholder->getKey(),
        'score' => 5,
        'evaluated_on' => Carbon::today()->toDateString(),
        'context' => 'Post cierre',
    ])->assertForbidden();
    $this->actingAs($manager)->post(route('projects.scorecard.training.store', $closedProject), [
        'team_member_id' => (string) $member->getKey(),
        'topic' => 'Post cierre',
        'hours' => 2,
        'trained_on' => Carbon::today()->toDateString(),
    ])->assertForbidden();
    $this->actingAs($manager)->post(route('projects.scorecard.snapshots.store', $closedProject), [
        'cut_off_date' => Carbon::today()->toDateString(),
    ])->assertForbidden();

    $activeProject = Project::factory()->managedBy($manager)->create(['status' => ProjectStatus::Active->value]);
    $this->actingAs($superadmin)->post(route('projects.scorecard.snapshots.store', $activeProject), [
        'cut_off_date' => Carbon::today()->toDateString(),
    ])->assertForbidden();
});

it('bloquea a invitados y usuarios inactivos en todas las rutas del CMI completo', function (): void {
    $inactive = User::factory()->superadmin()->inactive()->create();
    $manager = User::factory()->manager()->create();
    $project = Project::factory()->managedBy($manager)->create();

    foreach ([
        route('cmi-settings.index'),
        route('cmi-defaults.index'),
        route('scorecards.portfolio.export.pdf'),
        route('projects.scorecard.export.excel', $project),
    ] as $url) {
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($inactive)->get($url)->assertRedirect(route('login'));
    }
});

it('ejecuta el seeder de demostración del CMI completo de forma idempotente sin duplicar registros', function (): void {
    $this->seed(DatabaseSeeder::class);
    $firstSatisfactionCount = SponsorSatisfaction::query()->count();
    $firstTrainingCount = TrainingRecord::query()->count();

    $this->seed(DemoCmiCompletoSeeder::class);

    expect($firstSatisfactionCount)->toBeGreaterThan(0)
        ->and($firstTrainingCount)->toBeGreaterThan(0)
        ->and(SponsorSatisfaction::query()->count())->toBe($firstSatisfactionCount)
        ->and(TrainingRecord::query()->count())->toBe($firstTrainingCount);
});
