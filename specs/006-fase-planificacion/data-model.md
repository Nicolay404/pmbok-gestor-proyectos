# Modelo de datos: Fase de Planificación y líneas base

MongoDB 8.0 con `mongodb/laravel-mongodb` ^5.7, misma conexión y convenciones que las specs 003 y 004: los identificadores de referencia se guardan como cadena (ObjectId en texto) y los ids embebidos no se renombran (`rename_embedded_id_field => false`). Las fechas de calendario se guardan como fecha sin hora (inicio del día). Los importes, en centavos de dólar.

## Resumen: qué se embebe y qué se referencia

| Dato | Dónde | Por qué |
|---|---|---|
| Enfoque, declaración de alcance, EDT, backlog, actividades, hitos y partidas | Documento `project_plans`, un documento por proyecto, con tres listas embebidas | Las reglas cruzan referencias entre las tres listas y la congelación exige bloquear todo de una vez. Un documento permite validar y escribir de forma atómica por `version` sin transacciones (research R1, R2, ADR-006). Tamaño estimado de unos 250 KB como máximo. |
| Líneas base de alcance, cronograma y costo | Colección `plan_baselines`, un documento por proyecto, tipo y versión | Historial de solo anexado que la spec 008 amplía con versiones nuevas sin tocar las anteriores (research R4). |
| Miembros del equipo | Colección `team_members` | Datos del proyecto con alta y baja (ADR-002 D2). Editables aun con las líneas base congeladas. |
| Matriz RACI | Colección `raci_assignments`, una fila por celda | Editable con las líneas base congeladas (FR-023); referencia al elemento de alcance y al miembro. |
| Riesgos | Colección `risks`, con `project_id` | Documentos vivos que la spec 008 actualiza; se ordenan por severidad con un índice. |
| Categorías de riesgo | Colección `risk_categories`, global | Catálogo del Superadmin (FR-020). El riesgo guarda el id y una copia del nombre. |
| Comunicaciones y criterios de calidad | Colecciones `communications` y `quality_criteria` | Documentos vivos, editables en cualquier fase. |
| Destinatarios de una comunicación, responsables de riesgos | Referencias a `stakeholders` (spec 004) y a `team_members` | Una sola fuente de verdad; el responsable de un riesgo guarda además una copia del nombre. |
| Estado de los entregables de Planificación | `projects.deliverables[]` (spec 003), escrito solo por `DeliverableService` | Regla 1 del contrato del motor. |

## Colección `project_plans`

Un documento por proyecto, creado la primera vez que el gerente guarda algo de la planificación.

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string → `projects._id` | Obligatorio y único. |
| `approach` | string o null | `predictive`, `agile` o `hybrid`. Null hasta que se elige. |
| `approach_rationale` | string o null | Hasta 2000 caracteres; obligatorio al elegir el enfoque. |
| `scope_statement` | objeto | `{included: string o null, excluded: string o null}`, hasta 4000 caracteres cada uno. |
| `scope_items` | lista de `ScopeItem` | Hasta `config('planning.limits.scope_items')` (300). |
| `activities` | lista de `Activity` | Hasta 500. |
| `budget_lines` | lista de `BudgetLine` | Hasta 1000. |
| `status` | string | `open`, `freezing` o `frozen` (ver máquina de estados). |
| `version` | int | Control optimista; empieza en 1 y se incrementa en cada escritura. |
| `baseline_version` | int | 0 mientras no hay líneas base; 1 al congelar. La spec 008 la incrementa. |
| `freezing_at` | fecha o null | Momento en que se tomó el bloqueo (para la reconciliación). |
| `frozen_at` | fecha o null | Momento en que se congeló. |
| `frozen_by_transition_id` | string o null | Id del paso de `projects.phase_transitions` que originó la versión 1. |
| `created_by`, `updated_by` | string → `users._id` | |
| `created_at`, `updated_at` | fecha | |

