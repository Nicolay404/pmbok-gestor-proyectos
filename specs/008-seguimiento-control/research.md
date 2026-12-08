# Research: Seguimiento, control y cambios (Spec 008)

## R1. Fórmulas exactas de Valor Ganado (EVM) y fecha de corte

- **Decision**: Implementar en `App\Services\EarnedValueService` los cálculos sobre enteros de centavos de dólar (`int`) para los montos (`BAC`, `PV`, `EV`, `AC`, `CV`, `SV`, `EAC`, `ETC`, `VAC`) y flotantes redondeados a 2 o 4 decimales en presentación (`CPI`, `SPI`), evitando errores de coma flotante en sumatorias monetarias.
  - `BAC`: suma de `amount_cents` de las partidas de la línea base de costo vigente (`PlanBaseline` con `kind = cost`, mayor `version`).
  - `PV` a `cutOffDate`: para cada actividad de la línea base de cronograma vigente con presupuesto `BAC_act`:
    - Si `cutOffDate < start`: `plannedRatio = 0.0`.
    - Si `cutOffDate >= end` (incluye hitos con `start == end` cuando `cutOffDate >= start`): `plannedRatio = 1.0`.
    - En caso intermedio (`start <= cutOffDate < end`): `totalDays = start->diffInDays(end) + 1`, `elapsedDays = start->diffInDays(cutOffDate) + 1`, `plannedRatio = elapsedDays / totalDays`.
    - `PV_act = (int) round($bacAct * $plannedRatio)`. `PV = sum(PV_act)`.
  - `EV`: para cada actividad con presupuesto `BAC_act`, se obtiene el promedio real de avance de sus tareas vinculadas (`ExecutionProgress::forProject($project)['activities'][$activityId]['progress'] ?? 0.0`) y se calcula `EV_act = (int) round($bacAct * ($progress / 100.0))`. `EV = sum(EV_act)`.
  - `AC` a `cutOffDate`: suma de `WorkLog::amount_cents` del proyecto con `worked_on <= $cutOffDate->endOfDay()`, agrupado por tarea y actividad para el desglose, incluyendo los registros de tareas sin actividad vinculada en `unlinkedActualCostCents` y en el total `AC`.
  - Derivados:
    - `CV = EV - AC`
    - `SV = EV - PV`
    - `CPI = AC > 0 ? round($ev / $ac, 4) : null`
    - `SPI = PV > 0 ? round($ev / $pv, 4) : null`
    - `EAC = ($cpi !== null && $cpi > 0.0) ? (int) round($bac / $cpi) : null`
    - `ETC = $eac !== null ? $eac - $ac : null`
    - `VAC = $eac !== null ? $bac - $eac : null`
- **Rationale**: Sigue exactamente el estándar PMBOK 7 (dominio Medición), cumple la regla 3 de `specs/006-fase-planificacion/contracts/planificacion-y-motor.md` (unión de partidas y cronograma por `activity_id`) y respeta `specs/007-fase-ejecucion/contracts/ejecucion-y-motor.md` (uso de `ExecutionProgress` y tratamiento de tareas sin vínculo como costo real sin actividad). Al usar centavos se garantiza precisión exacta frente a pruebas con casos numéricos conocidos.
- **Alternatives considered**:
  - Usar `AC` acumulado total sin filtrar por `worked_on`: descartado porque el enunciado exige calcular EVM en una **fecha de corte** específica.
  - Usar `float` para montos monetarios: descartado porque todo el proyecto (`CharterData`, `BudgetService`, `WorkLog`) almacena montos en `amount_cents` (`int`).

## R2. Umbrales predeterminados de semáforos EVM

- **Decision**: Centralizar los umbrales de desempeño EVM en `src/config/monitoring.php`:
  - `green_min = 0.95` (Verde: "En curso")
  - `amber_min = 0.85` (Ámbar: "En riesgo" si `0.85 <= índice < 0.95`; Rojo: "Crítico" si `< 0.85`)
  - Estado `null` ("Sin datos") cuando `CPI` o `SPI` es `null`.
  - Salud EVM general = el estado de mayor severidad entre `cpiStatus` y `spiStatus` que no sean `null` (o `null` si ambos son `null`).
- **Rationale**: Coherente con `ADR-005` (`config/cmi.php`), reutiliza `App\Enums\HealthStatus` y las insignias accesibles de la spec 005, y permite que la spec 010 (CMI completo) lea umbrales configurables por el Superadmin manteniendo estos valores como respaldo por defecto.
- **Alternatives considered**:
  - Quemar umbrales dentro de las vistas Blade: descartado por violar MVC y dificultar la reutilización en spec 010.

