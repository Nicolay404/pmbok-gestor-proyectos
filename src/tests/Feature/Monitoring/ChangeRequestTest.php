<?php

use App\Enums\BaselineKind;
use App\Enums\ChangeRequestStatus;
use App\Models\ChangeRequest;
use App\Models\User;
use App\Services\BaselineService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec008Collections();
    seedProjectCatalogs();
});

it('permite crear, aprobar con adjunto y consultar versiones de líneas base en historial', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $sponsor = createStakeholderFor($project, ['name' => 'María Torres', 'role' => 'Sponsor']);

    $scope = planScopeItem(['name' => 'Núcleo ERP']);
    $act = planActivity([
        'name' => 'Integración contable',
        'start' => Carbon::parse('2026-01-01'),
        'end' => Carbon::parse('2026-01-10'),
        'scope_item_id' => $scope['id'],
    ]);
    $line = planBudgetLine($act['id'], ['description' => 'Equipo core', 'amount_cents' => 1_000_000]);
    frozenBaselinesFor($project, [$scope], [$act], [$line]);

    $this->actingAs($manager)
        ->post(route('changes.store', $project), [
            'title' => 'Ampliar plazo y presupuesto de integración',
            'description' => 'Se incorporan validaciones tributarias exigidas por auditoría.',
            'justification' => 'Normativa vigente desde febrero.',
            'affected_baselines' => ['schedule', 'cost'],
            'impact_scope' => 'Ajuste de validaciones dentro del módulo contable.',
            'impact_schedule' => 'Extiende la actividad 10 días calendario.',
            'impact_cost' => 'Incrementa la partida principal a $12,500.00.',
            'schedule_action' => 'update_activity',
            'schedule_activity_id' => $act['id'],
            'schedule_start' => '2026-01-01',
            'schedule_end' => '2026-01-20',
            'cost_action' => 'update_line',
            'cost_line_id' => $line['id'],
            'cost_amount' => '12500.00',
        ])
        ->assertRedirect(route('changes.index', $project));

    $changeRequest = ChangeRequest::query()->where('project_id', $project->getProjectId())->firstOrFail();
    expect($changeRequest->code)->toBe('SC-001')
        ->and($changeRequest->status)->toBe(ChangeRequestStatus::Pending);

    $pdf = UploadedFile::fake()->create('acta-cambio.pdf', 120, 'application/pdf');

    $this->actingAs($manager)
        ->post(route('changes.decide', [$project, $changeRequest]), [
            'decision' => 'approve',
            'stakeholder_id' => (string) $sponsor->getKey(),
            'decided_on' => '2026-01-08',
            'comment' => 'Aprobado en comité de cambios.',
            'attachment' => $pdf,
        ])
        ->assertRedirect(route('changes.index', $project));

    $fresh = $changeRequest->fresh();
    expect($fresh->status)->toBe(ChangeRequestStatus::Approved)
        ->and($fresh->resulting_baselines)->toBe(['schedule' => 2, 'cost' => 2])
        ->and(app(BaselineService::class)->history($project, BaselineKind::Cost)->pluck('version')->all())->toBe([2, 1]);

    $this->actingAs($manager)
        ->get(route('changes.attachment', [$project, $fresh]))
        ->assertOk();

    $this->actingAs($manager)
        ->get(route('monitoring.baselines', $project))
        ->assertOk()
        ->assertSee('Versión 2')
        ->assertSee('Versión 1')
        ->assertSee('SC-001')
        ->assertSee('US$ 12.500,00')
        ->assertSee('US$ 10.000,00');
});

it('permite rechazar una solicitud sin modificar líneas base y declarar sin cambios pendientes', function (): void {
    $manager = User::factory()->create();
    $project = monitoringProject($manager);
    $sponsor = createStakeholderFor($project, ['name' => 'Jorge Vélez', 'role' => 'Sponsor']);

    $scope = planScopeItem();
    $act = planActivity(['start' => Carbon::parse('2026-01-01'), 'end' => Carbon::parse('2026-01-10'), 'scope_item_id' => $scope['id']]);
    $line = planBudgetLine($act['id'], ['amount_cents' => 500_000]);
    frozenBaselinesFor($project, [$scope], [$act], [$line]);

    $this->actingAs($manager)
        ->post(route('changes.none', $project))
        ->assertRedirect(route('changes.index', $project));

    expect(monitoringStatuses($project)['change_log'])->toBe('completed');

    $this->actingAs($manager)
        ->post(route('changes.store', $project), [
            'title' => 'Agregar partida opcional',
            'description' => 'Propuesta para añadir capacitación adicional no planificada.',
            'justification' => 'Solicitud informal de un departamento.',
            'affected_baselines' => ['cost'],
            'impact_scope' => 'Sin impacto en alcance.',
            'impact_schedule' => 'Sin impacto en cronograma.',
            'impact_cost' => 'Aumenta $1,000.00.',
            'cost_action' => 'add_line',
            'cost_activity_id' => $act['id'],
            'cost_category' => 'services',
            'cost_description' => 'Taller extra',
            'cost_amount' => '1000.00',
        ])
        ->assertRedirect(route('changes.index', $project));

    $changeRequest = ChangeRequest::query()->where('project_id', $project->getProjectId())->firstOrFail();

    $this->actingAs($manager)
        ->post(route('changes.decide', [$project, $changeRequest]), [
            'decision' => 'reject',
            'stakeholder_id' => (string) $sponsor->getKey(),
            'decided_on' => '2026-01-09',
            'comment' => 'Fuera del presupuesto aprobado.',
        ])
        ->assertRedirect(route('changes.index', $project));

    expect($changeRequest->fresh()->status)->toBe(ChangeRequestStatus::Rejected)
        ->and(app(BaselineService::class)->current($project, BaselineKind::Cost)->version)->toBe(1);
});
