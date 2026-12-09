# Modelo de datos: CMI completo (Balanced Scorecard)

**Spec**: `specs/010-cmi-completo/spec.md` | **Motor**: MongoDB 8.0 (`mongodb/laravel-mongodb` ^5.7) | **ADR**: `docs/decisions/ADR-007-exportacion-y-personalizacion-cmi.md`

## 1. Decisiones de modelado (embebido frente a referenciado)

| Dato | Decisión | Justificación |
|---|---|---|
| Preferencias de tablero y vistas guardadas del usuario | **Embebido** en `users.dashboard_preferences` | Alineado con `context/design/design-guidelines.md` §6; cardinalidad acotada (2 alcances, máximo 10 vistas guardadas por alcance); lectura inmediata junto al usuario autenticado sin consultas adicionales. |
| Metas y umbrales de KPIs (`kpi_settings`) | **Colección global referenciada por `code`** | Conjunto fijo y pequeño (13 KPIs BSC + 3 umbrales operativos base de Spec 005); editado únicamente por el Superadmin y auditado individualmente. |
| Diseño predeterminado por rol (`dashboard_defaults`) | **Colección global** con índice único `(scope, role)` | Máximo 3 documentos (`(project, superadmin)`, `(project, manager)`, `(portfolio, superadmin)`); contiene lista embebida de widgets (`layout[]`) e IDs obligatorios (`mandatory_widget_ids[]`). |
| Evaluaciones de satisfacción del sponsor (`sponsor_satisfactions`) | **Colección propia referenciada por `project_id`** (`ProjectScoped`) | Crecimiento continuo por proyecto; implementa aislamiento por proyecto (`BelongsToProject`) sin inflar el documento agregado `projects` ni modificar `delivery_items` (Spec 007). |
| Registros de capacitación (`training_records`) | **Colección propia referenciada por `project_id`** (`ProjectScoped`) | Crecimiento continuo por proyecto y miembro; captura asignada a la spec 010 (ADR-002 D2) sin alterar `team_members` (Spec 006). |
| Cortes históricos consolidados del CMI (`kpi_snapshots`) | **Colección propia referenciada por `project_id`** (`ProjectScoped`) | Serie temporal inmutable de los 13 KPIs por fecha de corte (`metrics` embebido como mapa `code => valor`); evita inflar `projects` y complementa `evm_snapshots` (Spec 008). |

---

## 2. Nuevas colecciones en MongoDB

### 2.1. `kpi_settings` (`App\Models\KpiSetting`)

Configuración global de metas y umbrales de los indicadores del Balanced Scorecard y umbrales operativos base.

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | PK automático | Identificador MongoDB. |
| `code` | `string` | Obligatorio, único: los 13 códigos BSC (`cpi`, `budget_deviation`, `eac_vs_bac`, `accepted_deliverables`, `sponsor_satisfaction`, `client_incidents`, `spi`, `milestones_completed`, `changes_ratio`, `high_open_risks`, `lessons_learned`, `team_training`, `team_rotation`) más el registro opcional `operational_health` para sobrescribir `config/cmi.php` | Código estable del KPI o grupo operativo. |
| `perspective` | `string` | Obligatorio para los 13 KPIs (`BscPerspective`: `financial`, `client_stakeholders`, `internal_processes`, `learning_growth`); `operational` para `operational_health` | Perspectiva del Balanced Scorecard. |
| `direction` | `string` | Obligatorio para los 13 KPIs (`KpiDirection`: `higher_is_better`, `lower_is_better`); `lower_is_better` para `operational_health` | Dirección de evaluación de semáforos. |
| `target` | `float` | Obligatorio, numérico finito | Meta vigente configurada por el Superadmin (en `operational_health`: `schedule_warning_days`, por defecto `7`). |
| `green_threshold` | `float` | Obligatorio; `> amber_threshold` si `higher_is_better`, `< amber_threshold` si `lower_is_better` | Límite inclusivo para semáforo Verde (`En curso`; en `operational_health`: `phase_days_warning`, por defecto `15`). |
| `amber_threshold` | `float` | Obligatorio; coherente con `direction` | Límite inclusivo para semáforo Ámbar (`En riesgo`; en `operational_health`: `phase_days_critical`, por defecto `30`). |
| `updated_by` | `string\|null` | Referencia a `users._id` | Último Superadmin que modificó la configuración. |
| `created_at` / `updated_at` | `UTCDateTime` | Automático | Marcas temporales. |

