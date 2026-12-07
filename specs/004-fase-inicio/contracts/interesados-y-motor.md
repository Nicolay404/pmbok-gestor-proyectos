# Contrato para otras specs: interesados, acta y cambios en el motor de fases

Qué ofrece la spec 004 a las specs 005 a 012 y qué cambia en el [contrato del motor de fases](../../003-portafolio-fases/contracts/motor-fases.md). Al integrar la 004, ese contrato se actualiza en el mismo PR (constitución XIV).

## Servicios públicos

### `App\Services\StakeholderService`

| Operación | Para qué | Errores |
|---|---|---|
| `activeFor(Project $p): Collection` | Interesados activos ordenados por nombre. Lo usan los selectores de "persona que aprueba" (003), la aceptación del cliente (007, 009) y el plan de comunicaciones (006). | |
| `markUsed(Stakeholder $s): void` | Marca al interesado como usado (research R10). Toda spec que guarde una decisión o una aprobación ligada a un interesado DEBE llamarlo, para que no se pueda eliminar. | |
| `create`, `update`, `deactivate`, `reactivate`, `delete` | Uso interno de la 004 (controladores). | `StakeholderInUse`, `SponsorCannotBeDeactivated`, `ProjectNotActive` |

### `App\Services\ProjectCharterService`

| Operación | Para qué |
|---|---|
| `forProject(Project $p): ?ProjectCharter` | Lectura del acta. La 005 y la 010 pueden mostrar el presupuesto preliminar y el sponsor; la 009 compara el informe final con el objetivo y el alcance del acta. |

Las escrituras (`saveDraft`, `recordDecision`, `reopen`) son de uso interno de la 004.

### `App\Services\PhaseApprovalService`

| Operación | Efecto | Errores |
|---|---|---|
| `record(Project $p, int $version, Stakeholder $approver, bool $approved, Carbon $on, string $comment, ?UploadedFile $attachment, User $by): Project` | Copia el nombre y el rol del interesado, llama a `PhaseEngine::recordApproval()` y marca al interesado como usado. Es la vía para registrar aprobaciones de paso desde la 004. Desde la spec 006, en una aprobación **favorable de Planificación** ejecuta el motor dentro de `BaselineService::freezeWith()`, que congela las líneas base de alcance, cronograma y costo en el mismo acto ([ADR-006](../../../docs/decisions/ADR-006-congelacion-de-lineas-base.md)). La firma no cambia. | Las del motor, más `StakeholderInactive`, `PlanFreezing` y `StalePlan` |

## Cambios en el motor de fases (spec 003)

| Elemento | Cambio | Compatibilidad |
|---|---|---|
| `App\Data\ApprovalData` | Nuevo parámetro opcional `?string $stakeholderId = null` al final. | Las llamadas existentes siguen siendo válidas. |
| `PhaseEngine::recordApproval()` | Guarda `approver.stakeholder_id` cuando viene en `ApprovalData`. | Sin cambio de firma. |
| `DeliverableService::reopenByKey(Project $p, string $key, ?User $by): bool` | **Nuevo.** Gemelo de `completeByKey()`: reabre el entregable de la fase actual con esa clave. Devuelve `false` si no está en la fase actual o ya está pendiente. | Nuevo método. |
| `DeliverableService::complete()` y `reopen()` | Lanzan `DeliverableManagedByArtifact` si el entregable tiene una clave de `config('deliverables.managed_keys')`. `completeByKey()` y `reopenByKey()` no aplican ese bloqueo. | Cambio de comportamiento solo para las claves listadas. |
| `config/deliverables.php` | **Nuevo.** `managed_keys`: mapa de las claves que solo se completan desde su artefacto, cada una con `artifact` (nombre para el mensaje), `route` (ruta del artefacto) y `link` (texto del enlace en la tabla). La 004 añade `project_charter`, `stakeholder_register` y `sponsor_approval`. | |

## Reglas para las specs siguientes

1. Si una spec completa un entregable desde su artefacto (por ejemplo, el cronograma en la 006), DEBE añadir su clave a `managed_keys` (con `artifact`, `route` y `link`) y completarlo o reabrirlo solo con `completeByKey()` y `reopenByKey()`.
2. Toda persona que aprueba o acepta algo (sponsor, cliente) DEBE elegirse con `StakeholderService::activeFor()` y guardarse como referencia más una copia de su nombre y rol, igual que en la 004.
3. Los interesados no se borran desde otras specs; para retirar a alguien se desactiva.
4. Las specs no escriben en `stakeholders` ni en `project_charters` directamente.
