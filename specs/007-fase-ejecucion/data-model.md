# Modelo de datos de la fase de Ejecución

MongoDB 8.0 con `mongodb/laravel-mongodb`. Las cinco colecciones son nuevas. Ninguna guarda datos del plan: lo referencian por sus ids estables en texto ([planificacion-y-motor.md](../006-fase-planificacion/contracts/planificacion-y-motor.md), regla 2).

## Resumen: qué se embebe y qué se referencia

| Dato | Decisión | Motivo |
|---|---|---|
| Tarea, registro de trabajo, incidente | Un documento por registro, en su colección | Se consultan por proyecto, estado y tarea, y crecen (cientos de tareas, miles de registros). |
| Responsable de una tarea o un incidente | Subdocumento `{type, id, name}` con el nombre copiado | Es una referencia a un miembro del equipo (006). Si el miembro se da de baja o cambia de nombre, la tarea conserva el nombre con el que se asignó. |
| Miembro que trabajó en un registro | Subdocumento `{id, name}` con el nombre copiado | Mismo motivo. |
| Vínculo de una tarea con el plan | Referencia por `activity_id` o `backlog_item_id` | El plan es de otra spec y no se duplica. |
| Historial de presentaciones y decisiones de un entregable | Embebido en `delivery_items.history` | Se lee siempre junto al entregable y crece poco (unas pocas decisiones). |
| Entregable | Derivado del plan y de las tareas hasta que se presenta; solo entonces se guarda | El conjunto de elementos no cambia en la Ejecución (R5). |
| Declaración "Sin incidentes por ahora" | Documento propio por proyecto | Evita tocar el modelo del proyecto (003) y conserva quién y cuándo (R8). |
| Totales de horas y de costo | No se guardan; se calculan al leer | Evita desincronizarse al corregir o eliminar sin transacciones (R4). |

## Colección `tasks` (PR 1)

| Campo | Tipo | Notas |
|---|---|---|
| `_id` | ObjectId | Id estable de la tarea. |
| `project_id` | string | Obligatorio. |
| `name` | string | 1 a 120 caracteres. |
| `description` | string o null | Hasta 1000 caracteres. |
| `status` | string | `todo`, `in_progress`, `in_review` o `done` (`TaskStatus`). |
| `progress` | int | 0 a 100. `todo` implica 0 y `done` implica 100; los otros estados admiten 0 a 99. |
| `assignee` | `{type: 'team_member', id, name}` | Obligatorio al crear. Debe ser un miembro activo del equipo del mismo proyecto. |
| `planned_start`, `planned_end` | fecha | `planned_end` no es anterior a `planned_start`. |
| `actual_start` | fecha o null | Se fija al primer paso a un estado distinto de `todo`. |
| `actual_end` | fecha o null | Se fija al pasar a `done`; se borra al salir de `done`. |
| `activity_id` | string o null | Id de una actividad del plan que no sea hito. Excluyente con `backlog_item_id`. |
| `backlog_item_id` | string o null | Id de un elemento de alcance de tipo `backlog`. |
| `created_by`, `updated_by` | string | Id del usuario. |
| `created_at`, `updated_at` | fecha | |

**Índices:**

| Índice | Para qué |
|---|---|
| `{project_id: 1, status: 1}` | El tablero y el conteo por columna. |
| `{project_id: 1, activity_id: 1}` | Tareas de una actividad (avance y costo por actividad, y avisos). |
| `{project_id: 1, backlog_item_id: 1}` | Tareas de un elemento del backlog. |

## Colección `work_logs` (PR 1)

| Campo | Tipo | Notas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string | |
| `task_id` | string | Debe existir en `tasks` del mismo proyecto. |
| `worked_on` | fecha | No futura. |
| `member` | `{id, name}` | Miembro del equipo que trabajó. Si lo dieron de baja, solo vale para fechas anteriores a su baja. |
| `hours` | float | De 0 a 24 (`config('execution.max_hours')`), en múltiplos de 0,25. |
| `amount_cents` | int | Centavos de dólar, de 0 a `CharterData::MAX_BUDGET_CENTS`. |
| `note` | string o null | Hasta 500 caracteres. |
| `created_by`, `updated_by`, `created_at`, `updated_at` | | |

Regla: `hours > 0` o `amount_cents > 0`.

**Índices:** `{project_id: 1, task_id: 1, worked_on: -1}` (registros de una tarea, el más reciente primero) y `{project_id: 1, worked_on: -1}` (lista general).

## Colección `incidents` (PR 2)

