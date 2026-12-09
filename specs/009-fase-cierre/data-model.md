# Data Model: Fase de Cierre

Todas las colecciones llevan `project_id` (referencia) y marcas de tiempo.

## `closing_reports` (nueva)
| Campo | Tipo | Notas |
|---|---|---|
| `project_id` | string | Referenciado, índice. |
| `version` | int | 1, 2, 3 ... por proyecto. |
| `conclusion` | string | Texto del gerente, obligatorio. |
| `figures` | embebido | Cifras congeladas (ver abajo). |
| `created_by` | string | Usuario. |
| `report_date` | date | Fecha del informe. |

`figures`: `scope {planned, accepted, rejected_events, status}`, `schedule {planned_start, planned_end, actual_end, planned_days, actual_days, variance_days, status}`, `cost {bac_cents, ac_cents, eac_cents, cpi, status}`, `quality {criteria, incidents_open, incidents_resolved, status}`, `evm {pv_cents, ev_cents, cv_cents, sv_cents, etc_cents, vac_cents}`, `baseline_versions {scope, schedule, cost}`.

**Índices**: único `(project_id, version)`.

**Inmutabilidad**: sin actualización ni borrado; una versión nueva reemplaza como vigente a la anterior.

## `lesson_consolidations` (nueva)
| Campo | Tipo | Notas |
|---|---|---|
| `project_id` | string | Referenciado. |
| `lessons_count` | int | Cantidad al confirmar. |
| `confirmed_by` | string | Usuario. |
| `confirmed_at` | date | Fecha. |

**Índices**: único `project_id`.

## Reutilizadas sin cambio de esquema
`lessons_learned` (spec 008), `projects.deliverables` y `phase_transitions` (spec 003), `change_requests`, `delivery_items`, `incidents`, `quality_criteria`, `plan_baselines`, `tasks`, `work_logs`.

## Estados
- Condición de cierre: cumplida / no cumplida / advertencia (solo incidentes).
- Proyecto: `Active` pasa a `Closed` por la aprobación de Cierre (transición ya existente, irreversible).
