# Modelo de datos: Portafolio de proyectos y motor de fases

**Spec**: [spec.md](spec.md) | **Plan**: [plan.md](plan.md) | **Decisión de arquitectura**: [ADR-004](../../docs/decisions/ADR-004-proyecto-documento-agregado.md)

Base de datos: MongoDB 8.0 (servidor único, sin transacciones). Los nombres de colecciones y campos están en inglés; las etiquetas de la interfaz, en español.

## Resumen: qué se embebe y qué se referencia

| Dato | Dónde vive | Embebido o referenciado | Motivo |
|---|---|---|---|
| Proyecto | `projects` | Raíz del agregado | Es la unidad de autorización (Policy por proyecto) y de consistencia. |
| Entregables del proyecto | `projects.deliverables[]` | **Embebido** | La regla de avance (FR-012) y el cambio de fase (FR-013) deben verse y aplicarse en la misma escritura atómica. Acotado: unas 20 a 40 entradas por proyecto. |
| Historial de pasos de fase | `projects.phase_transitions[]` | **Embebido**, solo anexado | Avance + registro en una sola escritura (FR-015). Acotado: 4 avances más rechazos y retrocesos, del orden de decenas. |
| Gerente asignado | `projects.manager_id` | **Referenciado** a `users` (spec 002) | El usuario es de la 002 y cambia (nombre, estado activo); se reasigna (FR-002). |
| Plantilla de entregables | `deliverable_templates` | Colección propia; el proyecto guarda una **copia** | La copia congela lo exigido a cada proyecto (clarificación 2). Se conserva `template_id` para trazar el origen. |
| Catálogo de estados | `project_statuses` | Colección propia; el proyecto guarda solo la `key` | La presentación es editable (FR-019a) y debe cambiar en todos los proyectos a la vez. |
| Archivos de evidencia | Disco privado de Laravel | El documento guarda solo la **ruta y metadatos** | Los binarios no van en MongoDB (límite de 16 MB por documento y consultas más pesadas). |
| Bitácora de auditoría | Colección de la spec 002 | Referencia al proyecto por `subject_id` | Es transversal a todo el sistema; la define la 002. |

**Tamaño estimado de un proyecto:** 40 entregables × ~1 KB + 30 pasos × ~1 KB ≈ 70 KB, muy lejos del límite de 16 MB.

## Colección `projects`

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `name` | string | Obligatorio, 3 a 120 caracteres. |
| `description` | string | Opcional, hasta 2000 caracteres. |
| `planned_start` | date | Obligatoria. |
| `planned_end` | date | Obligatoria, mayor o igual que `planned_start`. |
| `manager_id` | ObjectId → `users._id` | Obligatorio; usuario con rol Administrador y activo al asignarse (FR-003). |
| `current_phase` | string (enum `Phase`) | `initiation`, `planning`, `execution`, `monitoring_control`, `closing`. Empieza en `initiation`. |
| `status` | string (enum `ProjectStatus`) | `active`, `paused`, `closed`, `cancelled`. Empieza en `active`. |
| `status_reason` | string o null | Motivo del último cambio de estado manual (pausa, reactivación, cancelación). |
| `version` | int | Control optimista; empieza en 1 y se incrementa en cada escritura del motor (R2). |
| `deliverables` | array de `ProjectDeliverable` | Ver abajo. |
| `phase_transitions` | array de `PhaseTransition` | Ver abajo. Solo `$push`; nunca se edita ni se borra un elemento. |
| `created_by` | ObjectId → `users._id` | Superadmin que lo creó. |
| `created_at`, `updated_at` | date | Timestamps de Laravel. `updated_at` es la "última modificación" del portafolio. |

### Subdocumento `ProjectDeliverable`

