<?php

namespace App\Services;

use App\Data\PortfolioResult;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use MongoDB\Collection;

/**
 * Portafolio con filtros por fase, gerente y estado y contadores por opción (FR-018, research R7).
 * Una sola agregación: `$match` de visibilidad y `$facet` con la página, el total y un contador por filtro
 * que aplica los otros filtros.
 */
class PortfolioQuery
{
    public const PER_PAGE = 25;

    /**
     * @param  array<string, mixed>  $input  Parámetros de la URL: `fase`, `gerente`, `estado`.
     */
    public function run(User $viewer, array $input, int $page = 1): PortfolioResult
    {
        $filters = $this->normalize($viewer, $input);
        $page = max(1, $page);

        $visibility = $viewer->isSuperadmin() ? [] : ['manager_id' => (string) $viewer->getKey()];

        $pipeline = [
            ['$match' => (object) $visibility],
            ['$facet' => [
                'items' => [
                    ['$match' => $this->conditions($filters)],
                    ['$sort' => ['updated_at' => -1, '_id' => -1]],
                    ['$skip' => ($page - 1) * self::PER_PAGE],
                    ['$limit' => self::PER_PAGE],
                    ['$project' => ['_id' => 1]],
                ],
                'total' => [
                    ['$match' => $this->conditions($filters)],
                    ['$count' => 'n'],
                ],
                'phase' => $this->countBy('$current_phase', $this->conditions($filters, 'fase')),
                'manager' => $this->countBy('$manager_id', $this->conditions($filters, 'gerente')),
                'status' => $this->countBy('$status', $this->conditions($filters, 'estado')),
            ]],
        ];

        /** @var array{items: list<array{_id: mixed}>, total: list<array{n: int}>, phase: list<array{_id: string, n: int}>, manager: list<array{_id: string, n: int}>, status: list<array{_id: string, n: int}>} $facets */
        $facets = Project::raw(static fn (Collection $collection): array => $collection->aggregate($pipeline, [
            'typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array'],
        ])->toArray())[0];

        $ids = array_map(static fn (array $row): string => (string) $row['_id'], $facets['items']);
        $position = array_flip($ids);
        $items = $ids === [] ? collect() : Project::query()->whereIn('_id', $ids)->get()
            ->sortBy(fn (Project $project): int => $position[$project->getProjectId()] ?? PHP_INT_MAX)
            ->values();

        $counts = [
            'phase' => $this->ordered($this->pairs($facets['phase']), Phase::values()),
            'manager' => $this->byCount($this->pairs($facets['manager'])),
            'status' => $this->ordered($this->pairs($facets['status']), ProjectStatus::values()),
        ];

        $managerIds = array_values(array_unique(array_merge(
            array_keys($counts['manager']),
            $items->map(fn (Project $project): string => (string) $project->manager_id)->all(),
        )));
        $managers = User::query()->whereIn('_id', $managerIds)->get()
            ->keyBy(fn (User $user): string => (string) $user->getKey());

        $paginator = new LengthAwarePaginator(
            $items,
            (int) ($facets['total'][0]['n'] ?? 0),
            self::PER_PAGE,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $filters],
        );

        return new PortfolioResult(
            $paginator,
            $counts,
            $filters,
            $managers,
            $viewer->isSuperadmin() ? $this->projectsWithInactiveManager() : 0,
        );
    }

    /**
     * Solo se conservan valores válidos; el filtro de gerente se ignora para un gerente (contracts/rutas.md).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private function normalize(User $viewer, array $input): array
    {
        $filters = [];

        $phase = Phase::tryFrom((string) ($input['fase'] ?? ''));
        if ($phase !== null) {
            $filters['fase'] = $phase->value;
        }

        $manager = (string) ($input['gerente'] ?? '');
        if ($viewer->isSuperadmin() && preg_match('/^[a-f0-9]{24}$/', $manager) === 1) {
            $filters['gerente'] = $manager;
        }

        $status = ProjectStatus::tryFrom((string) ($input['estado'] ?? ''));
        if ($status !== null) {
            $filters['estado'] = $status->value;
        }

        return $filters;
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function conditions(array $filters, ?string $except = null): object
    {
        $fields = ['fase' => 'current_phase', 'gerente' => 'manager_id', 'estado' => 'status'];
        $conditions = [];

        foreach ($filters as $name => $value) {
            if ($name !== $except) {
                $conditions[$fields[$name]] = $value;
            }
        }

        return (object) $conditions;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function countBy(string $field, object $match): array
    {
        return [
            ['$match' => $match],
            ['$group' => ['_id' => $field, 'n' => ['$sum' => 1]]],
        ];
    }

    /**
     * @param  list<array{_id: mixed, n: int}>  $rows
     * @return array<string, int>
     */
    private function pairs(array $rows): array
    {
        $pairs = [];
        foreach ($rows as $row) {
            $pairs[(string) $row['_id']] = (int) $row['n'];
        }

        return $pairs;
    }

    /**
     * @param  array<string, int>  $pairs
     * @param  list<string>  $order
     * @return array<string, int>
     */
    private function ordered(array $pairs, array $order): array
    {
        $sorted = [];
        foreach ($order as $key) {
            if (isset($pairs[$key])) {
                $sorted[$key] = $pairs[$key];
            }
        }

        return $sorted;
    }

    /**
     * @param  array<string, int>  $pairs
     * @return array<string, int>
     */
    private function byCount(array $pairs): array
    {
        uksort($pairs, static fn (string $a, string $b): int => [$pairs[$b], $a] <=> [$pairs[$a], $b]);

        return $pairs;
    }

    private function projectsWithInactiveManager(): int
    {
        $inactive = User::query()->where('active', false)->get()
            ->map(fn (User $user): string => (string) $user->getKey())->all();

        return $inactive === [] ? 0 : Project::query()->whereIn('manager_id', $inactive)->count();
    }
}
