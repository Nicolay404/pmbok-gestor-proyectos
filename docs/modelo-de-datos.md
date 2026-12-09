# Modelo de datos (MongoDB)

Resumen consolidado de las colecciones de la aplicación, qué se **embebe**, qué se **referencia** y qué **índices** existen. El detalle campo por campo de cada colección está en el `data-model.md` de su spec ([001](../specs/001-base-y-ci/data-model.md) a [011](../specs/011-observabilidad/data-model.md)); este documento es la vista de conjunto que pide la constitución (principio XI). Motor: MongoDB 8.0 con `mongodb/laravel-mongodb` ^5.7.

## 1. Criterio de modelado

MongoDB no tiene transacciones entre documentos en esta aplicación ni uniones eficientes, así que el modelo sigue una regla simple:

| Se **embebe** cuando... | Se **referencia** (colección propia con `project_id`) cuando... |
|---|---|
| El dato nace, se lee y se borra siempre junto con su padre. | El dato crece sin límite o se consulta por sí solo. |
| Su cardinalidad es pequeña y acotada. | Lo editan varias personas a la vez o necesita su propia historia. |
| Se necesita una lectura única y atómica del conjunto. | Debe filtrarse, ordenarse o contarse por separado. |

Todo dato que cuelga de un proyecto lleva el campo **`project_id`** indexado y usa el trait `ProjectScoped`, de modo que ninguna consulta cruza datos de otro proyecto (constitución, principio II). El Superadmin ve todos; cada Administrador solo sus proyectos.

## 2. Mapa de colecciones

```mermaid
erDiagram
    users ||--o{ projects : "gerente (manager_id)"
    projects ||--o| project_charters : "project_id"
    projects ||--o{ stakeholders : "project_id"
    projects ||--o| project_plans : "project_id"
    projects ||--o{ plan_baselines : "project_id"
    projects ||--o{ team_members : "project_id"
    projects ||--o{ raci_assignments : "project_id"
    projects ||--o{ risks : "project_id"
    projects ||--o{ communications : "project_id"
    projects ||--o{ quality_criteria : "project_id"
    projects ||--o{ tasks : "project_id"
    tasks ||--o{ work_logs : "task_id"
    projects ||--o{ incidents : "project_id"
    projects ||--o{ delivery_items : "project_id"
    projects ||--o{ change_requests : "project_id"
    projects ||--o{ evm_snapshots : "project_id"
    projects ||--o{ lessons_learned : "project_id"
    projects ||--o{ closing_reports : "project_id"
    projects ||--o{ kpi_snapshots : "project_id"
    projects ||--o{ sponsor_satisfactions : "project_id"
    projects ||--o{ training_records : "project_id"
    risk_categories ||--o{ risks : "category_id"
    deliverable_templates ||--o{ projects : "template_id (copia embebida)"
    users ||--o{ audit_logs : "actor_id"
```

## 3. Colecciones, qué contienen y sus índices

Los índices salen de las migraciones `database/migrations/*_indexes.php` y se comprobaron en la base real con `getIndexes()`.

### Usuarios, auditoría y configuración global

| Colección | Contenido | Índices |
|---|---|---|
| `users` | Cuenta, rol (`superadmin` o `manager`, el gerente) y estado `active`. Embebe `dashboard_preferences` (tableros y vistas guardadas del usuario, acotado a 2 alcances). | `email` único; `(role, active)` |
| `password_reset_tokens` | Tokens de restablecimiento de contraseña. | `email` único; `expires_at` con TTL (se borra solo) |
| `audit_logs` | Bitácora inmutable: quién, qué, sobre qué, y los valores `before` y `after` embebidos. | `occurred_at` desc; `(actor_id, occurred_at)`; `(action, occurred_at)`; `(subject_type, subject_id, occurred_at)` |
| `deliverable_templates` | Plantilla global de entregables por fase (la edita el Superadmin). | `key` único; `(phase, active, order)` |
| `project_statuses` | Estados administrativos del proyecto y su token de color. | `key` único |
| `risk_categories` | Catálogo de categorías de riesgo. | `name_key` único |
| `kpi_settings` | Metas y umbrales de los KPI del CMI. | `code` único; `perspective` |
| `dashboard_defaults` | Diseño del tablero por defecto por alcance y rol (máximo 3 documentos). | `(scope, role)` único |

### El proyecto como documento agregado ([ADR-004](decisions/ADR-004-proyecto-documento-agregado.md))

| Colección | Qué se embebe | Índices |
|---|---|---|
| `projects` | **Embebe** `deliverables[]` (copia de la plantilla por fase, con su estado) y `phase_transitions[]` (aprobaciones de paso). Referencia al gerente con `manager_id`. El campo `version` permite escrituras optimistas. | `(manager_id, updated_at)`; `updated_at` desc; `(current_phase, status)` |

Los entregables y las transiciones se embeben porque nunca se consultan sin su proyecto, son pocos (unas decenas) y la regla "no avanzar sin cumplir los entregables obligatorios" necesita leerlos y escribirlos de forma atómica.

### Fase de Inicio

