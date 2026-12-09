<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\KpiSnapshot;
use App\Models\Project;
use App\Models\SponsorSatisfaction;
use App\Models\Stakeholder;
use App\Models\TeamMember;
use App\Models\TrainingRecord;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
});

it('muestra las cuatro perspectivas del Balanced Scorecard en el CMI del proyecto y permite filtrar', function (): void {
    $manager = User::factory()->manager()->create();
    $project = Project::factory()->managedBy($manager)->create([
        'name' => 'Portal de Estudiantes',
        'current_phase' => Phase::MonitoringControl->value,
    ]);

    $this->actingAs($manager)
        ->get(route('projects.scorecard', $project))
        ->assertOk()
        ->assertSee('Perspectiva financiera')
        ->assertSee('Perspectiva de cliente e interesados')
        ->assertSee('Perspectiva de procesos internos')
        ->assertSee('Perspectiva de aprendizaje y crecimiento')
        ->assertSee('Índice de desempeño de costo (CPI)')
        ->assertSee('Satisfacción del sponsor')
        ->assertSee('Capacitación del equipo');

    $this->actingAs($manager)
        ->get(route('projects.scorecard', ['project' => $project, 'perspectiva' => 'financial']))
        ->assertOk()
        ->assertSee('Índice de desempeño de costo (CPI)');
});

it('permite al gerente registrar y eliminar evaluaciones de satisfacción, capacitación y cortes de CMI con auditoría', function (): void {
    $manager = User::factory()->manager()->create();
    $project = Project::factory()->managedBy($manager)->create([
        'current_phase' => Phase::Execution->value,
    ]);
    $stakeholder = Stakeholder::query()->create([
        'project_id' => $project->getProjectId(),
        'name' => 'Ing. Sofía Sponsor',
        'role' => 'Sponsor',
        'power' => 5,
        'interest' => 5,
        'status' => 'active',
    ]);
    $member = TeamMember::query()->create([
        'project_id' => $project->getProjectId(),
        'name' => 'Pedro Dev',
        'role' => 'Backend',
        'allocation' => 100,
        'joined_on' => Carbon::today()->subDays(10),
    ]);

    // Registrar satisfacción
    $this->actingAs($manager)
        ->post(route('projects.scorecard.satisfaction.store', $project), [
            'stakeholder_id' => (string) $stakeholder->getKey(),
            'score' => 5,
            'evaluated_on' => Carbon::today()->toDateString(),
            'context' => 'Entrega módulo pagos',
            'comment' => 'Excelente calidad.',
        ])
        ->assertRedirect(route('projects.scorecard', $project));

    $satisfaction = SponsorSatisfaction::query()->where('project_id', $project->getProjectId())->first();
    expect($satisfaction)->not->toBeNull()
        ->and($satisfaction->score)->toBe(5)
        ->and(AuditLog::query()->where('action', 'sponsor_satisfaction.created')->exists())->toBeTrue();

    // Registrar capacitación
    $this->actingAs($manager)
        ->post(route('projects.scorecard.training.store', $project), [
            'team_member_id' => (string) $member->getKey(),
            'topic' => 'Arquitectura limpia en Laravel',
            'hours' => 12.5,
            'trained_on' => Carbon::today()->toDateString(),
            'notes' => 'Taller interno',
        ])
        ->assertRedirect(route('projects.scorecard', $project));

    $training = TrainingRecord::query()->where('project_id', $project->getProjectId())->first();
    expect($training)->not->toBeNull()
        ->and($training->hours)->toBe(12.5)
        ->and(AuditLog::query()->where('action', 'training_record.created')->exists())->toBeTrue();

    // Registrar corte histórico del CMI
    $this->actingAs($manager)
        ->post(route('projects.scorecard.snapshots.store', $project), [
            'cut_off_date' => Carbon::today()->toDateString(),
            'note' => 'Corte quincenal',
        ])
        ->assertRedirect(route('projects.scorecard', $project));

    expect(KpiSnapshot::query()->where('project_id', $project->getProjectId())->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'kpi_snapshot.created')->exists())->toBeTrue();

    // Eliminar satisfacción y capacitación
    $this->actingAs($manager)
        ->delete(route('projects.scorecard.satisfaction.destroy', [$project, $satisfaction]))
        ->assertRedirect(route('projects.scorecard', $project));

    $this->actingAs($manager)
        ->delete(route('projects.scorecard.training.destroy', [$project, $training]))
        ->assertRedirect(route('projects.scorecard', $project));

    expect(SponsorSatisfaction::query()->where('project_id', $project->getProjectId())->count())->toBe(0)
        ->and(TrainingRecord::query()->where('project_id', $project->getProjectId())->count())->toBe(0);
});

it('valida rangos de puntuación, horas y fechas no futuras en capturas de CMI', function (): void {
    $manager = User::factory()->manager()->create();
    $project = Project::factory()->managedBy($manager)->create();

    $this->actingAs($manager)
        ->post(route('projects.scorecard.satisfaction.store', $project), [
            'stakeholder_id' => 'inexistente',
            'score' => 6,
            'evaluated_on' => Carbon::tomorrow()->toDateString(),
            'context' => '',
        ])
        ->assertSessionHasErrors(['score', 'evaluated_on', 'context']);

    $this->actingAs($manager)
        ->post(route('projects.scorecard.training.store', $project), [
            'team_member_id' => 'inexistente',
            'topic' => '',
            'hours' => 0,
            'trained_on' => Carbon::tomorrow()->toDateString(),
        ])
        ->assertSessionHasErrors(['topic', 'hours', 'trained_on']);

    // Interesado inexistente o inactivo y miembro inexistente devuelven error claro
    $inactiveStakeholder = Stakeholder::query()->create([
        'project_id' => $project->getProjectId(),
        'name' => 'Sponsor Inactivo',
        'role' => 'Sponsor',
        'power' => 3,
        'interest' => 3,
        'status' => 'inactive',
    ]);

    $this->actingAs($manager)
        ->post(route('projects.scorecard.satisfaction.store', $project), [
            'stakeholder_id' => '000000000000000000000000',
            'score' => 4,
            'evaluated_on' => Carbon::today()->toDateString(),
            'context' => 'Hito',
        ])
        ->assertSessionHasErrors(['stakeholder_id']);

    $this->actingAs($manager)
        ->post(route('projects.scorecard.satisfaction.store', $project), [
            'stakeholder_id' => (string) $inactiveStakeholder->getKey(),
            'score' => 4,
            'evaluated_on' => Carbon::today()->toDateString(),
            'context' => 'Hito',
        ])
        ->assertSessionHasErrors(['stakeholder_id']);

    $this->actingAs($manager)
        ->post(route('projects.scorecard.training.store', $project), [
            'team_member_id' => '000000000000000000000000',
            'topic' => 'Calidad',
            'hours' => 4,
            'trained_on' => Carbon::today()->toDateString(),
        ])
        ->assertSessionHasErrors(['team_member_id']);
});