**Índices:**
- `kpi_settings_code_unique`: único sobre `code`.
- `kpi_settings_perspective_idx`: sobre `perspective`.

---

### 2.2. `dashboard_defaults` (`App\Models\DashboardDefault`)

Diseño predeterminado e indicadores obligatorios definidos por el Superadmin para cada combinación de alcance y rol.

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | PK automático | Identificador MongoDB. |
| `scope` | `string` | Obligatorio, valores `project`, `portfolio` | Tablero al que aplica. |
| `role` | `string` | Obligatorio, valores `superadmin`, `manager` (`portfolio` solo admite `superadmin`) | Rol destinatario del diseño. |
| `layout` | `array` (embebido) | Lista de `{id: string, visible: bool, span: int(1\|2\|4), order: int(>=1)}`; todos los `id` existen en `CmiWidgetCatalog` para `scope` | Orden, visibilidad inicial y ancho en columnas por defecto. |
| `mandatory_widget_ids` | `list<string>` | Subconjunto válido de IDs del catálogo para `scope`; todo ID aquí debe estar `visible: true` en `layout` | Indicadores fijados que ningún usuario del rol puede ocultar. |
| `updated_by` | `string\|null` | Referencia a `users._id` | Superadmin que guardó el diseño. |
| `created_at` / `updated_at` | `UTCDateTime` | Automático | Marcas temporales. |

**Índices:**
- `dashboard_defaults_scope_role_unique`: único compuesto sobre `(scope, role)`.

---

### 2.3. `sponsor_satisfactions` (`App\Models\SponsorSatisfaction`, `implements ProjectScoped`)

Evaluaciones formales de satisfacción del sponsor (escala 1 a 5) capturadas en la spec 010 para cubrir ADR-002 D2 sin alterar `delivery_items` (Spec 007).

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | PK automático | Identificador MongoDB. |
| `project_id` | `string` | Obligatorio, referencia a `projects._id` | Proyecto evaluado. |
| `stakeholder_id` | `string` | Obligatorio, referencia a `stakeholders._id` activo del mismo proyecto | Interesado/sponsor evaluador. |
| `stakeholder_name` | `string` | Obligatorio, máx. 150 caracteres (copia histórica) | Nombre del interesado al momento del registro. |
| `stakeholder_role` | `string\|null` | Opcional, máx. 120 caracteres (copia histórica) | Rol del interesado al momento del registro. |
| `score` | `int` | Obligatorio, entero en rango `1..5` | Calificación de satisfacción del sponsor. |
| `evaluated_on` | `UTCDateTime` (cast `date`) | Obligatorio, fecha `<= today` | Fecha de la evaluación. |
| `context` | `string` | Obligatorio, máx. 160 caracteres | Hito, entregable o cierre de iteración evaluado. |
| `comment` | `string\|null` | Opcional, máx. 1000 caracteres | Comentario cualitativo del sponsor. |
| `recorded_by` | `string` | Obligatorio, referencia a `users._id` | Usuario que registró la evaluación. |
| `created_at` / `updated_at` | `UTCDateTime` | Automático | Marcas temporales. |

**Índices:**
- `sponsor_satisfactions_project_date_idx`: compuesto `(project_id, evaluated_on DESC)`.

---

### 2.4. `training_records` (`App\Models\TrainingRecord`, `implements ProjectScoped`)

