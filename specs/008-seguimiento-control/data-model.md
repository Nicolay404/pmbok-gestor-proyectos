# Data Model: Seguimiento, control y cambios (Spec 008)

Todas las colecciones viven en MongoDB 8.0 bajo la conexión `mongodb`, con `project_id` (cadena del `ObjectId` del proyecto) indexado en cada colección para cumplir el Principio XI de la Constitución y el aislamiento por proyecto (Principio II).

## Resumen: embebido vs referenciado

| Dato | Estrategia | Colección | Justificación |
|---|---|---|---|
| Cortes guardados de valor ganado (`EvmSnapshot`) | Colección propia referenciada por `project_id` | `evm_snapshots` | Crece con cada corte temporal; se consulta en listado cronológico por proyecto y embebe el desglose de actividades de ese corte para congelar la foto histórica. |
| Solicitudes de cambio (`ChangeRequest`) | Colección propia referenciada por `project_id` | `change_requests` | Entidad con ciclo de vida propio (`pending` -> `approved` / `rejected`), código único por proyecto y trazabilidad desde `plan_baselines.source`. Embebe `impact`, `proposed_changes` y `decision` porque siempre se leen juntos con la solicitud. |
| Declaración de sin cambios (`ChangeDeclaration`) | Colección propia referenciada por `project_id` (única) | `change_declarations` | Sigue el patrón exacto de `incident_declarations` (spec 007); se crea y borra de forma independiente a las solicitudes. |
| Versiones de línea base (`PlanBaseline`, existente) | Colección propia de solo anexado (`project_id`, `kind`, `version`) | `plan_baselines` | Creada en spec 006 (ADR-006); la spec 008 anexa versiones `n + 1` sin mutar nunca versiones `1..n`. |
| Seguimiento e historial de riesgos (`Risk`, existente) | Campos y lista `followups[]` embebidos en `risks` | `risks` | Reutiliza el registro de la spec 006 sin duplicar riesgos; el historial por riesgo es acotado y siempre se muestra junto al riesgo. |
| Lecciones aprendidas (`LessonLearned`) | Colección propia referenciada por `project_id` | `lessons_learned` | Se filtra por `project_id`, `domain` y `category`, y en la spec 009 se consultará entre proyectos cerrados del portafolio. |

---

## Entidades y restricciones de campos

### 1. `EvmSnapshot` (`evm_snapshots`)

Implementa `ProjectScoped`. Representa un corte formal guardado de valor ganado.

| Campo | Tipo | Restricciones |
|---|---|---|
| `project_id` | `string` | Requerido, id de proyecto válido, indexado |
| `cut_off_date` | `date` (`UTCDateTime`) | Requerido, formato `YYYY-MM-DD` |
| `note` | `string\|null` | Opcional, máximo 1000 caracteres |
| `bac_cents` | `int` | Requerido, `>= 0` |
| `pv_cents` | `int` | Requerido, `>= 0` |
| `ev_cents` | `int` | Requerido, `>= 0` |
| `ac_cents` | `int` | Requerido, `>= 0` |
| `cv_cents` | `int` | Requerido (`ev_cents - ac_cents`) |
| `sv_cents` | `int` | Requerido (`ev_cents - pv_cents`) |
| `cpi` | `float\|null` | Nulo si `ac_cents === 0` |
| `spi` | `float\|null` | Nulo si `pv_cents === 0` |
| `eac_cents` | `int\|null` | Nulo si `cpi === null \|\| cpi <= 0` |
| `etc_cents` | `int\|null` | Nulo si `eac_cents === null` |
| `vac_cents` | `int\|null` | Nulo si `eac_cents === null` |
| `cpi_status` | `string\|null` | Valores de `HealthStatus` (`green`, `amber`, `red`) o `null` |
| `spi_status` | `string\|null` | Valores de `HealthStatus` (`green`, `amber`, `red`) o `null` |
| `overall_status` | `string\|null` | Valores de `HealthStatus` (`green`, `amber`, `red`) o `null` |
| `baseline_versions` | `object` | `{scope: int\|null, schedule: int\|null, cost: int\|null}` |
| `activities` | `array` | Desglose congelado por actividad del corte |
| `unlinked_actual_cost_cents` | `int` | Requerido, `>= 0` |
| `recorded_by` | `string` | Requerido, id del usuario que guardó el corte |

**Índices**:
- `evm_snapshots_project_cutoff_idx`: `{ project_id: 1, cut_off_date: -1, created_at: -1 }` (listado cronológico y último corte por proyecto).

---

### 2. `ChangeRequest` (`change_requests`)

Implementa `ProjectScoped`.

