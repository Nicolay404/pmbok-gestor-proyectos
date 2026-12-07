# Modelo de datos: Fase de Inicio

MongoDB 8.0 con `mongodb/laravel-mongodb` ^5.7, misma conexión y convenciones que la spec 003: los identificadores de referencia se guardan como cadena (ObjectId en texto) y los ids embebidos no se renombran (`rename_embedded_id_field => false`).

## Resumen: qué se embebe y qué se referencia

| Dato | Dónde | Por qué |
|---|---|---|
| Interesados | Colección propia `stakeholders`, con `project_id` | Artefacto de fase: el contrato del motor prohíbe embeberlo en `projects` (regla 3). Se consulta solo y por proyecto, y lo usan las fases siguientes. |
| Acta de constitución | Colección propia `project_charters`, un documento por proyecto | Igual que los interesados. Contiene textos largos que harían crecer el agregado. |
| Decisiones del sponsor y reaperturas | Embebidas en `project_charters.history[]` | Cambiar el estado del acta y registrar la decisión deben ser una sola escritura atómica (research R2). Son pocas (unidades por proyecto). |
| Sponsor del acta | Referencia `sponsor_id` → `stakeholders._id` | Una sola fuente de verdad (R1). La copia de nombre y rol se guarda solo en los registros históricos. |
| Persona que aprueba un paso de fase | `projects.phase_transitions[].approver.stakeholder_id` (referencia) más `name` y `role` (copia) | La referencia enlaza con el registro (FR-017); la copia conserva el dato histórico si el interesado cambia (historia 4, escenario 4). |
| Estado de los entregables de Inicio | `projects.deliverables[]` (spec 003), escrito solo por el servicio del motor | Regla 1 del contrato: no se escribe directamente en los campos del motor. |

## Colección `stakeholders`

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string (ObjectId en texto) → `projects._id` | Obligatorio. Fijado al crear; nunca cambia. |
| `name` | string | Obligatorio, de 1 a 120 caracteres. |
| `role` | string | Obligatorio, de 1 a 120 caracteres (rol en el proyecto: "Sponsor", "Usuario líder", …). |
| `organization` | string o null | Hasta 120 caracteres. |
| `email` | string o null | Formato de correo, hasta 254 caracteres. |
| `power` | int | Obligatorio, entero de 1 a 5 (clarificación 3). |
| `interest` | int | Obligatorio, entero de 1 a 5. |
| `engagement_strategy` | string | Obligatorio, de 1 a 1000 caracteres. |
| `status` | string | `active` o `inactive`. Empieza en `active`. |
| `deactivated_on` | date o null | Obligatorio al desactivar; no puede ser futura. Null si está activo. |
| `deactivation_reason` | string o null | Obligatorio al desactivar, hasta 500 caracteres. |
| `used` | bool | Empieza en `false`. Pasa a `true`, y no vuelve atrás, al ser elegido como sponsor, al registrar una decisión del sponsor o al aprobar un paso de fase (R10). |
| `created_by` | string → `users._id` | Gerente que lo registró. |
| `created_at`, `updated_at` | date | Timestamps de Laravel. |

**Valor derivado (no se guarda):** `quadrant`, calculado con los niveles: 4 y 5 son alto; 1 a 3 son bajo (FR-002).

| Poder | Interés | Cuadrante (`quadrant`) | Sugerencia que muestra la matriz |
|---|---|---|---|
| Alto | Alto | `manage_closely` · Gestionar de cerca | Involucrar en las decisiones clave. |
| Alto | Bajo | `keep_satisfied` · Mantener satisfecho | Consultar y atender sus necesidades. |
| Bajo | Alto | `keep_informed` · Mantener informado | Informar con regularidad. |
| Bajo | Bajo | `monitor` · Monitorear | Seguimiento con esfuerzo mínimo. |

**Invariantes:**

- Un interesado pertenece a un solo proyecto (supuesto de la spec).
- Solo se elimina si `used = false`; la eliminación filtra por `used: false` en la propia escritura (FR-003a).
- Un interesado `inactive` no puede elegirse como sponsor ni como persona que aprueba (FR-003, FR-017).
- En Inicio, el sponsor del acta no se puede desactivar (FR-003b); la escritura de desactivación lo comprueba leyendo el acta justo antes (ventana aceptada: en el peor caso el acta queda con un sponsor inactivo, que se corrige al elegir otro).

**Índices:**

| Índice | Campos | Motivo |
|---|---|---|
| `stakeholders_project_status_name_idx` | `{project_id: 1, status: 1, name: 1}` | Consulta principal: registro y matriz del proyecto, con filtro de activos y orden por nombre (constitución XI). También sirve para contar los activos que usa la sincronización (R3). |