| Campo | Tipo | Reglas |
|---|---|---|
| `id` | string (ObjectId en texto) | Identificador estable dentro del proyecto, usado en las rutas. |
| `key` | string o null | Copiado de la plantilla (`project_charter`, …). Null en los añadidos por el gerente. |
| `template_id` | ObjectId o null | Origen en `deliverable_templates`. Null si `origin = project`. |
| `origin` | string | `template` o `project` (añadido por el gerente, FR-008a). |
| `phase` | string (enum `Phase`) | Fase a la que pertenece. |
| `name` | string | 3 a 120 caracteres. |
| `description` | string | Hasta 1000 caracteres. |
| `domains` | array de string (enum `PerformanceDomain`) | Al menos uno de los 8 dominios PMBOK 7. |
| `mandatory` | bool | Copiado de la plantilla. `origin = project` siempre es `false` (FR-008a). No se puede cambiar. |
| `order` | int | Orden de presentación dentro de la fase. |
| `status` | string | `pending` o `completed`. |
| `evidence` | objeto o null | `{type: "file", path, original_name, mime, size}` o `{type: "link", url}`. Obligatoria para completar si `mandatory` (FR-010). |
| `comment` | string o null | Hasta 1000 caracteres. |
| `completed_by` | ObjectId o null | Usuario que lo marcó como completo. |
| `completed_at` | date o null | |
| `added_by` | ObjectId o null | Gerente que lo añadió (solo `origin = project`). |

**Reglas de estado del entregable:**

```mermaid
stateDiagram-v2
  [*] --> pending: copia de plantilla o alta del gerente
  pending --> completed: gerente completa (evidencia si es obligatorio)
  completed --> pending: gerente reabre (la evidencia anterior queda en la auditoría)
  pending --> [*]: gerente quita (solo origin = project)
```

- Solo se completa, reabre, añade o quita en un proyecto `active`, por su gerente, y en la fase actual (completar y reabrir) o en la actual y futuras (añadir y quitar).
- Al reabrir, `evidence`, `completed_by` y `completed_at` vuelven a null; el valor anterior queda en la bitácora (FR-010).

### Subdocumento `PhaseTransition`

| Campo | Tipo | Reglas |
|---|---|---|
| `id` | string | Identificador estable (para descargar el adjunto). |
| `type` | string | `advance` (aprobación favorable), `rejection` (aprobación rechazada) o `retreat` (retroceso del Superadmin). |
| `from_phase` | string | Fase de origen. |
| `to_phase` | string | Fase destino. En `rejection` es igual a `from_phase`. |
| `approver` | objeto o null | `{name, role}` (hasta 120 caracteres cada uno). Obligatorio en `advance` y `rejection`; null en `retreat`. La spec 004 añadirá `stakeholder_id`. |
| `approved_on` | date o null | Fecha de la decisión; no puede ser futura. Null en `retreat`. |
| `comment` | string | Obligatorio (FR-011). En `retreat` guarda el motivo obligatorio (FR-006a). |
| `attachment` | objeto o null | Igual que `evidence` de tipo archivo. Opcional. |
| `recorded_by` | ObjectId | Quien lo registró (gerente en `advance` y `rejection`, Superadmin en `retreat`). |
| `recorded_at` | date | Momento del registro. |

## Máquina de estados del proyecto

```mermaid
stateDiagram-v2
  direction LR
  state "Fase (current_phase)" as F {
    initiation --> planning: advance
    planning --> execution: advance
    execution --> monitoring_control: advance
    monitoring_control --> closing: advance
    planning --> initiation: retreat
    execution --> planning: retreat
    monitoring_control --> execution: retreat
    closing --> monitoring_control: retreat
  }
```

```mermaid
stateDiagram-v2
  direction LR
  [*] --> active
  active --> paused: Superadmin, con motivo
  paused --> active: Superadmin, con motivo
  active --> cancelled: Superadmin, con motivo
  paused --> cancelled: Superadmin, con motivo
  active --> closed: aprobación favorable en closing (FR-014)
  closed --> [*]
  cancelled --> [*]
```

**Invariantes (los comprueba `PhaseEngine` y los prueba la suite):**

