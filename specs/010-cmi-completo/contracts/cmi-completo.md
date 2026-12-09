# Contrato de servicios y catálogo del CMI completo (Spec 010)

Servicios públicos, catálogo ampliado de widgets y contratos de exportación y personalización de la spec 010. Reutiliza y extiende sin romper los contratos de las specs 005 (`ProjectScorecardService`, `PortfolioScorecardService`, `CmiWidgetCatalog`, `ScorecardPolicy`) y 008 (`EarnedValueService`, `ChangeRequestService`, `RiskTrackingService`, `LessonLearnedService`).

## 1. Servicios públicos nuevos y ampliados

### `App\Services\KpiSettingsService`

| Operación | Efecto |
|---|---|
| `all(): array<string, KpiSetting>` | Devuelve la configuración vigente de los 13 KPIs del Balanced Scorecard (mezclando `kpi_settings` en MongoDB con los valores por defecto de `config/cmi.php`). |
| `operationalThresholds(): array{phase_days_warning: int, phase_days_critical: int, schedule_warning_days: int}` | Devuelve los umbrales operativos vigentes para `ProjectHealthEvaluator` (desde `kpi_settings` con `code = 'operational_health'` o respaldo en `config/cmi.php`). |
| `forCode(string $code): KpiSetting` | Devuelve la configuración vigente de un KPI por código; lanza excepción si el código no pertenece al catálogo maestro. |
| `evaluate(string $code, ?float $value): ?HealthStatus` | Evalúa el valor numérico frente a `green_threshold` y `amber_threshold` vigentes según `direction` (`higher_is_better` o `lower_is_better`). Devuelve `null` si `$value === null`. |
| `updateAll(array $payload, User $actor): array<string, KpiSetting>` | Valida coherencia de umbrales por dirección, persiste en `kpi_settings` y registra `kpi_settings.updated` en `audit_logs` con estado anterior y nuevo. |
| `resetDefaults(?string $code, User $actor): void` | Restaura uno o los 13 KPIs a los valores de fábrica en `config/cmi.php` y audita `kpi_settings.reset`. |

### `App\Services\SponsorSatisfactionService` y `App\Services\TeamTrainingService`

| Servicio / Operación | Efecto |
|---|---|
| `SponsorSatisfactionService::forProject(Project $project, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Collection` | Lista evaluaciones de satisfacción del sponsor ordenadas por `evaluated_on DESC`. |
| `SponsorSatisfactionService::record(Project $project, Stakeholder $stakeholder, array $data, User $actor): SponsorSatisfaction` | Verifica proyecto activo y que `$stakeholder` sea activo del proyecto, persiste `score (1..5)`, `evaluated_on`, `context`, `comment` y audita `sponsor_satisfaction.created`. |
| `SponsorSatisfactionService::delete(SponsorSatisfaction $record, User $actor): void` | Verifica proyecto activo, elimina el registro y audita `sponsor_satisfaction.deleted`. |
| `TeamTrainingService::forProject(Project $project, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Collection` | Lista registros de capacitación del proyecto ordenados por `trained_on DESC`. |
| `TeamTrainingService::record(Project $project, TeamMember $member, array $data, User $actor): TrainingRecord` | Verifica proyecto activo y que `$member` pertenezca al proyecto, persiste `topic`, `hours`, `trained_on`, `notes` y audita `training_record.created`. |
| `TeamTrainingService::delete(TrainingRecord $record, User $actor): void` | Verifica proyecto activo, elimina el registro y audita `training_record.deleted`. |

### `App\Services\BalancedScorecardService`

