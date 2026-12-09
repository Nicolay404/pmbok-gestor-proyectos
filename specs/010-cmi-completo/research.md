# Investigación técnica: CMI completo (Balanced Scorecard)

**Spec**: `specs/010-cmi-completo/spec.md` | **Rama**: `010-cmi-completo` | **Fecha**: 2026-12-09

## R1. Auditoría de dependencias integradas en `main` y reutilización exacta

Antes de diseñar la spec 010 se inspeccionó el código integrado en `origin/main` (`655eb8b`, specs 001 a 009):

| Origen | Servicios y modelos reutilizados | Qué aporta a la spec 010 | Brechas detectadas y cómo se resuelven |
|---|---|---|---|
| Spec 005 (`005-cmi-basico`) | `ProjectScorecardService`, `PortfolioScorecardService`, `ProjectHealthEvaluator`, `CmiWidgetCatalog`, `ScorecardPolicy`, `config/cmi.php`, `resources/js/cmi-charts.js` | Semáforo operativo base, fase actual, días en fase, entregables de fase, distribución por fase y gerente, alertas, catálogo base de 6 widgets de proyecto y 5 de portafolio, `chart.js` v4 | `CmiWidgetCatalog` tiene orden fijo y sin perspectiva ni obligatoriedad; la spec 010 amplía el catálogo con los nuevos bloques del BSC y añade resolución dinámica por preferencias y diseño por rol sin romper los IDs existentes. `ProjectHealthEvaluator` lee `config/cmi.php`; la spec 010 le pasa los umbrales vigentes desde `KpiSettingsService` manteniendo `config/cmi.php` como respaldo. |
| Spec 006 (`006-fase-planificacion`) | `ProjectPlan`, `PlanBaseline`, `BaselineService`, `TeamMember` (`joined_on`, `left_on`), `TeamService` | Actividades con `is_milestone`, línea base de costo (`total_cents`) y cronograma, fechas `joined_on` y `left_on` para calcular rotación del equipo | Ninguna brecha: `TeamMember` ya incluye `joined_on` y `left_on` exactos según ADR-002 D2. |
| Spec 007 (`007-fase-ejecucion`) | `DeliveryService::items()`, `ExecutionProgress::forProject()`, `IncidentService::forProject()` y `unresolvedCount()` | Entregables derivados y su estado (`DeliveryStatus::Accepted`), historial de rechazos del cliente (`history[].kind === 'rejected'`), avance real por actividad (`activities[id].progress`), costos reales (`totals.actual_cost_cents`), incidentes abiertos y resueltos | **Brecha 1:** `DeliveryItem` no capturó satisfacción del sponsor (1 a 5) como sugería ADR-002 D2. **Resolución:** la spec 010 crea `sponsor_satisfactions` (`SponsorSatisfaction`) propia sin tocar Spec 007. **Brecha 2:** `Incident` no tiene campo `client_related`. **Resolución:** el KPI `client_incidents` mide los incidentes sin resolver vía `IncidentService::unresolvedCount()` y muestra como contexto resueltos y rechazos de entregables por cliente, sin modificar el modelo `Incident`. |
| Spec 008 (`008-seguimiento-control`) | `EarnedValueService` (`calculate`, `snapshotsFor`), `EvmSnapshot`, `ChangeRequestService` (`countsFor`, `forProject`), `RiskTrackingService::summaryFor()`, `LessonLearnedService::forProject()` | BAC, PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC y cortes `evm_snapshots`; conteo de cambios `approved`, `rejected`, `pending`; `high_open` de riesgos; listado y fechas de lecciones aprendidas | `EarnedValueService::evaluateIndex()` usa umbrales fijos de `config('monitoring.evm_thresholds')`. En la spec 010, el evaluador de KPIs (`KpiThresholdEvaluator`) aplica los umbrales configurados por el Superadmin en `kpi_settings` (cuyo valor por defecto es idéntico: `0.95` y `0.85`). |
| Spec 009 (`009-fase-cierre`) | `ProjectStatus::Closed` (solo lectura) | Los proyectos cerrados conservan todos sus registros consultables y participan en el ranking y presupuesto del portafolio | Las capturas de satisfacción, capacitación y cortes manuales verifican `$project->status->allowsWork()` (igual que specs 007 y 008). |

