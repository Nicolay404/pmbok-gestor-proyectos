# Modelo de datos: CMI básico de proyecto y de portafolio

**Spec**: `specs/005-cmi-basico/spec.md` | **Motor**: MongoDB 8.0 (`mongodb/laravel-mongodb` ^5.7)

## 1. Colecciones de MongoDB (solo lectura en spec 005)

La spec 005 **no crea nuevas colecciones ni migraciones** en MongoDB. Todos los indicadores del CMI de proyecto y del CMI de portafolio se calculan en tiempo real a partir de las colecciones ya existentes y documentadas en las specs 002, 003 y 004.

**Por qué no se crea una colección materializada de KPIs**:
- El volumen esperado del portafolio es de decenas de proyectos (ADR-004).
- Calcular sobre el agregado `projects` garantiza que completar un entregable, avanzar de fase, pausar un proyecto o desactivar un gerente se refleje de inmediato en ambos CMI con 0 % de desfase.
- Las preferencias de personalización de widgets embebidas en `users` pertenecen a la spec 010 (`context/design/design-guidelines.md` §6).

### Colecciones e índices reutilizados

| Colección | Campos leídos por la spec 005 | Índices existentes aprovechados |
|---|---|---|
| `projects` | `_id`, `name`, `manager_id`, `current_phase`, `status`, `planned_start`, `planned_end`, `deliverables[]`, `phase_transitions[]`, `created_at`, `updated_at` | `projects_manager_idx` (`manager_id`), `projects_phase_status_idx` (`current_phase`, `status`), `projects_updated_idx` (`updated_at`) |
| `users` | `_id`, `name`, `email`, `role`, `active` | `_id`, `users_role_active_idx` (`role`, `active`) |
| `project_statuses` | `key`, `label`, `color`, `description` | `project_statuses_key_unique` (`key`) |
| `project_charters` | `project_id`, `status`, `preliminary_budget_cents`, `sponsor_id` (vía `ProjectCharterService::forProject()`) | `project_charters_project_unique` (`project_id`) |

---

## 2. Estructuras calculadas en memoria (DTOs y Enums)

### `App\Enums\HealthStatus` (enum respaldado)

| Valor | Etiqueta obligatoria | Icono `x-icon` | Clases de tokens (`app.css`) | Prioridad de alerta |
|---|---|---|---|---|
| `green` | `En curso` | `check-circle` | `bg-salud-verde-fondo text-salud-verde` | 3 (sin alerta) |
| `amber` | `En riesgo` | `alert-triangle` | `bg-salud-ambar-fondo text-salud-ambar` | 2 |
| `red` | `Crítico` | `x-circle` | `bg-salud-rojo-fondo text-salud-rojo` | 1 (máxima) |

### `App\Data\HealthAlert`

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `code` | `string` | Obligatorio, identificador estable en snake_case | Código de regla (ej. `overdue_schedule`, `phase_days_critical`, `inactive_manager`, `project_paused`, `phase_days_warning`, `schedule_near_end`, `recent_rejection`, `project_cancelled`). |
| `severity` | `HealthStatus` | Solo `HealthStatus::Red` o `HealthStatus::Amber` | Nivel de severidad de la alerta. |
| `message` | `string` | Obligatorio, texto en español | Explicación concreta visible para el gerente o la PMO. |