## Colección `project_charters`

| Campo | Tipo | Reglas |
|---|---|---|
| `_id` | ObjectId | |
| `project_id` | string → `projects._id` | Obligatorio y único. |
| `objective` | string o null | Hasta 2000 caracteres. Obligatorio para registrar una decisión. |
| `business_justification` | string o null | Hasta 4000 caracteres. Ídem. |
| `high_level_scope` | string o null | Hasta 4000 caracteres. Ídem. |
| `preliminary_budget_cents` | int o null | Centavos de USD, mayor que 0 y hasta 99 999 999 999 (R7). Ídem. |
| `preliminary_start` | date o null | Ídem. Al crear el acta se propone `projects.planned_start`. |
| `preliminary_end` | date o null | No anterior a `preliminary_start` (FR-010). Ídem. Se propone `projects.planned_end`. |
| `sponsor_id` | string o null → `stakeholders._id` | Interesado activo del mismo proyecto. Ídem. |
| `assumptions` | array de string | De 0 a 20 elementos de hasta 300 caracteres. Al menos uno para registrar una decisión. |
| `constraints` | array de string | Igual que `assumptions`. |
| `status` | string | `draft` o `approved`. |
| `version` | int | Control optimista; empieza en 1 y se incrementa en cada escritura (R2). |
| `history` | array de `CharterEvent` | Solo `$push`; nunca se edita ni se borra un elemento (FR-013). |
| `created_by`, `updated_by` | string → `users._id` | |
| `created_at`, `updated_at` | date | |

### Subdocumento `CharterEvent`

| Campo | Tipo | Reglas |
|---|---|---|
| `id` | string | Identificador estable (para descargar el adjunto). |
| `type` | string | `approved`, `rejected` (decisiones del sponsor) o `reopened` (reapertura del gerente, FR-014). |
| `sponsor` | objeto o null | `{stakeholder_id, name, role}`: copia del sponsor en el momento de la decisión. Null en `reopened`. |
| `decided_on` | date o null | Fecha de la decisión; no futura. Null en `reopened`. |
| `comment` | string | Obligatorio, hasta 2000 caracteres. En `reopened` guarda el motivo. |
| `attachment` | objeto o null | Igual que `evidence` de tipo archivo de la spec 003 (R12). Solo en decisiones. |
| `recorded_by` | string → `users._id` | Gerente. |
| `recorded_at` | date | |

**Índices:**

| Índice | Campos | Motivo |
|---|---|---|
| `project_charters_project_unique` | `{project_id: 1}`, único | Un acta por proyecto (FR-008) y lectura directa desde la carpeta del proyecto. |

## Máquina de estados del acta

```mermaid
stateDiagram-v2
  direction LR
  [*] --> draft: guardar por primera vez
  draft --> draft: guardar cambios
  draft --> draft: decisión rechazada (history: rejected)
  draft --> approved: decisión aprobada, acta completa (history: approved)
  approved --> draft: reabrir con motivo (history: reopened)
```

| Transición | Condición (en la escritura) | Efecto en los entregables (R3) |
|---|---|---|
| Guardar | `status = draft`, `version` coincide, proyecto Activo y en Inicio | Ninguno. |
| Decisión aprobada | `status = draft`, `version` coincide, todos los campos obligatorios presentes, sponsor activo | `project_charter` y `sponsor_approval` pasan a completos. |
| Decisión rechazada | `status = draft`, `version` coincide, acta completa | Ninguno. |
| Reabrir | `status = approved`, `version` coincide, proyecto Activo y en Inicio | `project_charter` y `sponsor_approval` vuelven a pendiente. |

Fuera de Inicio, o con el proyecto En pausa, Cerrado o Cancelado, ninguna transición está permitida (FR-015, FR-019).

## Cambios en `projects` (spec 003)

- `phase_transitions[].approver` pasa de `{name, role}` a `{stakeholder_id, name, role}` en los registros nuevos. Los anteriores conservan `{name, role}` sin `stakeholder_id` (FR-018). No se modifica ningún registro existente.
- No se añaden campos. Los entregables de Inicio solo cambian a través de `DeliverableService::completeByKey()` y `reopenByKey()` (contrato del motor).

## Migraciones

1. `2026_12_08_000001_create_spec004_mongodb_indexes.php`: los dos índices de arriba (idempotente, con `hasIndex`).
2. `2026_12_08_000002_reopen_spec004_initiation_deliverables.php`: FR-016a (research R6).

## Volumen esperado

Decenas de proyectos, entre 5 y 30 interesados por proyecto y un acta de unos 15 KB con su historial. No hace falta paginar el registro.