## R2. Precisión matemática y casos límite de los 13 indicadores

Todos los cálculos monetarios operan en enteros de centavos (`*_cents`) y solo convierten a decimal al formatear o dividir razones:

1. **`cpi`:** `$evm?->cpi` (`round($evCents / $acCents, 4)` cuando `$acCents > 0`, `null` en caso contrario). Formato visible: `0.00`.
2. **`budget_deviation` (CV%):** cuando `$evm !== null && $evm->evCents > 0`, `round(($evm->cvCents / $evm->evCents) * 100, 2)`. Auxiliar: `$evm->cvCents` formateado en moneda. `null` si `$evm === null || $evm->evCents === 0`.
3. **`eac_vs_bac`:** cuando `$evm !== null && $evm->bacCents > 0 && $evm->eacCents !== null`, `round(($evm->eacCents / $evm->bacCents) * 100, 2)`. Auxiliares: `EAC`, `BAC` y `VAC` en moneda. `null` si `$evm === null || $evm->bacCents === 0 || $evm->eacCents === null`.
4. **`accepted_deliverables`:** con `$items = $deliveryService->items($project)`, `$total = count($items)`. Si `$total === 0`, devuelve `null`. Si `$total > 0`, `$accepted = count(status === DeliveryStatus::Accepted)`, valor = `round(($accepted / $total) * 100, 2)`, auxiliar `"{$accepted} de {$total}"`.
5. **`sponsor_satisfaction`:** promedio de `score` en `sponsor_satisfactions` del proyecto (filtrando `evaluated_on` dentro de `[from, to]` cuando se aplique rango de fechas). Si el conteo es `0`, devuelve `null`. Si `> 0`, `round($sum / $count, 2)` en escala `1.00..5.00`, auxiliar `"{$count} evaluación(es)"`.
6. **`client_incidents`:** conteo entero de incidentes sin resolver (`open` + `resolving`) hasta la fecha de corte (`reported_on <= cutOff` y (`resolved_on === null || resolved_on > cutOff`)). Auxiliares: incidentes resueltos y rechazos de entregables por el cliente (`history[].kind === 'rejected'`). Siempre devuelve un entero `>= 0`.
7. **`spi`:** `$evm?->spi` (`round($evCents / $pvCents, 4)` cuando `$pvCents > 0`, `null` en caso contrario). Formato visible: `0.00`.
8. **`milestones_completed`:** extrae las actividades con `is_milestone === true` desde `BaselineService::current($project, BaselineKind::Schedule)` (o `ProjectPlan.activities` si aún no hay línea base congelada). Un hito se marca cumplido si `$progress['activities'][$id]['tasks_count'] > 0 && $progress['activities'][$id]['progress'] >= 100.0`. Si `$totalMilestones === 0`, devuelve `null`; si no, `round(($completed / $totalMilestones) * 100, 2)`, auxiliar `"{$completed} de {$totalMilestones}"`.
9. **`changes_ratio`:** lee `ChangeRequestService::countsFor($project)` (`approved`, `rejected`, `pending`, `total`). Valor numérico evaluado por semáforo: `approved` (entero `>= 0`, dirección `<=`, vigila estabilidad de líneas base). Auxiliares: `approved`, `rejected`, `pending` y tasa de aprobación `($decided > 0 ? round(($approved / $decided) * 100, 1) : null)`.
10. **`high_open_risks`:** lee `RiskTrackingService::summaryFor($project)['high_open']` (entero `>= 0`). Auxiliar: total de riesgos revisados y materializados.
11. **`lessons_learned`:** lee `LessonLearnedService::forProject($project)` filtrando `recorded_on <= cutOff` (entero `>= 0`).
12. **`team_training`:** suma `hours` de `training_records` del proyecto (con `trained_on <= cutOff` y dentro del rango si aplica) dividido por cantidad de miembros activos a la fecha de corte (`joined_on <= cutOff` y (`left_on === null || left_on > cutOff`)). Si `activeMembers === 0`, devuelve `null`; si no, `round($totalHours / $activeMembers, 2)`, auxiliares: total de horas y miembros capacitados.
13. **`team_rotation`:** para el período `[periodStart, cutOff]` (por defecto desde la primera `joined_on` o `planned_start` del proyecto hasta `cutOff`):
    - `leavers` = miembros con `left_on` dentro de `[periodStart, cutOff]`.
    - `activeStart` = miembros con `joined_on <= periodStart` y (`left_on === null || left_on >= periodStart`).
    - `activeEnd` = miembros con `joined_on <= cutOff` y (`left_on === null || left_on > cutOff`).
    - `avgHeadcount = ($activeStart + $activeEnd) / 2.0`. Si `$avgHeadcount === 0.0` y hubo miembros en el período (`totalInPeriod > 0`), se usa `(float) $totalInPeriod` como denominador de respaldo; si no existen miembros registrados en el proyecto, devuelve `null`.
    - Fórmula: `round(($leavers / $avgHeadcount) * 100, 2)`.

