<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Communication;
use App\Models\Project;
use App\Models\RaciAssignment;
use App\Models\Risk;
use App\Models\TeamMember;
use App\Models\User;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec006Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->project = planningProject($this->manager);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function memberPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ana Paredes',
        'role' => 'Líder técnica',
        'email' => 'ana.paredes@ejemplo.test',
        'allocation' => 80,
        'joined_on' => now()->subWeek()->toDateString(),
    ], $overrides);
}

function members(Project $project): array
{
    return TeamMember::query()->where('project_id', (string) $project->getKey())->get()->all();
}

it('registra un miembro con su rol, dedicación y fecha de alta (FR-017)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('team.store', $this->project), memberPayload())
        ->assertRedirect(route('team.index', $this->project))
        ->assertSessionHas('status');

    $member = members($this->project)[0];
    expect($member->name)->toBe('Ana Paredes')
        ->and($member->role)->toBe('Líder técnica')
        ->and($member->allocation)->toBe(80)
        ->and($member->joined_on->toDateString())->toBe(now()->subWeek()->toDateString())
        ->and($member->left_on)->toBeNull()
        ->and($member->created_by)->toBe((string) $this->manager->getKey());
});

it('muestra cada error de validación junto al campo (TeamMember.name, TeamMember.allocation, TeamMember.email)', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->from(route('team.index', $this->project))
        ->post(route('team.store', $this->project), memberPayload($overrides))
        ->assertRedirect(route('team.index', $this->project))
        ->assertSessionHasErrors($field);

    expect(members($this->project))->toBe([]);
})->with([
    'nombre vacío' => [['name' => ''], 'name'],
    'nombre de más de 120' => [['name' => str_repeat('a', 121)], 'name'],
    'rol vacío' => [['role' => ''], 'role'],
    'dedicación 0' => [['allocation' => 0], 'allocation'],
    'dedicación 101' => [['allocation' => 101], 'allocation'],
    'dedicación no entera' => [['allocation' => 'mucha'], 'allocation'],
    'correo inválido' => [['email' => 'no-es-correo'], 'email'],
    'sin fecha de alta' => [['joined_on' => ''], 'joined_on'],
]);

it('edita un miembro y lo audita con el valor anterior y el nuevo (FR-026)', function (): void {
    $member = TeamMember::factory()->forProject($this->project)->create(['name' => 'Luis Paz', 'allocation' => 50]);

    $this->actingAs($this->manager)
        ->put(route('team.update', [$this->project, $member]), memberPayload(['name' => 'Luis Paz', 'allocation' => 100]))
        ->assertRedirect(route('team.index', $this->project));

    expect($member->fresh()->allocation)->toBe(100);

    $entry = AuditLog::query()->where('action', 'team_member.updated')->firstOrFail();
    expect($entry->before['allocation'])->toBe(50)
        ->and($entry->after['allocation'])->toBe(100);
});

it('da de baja a un miembro con fecha válida y conserva sus asignaciones marcadas (FR-017)', function (): void {
    $member = TeamMember::factory()->forProject($this->project)->create(['name' => 'Eva Ruiz', 'joined_on' => now()->subMonth()->startOfDay()]);
    RaciAssignment::factory()->forProject($this->project)->create(['member_id' => (string) $member->getKey(), 'role' => 'R']);

    $this->actingAs($this->manager)
        ->patch(route('team.leave', [$this->project, $member]), ['left_on' => now()->toDateString()])
        ->assertRedirect(route('team.index', $this->project));

    expect($member->fresh()->hasLeft())->toBeTrue()
        ->and($member->fresh()->left_on->toDateString())->toBe(now()->toDateString())
        ->and(RaciAssignment::query()->where('member_id', (string) $member->getKey())->count())->toBe(1);

    $this->actingAs($this->manager)->get(route('team.index', $this->project)); // consume el mensaje de la baja
    $this->actingAs($this->manager)->get(route('team.index', $this->project))->assertOk()->assertDontSee('Eva Ruiz');
    $this->actingAs($this->manager)->get(route('team.index', [$this->project, 'bajas' => 1]))->assertOk()->assertSee('Eva Ruiz')->assertSee('Baja');

    expect(AuditLog::query()->where('action', 'team_member.left')->exists())->toBeTrue();
});

it('rechaza una baja anterior al alta o futura (TeamMember.left_on)', function (string $case): void {
    $member = TeamMember::factory()->forProject($this->project)->create(['joined_on' => now()->subWeek()->startOfDay()]);
    $date = match ($case) {
        'anterior al alta' => now()->subMonth()->toDateString(),
        'futura' => now()->addDay()->toDateString(),
        default => '',
    };

    $this->actingAs($this->manager)
        ->patch(route('team.leave', [$this->project, $member]), ['left_on' => $date])
        ->assertSessionHasErrors('left_on');

    expect($member->fresh()->left_on)->toBeNull();
})->with(['anterior al alta', 'futura', 'sin fecha']);