### Subdocumento `ScopeItem`

| Campo | Tipo | Reglas |
|---|---|---|
| `id` | string | Estable (ObjectId en texto). |
| `kind` | string | `wbs` o `backlog`. Debe estar admitido por `approach`: `wbs` con enfoque predictivo o híbrido, `backlog` con ágil o híbrido; sin enfoque elegido no se admite ninguno. |
| `parent_id` | string o null | Solo para `wbs`; null en la raíz. Profundidad máxima 6 (`config('planning.max_wbs_depth')`). No puede apuntar a un descendiente propio. |
| `position` | int | Orden dentro de su padre (EDT) o prioridad (backlog), empezando en 1, sin huecos. |
| `name` | string | Obligatorio, de 1 a 160 caracteres (título en el backlog). |
| `description` | string o null | Hasta 1000 caracteres. |
| `acceptance_criterion` | string o null | Solo `backlog`; hasta 500 caracteres. |
| `estimate` | int o null | Solo `backlog`; puntos de historia de 1 a 999. |

**Valores derivados (no se guardan):** `code` de la EDT (1, 1.2, 1.2.1) según la posición; `is_work_package` (elemento `wbs` sin hijos).

### Subdocumento `Activity`

| Campo | Tipo | Reglas |
|---|---|---|
| `id` | string | Estable. |
| `name` | string | Obligatorio, de 1 a 160 caracteres. |
| `is_milestone` | bool | Un hito tiene `start` igual a `end`. |
| `start` | fecha | Obligatoria. |
| `end` | fecha | Obligatoria; no anterior a `start`. |
| `scope_item_id` | string o null | Elemento de alcance asociado (opcional, clarificación 3). Debe existir en `scope_items`. |
| `predecessor_ids` | lista de string | Ids de actividades de la misma lista. Sin ciclos, sin repetirse y sin incluirse a sí misma. Para cada predecesora, `start` no es anterior a su `end`. |
| `order` | int | Orden de presentación en la tabla y el Gantt; por defecto sigue la fecha de inicio. |

**Valor derivado:** duración en días (`end - start + 1`; 0 días de duración propia para un hito).

### Subdocumento `BudgetLine`

| Campo | Tipo | Reglas |
|---|---|---|
| `id` | string | Estable. |
| `activity_id` | string | Obligatorio; debe existir en `activities`. |
| `category` | string | `personnel`, `software`, `equipment`, `services` u `other`. |
| `description` | string | Obligatorio, de 1 a 200 caracteres. |
| `amount_cents` | int | Mayor que 0 y hasta 99 999 999 999 (research R9). |

**Valores derivados:** presupuesto total (`BAC`), subtotales por categoría y por actividad y la diferencia, en valor y en porcentaje, frente a `projects` → `project_charters.preliminary_budget_cents`.

### Máquina de estados del plan

```mermaid
stateDiagram-v2
  direction LR
  [*] --> open: primer guardado
  open --> open: editar el plan
  open --> freezing: aprobación favorable de Planificación (bloquear)
  freezing --> frozen: motor aprueba y se insertan las versiones 1
  freezing --> open: el motor rechaza, o el bloqueo vence sin aprobación
  frozen --> frozen: spec 008, versión n + 1 con solicitud de cambio aprobada
```

| Estado | Escrituras de enfoque, alcance, cronograma y presupuesto |
|---|---|
| `open` | Permitidas con el proyecto Activo y en Planificación. |
| `freezing` | Rechazadas (`PlanFrozen`), sin importar quién las pida. |
| `frozen` | Rechazadas (`PlanFrozen`); también si el proyecto vuelve a Planificación por un retroceso. |

**Invariantes de cada escritura:**

- Condición: `_id`, `version` y `status = open` en la misma actualización.
- Referencias íntegras: toda `scope_item_id`, `activity_id` y `predecessor_ids[]` apunta a un elemento que existe en el mismo documento.
- No se borra un elemento de alcance con hijos ni con actividades, ni una actividad con partidas o que sea predecesora de otra (se quita antes la dependencia).
- Un hito tiene una sola fecha; una actividad no empieza antes de que terminen sus predecesoras.