## R3. Solicitudes de cambio, aplicación atómica y versionado `n + 1` (ADR-006)

- **Decision**: Implementar `BaselineService::applyApprovedChange(Project $project, BaselineKind $kind, array $changes, string $changeRequestId, User $by): PlanBaseline` respetando la firma documentada en la spec 006:
  - Se extrae la validación y transformación de mutaciones a `App\Services\Monitoring\BaselineChangeApplier`, soportando:
    - `scope`: `add_item`, `update_item`, `update_statement` (validando `DevelopmentApproach::allowsKind()` y `ScopeTree`).
    - `schedule`: `add_activity`, `update_activity` (validando `ScheduleRules::validate()` y reordenando por fecha de inicio).
    - `cost`: `add_line`, `update_line` (validando existencia de `activity_id` y `amount_cents > 0`).
  - Se ejecuta una validación previa (*dry-run*) al crear la solicitud de cambio y nuevamente al aprobarla, antes de tocar la base de datos.
  - Al aprobar, para cada `BaselineKind` afectado (en orden `scope`, `schedule`, `cost`), `BaselineService::applyApprovedChange()` actualiza `project_plans` mediante `applyAtomicUpdate(['version' => $plan->version, 'status' => PlanStatus::Frozen->value], ['$set' => ..., '$inc' => ['version' => 1]])`, crea el documento `PlanBaseline` con `version = $currentVersion + 1` y `source.type = 'change_request'` (con enlace a `change_request_id`, código, título, aprobador y fecha), y escribe en `AuditLogger` (`baseline.version_created`).
- **Rationale**: Cumple al pie de la letra ADR-006 y la Constitución III sin transacciones multi-documento y sin editar nunca los documentos previos de `plan_baselines`.
- **Alternatives considered**:
  - Editar solo texto libre en la solicitud de cambio sin reflejar cambios en `plan_baselines`: descartado porque el criterio de aceptación exige que una solicitud aprobada genere una nueva versión real de la línea base y actualice los cálculos posteriores de EVM.

## R4. Flujo de aprobación de solicitudes de cambio (ADR-002 D1)

- **Decision**: Usar el mismo patrón de evidencia de aprobación adoptado en `ProjectCharterService` (spec 004) y `PhaseApprovalService` (spec 003/004): el gerente asignado registra la decisión seleccionando un interesado activo (`Stakeholder`) del proyecto, fecha de decisión, comentario (obligatorio en rechazo) y adjunto opcional (`pdf`, `png`, `jpg`, `jpeg`, `webp`, máximo 5 MB) guardado en `Storage::disk('local')` y descargable mediante ruta autorizada.
- **Rationale**: Respeta ADR-002 D1 (solo existen Superadmin y Administrador; los aprobadores de comité/sponsor son interesados del proyecto) y marca al interesado como usado (`markUsed()`) para evitar su eliminación posterior.
- **Alternatives considered**:
  - Aprobación ejecutada por Superadmin: descartado porque ADR-002 y `prompt.md` §2 establecen que el Superadmin ve proyectos en modo solo lectura y el gerente registra las evidencias de aprobación.

## R5. Reutilización del registro de riesgos de la spec 006

- **Decision**: Ampliar el modelo `App\Models\Risk` existente con campos opcionales de seguimiento (`status`, `triggers`, `materialized_on`, `materialization_notes`, `followups`, `last_reviewed_at`) y crear `App\Services\RiskTrackingService` dedicado a registrar revisiones de seguimiento, cambios de estado y materializaciones.
- **Rationale**: Evita duplicar la colección `risks` (requisito explícito de la spec 008), mantiene 100 % de compatibilidad con las pruebas y vistas de la spec 006 (`Risk::trackingStatus()` devuelve `RiskStatus::Identified` por defecto cuando `status` no existe) y deja un historial embebido auditable.
- **Alternatives considered**:
  - Crear una colección paralela `risk_followups` separada: descartado porque obliga a consultas adicionales por cada riesgo en las vistas de seguimiento y CMI, cuando el historial por riesgo es acotado (pocas decenas de revisiones por proyecto).

## R6. Entregables gestionados de Seguimiento y control

- **Decision**: Registrar `earned_value_report`, `change_log` y `risk_followup` en `config/deliverables.php` (`managed_keys`) e implementar `MonitoringDeliverableSync` (mismo patrón idempotente que `PlanningDeliverableSync` y `ExecutionDeliverableSync`), más una migración de reapertura para proyectos activos ya en Seguimiento y control que los tuvieran marcados manualmente.
- **Rationale**: Garantiza uniformidad con el contrato del motor de fases (`motor-fases.md` regla 6) y evita que el gerente complete manualmente entregables que deben derivarse de evidencia real.