| Colección | Contenido | Índices |
|---|---|---|
| `stakeholders` | Registro de interesados con poder e interés (matriz). | `(project_id, status, name)` |
| `project_charters` | Un acta por proyecto. **Embebe** `history[]` (versiones y decisión del sponsor). | `project_id` único |

### Fase de Planificación

| Colección | Contenido | Índices |
|---|---|---|
| `project_plans` | Un plan por proyecto. **Embebe** `scope_items[]` (EDT y backlog), `activities[]` (cronograma) y `budget_lines[]`, porque se editan juntos y se congelan juntos. `version` evita sobrescrituras. | `project_id` único |
| `plan_baselines` | Líneas base congeladas (alcance, cronograma y costo), con el `snapshot` inmutable embebido ([ADR-006](decisions/ADR-006-congelacion-de-lineas-base.md)). | `(project_id, kind, version)` único |
| `team_members` | Miembros del equipo y su asignación. | `(project_id, left_on, name)` |
| `raci_assignments` | Una fila por entregable y miembro. Referenciada porque crece como filas por columnas. | `(project_id, scope_item_id, member_id)` único |
| `risks` | Registro de riesgos con probabilidad, impacto y severidad. | `(project_id, severity)`; `(project_id, status, severity)` |
| `communications` | Plan de comunicaciones. | `(project_id, created_at)` |
| `quality_criteria` | Criterios de calidad por elemento del alcance. | `project_id` |

### Fase de Ejecución

| Colección | Contenido | Índices |
|---|---|---|
| `tasks` | Tareas del tablero Kanban, ligadas a actividades del plan. | `(project_id, status)`; `(project_id, activity_id)`; `(project_id, backlog_item_id)` |
| `work_logs` | Horas y costo real por tarea. Colección propia: crece cada día. | `(project_id, task_id, worked_on)`; `(project_id, worked_on)` |
| `incidents` | Incidentes y su resolución. | `(project_id, status, priority)`; `(project_id, reported_on)` |
| `incident_declarations` | La declaración "Sin incidentes por ahora". | `project_id` único |
| `delivery_items` | Aceptación del cliente por entregable. **Embebe** `history[]`. | `(project_id, scope_item_id)` único |

### Seguimiento y control

| Colección | Contenido | Índices |
|---|---|---|
| `change_requests` | Solicitudes de cambio con su decisión y las líneas base resultantes. | `(project_id, code)` único; `(project_id, status, created_at)` |
| `change_declarations` | La declaración "Sin solicitudes de cambio pendientes". | `project_id` único |
| `evm_snapshots` | Cortes de valor ganado (BAC, PV, EV, AC, CPI, SPI, EAC...), inmutables. | `(project_id, cut_off_date, created_at)` |
| `lessons_learned` | Lecciones aprendidas del proyecto. | `(project_id, domain, recorded_on)`; `(project_id, category, recorded_on)` |

### Cierre y CMI

| Colección | Contenido | Índices |
|---|---|---|
| `closing_reports` | Informe final versionado contra las líneas base; `figures` embebido. | `(project_id, version)` único |
| `lesson_consolidations` | Confirmación de que las lecciones se revisaron antes del cierre. | `project_id` único |
| `kpi_snapshots` | Serie histórica de los 13 KPI por fecha de corte (`metrics` embebido). | `(project_id, cut_off_date, created_at)` |
| `sponsor_satisfactions` | Evaluaciones de satisfacción del sponsor. | `(project_id, evaluated_on)` |
| `training_records` | Registros de capacitación del equipo. | `(project_id, trained_on)`; `(project_id, team_member_id)` |

## 4. Reglas que dependen de los índices

- **Filtro por proyecto siempre indexado:** todas las colecciones de proyecto empiezan su índice compuesto por `project_id`, así el aislamiento por proyecto no degrada la consulta.
- **Unicidad en la base y no solo en el código:** una carpeta, un acta, un plan por proyecto, un código de solicitud de cambio por proyecto, una fila RACI por entregable y miembro. Una carrera entre dos peticiones falla en el índice y no crea duplicados.
- **Datos que caducan solos:** `password_reset_tokens.expires_at` usa un índice TTL.
- **Series temporales inmutables:** `evm_snapshots`, `kpi_snapshots`, `plan_baselines` y `audit_logs` solo se insertan; el histórico nunca se reescribe.
- **Concurrencia sin transacciones:** donde varios actores editan el mismo documento (`projects`, `project_plans`) hay un campo `version` y las listas embebidas se reemplazan de forma atómica.

## 5. Por qué MongoDB

El proyecto es un agregado natural (un documento con sus fases, entregables y transiciones), los entregables cambian de forma entre fases y las preferencias de tablero de cada usuario son un documento flexible. Eso se expresa con menos tablas y sin uniones que en un modelo relacional, a cambio de aceptar sin transacciones entre documentos, lo que se resuelve con versionado optimista e índices únicos. La decisión está en [ADR-002](decisions/ADR-002-decisiones-iniciales.md) y el aislamiento por proyecto en la [spec 002](../specs/002-usuarios-roles/data-model.md).