## R3. Estrategia de tendencias históricas

- **Fuente primaria para KPIs EVM (`cpi`, `budget_deviation`, `eac_vs_bac`, `spi`):** combina los cortes guardados en `evm_snapshots` (Spec 008) con los cortes consolidados de `kpi_snapshots` (Spec 010), deduplicando por fecha (`cut_off_date`, tomando el registro más reciente del día) y ordenando cronológicamente de más antiguo a más reciente.
- **Fuente para los otros 9 KPIs:** utiliza `kpi_snapshots` (donde cada corte guarda el mapa `metrics[kpi_code] => value|null`) y, cuando un proyecto tiene registros fechados pero pocos cortes en `kpi_snapshots`, añade un punto final en tiempo real correspondiente a la fecha de corte consultada para que la curva siempre termine en el valor actual visible en la tarjeta.
- **Captura de cortes:**
  - Botón "Registrar corte del CMI" en el CMI de proyecto (para proyectos activos, autorizado por `ScorecardPolicy::recordSnapshot`).
  - Los datos semilla de demostración poblarán al menos 3 cortes históricos en `kpi_snapshots` para los proyectos avanzados para que las tendencias sean visibles de inmediato.
- **Visualización:** ampliación de `src/resources/js/cmi-charts.js` con `LineController`, `LineElement` y `PointElement` de `chart.js` v4 (ADR-005), respetando `prefers-reduced-motion`, con `<canvas role="img" aria-label="...">` y una tabla HTML accesible plegable o contigua con las fechas y valores exactos.

## R4. Ranking de salud y presupuesto del portafolio

- **Índice compuesto de salud (0 a 100 puntos):**
  - Puntos por estado: `HealthStatus::Green => 100`, `HealthStatus::Amber => 50`, `HealthStatus::Red => 0`.
  - Conjunto evaluable por proyecto: `[salud_operativa_spec_005, ...semáforos_no_nulos_de_los_13_KPIs]`.
  - Puntaje = `round(array_sum($scores) / count($scores), 1)`.
  - Garantía: todo proyecto tiene al menos `salud_operativa_spec_005`, por lo que el puntaje siempre está definido en `[0.0, 100.0]`.
  - Orden por defecto (`best_first`): puntaje DESC, severidad general ASC (`green` antes que `amber` antes que `red`), conteo de KPIs rojos ASC, nombre del proyecto ASC. Orden alternativo (`critical_first`): puntaje ASC, severidad general DESC (`red` primero), conteo de KPIs rojos DESC, nombre ASC.
