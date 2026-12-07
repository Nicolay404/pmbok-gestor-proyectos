# Contrato de servicios y catálogo de widgets del CMI

**Spec**: `specs/005-cmi-basico/spec.md`
**Consumidores**: Spec 005 y Spec 010 (CMI completo y personalización).

## 1. Configuración de umbrales por defecto (`src/config/cmi.php`)

```php
return [
    'thresholds' => [
        'phase_days_warning' => 15,
        'phase_days_critical' => 30,
        'schedule_warning_days' => 7,
    ],
];
```

## 2. `App\Services\ProjectHealthEvaluator`

```php
public function daysInCurrentPhase(Project $project, ?CarbonInterface $asOf = null): array;
// Retorna ['entered_at' => Carbon, 'days' => int]

public function evaluate(Project $project, ?User $manager = null, ?CarbonInterface $asOf = null): array;
// Retorna ['health' => HealthStatus, 'alerts' => list<HealthAlert>, 'entered_at' => Carbon, 'days' => int]
```

## 3. `App\Services\ProjectScorecardService`

```php
public function forProject(
    Project $project,
    ?User $manager = null,
    ?ProjectStatusSetting $statusSetting = null,
    ?CarbonInterface $asOf = null,
): ProjectScorecard;
```

## 4. `App\Services\PortfolioScorecardService`

```php
/**
 * @param  array{salud?: string|null, fase?: string|null}  $filters
 */
public function build(array $filters = [], ?CarbonInterface $asOf = null): PortfolioScorecard;

/**
 * Resumen de cuadros de mando para un gerente (exclusivamente sus proyectos asignados).
 *
 * @return list<ProjectScorecard>
 */
public function forManager(User $manager, ?CarbonInterface $asOf = null): array;
```

## 5. `App\Services\CmiWidgetCatalog`

```php
/**
 * @return list<CmiWidgetDefinition>
 */
public function forProject(): array;

/**
 * @return list<CmiWidgetDefinition>
 */
public function forPortfolio(): array;
```

### Catálogo inicial declarado

**Alcance `project`:**
1. `project_health` (`span: 1`) -> `cmi.widgets.project-health`
2. `project_phase` (`span: 1`) -> `cmi.widgets.project-phase`
3. `project_phase_days` (`span: 1`) -> `cmi.widgets.project-phase-days`
4. `project_deliverables_summary` (`span: 1`) -> `cmi.widgets.project-deliverables-summary`
5. `project_deliverables_chart` (`span: 2`) -> `cmi.widgets.project-deliverables-chart`
6. `project_pending_deliverables` (`span: 2`) -> `cmi.widgets.project-pending-deliverables`

**Alcance `portfolio`:**
1. `portfolio_summary_kpis` (`span: 4`) -> `cmi.widgets.portfolio-summary-kpis`
2. `portfolio_alerts` (`span: 4`) -> `cmi.widgets.portfolio-alerts`
3. `portfolio_by_phase` (`span: 2`) -> `cmi.widgets.portfolio-by-phase`
4. `portfolio_by_manager` (`span: 2`) -> `cmi.widgets.portfolio-by-manager`
5. `portfolio_projects_table` (`span: 4`) -> `cmi.widgets.portfolio-projects-table`