| Operación | Efecto |
|---|---|
| `forProject(Project $project, array $filters = []): BalancedScorecardReport` | Construye el CMI completo del proyecto: reutiliza `ProjectScorecardService` (Spec 005), `EarnedValueService` (Spec 008), `DeliveryService`, `IncidentService`, `ExecutionProgress` (Spec 007), `BaselineService`, `TeamMember` (Spec 006), `ChangeRequestService`, `RiskTrackingService`, `LessonLearnedService` (Spec 008), `SponsorSatisfactionService`, `TeamTrainingService` y `KpiSettingsService`. Aplica `corte` (`cutOffDate`), `desde`, `hasta` y `perspectiva`. Calcula los 13 `KpiMetric` con sus series `trend[]` y el puntaje compuesto `healthScore` (`0.0..100.0`). |
| `recordSnapshot(Project $project, CarbonInterface $cutOffDate, ?string $note, User $actor): KpiSnapshot` | Verifica proyecto activo, calcula el CMI a la fecha de corte, guarda el documento en `kpi_snapshots` y audita `kpi_snapshot.created`. |
| `snapshotsFor(Project $project): Collection` | Lista cortes históricos consolidados en `kpi_snapshots` ordenados por `cut_off_date DESC, created_at DESC`. |

### `App\Services\PortfolioBscService`

| Operación | Efecto |
|---|---|
| `build(array $filters = []): PortfolioBscReport` | Construye el CMI completo del portafolio reutilizando `PortfolioScorecardService` (Spec 005) y cargando colecciones en bloque (sin N+1). Aplica filtros `salud`, `fase`, `gerente`, `corte` y `orden` (`best_first` o `critical_first`). Devuelve ranking determinista, presupuesto total planificado frente a ejecutado y consolidado de las 4 perspectivas. |

### `App\Services\DashboardLayoutService`

| Operación | Efecto |
|---|---|
| `resolve(User $user, string $scope, ?string $savedViewId = null): array{widgets: list<ResolvedWidget>, saved_views: list<array<string, mixed>>, active_view_id: ?string, active_filters: array<string, string>, mandatory_ids: list<string>}` | Resuelve el tablero final combinando `CmiWidgetCatalog`, `dashboard_defaults` del rol y `user.dashboard_preferences[$scope]` (o la vista guardada indicada), garantizando siempre visibles todos los `mandatory_widget_ids`. |
| `saveUserLayout(User $user, string $scope, array $items): void` | Valida que todos los IDs existan, rechaza la ocultación de cualquier widget en `mandatory_widget_ids`, persiste en `users.dashboard_preferences` y audita `dashboard_preferences.updated`. |
| `resetUserLayout(User $user, string $scope): void` | Restablece el diseño activo del usuario al diseño por defecto de su rol y audita `dashboard_preferences.reset`. |
| `saveUserView(User $user, string $scope, string $name, array $filters, array $items): array<string, mixed>` | Guarda una vista personalizada (máx. 10 por alcance, nombre único por alcance) con filtros y distribución, y audita `dashboard_view.saved`. |
| `deleteUserView(User $user, string $scope, string $viewId): void` | Elimina la vista guardada por ID y audita `dashboard_view.deleted`. |
| `defaultFor(string $scope, UserRole $role): DashboardDefault` | Devuelve el diseño por defecto vigente para `(scope, role)` (de MongoDB o fallback del catálogo). |
| `saveRoleDefault(string $scope, UserRole $role, array $items, array $mandatoryIds, User $actor): DashboardDefault` | Exclusivo Superadmin: guarda orden, visibilidad inicial, tamaño e IDs obligatorios para `(scope, role)` y audita `dashboard_default.updated`. |

### `App\Services\ScorecardExportService`