- **Presupuesto planificado frente a ejecutado del portafolio:**
  - Para cada proyecto del conjunto filtrado:
    1. Si existe línea base de costo congelada (`PlanBaseline` `kind = cost`), `planned_cents = snapshot.total_cents`, `budget_source = 'baseline'`.
    2. Si no, si existe `ProjectPlan` con `budget_lines`, `planned_cents = sum(amount_cents)`, `budget_source = 'plan'`.
    3. Si no, si existe `ProjectCharter` con `preliminary_budget_cents`, `planned_cents = preliminary_budget_cents`, `budget_source = 'charter'`.
    4. Si ninguno existe, `planned_cents = 0`, `budget_source = 'none'`.
  - `executed_cents`: suma de `WorkLog.amount_cents` del proyecto hasta la fecha de corte (`worked_on <= cutOff`).
  - Totales cargados en bloque por colección (`PlanBaseline`, `ProjectPlan`, `ProjectCharter`, `WorkLog`, `EvmSnapshot`, `DeliveryItem`, `Incident`, `Risk`, `ChangeRequest`, `LessonLearned`, `TeamMember`, `SponsorSatisfaction`, `TrainingRecord`) agrupados en memoria por `project_id` para evitar consultas N+1.

## R5. Exportación a PDF y Excel sin divergencia con pantalla

- **Arquitectura de fuente única:** tanto `ProjectScorecardController@show` como `ProjectScorecardExportController@pdf` y `@excel` invocan exactamente el mismo método `BalancedScorecardService::forProject($project, $filters, $user)` (y `PortfolioBscService::build($filters, $user)` para portafolio).
- **Motor PDF:** `barryvdh/laravel-dompdf` (`^3.1`) renderizando `resources/views/exports/cmi/project-pdf.blade.php` y `portfolio-pdf.blade.php` en tamaño A4 horizontal (`landscape`) para dar holgura a las tablas de KPIs, metas, umbrales y ranking. Usa CSS inline compatible con Dompdf sin imágenes rasterizadas (cero dependencia de `ext-gd`).
- **Motor Excel:** `openspout/openspout` (`^4.28`) generando un archivo temporal en memoria/disco temporal servido con `response()->download(...)->deleteFileAfterSend(true)` con MIME `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`.
  - **Libro de proyecto (`.xlsx`):** Hoja 1 "Resumen y KPIs" (metadatos, filtros, fecha de corte, tabla de los 13 KPIs visibles agrupados por perspectiva con fórmula, valor, meta, umbrales y semáforo), Hoja 2 "Tendencias históricas" (serie cronológica por fecha de corte).
  - **Libro de portafolio (`.xlsx`):** Hoja 1 "Resumen y perspectivas" (metadatos, filtros, consolidado BSC, presupuesto planificado vs. ejecutado), Hoja 2 "Ranking de salud" (todos los proyectos filtrados con posición, puntaje, semáforo, V/A/R, CPI, SPI), Hoja 3 "Presupuesto por proyecto" (planificado, origen, ejecutado, `%` ejecución y saldo).

## R6. Personalización de tableros, diseños por rol y accesibilidad WCAG 2.2 AA

- **Resolución de layout (`DashboardLayoutService::resolve(User $user, string $scope)`):**
  1. Carga el catálogo base de widgets para `$scope` (`project` o `portfolio`) desde `CmiWidgetCatalog`.
  2. Aplica el diseño predeterminado del rol (`dashboard_defaults` para `(scope, user.role)`) que define orden por defecto, visibilidad inicial, tamaño en columnas (`1`, `2`, `4`) y `mandatory_widget_ids`.
  3. Aplica las preferencias del usuario (`user.dashboard_preferences[$scope]`), o la vista guardada seleccionada (`?vista=<id>`), respetando los límites:
     - Cualquier widget cuyo `id` esté en `mandatory_widget_ids` se fuerza a `visible = true` y `locked = true`.
     - Si un widget nuevo u obligatorio no existía en la preferencia guardada del usuario, se añade al final visible con su tamaño por defecto.
     - Se descartan IDs inexistentes (protección contra manipulación de peticiones).
