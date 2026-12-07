<?php

namespace App\Data;

use App\Models\Project;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Resultado del portafolio: página de proyectos, contadores por opción de filtro y filtros válidos aplicados.
 */
final readonly class PortfolioResult
{
    /**
     * @param  LengthAwarePaginator<int, Project>  $projects
     * @param  array{phase: array<string, int>, manager: array<string, int>, status: array<string, int>}  $counts
     * @param  array<string, string>  $filters
     * @param  Collection<string, User>  $managers
     */
    public function __construct(
        public LengthAwarePaginator $projects,
        public array $counts,
        public array $filters,
        public Collection $managers,
        public int $projectsWithInactiveManager,
    ) {}
}