### `App\Data\ProjectScorecard`

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `project` | `Project` | Obligatorio | Instancia del proyecto evaluado. |
| `manager` | `User\|null` | Nullable si fue eliminado | Gerente asignado (incluye estado `active`). |
| `statusSetting` | `ProjectStatusSetting` | Obligatorio | Etiqueta y estilo del estado administrativo actual. |
| `currentPhase` | `Phase` | Obligatorio | Fase actual del ciclo PMBOK 7. |
| `lifecycleProgressPercent` | `int` | Rango `0..100` | Porcentaje de avance de fases (fases completadas / 5). |
| `enteredCurrentPhaseAt` | `Carbon` | Obligatorio | Fecha efectiva de ingreso a la fase actual. |
| `daysInCurrentPhase` | `int` | Entero `>= 0` | Días calendario transcurridos en la fase actual. |
| `mandatoryTotal` | `int` | Entero `>= 0` | Total de entregables obligatorios en la fase actual. |
| `mandatoryCompleted` | `int` | Entero `>= 0` | Entregables obligatorios completos en la fase actual. |
| `mandatoryPending` | `int` | Entero `>= 0` | Entregables obligatorios pendientes en la fase actual. |
| `mandatoryCompletionPercent` | `float` | Rango `0.0..100.0` (100.0 si `mandatoryTotal === 0`) | Porcentaje de cumplimiento de obligatorios de la fase actual. |
| `optionalTotal` | `int` | Entero `>= 0` | Total de entregables opcionales en la fase actual. |
| `optionalCompleted` | `int` | Entero `>= 0` | Entregables opcionales completos en la fase actual. |
| `optionalPending` | `int` | Entero `>= 0` | Entregables opcionales pendientes en la fase actual. |
| `projectDeliverablesTotal` | `int` | Entero `>= 0` | Total de entregables en las 5 fases del proyecto. |
| `projectDeliverablesCompleted` | `int` | Entero `>= 0` | Entregables completados en las 5 fases del proyecto. |
| `projectDeliverablesPending` | `int` | Entero `>= 0` | Entregables pendientes en las 5 fases del proyecto. |
| `pendingDeliverables` | `list<array<string, mixed>>` | Lista ordenada (obligatorios primero) | Detalle de entregables pendientes de la fase actual (nombre, obligatorio, dominios PMBOK). |
| `canAdvance` | `bool` | Delegado a `PhaseEngine::canAdvance()` | Indica si el proyecto está listo para solicitar paso de fase. |
| `health` | `HealthStatus` | Obligatorio (`green`, `amber`, `red`) | Semáforo de salud general calculado con umbrales por defecto. |
| `alerts` | `list<HealthAlert>` | Ordenadas por severidad (rojo primero) | Motivos concretos de alerta activos. |
| `charterSummary` | `array<string, mixed>\|null` | Nullable si no existe acta | Resumen solo lectura del acta de constitución (`status_label`, `sponsor_name`, `budget_formatted`). |

### `App\Data\PortfolioScorecard`

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `totalProjects` | `int` | Entero `>= 0` | Total de proyectos en el portafolio. |
| `healthCounts` | `array<string, int>` | Claves fijas `green`, `amber`, `red`; suma igual a `totalProjects` | Conteo global por semáforo. |
| `byPhase` | `list<array{phase: Phase, count: int}>` | Siempre las 5 fases en orden PMBOK 7 | Distribución de proyectos por fase. |
| `byManager` | `list<array{manager_id: string, name: string, active: bool, count: int, critical: int, warning: int}>` | Ordenado por cantidad descendente y nombre ascendente | Distribución de proyectos por gerente. |
| `alertProjects` | `list<ProjectScorecard>` | Solo proyectos en `red` o `amber`, ordenados por severidad (`red` primero) y días en fase descendente | Proyectos que requieren atención de la PMO. |
| `projects` | `list<ProjectScorecard>` | Filtrables por `salud` y `fase` | Listado completo (o filtrado) de filas con acceso directo al CMI de cada proyecto. |
| `filters` | `array{salud?: string, fase?: string}` | Valores validados por `PortfolioScorecardFilterRequest` | Filtros activos en la tabla gerencial. |

### `App\Data\CmiWidgetDefinition`

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | `string` | Único en su alcance (`project` o `portfolio`), snake_case | Identificador estable del widget para reutilizar en la spec 010. |
| `title` | `string` | Obligatorio, español | Título visible del bloque. |
| `scope` | `string` | Valores permitidos: `project`, `portfolio` | Tablero al que pertenece. |
| `span` | `int` | Valores permitidos: `1`, `2`, `4` | Ancho por defecto en la cuadrícula de 4 columnas. |
| `order` | `int` | Entero `>= 1` | Posición por defecto en el tablero. |
| `component` | `string` | Nombre de componente Blade bajo `cmi.widgets.*` | Componente independiente encargado de renderizar el bloque. |