- **Interacción accesible (WCAG 2.2 AA, criterio 2.5.7 "Movimientos de arrastre"):**
  - Módulo JS liviano (`src/resources/js/cmi-personalization.js`, sin librerías externas) que soporta reordenamiento por botones "Mover antes" / "Mover después" (operables 100 % con `Tab` y `Enter`/`Space`), cambio de tamaño (`1`, `2`, `4` columnas) y alternancia de visibilidad con `<input type="checkbox">` (deshabilitado con texto "(Obligatorio)" si está fijado por el Superadmin).
  - Además soporta arrastre opcional progresivo con puntero (`draggable`) que llama exactamente la misma lógica de reordenamiento.
  - Todo cambio en el orden actualiza una región `<div role="status" aria-live="polite" class="sr-only">` anunciando la nueva posición (por ejemplo, `"Perspectiva financiera movida a la posición 1 de 10"`).
  - Los formularios de guardado de diseño, guardado de vista y restablecimiento funcionan mediante peticiones HTTP estándar (`PUT`/`POST`/`DELETE` con CSRF), degradando limpiamente sin depender de SPA.

## R7. Seguridad, validación y auditoría

- **Políticas:** se amplía `ScorecardPolicy` con habilidades explícitas:
  - `configureKpis(User $user)` y `configureDefaults(User $user)` -> solo Superadmin activo.
  - `exportPortfolio(User $user)` -> solo Superadmin activo.
  - `exportProject(User $user, Project $project)` -> delega en `ProjectPolicy::view`.
  - `recordMeasurements(User $user, Project $project)` -> gerente asignado (o según política del proyecto activo) con `$project->status->allowsWork()`.
  - `personalize(User $user, string $scope)` -> cualquier usuario activo para `project`; solo Superadmin activo para `portfolio`.
- **Eventos de auditoría (`AuditLogger`):**
  - `kpi_settings.updated`, `kpi_settings.reset`
  - `dashboard_default.updated`
  - `sponsor_satisfaction.created`, `sponsor_satisfaction.deleted`
  - `training_record.created`, `training_record.deleted`
  - `kpi_snapshot.created`
  - `scorecard.exported` (formato `pdf`/`xlsx`, alcance `project`/`portfolio`, proyecto si aplica, filtros)
  - `dashboard_preferences.updated`, `dashboard_preferences.reset`, `dashboard_view.saved`, `dashboard_view.deleted`

## R8. Estrategia de pruebas y cobertura (>= 80 %)

- **TDD estricto:** cada fase en `tasks.md` escribe pruebas Pest unitarias y de integración antes de implementar servicios, controladores y vistas.
- **Pruebas numéricas deterministas:** verificación exacta de los 13 KPIs (incluidos casos límite de división por cero, cambios de umbrales en bordes exactos, rotación con altas/bajas en el período y ranking con empates).
- **Pruebas de exportación reales:** descarga HTTP de PDF (verificando estado 200, `Content-Type: application/pdf`, bytes mágicos `%PDF-`) y de Excel `.xlsx` (leyendo el archivo descargado con `OpenSpout\Reader\XLSX\Reader` y validando que cada celda coincide con el DTO mostrado en pantalla y con los filtros aplicados).
- **Pruebas de matriz de autorización y aislamiento:** cobertura completa de Superadmin, Administrador asignado, Administrador ajeno (403), usuario inactivo y proyecto cerrado (solo lectura).
- **Objetivo de cobertura:** >= 80 % en todos los servicios y políticas nuevas (verificado con `composer test:coverage` en la Fase 2).
