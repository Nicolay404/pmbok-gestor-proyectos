<?php

use App\Models\AuditLog;
use App\Models\ProjectCharter;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec004Collections();
    seedProjectCatalogs();
    Storage::fake('local');

    $this->manager = User::factory()->manager()->create();
    $this->project = initiationProject($this->manager);
    $this->sponsor = createStakeholderFor($this->project, ['name' => 'María Torres', 'role' => 'Sponsor']);
    $this->charter = ProjectCharter::factory()->forProject($this->project)->create(['sponsor_id' => (string) $this->sponsor->getKey()]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function decisionPayload(array $overrides = []): array
{
    return array_merge([
        'version' => 1,
        'decision' => 'approved',
        'decided_on' => now()->toDateString(),
        'comment' => 'Aprobada en el comité.',
    ], $overrides);
}

it('rechaza la decisión con el acta incompleta y lista lo que falta (FR-011)', function (): void {
    $this->charter->update(['preliminary_budget_cents' => null, 'assumptions' => []]);

    $this->actingAs($this->manager)
        ->post(route('charter.decide', $this->project), decisionPayload())
        ->assertRedirect()
        ->assertSessionHas('error', 'Completa el acta antes de registrar la decisión. Falta: Presupuesto preliminar, Supuestos.');

    expect($this->charter->fresh()->isApproved())->toBeFalse()
        ->and($this->charter->fresh()->history)->toBe([]);
});

it('aprueba el acta, completa los dos entregables y marca al sponsor como usado (FR-012)', function (): void {
    createStakeholderFor($this->project);

    $this->actingAs($this->manager)
        ->post(route('charter.decide', $this->project), decisionPayload())
        ->assertRedirect(route('charter.show', $this->project))
        ->assertSessionHas('status');

    $charter = $this->charter->fresh();
    expect($charter->isApproved())->toBeTrue()
        ->and($charter->version)->toBe(2)
        ->and($charter->history)->toHaveCount(1)
        ->and($charter->history[0]['type'])->toBe('approved')
        ->and($charter->history[0]['sponsor'])->toBe(['stakeholder_id' => (string) $this->sponsor->getKey(), 'name' => 'María Torres', 'role' => 'Sponsor'])
        ->and($charter->history[0]['comment'])->toBe('Aprobada en el comité.')
        ->and($charter->history[0]['recorded_by'])->toBe((string) $this->manager->getKey())
        ->and($this->sponsor->fresh()->used)->toBeTrue()
        ->and(initiationStatuses($this->project))->toBe([
            'project_charter' => 'completed',
            'stakeholder_register' => 'completed',
            'sponsor_approval' => 'completed',
        ]);

    $entry = AuditLog::query()->where('action', 'charter.approved')->firstOrFail();
    expect($entry->before['status'])->toBe('draft')
        ->and($entry->after['status'])->toBe('approved');
});

it('registra el rechazo sin completar nada y el acta sigue en borrador (FR-012)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('charter.decide', $this->project), decisionPayload(['decision' => 'rejected', 'comment' => 'Falta detallar el alcance.']))
        ->assertRedirect(route('charter.show', $this->project));

    $charter = $this->charter->fresh();
    expect($charter->isApproved())->toBeFalse()
        ->and($charter->history[0]['type'])->toBe('rejected')
        ->and(initiationStatuses($this->project)['project_charter'])->toBe('pending')
        ->and(initiationStatuses($this->project)['sponsor_approval'])->toBe('pending')
        ->and(AuditLog::query()->where('action', 'charter.rejected')->exists())->toBeTrue();
});

it('exige fecha no futura y comentario', function (array $overrides, string $field): void {
    $this->actingAs($this->manager)
        ->post(route('charter.decide', $this->project), decisionPayload($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'fecha futura' => [['decided_on' => now()->addDay()->toDateString()], 'decided_on'],
    'sin comentario' => [['comment' => ''], 'comment'],
    'decisión desconocida' => [['decision' => 'maybe'], 'decision'],
]);

it('guarda el adjunto en el disco privado y lo descarga con permiso (R12)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('charter.decide', $this->project), decisionPayload(['attachment' => UploadedFile::fake()->create('acta-firmada.pdf', 200, 'application/pdf')]))
        ->assertRedirect(route('charter.show', $this->project));

    $event = $this->charter->fresh()->history[0];
    expect($event['attachment']['type'])->toBe('file')
        ->and($event['attachment']['original_name'])->toBe('acta-firmada.pdf');
    Storage::disk('local')->assertExists($event['attachment']['path']);

    $this->actingAs($this->manager)
        ->get(route('charter.attachment', [$this->project, $event['id']]))
        ->assertOk()
        ->assertDownload('acta-firmada.pdf');

    $this->actingAs(User::factory()->manager()->create())
        ->get(route('charter.attachment', [$this->project, $event['id']]))
        ->assertForbidden();
});

it('rechaza adjuntos de tipo o tamaño no permitido (R12)', function (): void {
    $this->actingAs($this->manager)
        ->post(route('charter.decide', $this->project), decisionPayload(['attachment' => UploadedFile::fake()->create('script.exe', 10)]))
        ->assertSessionHasErrors('attachment');
});

it('no deja guardar ni decidir sobre un acta aprobada (FR-014)', function (): void {
    $this->actingAs($this->manager)->post(route('charter.decide', $this->project), decisionPayload());

    $this->actingAs($this->manager)
        ->put(route('charter.update', $this->project), ['version' => 2, 'objective' => 'Cambio'])
        ->assertRedirect()
        ->assertSessionHas('error', 'Reabre el acta para modificarla.');

    $this->actingAs($this->manager)
        ->post(route('charter.decide', $this->project), decisionPayload(['version' => 2]))
        ->assertSessionHas('error', 'Reabre el acta para modificarla.');

    expect($this->charter->fresh()->history)->toHaveCount(1);
});

it('no acepta la decisión si el sponsor ya no está activo (FR-003)', function (): void {
    $this->sponsor->update(['status' => 'inactive', 'deactivated_on' => now()->startOfDay(), 'deactivation_reason' => 'Salió']);

    $this->actingAs($this->manager)
        ->post(route('charter.decide', $this->project), decisionPayload())
        ->assertSessionHas('error');

    expect($this->charter->fresh()->isApproved())->toBeFalse();
});

it('muestra el historial con la decisión, el sponsor y el adjunto', function (): void {
    $this->actingAs($this->manager)->post(route('charter.decide', $this->project), decisionPayload());

    $this->actingAs($this->manager)
        ->get(route('charter.show', $this->project))
        ->assertOk()
        ->assertSee('Aprobada')
        ->assertSee('María Torres')
        ->assertSee('Aprobada en el comité.')
        ->assertSee('Reabrir el acta');
});
