<?php

namespace App\Services\Planning;

use App\Enums\RaciRole;
use Illuminate\Support\Carbon;

/**
 * Matriz RACI (FR-018, research R11): filas, columnas, celdas y la regla de completitud. Una fila está completa con
 * exactamente una A y al menos una R. Son funciones puras: reciben los datos ya leídos y no tocan la base de datos.
 */
final class RaciMatrix
{
    /**
     * Filas de la matriz: cada paquete de trabajo de la EDT y cada elemento del backlog.
     *
     * @param  list<array<string, mixed>>  $items  `scope_items` del plan.
     * @return list<array{id: string, label: string}>
     */
    public static function rowsFor(array $items): array
    {
        $rows = [];

        foreach (ScopeTree::outline($items) as $row) {
            if ($row['is_work_package']) {
                $rows[] = ['id' => $row['id'], 'label' => $row['code'].' '.$row['item']['name']];
            }
        }

        foreach (ScopeTree::backlog($items) as $index => $item) {
            $rows[] = ['id' => (string) $item['id'], 'label' => '#'.($index + 1).' '.$item['name']];
        }

        return $rows;
    }

    /**
     * Agrupa las asignaciones por elemento y por miembro: `[elemento][miembro] = letra`.
     *
     * @param  iterable<object{scope_item_id: string, member_id: string, role: RaciRole}>  $assignments
     * @return array<string, array<string, string>>
     */
    public static function cellsFrom(iterable $assignments): array
    {
        $cells = [];

        foreach ($assignments as $assignment) {
            $cells[$assignment->scope_item_id][$assignment->member_id] = $assignment->role->value;
        }

        return $cells;
    }

    /**
     * @param  list<array{id: string, label: string}>  $rows
     * @param  list<array{id: string, name: string, left_on: Carbon|null}>  $members
     * @param  array<string, array<string, string>>  $cells
     * @return array{
     *     members: list<array{id: string, name: string, left: bool}>,
     *     rows: list<array{id: string, label: string, cells: array<string, string|null>, complete: bool, reasons: list<string>}>,
     *     complete: bool,
     *     incomplete: int
     * }
     */
    public static function build(array $rows, array $members, array $cells): array
    {
        $columns = array_map(static fn (array $member): array => [
            'id' => $member['id'],
            'name' => $member['name'],
            'left' => $member['left_on'] !== null,
        ], $members);

        $built = [];
        $incomplete = 0;

        foreach ($rows as $row) {
            $rowCells = [];
            foreach ($members as $member) {
                $rowCells[$member['id']] = $cells[$row['id']][$member['id']] ?? null;
            }

            $letters = array_values(array_filter($rowCells));
            $accountable = count(array_filter($letters, static fn (string $letter): bool => $letter === RaciRole::Accountable->value));
            $responsible = count(array_filter($letters, static fn (string $letter): bool => $letter === RaciRole::Responsible->value));

            $reasons = [];
            if ($accountable === 0) {
                $reasons[] = 'Falta quien aprueba (A)';
            } elseif ($accountable > 1) {
                $reasons[] = 'Hay más de una A';
            }
            if ($responsible === 0) {
                $reasons[] = 'Falta un responsable (R)';
            }

            $complete = $reasons === [];
            $incomplete += $complete ? 0 : 1;

            $built[] = ['id' => $row['id'], 'label' => $row['label'], 'cells' => $rowCells, 'complete' => $complete, 'reasons' => $reasons];
        }

        return [
            'members' => $columns,
            'rows' => $built,
            'complete' => $built !== [] && $members !== [] && $incomplete === 0,
            'incomplete' => $incomplete,
        ];
    }
}