| Campo | Tipo | Restricciones |
|---|---|---|
| `project_id` | `string` | Requerido, id de proyecto válido, indexado |
| `sequence` | `int` | Requerido, entero correlativo `>= 1` por proyecto |
| `code` | `string` | Requerido, único por proyecto, formato `SC-001` |
| `title` | `string` | Requerido, 3 a 160 caracteres |
| `description` | `string` | Requerido, 10 a 2000 caracteres |
| `justification` | `string` | Requerido, 10 a 2000 caracteres |
| `affected_baselines` | `list<string>` | Requerido, mínimo 1 elemento de `BaselineKind` (`scope`, `schedule`, `cost`), sin duplicados |
| `impact` | `object` | Requerido: `{scope: string (3..1000), schedule: string (3..1000), cost: string (3..1000)}` |
| `proposed_changes` | `object` | Requerido; una clave estructurada válida por cada tipo incluido en `affected_baselines` (`scope`, `schedule`, `cost`) |
| `status` | `ChangeRequestStatus` | Requerido: `pending`, `approved`, `rejected` (inicia siempre en `pending`) |
| `decision` | `object\|null` | Nulo mientras `pending`; al decidirse: `{approver: {stakeholder_id, name, role}, decided_on: string (YYYY-MM-DD), comment: string\|null (requerido en rechazo, max 2000), attachment: ?array{path, original_name, mime, size}, decided_by: string, decided_at: string}` |
| `resulting_baselines` | `object` | Mapa `{kind: version}` con las versiones `n + 1` creadas al aprobarse; vacío si `pending` o `rejected` |
| `created_by` | `string` | Requerido, id de usuario |
| `updated_by` | `string` | Requerido, id de usuario |

**Transiciones de estado**:
- `pending` -> `approved` (aplica cambios estructurados al plan congelado y crea versiones `n + 1` en `plan_baselines`).
- `pending` -> `rejected` (no modifica `project_plans` ni `plan_baselines`).
- `approved` y `rejected` son finales e inmutables.

**Índices**:
- `change_requests_project_code_uidx`: único `{ project_id: 1, code: 1 }`.
- `change_requests_project_status_idx`: `{ project_id: 1, status: 1, created_at: -1 }`.

---

### 3. `ChangeDeclaration` (`change_declarations`)

Implementa `ProjectScoped`. Constancia explícita de que no existen solicitudes de cambio pendientes.

| Campo | Tipo | Restricciones |
|---|---|---|
| `project_id` | `string` | Requerido, único por proyecto |
| `declared_by` | `string` | Requerido, id de usuario |
| `declared_at` | `datetime` | Requerido |

**Índices**:
- `change_declarations_project_uidx`: único `{ project_id: 1 }`.

---

### 4. `Risk` (`risks`, entidad existente ampliada)

Campos nuevos opcionales (compatibles con todos los riesgos creados en spec 006):

| Campo | Tipo | Restricciones |
|---|---|---|
| `status` | `RiskStatus\|null` | Opcional en documentos antiguos (por defecto `identified`); valores: `identified`, `monitoring`, `mitigated`, `materialized`, `closed` |
| `triggers` | `string\|null` | Opcional, máximo 1000 caracteres |
| `materialized_on` | `date\|null` | Requerido cuando `status === materialized`; nulo en los demás estados si no se ha materializado |
| `materialization_notes` | `string\|null` | Requerido cuando `status === materialized` (10 a 2000 caracteres) |
| `last_reviewed_at` | `datetime\|null` | Fecha y hora de la última actualización de seguimiento |
| `followups` | `list<object>` | Historial embebido de seguimientos: `{id, recorded_at, recorded_by, recorded_by_name, previous_status, new_status, triggers, note, probability, impact, materialized_on}` |

**Índices nuevos en `risks`**:
- `risks_project_status_severity_idx`: `{ project_id: 1, status: 1, severity: -1 }`.

---

### 5. `LessonLearned` (`lessons_learned`)

Implementa `ProjectScoped`.

| Campo | Tipo | Restricciones |
|---|---|---|
| `project_id` | `string` | Requerido, id de proyecto válido, indexado |
| `title` | `string` | Requerido, 3 a 160 caracteres |
| `domain` | `PerformanceDomain` | Requerido, uno de los 8 dominios de desempeño PMBOK 7 |
| `phase` | `Phase` | Requerido, una de las 5 fases del ciclo de vida |
| `category` | `LessonCategory` | Requerido: `positive` o `improvement` |
| `situation` | `string` | Requerido, 10 a 2000 caracteres |
| `recommendation` | `string` | Requerido, 10 a 2000 caracteres |
| `recorded_on` | `date` (`UTCDateTime`) | Requerido, formato `YYYY-MM-DD` |
| `created_by` | `string` | Requerido, id de usuario |
| `updated_by` | `string` | Requerido, id de usuario |

**Índices**:
- `lessons_learned_project_domain_idx`: `{ project_id: 1, domain: 1, recorded_on: -1 }`.
- `lessons_learned_project_category_idx`: `{ project_id: 1, category: 1, recorded_on: -1 }`.