Registro de horas de capacitación del equipo por proyecto (ADR-002 D2).

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | PK automático | Identificador MongoDB. |
| `project_id` | `string` | Obligatorio, referencia a `projects._id` | Proyecto al que corresponde la capacitación. |
| `team_member_id` | `string` | Obligatorio, referencia a `team_members._id` del mismo proyecto | Miembro del equipo capacitado. |
| `team_member_name` | `string` | Obligatorio, máx. 150 caracteres (copia histórica) | Nombre del miembro al registrar la sesión. |
| `topic` | `string` | Obligatorio, máx. 180 caracteres | Tema o competencia de la capacitación. |
| `hours` | `float` | Obligatorio, `> 0.0` y `<= 200.0` (hasta 2 decimales) | Horas de capacitación impartidas. |
| `trained_on` | `UTCDateTime` (cast `date`) | Obligatorio, fecha `<= today` | Fecha en que se completó la capacitación. |
| `notes` | `string\|null` | Opcional, máx. 600 caracteres | Observaciones o evidencia textual opcional. |
| `recorded_by` | `string` | Obligatorio, referencia a `users._id` | Usuario que registró la capacitación. |
| `created_at` / `updated_at` | `UTCDateTime` | Automático | Marcas temporales. |

**Índices:**
- `training_records_project_date_idx`: compuesto `(project_id, trained_on DESC)`.
- `training_records_project_member_idx`: compuesto `(project_id, team_member_id)`.

---

### 2.5. `kpi_snapshots` (`App\Models\KpiSnapshot`, `implements ProjectScoped`)

Cortes históricos consolidados del Balanced Scorecard de un proyecto para graficar y exportar tendencias temporales confiables de los 13 indicadores.

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | PK automático | Identificador MongoDB. |
| `project_id` | `string` | Obligatorio, referencia a `projects._id` | Proyecto fotografiado. |
| `cut_off_date` | `UTCDateTime` (cast `date`) | Obligatorio, fecha `<= today` | Fecha de corte del snapshot. |
| `note` | `string\|null` | Opcional, máx. 300 caracteres | Nota breve del corte (ej. "Cierre sprint 3"). |
| `metrics` | `array<string, float\|int\|null>` (embebido) | Claves fijas con los 13 códigos del catálogo maestro | Valor numérico exacto de cada KPI a la fecha de corte (`null` si no había datos). |
| `health_score` | `float` | Rango `0.0..100.0` | Puntaje compuesto de salud del proyecto en esa fecha. |
| `recorded_by` | `string` | Obligatorio, referencia a `users._id` | Usuario que generó el corte. |
| `created_at` / `updated_at` | `UTCDateTime` | Automático | Marcas temporales. |

**Índices:**
- `kpi_snapshots_project_cutoff_idx`: compuesto `(project_id, cut_off_date DESC, created_at DESC)`.

---

## 3. Extensión embebida en colección existente (`users`)

Se añade un único campo opcional en `users` (`App\Models\User`), tal como recomienda `context/design/design-guidelines.md` §6, sin romper ningún documento ni consulta existente de las specs 002 a 009:

### `User.dashboard_preferences` (`array<string, mixed>|null`, embebido)

```json
{
  "project": {
    "layout": [
      { "id": "bsc_financial", "visible": true, "span": 2, "order": 1 },
      { "id": "bsc_client_stakeholders", "visible": true, "span": 2, "order": 2 }
    ],
    "saved_views": [
      {
        "id": "6756a9f0e1c4b2a100000001",
        "name": "Revisión financiera mensual",
        "filters": { "perspectiva": "financial", "desde": "2026-10-01", "hasta": "2026-12-09" },
        "layout": [
          { "id": "bsc_financial", "visible": true, "span": 4, "order": 1 }
        ],
        "created_at": "2026-12-09T12:00:00Z"
      }
    ]
  },
  "portfolio": {
    "layout": [],
    "saved_views": []
  }
}
```

**Restricciones:**
- `User.dashboard_preferences` admite solo claves raíz `project` y `portfolio`.
- `saved_views` admite como máximo **10** entradas por alcance (`project` o `portfolio`), cada una con `id` (string único), `name` (obligatorio, máx. 60 caracteres, único por alcance sin distinguir mayúsculas), `filters` (solo claves permitidas validadas por `FormRequest`), `layout` (lista de widgets válidos) y `created_at` (ISO-8601).
- Ningún registro en `layout` puede ocultar un widget incluido en `DashboardDefault.mandatory_widget_ids` del rol del usuario (validado al guardar y reforzado al resolver el tablero).

---

