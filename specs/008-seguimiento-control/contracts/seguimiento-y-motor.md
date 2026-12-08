# Contrato de Seguimiento, control y cambios (para las specs 009 y 010)

Servicios públicos y datos que ofrece la spec 008 a la fase de Cierre (spec 009) y al CMI completo (spec 010), así como su integración con las specs 003, 006 y 007.

## Servicios públicos

### `App\Services\EarnedValueService`

| Operación | Efecto | Consumidores |
|---|---|---|
| `calculate(Project $project, ?CarbonInterface $cutOffDate = null): ?EvmReport` | Calcula BAC, PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC, semáforos y desglose por actividad en la fecha de corte (hoy por defecto). Devuelve `null` si el proyecto no tiene líneas base congeladas de cronograma y costo. | 008 (vistas), 009 (informe final), 010 (KPIs financieros y de procesos internos del CMI). |
| `evaluateIndex(?float $index): ?HealthStatus` | Evalúa un índice (CPI o SPI) frente a `config('monitoring.evm_thresholds')` (`green_min = 0.95`, `amber_min = 0.85`). | 008, 010. |
| `recordSnapshot(Project $project, CarbonInterface $cutOffDate, ?string $note, User $actor): EvmSnapshot` | Guarda un corte formal en `evm_snapshots`, audita y sincroniza `earned_value_report`. | 008, 010 (tendencia en el tiempo). |
| `snapshotsFor(Project $project): Collection` | Historial de cortes guardados ordenados del más reciente al más antiguo. | 008, 009, 010 (curvas de tendencia). |

### `App\Services\BaselineService::applyApprovedChange()` (contrato de spec 006 implementado)

```php
public function applyApprovedChange(
    Project $project,
    BaselineKind $kind,
    array $changes,
    string $changeRequestId,
    User $by,
): PlanBaseline
```

- Valida la modificación propuesta sobre el plan congelado (`BaselineChangeApplier`).
- Aplica escritura condicional por `version` en `project_plans` (manteniendo `status = frozen`, ADR-006).
- Anexa la versión `n + 1` en `plan_baselines` con `source.type = 'change_request'` sin modificar versiones `1..n`.
- Registra `baseline.version_created` en `audit_logs`.

### `App\Services\ChangeRequestService`

| Operación | Efecto | Consumidores |
|---|---|---|
| `forProject(Project $project, ?string $status = null): Collection` | Lista solicitudes del proyecto con filtro opcional por estado. | 008, 009, 010. |
| `hasPending(Project $project): bool` | Indica si quedan solicitudes en estado `pending` (regla de cierre de la spec 009). | 008, 009. |
| `countsFor(Project $project): array` | Contadores `['total', 'pending', 'approved', 'rejected']`. | 008, 009, 010 (KPI de cambios aprobados/rechazados). |
| `create(...)`, `decide(...)`, `declareNoChanges(...)` | Ciclo completo de control integrado de cambios con auditoría y sincronización de `change_log`. | 008. |

### `App\Services\RiskTrackingService`

| Operación | Efecto | Consumidores |
|---|---|---|
| `recordFollowup(Risk $risk, array $data, User $actor): Risk` | Actualiza estado (`RiskStatus`), disparadores, materialización y añade entrada a `followups[]` sobre la colección `risks` existente. | 008. |
| `summaryFor(Project $project): array` | Contadores por estado de riesgo y total de riesgos altos abiertos/en seguimiento/materializados. | 008, 009, 010 (KPI riesgos altos abiertos). |

### `App\Services\LessonLearnedService`

| Operación | Efecto | Consumidores |
|---|---|---|
| `forProject(Project $project, ?string $domain = null, ?string $category = null): Collection` | Consulta lecciones aprendidas del proyecto con filtros opcionales. | 008, 009 (consolidación en cierre), 010 (KPI aprendizaje). |
| `create(...)`, `update(...)`, `delete(...)` | Gestión CRUD auditada con sincronización de `risk_followup`. | 008. |

## Claves gestionadas en `config/deliverables.php`

| Clave | Se completa cuando | Se reabre cuando |
|---|---|---|
| `earned_value_report` | Existe al menos un corte guardado en `evm_snapshots`. | Nunca se borran cortes; permanece completo una vez guardado el primero. |
| `change_log` | No existen solicitudes `pending` y existe al menos una solicitud decidida (`approved`/`rejected`) o una `ChangeDeclaration`. | Se crea una nueva solicitud `pending` o se elimina la declaración sin solicitudes decididas. |
| `risk_followup` | Existe al menos un riesgo del proyecto con `followups` no vacío (o `last_reviewed_at !== null`) y al menos una lección en `lessons_learned`. | Se elimina la última lección aprendida del proyecto. |

`MonitoringDeliverableSync::sync(Project $project, User $actor)` solo actúa cuando el proyecto está Activo y en fase `Phase::MonitoringControl`.