| Operación | Efecto |
|---|---|
| `projectPdf(Project $project, array $filters, User $actor): Response` | Genera PDF A4 horizontal desde `BalancedScorecardService::forProject()` y `DashboardLayoutService::resolve()` respetando los filtros, fecha de corte y bloques visibles. Registra `scorecard.exported` en auditoría. |
| `projectExcel(Project $project, array $filters, User $actor): BinaryFileResponse` | Genera libro `.xlsx` (hojas "Resumen y KPIs" y "Tendencias históricas") vía `openspout/openspout` desde los mismos datos de pantalla. Registra `scorecard.exported` en auditoría. |
| `portfolioPdf(array $filters, User $actor): Response` | Genera PDF A4 horizontal del portafolio desde `PortfolioBscService::build()` y `DashboardLayoutService::resolve()` respetando filtros y visibilidad. Registra `scorecard.exported`. |
| `portfolioExcel(array $filters, User $actor): BinaryFileResponse` | Genera libro `.xlsx` (hojas "Resumen y perspectivas", "Ranking de salud" y "Presupuesto por proyecto") desde los mismos datos de pantalla. Registra `scorecard.exported`. |

---

## 2. Catálogo ampliado de widgets (`CmiWidgetCatalog`)

Se conservan intactos todos los IDs de la spec 005 para compatibilidad y se incorporan los bloques del Balanced Scorecard completo:

### Alcance `project` (12 bloques)

| ID | Origen | Título | Tamaño por defecto | Componente Blade |
|---|---|---|---|---|
| `project_health` | Spec 005 | Salud general | 1 | `cmi.widgets.project-health` |
| `project_phase` | Spec 005 | Fase actual | 1 | `cmi.widgets.project-phase` |
| `project_phase_days` | Spec 005 | Tiempo en fase actual | 1 | `cmi.widgets.project-phase-days` |
| `project_deliverables_summary` | Spec 005 | Entregables de la fase | 1 | `cmi.widgets.project-deliverables-summary` |
| `bsc_financial` | **Spec 010** | Perspectiva financiera | 2 | `cmi.widgets.bsc-perspective` |
| `bsc_client_stakeholders` | **Spec 010** | Perspectiva de cliente e interesados | 2 | `cmi.widgets.bsc-perspective` |
| `bsc_internal_processes` | **Spec 010** | Perspectiva de procesos internos | 2 | `cmi.widgets.bsc-perspective` |
| `bsc_learning_growth` | **Spec 010** | Perspectiva de aprendizaje y crecimiento | 2 | `cmi.widgets.bsc-perspective` |
| `bsc_trends` | **Spec 010** | Tendencias históricas de KPIs | 4 | `cmi.widgets.bsc-trends` |
| `bsc_measurements_capture` | **Spec 010** | Satisfacción del sponsor y capacitación | 4 | `cmi.widgets.bsc-measurements-capture` |
| `project_deliverables_chart` | Spec 005 | Avance de entregables | 2 | `cmi.widgets.project-deliverables-chart` |
| `project_pending_deliverables` | Spec 005 | Entregables pendientes | 2 | `cmi.widgets.project-pending-deliverables` |

### Alcance `portfolio` (8 bloques)

| ID | Origen | Título | Tamaño por defecto | Componente Blade |
|---|---|---|---|---|
| `portfolio_summary_kpis` | Spec 005 | Resumen de salud del portafolio | 4 | `cmi.widgets.portfolio-summary-kpis` |
| `portfolio_bsc_overview` | **Spec 010** | Indicadores generales del portafolio (4 perspectivas) | 4 | `cmi.widgets.portfolio-bsc-overview` |
| `portfolio_health_ranking` | **Spec 010** | Ranking de salud de los proyectos | 4 | `cmi.widgets.portfolio-health-ranking` |
| `portfolio_budget_execution` | **Spec 010** | Presupuesto planificado frente a ejecutado | 4 | `cmi.widgets.portfolio-budget-execution` |
| `portfolio_alerts` | Spec 005 | Proyectos con alertas | 4 | `cmi.widgets.portfolio-alerts` |
| `portfolio_by_phase` | Spec 005 | Distribución por fase | 2 | `cmi.widgets.portfolio-by-phase` |
| `portfolio_by_manager` | Spec 005 | Distribución por gerente | 2 | `cmi.widgets.portfolio-by-manager` |
| `portfolio_projects_table` | Spec 005 | Detalle de proyectos del portafolio | 4 | `cmi.widgets.portfolio-projects-table` |
