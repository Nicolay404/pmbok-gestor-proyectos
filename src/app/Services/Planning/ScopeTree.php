<?php

namespace App\Services\Planning;

use App\Enums\ScopeItemKind;
use App\Exceptions\Planning\InvalidScopeMove;
use App\Exceptions\Planning\ScopeItemInUse;

/**
 * Cálculo sobre la lista `scope_items` del plan: códigos jerárquicos de la EDT, árbol, movimientos y orden del backlog
 * (research R6). Son funciones puras: reciben la lista y devuelven una nueva, sin tocar la base de datos.
 */
final class ScopeTree
{
    /**
     * Código jerárquico (1, 1.1, 1.2.1) de cada elemento de la EDT, en orden de lectura.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array<string, string>
     */
    public static function codes(array $items): array
    {
        $codes = [];

        foreach (self::outline($items) as $row) {
            $codes[$row['id']] = $row['code'];
        }

        return $codes;
    }

    /**
     * Recorrido en profundidad de la EDT, con código, nivel y marca de paquete de trabajo.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array{id: string, code: string, depth: int, is_work_package: bool, item: array<string, mixed>}>
     */
    public static function outline(array $items): array
    {
        $rows = [];
        self::walk($items, null, '', 1, $rows);

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  list<array{id: string, code: string, depth: int, is_work_package: bool, item: array<string, mixed>}>  $rows
     */
    private static function walk(array $items, ?string $parent, string $prefix, int $depth, array &$rows): void
    {
        foreach (self::children($items, $parent) as $index => $item) {
            $id = (string) $item['id'];
            $code = $prefix === '' ? (string) ($index + 1) : $prefix.'.'.($index + 1);

            $rows[] = [
                'id' => $id,
                'code' => $code,
                'depth' => $depth,
                'is_work_package' => self::children($items, $id) === [],
                'item' => $item,
            ];

            self::walk($items, $id, $code, $depth + 1, $rows);
        }
    }

    /**
     * Hijos directos de un elemento de la EDT (o raíces con null), por posición.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public static function children(array $items, ?string $parent): array
    {
        $children = array_values(array_filter(
            $items,
            static fn (array $item): bool => $item['kind'] === ScopeItemKind::Wbs->value && ($item['parent_id'] ?? null) === $parent,
        ));

        return self::sortByPosition($children);
    }

    /**
     * Elementos del backlog en orden de prioridad.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public static function backlog(array $items): array
    {
        return self::sortByPosition(array_values(array_filter(
            $items,
            static fn (array $item): bool => $item['kind'] === ScopeItemKind::Backlog->value,
        )));
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>|null
     */
    public static function find(array $items, string $id): ?array
    {
        foreach ($items as $item) {
            if (($item['id'] ?? null) === $id) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Etiqueta legible de cada elemento: código de la EDT o posición en el backlog, y nombre.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array<string, string>
     */
    public static function labels(array $items): array
    {
        $labels = [];

        foreach (self::outline($items) as $row) {
            $labels[$row['id']] = $row['code'].' '.$row['item']['name'];
        }

        foreach (self::backlog($items) as $index => $item) {
            $labels[(string) $item['id']] = '#'.($index + 1).' '.$item['name'];
        }

        return $labels;
    }

    /**
     * Un paquete de trabajo es un elemento de la EDT sin hijos.
     *
     * @param  list<array<string, mixed>>  $items
     */
    public static function isWorkPackage(array $items, string $id): bool
    {
        $item = self::find($items, $id);

        return $item !== null && $item['kind'] === ScopeItemKind::Wbs->value && self::children($items, $id) === [];
    }

    /**
     * Nivel de un elemento de la EDT, empezando en 1 en la raíz.
     *
     * @param  list<array<string, mixed>>  $items
     */
    public static function depthOf(array $items, string $id): int
    {
        $depth = 0;
        $current = self::find($items, $id);

        while ($current !== null && $depth <= count($items)) {
            $depth++;
            $parent = $current['parent_id'] ?? null;
            $current = $parent !== null ? self::find($items, (string) $parent) : null;
        }

        return $depth;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<string>
     */
    public static function descendantIds(array $items, string $id): array
    {
        $found = [];

        foreach (self::children($items, $id) as $child) {
            $childId = (string) $child['id'];
            $found[] = $childId;
            array_push($found, ...self::descendantIds($items, $childId));
        }

        return $found;
    }

    /**
     * Añade un elemento al final de sus hermanos y le asigna `ScopeItem.position`.
     *
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $item
     * @return list<array<string, mixed>>
     *
     * @throws InvalidScopeMove
     */
    public static function add(array $items, array $item): array
    {
        if ($item['kind'] === ScopeItemKind::Wbs->value) {
            $parent = $item['parent_id'] ?? null;

            if ($parent !== null) {
                $parentItem = self::find($items, (string) $parent);

                if ($parentItem === null || $parentItem['kind'] !== ScopeItemKind::Wbs->value) {
                    throw new InvalidScopeMove('El elemento padre elegido no existe en la EDT.');
                }

                self::assertDepth(self::depthOf($items, (string) $parent) + 1);
            }
        } else {
            $item['parent_id'] = null;
        }

        $item['position'] = count(self::siblings($items, (string) $item['kind'], $item['parent_id'] ?? null)) + 1;
        $items[] = $item;

        return $items;
    }

    /**
     * Cambia de padre un elemento de la EDT (o lo lleva a la raíz con null), al final de sus nuevos hermanos.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     *
     * @throws InvalidScopeMove
     */
    public static function move(array $items, string $id, ?string $parentId): array
    {
        $item = self::find($items, $id);

        if ($item === null || $item['kind'] !== ScopeItemKind::Wbs->value) {
            throw new InvalidScopeMove('Solo se pueden mover elementos de la EDT.');
        }

        if ($parentId === $id || ($parentId !== null && in_array($parentId, self::descendantIds($items, $id), true))) {
            throw new InvalidScopeMove('No se puede mover un elemento dentro de sí mismo ni de sus descendientes.');
        }

        $newDepth = 1;
        if ($parentId !== null) {
            $parent = self::find($items, $parentId);

            if ($parent === null || $parent['kind'] !== ScopeItemKind::Wbs->value) {
                throw new InvalidScopeMove('El elemento padre elegido no existe en la EDT.');
            }

            $newDepth = self::depthOf($items, $parentId) + 1;
        }

        self::assertDepth($newDepth + self::height($items, $id) - 1);

        $oldParent = $item['parent_id'] ?? null;
        $position = count(self::siblings($items, ScopeItemKind::Wbs->value, $parentId)) + 1;

        foreach ($items as &$candidate) {
            if ($candidate['id'] === $id) {
                $candidate['parent_id'] = $parentId;
                $candidate['position'] = $position;
            }
        }
        unset($candidate);

        $items = self::renumber($items, ScopeItemKind::Wbs->value, $oldParent);

        return self::renumber($items, ScopeItemKind::Wbs->value, $parentId);
    }

    /**
     * Sube o baja un elemento entre sus hermanos (`up` o `down`). Si no hay hermano en esa dirección, no cambia nada.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     *
     * @throws InvalidScopeMove
     */
    public static function shift(array $items, string $id, string $direction): array
    {
        $item = self::find($items, $id);

        if ($item === null) {
            throw new InvalidScopeMove('El elemento no existe.');
        }

        $siblings = self::siblings($items, (string) $item['kind'], $item['parent_id'] ?? null);
        $index = array_search($id, array_column($siblings, 'id'), true);
        $neighbour = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index === false || ! isset($siblings[$neighbour])) {
            return $items;
        }

        $positions = [
            $id => (int) $siblings[$neighbour]['position'],
            (string) $siblings[$neighbour]['id'] => (int) $item['position'],
        ];

        foreach ($items as &$candidate) {
            if (isset($positions[$candidate['id']])) {
                $candidate['position'] = $positions[$candidate['id']];
            }
        }
        unset($candidate);

        return $items;
    }

    /**
     * Elimina un elemento y renumera a sus hermanos.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     *
     * @throws InvalidScopeMove
     * @throws ScopeItemInUse
     */
    public static function remove(array $items, string $id): array
    {
        $item = self::find($items, $id);

        if ($item === null) {
            throw new InvalidScopeMove('El elemento no existe.');
        }

        if (self::children($items, $id) !== []) {
            throw new ScopeItemInUse("No se puede eliminar «{$item['name']}»: tiene elementos dentro. Elimina o mueve antes a sus hijos.");
        }

        $remaining = array_values(array_filter($items, static fn (array $candidate): bool => $candidate['id'] !== $id));

        return self::renumber($remaining, (string) $item['kind'], $item['parent_id'] ?? null);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private static function siblings(array $items, string $kind, ?string $parent): array
    {
        return $kind === ScopeItemKind::Backlog->value ? self::backlog($items) : self::children($items, $parent);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private static function renumber(array $items, string $kind, ?string $parent): array
    {
        $positions = [];

        foreach (self::siblings($items, $kind, $parent) as $index => $sibling) {
            $positions[(string) $sibling['id']] = $index + 1;
        }

        foreach ($items as &$item) {
            if (isset($positions[$item['id']])) {
                $item['position'] = $positions[$item['id']];
            }
        }
        unset($item);

        return $items;
    }

    /**
     * Niveles que ocupa el subárbol de un elemento (1 si es una hoja).
     *
     * @param  list<array<string, mixed>>  $items
     */
    private static function height(array $items, string $id): int
    {
        $tallest = 0;

        foreach (self::children($items, $id) as $child) {
            $tallest = max($tallest, self::height($items, (string) $child['id']));
        }

        return 1 + $tallest;
    }

    private static function assertDepth(int $depth): void
    {
        $max = (int) config('planning.max_wbs_depth');

        if ($depth > $max) {
            throw new InvalidScopeMove("La EDT admite hasta {$max} niveles.");
        }
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private static function sortByPosition(array $items): array
    {
        usort($items, static fn (array $a, array $b): int => ((int) $a['position']) <=> ((int) $b['position']));

        return $items;
    }
}
