<?php

namespace App\Data;

use App\Enums\Phase;

/**
 * Consolidado gerencial del CMI del portafolio para el Superadmin (specs/005-cmi-basico/data-model.md).
 */
readonly class PortfolioScorecard
{
    /**
     * @param  array{green: int, amber: int, red: int}  $healthCounts
     * @param  list<array{phase: Phase, count: int}>  $byPhase
     * @param  list<array{manager_id: string, name: string, active: bool, count: int, critical: int, warning: int}>  $byManager
     * @param  list<ProjectScorecard>  $alertProjects
     * @param  list<ProjectScorecard>  $projects
     * @param  array{salud?: string, fase?: string}  $filters
     */
    public function __construct(
        public int $totalProjects,
        public array $healthCounts,
        public array $byPhase,
        public array $byManager,
        public array $alertProjects,
        public array $projects,
        public array $filters = [],
    ) {}
}