**Índices:**

| Índice | Campos | Motivo |
|---|---|---|
| `project_plans_project_unique` | `{project_id: 1}`, único | Un plan por proyecto y lectura directa desde la carpeta del proyecto. |

## Colección `plan_baselines`

Un documento por proyecto, tipo y versión. De solo anexado: nunca se edita ni se borra un documento.

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string | Obligatorio. |
| `kind` | string | `scope`, `schedule` o `cost`. |
| `version` | int | Empieza en 1; cada tipo tiene su numeración. |
| `snapshot` | objeto | Copia congelada (ver abajo). |
| `source` | objeto | `{type: phase_approval, transition_id, approved_on, approver: {stakeholder_id, name, role}}`. La spec 008 añade `{type: change_request, change_request_id}`. |
| `frozen_by` | string → `users._id` | Gerente que registró la aprobación. |
| `frozen_at` | fecha | |

**Contenido de `snapshot` por tipo:**

| Tipo | Contenido |
|---|---|
| `scope` | `approach`, `approach_rationale`, `scope_statement` y `items[]` (los `ScopeItem` con su `code` ya calculado). |
| `schedule` | `activities[]` con sus fechas, hito y predecesoras. |
| `cost` | `lines[]` (las `BudgetLine`) y `total_cents`. Las fechas de cada actividad se leen de la línea base de cronograma, que la spec 008 une por `activity_id` para repartir el valor planificado. |

**Índices:**

| Índice | Campos | Motivo |
|---|---|---|
| `plan_baselines_project_kind_version_unique` | `{project_id: 1, kind: 1, version: 1}`, único | Idempotencia de la finalización y lectura de la versión vigente. |

## Colección `team_members`

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string | Obligatorio; fijado al crear. |
| `name` | string | Obligatorio, de 1 a 120 caracteres. |
| `role` | string | Obligatorio, de 1 a 120 caracteres. |
| `email` | string o null | Formato de correo, hasta 254 caracteres. |
| `allocation` | int | Dedicación de 1 a 100 (%). |
| `joined_on` | fecha | Obligatoria. |
| `left_on` | fecha o null | No anterior a `joined_on` ni futura. Con valor, el miembro no recibe asignaciones nuevas. |
| `created_by` | string | |
| `created_at`, `updated_at` | fecha | |

**Índices:** `team_members_project_left_name_idx` `{project_id: 1, left_on: 1, name: 1}`.

## Colección `raci_assignments`

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string | Obligatorio. |
| `scope_item_id` | string | Id de un elemento de `project_plans.scope_items` (paquete de trabajo o elemento de backlog). |
| `member_id` | string → `team_members._id` | Miembro sin baja al asignar. |
| `role` | string | `R`, `A`, `C` o `I`. |
| `created_at`, `updated_at` | fecha | |

Una fila de la matriz (un `scope_item_id`) está **completa** con exactamente una celda `A` y al menos una `R`.

**Índices:** `raci_assignments_cell_unique` `{project_id: 1, scope_item_id: 1, member_id: 1}`, único.

## Colección `risks`

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string | Obligatorio. |
| `description` | string | Obligatoria, de 1 a 1000 caracteres. |
| `category_id` | string → `risk_categories._id` | Categoría activa al registrar. |
| `category_name` | string | Copia del nombre al registrar o editar. |
| `probability` | int | De 1 a 5. |
| `impact` | int | De 1 a 5. |
| `severity` | int | `probability * impact`, recalculada en cada escritura. |
| `response_strategy` | string | `avoid`, `mitigate`, `transfer`, `accept` o `escalate`. |
| `response_plan` | string | Obligatorio, hasta 1000 caracteres. |
| `owner` | objeto | `{type: team_member o stakeholder, id, name}`; obligatorio. |
| `created_by`, `updated_by` | string | |
| `created_at`, `updated_at` | fecha | |