| Campo | Tipo | Notas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string | |
| `title` | string | 1 a 160 caracteres. |
| `description` | string o null | Hasta 2000 caracteres. |
| `priority` | string | `low`, `medium`, `high` o `critical` (`IncidentPriority`). |
| `status` | string | `open`, `resolving` o `resolved` (`IncidentStatus`). |
| `assignee` | `{type: 'team_member', id, name}` | Miembro activo del equipo. |
| `reported_on` | fecha | Hoy al crear; editable, no futura. |
| `resolution` | string o null | Obligatorio al pasar a `resolved`. |
| `resolved_on` | fecha o null | Se fija al resolver y se borra al reabrir. |
| `task_id` | string o null | Tarea afectada, del mismo proyecto. |
| `created_by`, `updated_by`, `created_at`, `updated_at` | | |

**Índices:** `{project_id: 1, status: 1, priority: 1}` (filtros) y `{project_id: 1, reported_on: -1}` (orden por defecto).

## Colección `incident_declarations` (PR 2)

| Campo | Tipo | Notas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string | |
| `declared_by` | string | Id del usuario. |
| `declared_at` | fecha | |

**Índice:** `{project_id: 1}`, único (una declaración vigente por proyecto). Se elimina al registrar un incidente.

## Colección `delivery_items` (PR 2)

Guarda solo los entregables que ya se presentaron al menos una vez.

| Campo | Tipo | Notas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string | |
| `scope_item_id` | string | Id de un paquete de trabajo o de un elemento de backlog con tareas. |
| `status` | string | `in_progress`, `presented` o `accepted` (`DeliveryStatus`). Un rechazo lo devuelve a `in_progress`. |
| `history` | lista de `DeliveryEvent` | De más antiguo a más reciente. |
| `created_at`, `updated_at` | fecha | |

### Subdocumento `DeliveryEvent`

| Campo | Tipo | Notas |
|---|---|---|
| `id` | string | Lo fija el servicio, para que repetir una acción no duplique el evento. |
| `kind` | string | `presented`, `accepted`, `rejected` o `returned`. `returned` lo registra el sistema cuando un cambio en las tareas de un entregable presentado lo devuelve a trabajo (FR-025). |
| `on` | fecha | Fecha del evento (la de la decisión, no la de registro). |
| `by` | string | Id del usuario que lo registró (en `returned`, quien cambió la tarea). |
| `stakeholder` | `{id, name}` o null | Interesado que decidió; nulo en `presented`. |
| `reason` | string o null | Obligatorio en `rejected`, hasta 1000 caracteres; en `returned`, un texto automático con el cambio de la tarea. |

**Índice:** `{project_id: 1, scope_item_id: 1}`, único.

### Máquina de estados de un entregable

```mermaid
stateDiagram-v2
  [*] --> EnTrabajo: tiene tareas
  EnTrabajo --> Presentado: todas las tareas Hechas
  Presentado --> Aceptado: decisión favorable
  Presentado --> EnTrabajo: rechazo con motivo
  Presentado --> EnTrabajo: cambio en sus tareas
```

Un entregable aceptado impide mover o eliminar sus tareas. Un rechazo devuelve las tareas "Hechas" a "En curso" con avance 99.

### Máquina de estados de una tarea

```mermaid
stateDiagram-v2
  [*] --> PorHacer
  PorHacer --> EnCurso
  EnCurso --> EnRevision
  EnRevision --> Hecha
  EnCurso --> Hecha
  EnRevision --> EnCurso
  Hecha --> EnCurso: reabrir
  EnCurso --> PorHacer
```

Todos los pasos son válidos desde el control "Mover a" (no se fuerza un orden); el diagrama muestra el flujo habitual. Las reglas de avance y fechas de cada paso están en [research.md](research.md) R3.

## Cambios en archivos de otras specs

Ninguno en el modelo de datos de otras specs. Se añaden cuatro claves a `managed_keys` de `config/deliverables.php` (003) y se lee `project_plans` (006) sin escribirlo.

## Migraciones

| Migración | PR | Qué hace |
|---|---|---|
| `…_create_spec007_task_indexes` | 1 | Índices de `tasks` y `work_logs`. Idempotente. |
| `…_reopen_spec007_manual_deliverables` | 1 | Reabre `task_board` y `actuals_log` completados a mano en proyectos Activos en Ejecución, con actor nulo. |
| `…_create_spec007_incident_indexes` | 2 | Índices de `incidents`, `incident_declarations` y `delivery_items`. |
| `…_reopen_spec007_incident_deliverables` | 2 | Ídem para `issue_log` y `client_acceptance`. |

## Volumen esperado

Hasta 500 tareas, 10 000 registros de trabajo y 500 incidentes por proyecto, con un máximo realista de 200 tareas, unos 2000 registros y 50 incidentes. Con 5 proyectos de demostración, unos 300 documentos en total. Cada página hace una o dos lecturas indexadas por proyecto.