it('elimina solo a un miembro que ninguna asignación, riesgo ni comunicación referencia (MemberInUse)', function (): void {
    $free = TeamMember::factory()->forProject($this->project)->create(['name' => 'Libre']);
    $this->actingAs($this->manager)
        ->delete(route('team.destroy', [$this->project, $free]))
        ->assertRedirect(route('team.index', $this->project));
    expect($free->fresh())->toBeNull()
        ->and(AuditLog::query()->where('action', 'team_member.deleted')->exists())->toBeTrue();

    foreach (['raci', 'risk', 'communication'] as $reference) {
        $member = TeamMember::factory()->forProject($this->project)->create(['name' => 'Ocupado '.$reference]);
        $id = (string) $member->getKey();

        match ($reference) {
            'raci' => RaciAssignment::factory()->forProject($this->project)->create(['member_id' => $id]),
            'risk' => Risk::factory()->forProject($this->project)->create(['owner' => ['type' => 'team_member', 'id' => $id, 'name' => $member->name]]),
            'communication' => Communication::factory()->forProject($this->project)->create(['owner' => ['type' => 'team_member', 'id' => $id, 'name' => $member->name]]),
        };

        $this->actingAs($this->manager)
            ->delete(route('team.destroy', [$this->project, $member]))
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'baja'));

        expect($member->fresh())->not->toBeNull();
    }
});

it('muestra el estado vacío del equipo con la acción siguiente', function (): void {
    $this->actingAs($this->manager)
        ->get(route('team.index', $this->project))
        ->assertOk()
        ->assertSee('Todavía no hay miembros en el equipo')
        ->assertSee('Registrar miembro');
});

it('se puede modificar con las líneas base congeladas y en cualquier fase (FR-023)', function (): void {
    $execution = Project::factory()->managedBy($this->manager)->inPhase(Phase::Execution)->create();
    createPlanFor($execution)->update(['status' => 'frozen', 'baseline_version' => 1]);

    $this->actingAs($this->manager)
        ->post(route('team.store', $execution), memberPayload())
        ->assertRedirect(route('team.index', $execution));

    expect(members($execution))->toHaveCount(1);
});

it('abre el diálogo de edición del miembro elegido con sus datos', function (): void {
    $member = TeamMember::factory()->forProject($this->project)->create(['name' => 'Marta Gil']);

    $this->actingAs($this->manager)
        ->get(route('team.index', [$this->project, 'miembro' => (string) $member->getKey()]))
        ->assertOk()
        ->assertSee('dlg-member-edit', false)
        ->assertSee('value="Marta Gil"', false);
});

describe('aislamiento de las rutas del equipo (SC-005)', function (): void {
    it('responde 403 a un gerente ajeno', function (): void {
        $other = User::factory()->manager()->create();
        $member = TeamMember::factory()->forProject($this->project)->create();

        $this->actingAs($other)->get(route('team.index', $this->project))->assertForbidden();
        $this->actingAs($other)->post(route('team.store', $this->project), memberPayload())->assertForbidden();
        $this->actingAs($other)->put(route('team.update', [$this->project, $member]), memberPayload())->assertForbidden();
    });

    it('responde 404 si el miembro es de otro proyecto', function (): void {
        $foreign = TeamMember::factory()->forProject(planningProject($this->manager))->create();

        $this->actingAs($this->manager)->put(route('team.update', [$this->project, $foreign]), memberPayload())->assertNotFound();
        $this->actingAs($this->manager)->patch(route('team.leave', [$this->project, $foreign]), ['left_on' => now()->toDateString()])->assertNotFound();
        $this->actingAs($this->manager)->delete(route('team.destroy', [$this->project, $foreign]))->assertNotFound();
        expect($foreign->fresh())->not->toBeNull();
    });

    it('deja al Superadmin ver el equipo sin botones y le responde 403 al escribir', function (): void {
        $superadmin = User::factory()->superadmin()->create();
        TeamMember::factory()->forProject($this->project)->create(['name' => 'Ana Paredes']);

        $this->actingAs($superadmin)
            ->get(route('team.index', $this->project))
            ->assertOk()
            ->assertSee('Ana Paredes')
            ->assertDontSee('data-open-dialog="dlg-member-new', false);

        $this->actingAs($superadmin)->post(route('team.store', $this->project), memberPayload())->assertForbidden();
    });

    it('responde 403 con el proyecto En pausa', function (): void {
        $paused = planningProject($this->manager, [], ProjectStatus::Paused);

        $this->actingAs($this->manager)->post(route('team.store', $paused), memberPayload())->assertForbidden();
        $this->actingAs($this->manager)->get(route('team.index', $paused))->assertOk();
    });
});