**Valor derivado:** `level` (`low` de 1 a 4, `medium` de 5 a 12, `high` de 15 a 25).

**Índices:** `risks_project_severity_idx` `{project_id: 1, severity: -1}`.

## Colección `risk_categories`

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `name` | string | Obligatorio, de 1 a 80 caracteres, único sin distinguir mayúsculas. |
| `name_key` | string | `name` en minúsculas y sin tildes; sostiene el índice único. |
| `active` | bool | Una categoría inactiva no se ofrece en riesgos nuevos. |
| `order` | int | Orden de presentación. |
| `created_at`, `updated_at` | fecha | |

**Datos iniciales (idempotentes por `name_key`):** Técnico, De cronograma, De costo, De alcance, De calidad, Organizacional y Externo.

**Índices:** `risk_categories_name_key_unique` `{name_key: 1}`, único.

## Colección `communications`

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string | Obligatorio. |
| `information` | string | Qué se comunica; obligatorio, hasta 500 caracteres. |
| `stakeholder_ids` | lista de string | Al menos uno; interesados del proyecto (spec 004), activos al registrar. |
| `frequency` | string | `daily`, `weekly`, `biweekly`, `monthly`, `per_milestone` u `on_demand`. |
| `medium` | string | `email`, `meeting`, `report`, `chat` u `other`. |
| `owner` | objeto | `{type, id, name}`: miembro del equipo o interesado. |
| `created_by`, `updated_by` | string | |
| `created_at`, `updated_at` | fecha | |

**Índices:** `communications_project_idx` `{project_id: 1, created_at: 1}`.

## Colección `quality_criteria`

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string | Obligatorio. |
| `scope_item_id` | string o null | Elemento de alcance al que aplica; null si es general al proyecto. |
| `description` | string | Obligatoria, hasta 500 caracteres. |
| `metric` | string | Métrica u objetivo; obligatoria, hasta 300 caracteres. |
| `verification_method` | string | Cómo se verificará; obligatorio, hasta 300 caracteres. |
| `created_by`, `updated_by` | string | |
| `created_at`, `updated_at` | fecha | |

**Índices:** `quality_criteria_project_idx` `{project_id: 1}`.

## Cambios en archivos de otras specs

- `projects.deliverables[]` (spec 003): no cambia el modelo. Los entregables de Planificación solo cambian a través de `DeliverableService::completeByKey()` y `reopenByKey()`.
- `phase_transitions[].approver` (spec 004): sin cambios. La línea base lo copia en `source.approver`.

## Migraciones

| Archivo | PR | Contenido |
|---|---|---|
| `2026_12_09_000001_create_spec006_mongodb_indexes.php` | 1 | Índices de `project_plans` y `plan_baselines` (idempotente con `hasIndex`). |
| `2026_12_09_000002_reopen_spec006_planning_deliverables.php` | 1 | Reabre `development_approach`, `scope_wbs`, `schedule` y `cost_baseline` completados a mano en proyectos Activos en Planificación (FR-024a, research R5). |
| `2026_12_09_000003_create_spec006_register_indexes.php` | 2 | Índices de `team_members`, `raci_assignments`, `risks`, `risk_categories`, `communications` y `quality_criteria`. |
| `2026_12_09_000004_reopen_spec006_register_deliverables.php` | 2 | Reabre `raci_matrix`, `risk_register`, `communications_plan` y `quality_criteria` completados a mano. |

## Volumen esperado

Decenas de proyectos. Por proyecto, hasta 100 elementos de alcance, 200 actividades, 500 partidas, 50 riesgos y unas 30 comunicaciones. El plan pesa unos 250 KB como máximo y el resto de documentos, unos pocos KB cada uno; ninguna lista necesita paginarse.
