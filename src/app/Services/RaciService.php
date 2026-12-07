<?php

namespace App\Services;

use App\Enums\RaciRole;
use App\Exceptions\Phases\ProjectNotActive;
use App\Exceptions\Planning\MemberHasLeft;
use App\Exceptions\Planning\PlanItemNotFound;
use App\Models\Project;
use App\Models\RaciAssignment;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\Planning\RaciMatrix;
use Illuminate\Support\Carbon;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;

/**
 * Matriz RACI del proyecto (FR-018, research R11): una celda por miembro y elemento de alcance. Se guarda de una vez
 * con una operación en lote que solo escribe las celdas que cambiaron. Es editable aun con las líneas base congeladas (FR-023).
 */
class RaciService
{
    public function __construct(
        private readonly PlanningService $planning,
        private readonly AuditLogger $audit,
        private readonly PlanningDeliverableSync $sync,
    ) {}

    /**
     * Filas, columnas y celdas con su estado de completitud (contrato para la spec 007).
     *
     * @return array{members: list<array{id: string, name: string, left: bool}>, rows: list<array{id: string, label: string, cells: array<string, string|null>, complete: bool, reasons: list<string>}>, complete: bool, incomplete: int}
     */
    public function matrix(Project $project): array
    {
        $plan = $this->planning->forProject($project);
        $members = $this->members($project);
        $cells = RaciMatrix::cellsFrom(RaciAssignment::query()->where('project_id', $project->getProjectId())->get());

        return RaciMatrix::build(RaciMatrix::rowsFor($plan !== null ? $plan->scope_items : []), $members, $cells);
    }

    /**
     * Guarda las celdas enviadas: una letra crea o cambia la celda y vacío la quita. Devuelve cuántas celdas cambiaron.
     *
     * @param  array<string, array<string, string|null>>  $submitted  `[elemento][miembro] = letra`.
     *
     * @throws PlanItemNotFound si un elemento o un miembro no pertenece al proyecto.
     * @throws MemberHasLeft si se asigna a un miembro con baja.
     */
    public function save(Project $project, array $submitted, User $actor): int
    {
        if (! $project->status->allowsWork()) {
            throw new ProjectNotActive;
        }

        $plan = $this->planning->forProject($project);
        $validItems = array_column(RaciMatrix::rowsFor($plan !== null ? $plan->scope_items : []), 'id');
        $members = TeamMember::query()->where('project_id', $project->getProjectId())->get()->keyBy(fn (TeamMember $member): string => (string) $member->getKey());
        $existing = RaciMatrix::cellsFrom(RaciAssignment::query()->where('project_id', $project->getProjectId())->get());

        $operations = [];
        $before = [];
        $after = [];
        $now = new UTCDateTime(now());

        foreach ($submitted as $itemId => $row) {
            if (! in_array((string) $itemId, $validItems, true)) {
                throw new PlanItemNotFound('El elemento de alcance no existe en este proyecto.');
            }

            foreach ($row as $memberId => $letter) {
                $member = $members[(string) $memberId] ?? throw new PlanItemNotFound('El miembro no pertenece a este proyecto.');
                $letter = trim((string) $letter);
                $current = $existing[$itemId][$memberId] ?? null;

                if ($letter === ($current ?? '')) {
                    continue;
                }

                $filter = ['project_id' => $project->getProjectId(), 'scope_item_id' => (string) $itemId, 'member_id' => (string) $memberId];

                if ($letter === '') {
                    $operations[] = ['deleteOne' => [$filter]];
                    $before[] = $this->cellView((string) $itemId, (string) $memberId, (string) $current);

                    continue;
                }

                if ($member->hasLeft()) {
                    throw new MemberHasLeft("{$member->name} ya salió del proyecto y no admite asignaciones nuevas.");
                }

                $operations[] = ['updateOne' => [$filter, ['$set' => ['role' => RaciRole::from($letter)->value, 'updated_at' => $now], '$setOnInsert' => ['created_at' => $now]], ['upsert' => true]]];
                $after[] = $this->cellView((string) $itemId, (string) $memberId, $letter);
                if ($current !== null) {
                    $before[] = $this->cellView((string) $itemId, (string) $memberId, $current);
                }
            }
        }

        if ($operations === []) {
            return 0;
        }

        RaciAssignment::raw(static fn (Collection $collection) => $collection->bulkWrite($operations));

        $this->audit->record('raci.saved', 'raci_matrix', $project->getProjectId(), ['cells' => $before], ['cells' => $after], $actor);
        $this->sync->sync($project, $actor);

        return count($operations);
    }

    /**
     * @return list<array{id: string, name: string, left_on: Carbon|null}>
     */
    private function members(Project $project): array
    {
        return TeamMember::query()->where('project_id', $project->getProjectId())->orderBy('name')->get()
            ->map(fn (TeamMember $member): array => ['id' => (string) $member->getKey(), 'name' => $member->name, 'left_on' => $member->left_on])
            ->all();
    }

    /**
     * @return array{scope_item_id: string, member_id: string, role: string}
     */
    private function cellView(string $itemId, string $memberId, string $role): array
    {
        return ['scope_item_id' => $itemId, 'member_id' => $memberId, 'role' => $role];
    }
}