## 4. Colecciones existentes reutilizadas en solo lectura

| Colección | Origen | Campos leídos por la spec 010 |
|---|---|---|
| `projects` | Spec 003 | `_id`, `name`, `manager_id`, `current_phase`, `status`, `planned_start`, `planned_end`, `deliverables`, `phase_transitions` |
| `project_charters` | Spec 004 | `project_id`, `preliminary_budget_cents` (respaldo presupuestario del portafolio) |
| `project_plans` | Spec 006 | `project_id`, `activities` (`is_milestone`), `budget_lines` |
| `plan_baselines` | Spec 006 / 008 | `project_id`, `kind`, `version`, `snapshot` (`activities`, `total_cents`) |
| `team_members` | Spec 006 | `project_id`, `name`, `joined_on`, `left_on` |
| `tasks` y `work_logs` | Spec 007 | Vía `ExecutionProgress` y `WorkLog` (`worked_on`, `amount_cents`) |
| `delivery_items` | Spec 007 | Vía `DeliveryService::items()` (`status`, `history`) |
| `incidents` | Spec 007 | Vía `IncidentService` (`status`, `reported_on`, `resolved_on`) |
| `evm_snapshots` | Spec 008 | Vía `EarnedValueService::snapshotsFor()` (`cut_off_date`, `bac_cents`, `ev_cents`, `ac_cents`, `cpi`, `spi`, `eac_cents`) |
| `change_requests` | Spec 008 | Vía `ChangeRequestService::countsFor()` y `forProject()` |
| `risks` | Spec 006 / 008 | Vía `RiskTrackingService::summaryFor()` |
| `lessons_learned` | Spec 008 | Vía `LessonLearnedService::forProject()` |

---

## 5. Enums y DTOs nuevos (en memoria)

| Clase | Propósito | Campos principales |
|---|---|---|
| `App\Enums\BscPerspective` | Las 4 perspectivas del Balanced Scorecard | `Financial`, `ClientStakeholders`, `InternalProcesses`, `LearningGrowth` (con `label()`, `description()`, `pmbokDomains()`) |
| `App\Enums\KpiDirection` | Dirección de evaluación de umbrales | `HigherIsBetter`, `LowerIsBetter` |
| `App\Data\KpiMetric` | Ficha completa de un KPI calculado | `code`, `perspective`, `name`, `description`, `formula`, `source`, `unit`, `direction`, `value`, `formattedValue`, `auxiliary`, `target`, `greenThreshold`, `amberThreshold`, `status` (`?HealthStatus`), `trend` (`list<array{date: string, value: float}>`), `missingReason` |
| `App\Data\BalancedScorecardReport` | CMI completo de un proyecto | `base` (`ProjectScorecard` de Spec 005), `cutOffDate`, `dateFrom`, `dateTo`, `perspectiveFilter`, `perspectives` (mapa de 4 listas de `KpiMetric`), `allMetrics`, `healthScore` (`float`), `kpiCounts` (`green`/`amber`/`red`/`no_data`), `snapshots`, `satisfactionRecords`, `trainingRecords` |
| `App\Data\PortfolioRankingRow` | Fila del ranking de salud del portafolio | `rank`, `scorecard` (`ProjectScorecard`), `healthScore`, `kpiCounts`, `cpi`, `spi`, `plannedBudgetCents`, `executedBudgetCents`, `budgetSource`, `executionPercent` |
| `App\Data\PortfolioBscReport` | CMI completo del portafolio | `base` (`PortfolioScorecard` de Spec 005), `cutOffDate`, `sortDirection`, `ranking` (`list<PortfolioRankingRow>`), `budgetSummary` (`planned_total_cents`, `executed_total_cents`, `remaining_cents`, `execution_percent`, `eac_total_cents`, `baseline_count`, `preliminary_count`), `perspectiveOverview` (consolidados de las 4 perspectivas), `managers` (opciones de filtro), `filters` |
| `App\Data\ResolvedWidget` | Bloque resuelto con preferencias del usuario | `definition` (`CmiWidgetDefinition`), `visible` (`bool`), `span` (`int`), `order` (`int`), `mandatory` (`bool`) |