1. `advance` solo si `status = active`, la fase no es `closing` o, si lo es, termina en `closed` sin cambiar `current_phase`.
2. `advance` solo si no hay ningún entregable con `phase = current_phase`, `mandatory = true` y `status = pending` (FR-012).
3. `to_phase` de `advance` es siempre `current_phase.next()`; nunca se salta (FR-006).
4. `retreat` solo por el Superadmin, con `status = active`, `current_phase ≠ initiation` y `to_phase = current_phase.previous()` (FR-006a).
5. Un proyecto `closed` o `cancelled` no admite ninguna escritura; `paused` solo admite el cambio de estado y la edición de datos por el Superadmin.

## Colección `deliverable_templates`

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `key` | string | Único, `snake_case`, inmutable una vez creado. |
| `phase` | string (enum `Phase`) | |
| `name`, `description` | string | Como en `ProjectDeliverable`. |
| `domains` | array de string | Al menos un dominio PMBOK 7 (historia 5, escenario 2). |
| `mandatory` | bool | |
| `active` | bool | Desactivar en lugar de borrar: los proyectos ya creados conservan su copia. |
| `order` | int | Orden dentro de la fase. |
| `created_at`, `updated_at` | date | |

## Colección `project_statuses`

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `key` | string | `active`, `paused`, `closed`, `cancelled`. Único. Nunca se crea ni se borra desde la aplicación. |
| `label` | string | Nombre visible, 2 a 40 caracteres. |
| `description` | string | Hasta 300 caracteres. |
| `color_token` | string | Uno de los pares de la tabla "Estados de proyecto" de la guía de diseño (R5): `primary`, `primary-strong`, `neutral`, `dark`, `outline`. Valores por defecto: Activo `primary`, En pausa `neutral`, Cerrado `dark`, Cancelado `outline`. |
| `updated_at` | date | |

## Enumeraciones (código, no colecciones)

- `Phase`: `initiation`, `planning`, `execution`, `monitoring_control`, `closing`, con `order()`, `next()`, `previous()`, `label()` en español y `tokens()` de la guía de diseño.
- `ProjectStatus`: `active`, `paused`, `closed`, `cancelled`, con `allowsWork()` y `isFinal()`.
- `PerformanceDomain`: `stakeholders`, `team`, `development_approach`, `planning`, `project_work`, `delivery`, `measurement`, `uncertainty`, con `label()` en español.
- `TransitionType`: `advance`, `rejection`, `retreat`.

## Índices

Se crean con migraciones de `mongodb/laravel-mongodb`.

| Colección | Índice | Consulta que atiende |
|---|---|---|
| `projects` | `{manager_id: 1, updated_at: -1}` | Portafolio del gerente ordenado por última modificación; Policy "proyectos de este gerente"; aviso de gerentes desactivados. |
| `projects` | `{updated_at: -1}` | Portafolio del Superadmin sin filtros. |
| `projects` | `{current_phase: 1, status: 1}` | Filtros por fase y estado, y sus contadores. |
| `deliverable_templates` | `{key: 1}` único | Copia al crear y búsqueda por clave desde las specs 004 a 009. |
| `deliverable_templates` | `{phase: 1, active: 1, order: 1}` | Plantilla vigente por fase. |
| `project_statuses` | `{key: 1}` único | Lectura del catálogo. |

No se indexan los arrays embebidos (`deliverables`, `phase_transitions`): siempre se leen junto con su proyecto por `_id`.

## Datos semilla

- `DeliverableTemplateSeeder`: plantilla inicial de [research.md](research.md#r4-plantilla-inicial-fr-009). Idempotente.
- `ProjectStatusSeeder`: los 4 estados con nombre, descripción y token por defecto. Idempotente.
- `DemoProjectSeeder` (FR-021): 5 proyectos repartidos entre los gerentes de demostración de la spec 002, uno en cada fase, con estados variados (uno En pausa y uno Cerrado), entregables completados con evidencia de tipo enlace y un historial de pasos coherente con su fase (SC-006).
