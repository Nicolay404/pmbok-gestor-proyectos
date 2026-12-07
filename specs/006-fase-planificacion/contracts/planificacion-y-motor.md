# Contrato para otras specs: planificación, líneas base y cambios en el motor

Qué ofrece la spec 006 a las specs 007 a 012 y qué cambia en el [contrato del motor de fases](../../003-portafolio-fases/contracts/motor-fases.md). Al integrar la 006, ese contrato se actualiza en el mismo PR (constitución XIV).

## Servicios públicos

### `App\Services\PlanningService`

| Operación | Para qué | Errores |
|---|---|---|
| `forProject(Project $p): ?ProjectPlan` | Lectura del plan. Reconcilia un bloqueo a medias antes de devolverlo. La 007 lee de aquí las actividades y los elementos del backlog para enlazar tareas; la 008 lee las partidas y las fechas. | |
| `scopeTree(ProjectPlan $plan): array` | EDT ordenada con el código calculado y el indicador de paquete de trabajo; el backlog en orden de prioridad. | |
| `setApproach` | Uso interno de la 006 (controladores). La declaración de alcance se guarda con `ScopeService`. | `PlanFrozen`, `StalePlan`, `ProjectNotActive` |

Los servicios `ScopeService`, `ScheduleService` y `BudgetService` (escrituras del plan) son de uso interno de la 006. **La 008 no los llama para aplicar un cambio aprobado**: usa `BaselineService::applyApprovedChange()` (ver abajo).

### `App\Services\BaselineService`

| Operación | Efecto | Errores |
|---|---|---|
| `current(Project $p, BaselineKind $kind): ?PlanBaseline` | Versión vigente de una línea base. | |
| `history(Project $p, BaselineKind $kind): Collection` | Todas las versiones, de la más reciente a la más antigua. | |
| `freezeWith(Project $p, User $by, Closure $approve): Project` | Protocolo de [ADR-006](../../../docs/decisions/ADR-006-congelacion-de-lineas-base.md): bloquea el plan, ejecuta la aprobación del motor y finaliza la versión 1. Lo llama `PhaseApprovalService` en la aprobación favorable de Planificación. | `PlanFreezing`, `StalePlan`, las del motor |
| `reconcile(Project $p): void` | Corrige un bloqueo a medias. | |
| `applyApprovedChange(Project $p, BaselineKind $kind, array $changes, string $changeRequestId, User $by): PlanBaseline` | **Para la spec 008 (a implementar por ella):** crea la versión `n + 1` del tipo afectado, con origen `change_request`, y aplica el cambio al plan vivo con escritura condicional por `version`. Esta spec deja la firma documentada y el modelo preparado, pero no la implementa. | |

### `App\Services\PhaseApprovalService` (spec 004, ampliado)

`record()` conserva su firma. En una aprobación favorable de Planificación delega en `BaselineService::freezeWith()`, de modo que el motor y la congelación forman un solo acto desde el punto de vista del gerente. El resto de fases no cambia.

### `App\Services\PlanningDeliverableSync`

`sync(Project $p, User $by)`: deriva el estado de los entregables de Planificación de sus artefactos con `completeByKey()` y `reopenByKey()`. Lo llaman los servicios de escritura de la 006 después de cada cambio. La 007 no lo llama.

### Servicios de registros (PR 2)

| Servicio | Para qué | Quién los usa fuera de la 006 |
|---|---|---|
| `TeamService::activeFor(Project $p)` | Miembros sin baja, por nombre. | 007 (responsables de tareas), 010 (rotación con `joined_on` y `left_on`). |
| `RiskService::forProject(Project $p)` | Riesgos ordenados por severidad, con su nivel. | 008 (seguimiento de riesgos), 010 (riesgos altos abiertos). |
| `QualityService::forProject(Project $p)` | Criterios de calidad y de aceptación. | 007 (aceptación del cliente), 009 (informe final). |
| `CommunicationService::forProject(Project $p)` | Plan de comunicaciones. | 009 (informe final). |
| `RaciService::matrix(Project $p)` | Filas, columnas y celdas con el estado de completitud. | 007. |

## Cambios en el motor de fases y en archivos de otras specs

| Elemento | Cambio | Compatibilidad |
|---|---|---|
| `config/deliverables.php` | Añade `development_approach`, `scope_wbs`, `schedule` y `cost_baseline` (PR 1) y `raci_matrix`, `risk_register`, `communications_plan` y `quality_criteria` (PR 2) a `managed_keys`, con su artefacto, ruta y texto del enlace. | Cambio de comportamiento solo para esas claves. |
| `PhaseApprovalService::record()` (spec 004) | En Planificación, una aprobación favorable pasa por `BaselineService::freezeWith()`. | Misma firma. |
| `PhaseEngine` y `DeliverableService` (spec 003) | **Sin cambios.** | |
| `DemoProjectSeeder` (spec 003) | Construye la planificación con los servicios de la 006 antes de aprobar el paso. | |

## Reglas para las specs siguientes

1. Ninguna spec escribe directamente en `project_plans` ni en `plan_baselines`. Los cambios de alcance, cronograma o costo pasan por una solicitud de cambio (spec 008).
2. Las tareas de la 007 enlazan con las actividades y los elementos del backlog por su `id` (cadena), que es estable aunque cambie su orden o su código.
3. El valor planificado de la 008 se calcula con las partidas de la línea base de costo vigente y las fechas de la línea base de cronograma vigente, unidas por `activity_id`.
4. Todo responsable (de un riesgo, una comunicación o una tarea) es un miembro del equipo o un interesado; se guarda como `{type, id, name}` con el nombre copiado.
5. Los miembros del equipo no se borran desde otras specs: se dan de baja.
