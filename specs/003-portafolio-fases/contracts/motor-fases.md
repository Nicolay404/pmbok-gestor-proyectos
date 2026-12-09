# Contrato del motor de fases (para las specs 004 a 009)

El motor de fases es el mecanismo que reutilizan las specs de cada fase. Este documento fija lo que pueden usar y lo que no deben tocar.

## Servicios públicos

### `App\Services\PhaseEngine`

| Operación | Quién la dispara | Efecto | Errores |
|---|---|---|---|
| `missingMandatory(Project $p): Collection` | Vistas y otras specs | Entregables obligatorios pendientes de la fase actual. | |
| `canAdvance(Project $p): bool` | Vistas | `true` si está activo y sin obligatorios pendientes. | |
| `recordApproval(Project $p, int $version, ApprovalData $d, User $by): Project` | Gerente | `approved`: avanza (o cierra en `closing`). `rejected`: registra el rechazo sin cambiar de fase. Una sola escritura atómica. Desde la spec 004, si `ApprovalData` trae `stakeholderId`, guarda `approver: {stakeholder_id, name, role}`; las specs llegan aquí a través de `PhaseApprovalService` (ver regla 5). | `MandatoryDeliverablesPending` (con la lista), `ProjectNotActive`, `StaleProject` |
| `retreat(Project $p, int $version, string $reason, User $by): Project` | Superadmin | Vuelve a la fase anterior y registra el motivo. | `CannotRetreat`, `ProjectNotActive`, `StaleProject` |

### `App\Services\DeliverableService`

| Operación | Efecto | Errores |
|---|---|---|
| `complete(Project $p, string $deliverableId, ?Evidence $e, ?string $comment, User $by)` | Marca como completo. Exige evidencia si es obligatorio. Rechaza los entregables con clave de `config('deliverables.managed_keys')` (spec 004). | `EvidenceRequired`, `DeliverableNotInCurrentPhase`, `ProjectNotActive`, `DeliverableManagedByArtifact` |
| `completeByKey(Project $p, string $key, Evidence $e, User $by)` | **Para las specs 004 a 009:** completa el entregable cuya `key` coincide (por ejemplo, `project_charter` cuando el acta queda aprobada). La evidencia es un enlace interno al artefacto. Si no está en la fase actual, no hace nada y devuelve `false`. | `ProjectNotActive` |
| `reopenByKey(Project $p, string $key, ?User $by): bool` | **Spec 004, para las specs 004 a 009:** gemelo de `completeByKey()`. Reabre el entregable completo de la fase actual con esa `key`. Devuelve `false` si no está en la fase actual, ya está pendiente o el proyecto no está Activo. El actor nulo representa al sistema. | |
| `reopen(Project $p, string $deliverableId, User $by)` | Vuelve a pendiente. Rechaza los entregables con clave gestionada (spec 004). | `DeliverableNotInCurrentPhase`, `ProjectNotActive`, `DeliverableManagedByArtifact` |
| `addOptional(Project $p, Phase $phase, DeliverableData $d, User $by)` | Añade un opcional en la fase actual o futura (FR-008a). | `PhaseAlreadyCompleted`, `ProjectNotActive` |
| `removeOptional(Project $p, string $deliverableId, User $by)` | Quita un opcional añadido por el gerente y pendiente. | `CannotRemoveDeliverable` |

Todas las operaciones escriben en la bitácora (FR-020) y lanzan excepciones de dominio en `App\Exceptions\Phases\*`, que los controladores traducen en mensajes de formulario.

## Reglas para las specs 004 a 009

1. **No escribir directamente** en `projects.current_phase`, `projects.status`, `projects.deliverables` ni `projects.phase_transitions`. Siempre a través de estos servicios.
2. Para saber si un artefacto propio es editable, usar la Policy del proyecto (`$user->can('work', $project)`) y comprobar que la fase de la spec es la actual o anterior según sus propias reglas.
3. Los artefactos de cada fase (acta, interesados, cronograma, …) viven en **sus propias colecciones** con `project_id` indexado (principio XI). No se embeben en `projects`, para que el documento del proyecto siga acotado.
4. Si una spec necesita un entregable nuevo en la plantilla, lo añade con un seeder idempotente por `key`, no editando a mano la colección.
5. **Persona que aprueba (spec 004, hecho):** `approver` guarda `stakeholder_id` más la copia de `name` y `role`. Las aprobaciones se registran con `PhaseApprovalService::record()`, que elige a un interesado activo y lo marca como usado. Los registros anteriores conservan `{name, role}`. Detalle en [interesados-y-motor.md](../../004-fase-inicio/contracts/interesados-y-motor.md).
6. **Entregables gestionados por artefacto (spec 004):** si una spec completa un entregable desde su artefacto, añade su clave a `managed_keys` en `config/deliverables.php` (con el nombre del artefacto, su ruta y el texto del enlace) y lo completa o reabre solo con `completeByKey()` y `reopenByKey()`. La tabla de entregables muestra entonces un enlace al artefacto en lugar de los botones. Hasta ahora: `project_charter`, `stakeholder_register` y `sponsor_approval` (spec 004) y `development_approach`, `scope_wbs`, `schedule` y `cost_baseline` (spec 006), más `raci_matrix`, `risk_register`, `communications_plan` y `quality_criteria` (spec 006) y `task_board`, `actuals_log`, `issue_log` y `client_acceptance` (spec 007), más `formal_acceptance`, `final_report` y `lessons_learned` (spec 009, `ClosingDeliverableSync`). Antes de registrar una aprobación favorable de Cierre, `PhaseApprovalService` sincroniza esos tres entregables; la aprobación pasa el proyecto a `Closed`.
