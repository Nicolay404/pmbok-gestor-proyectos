# Contrato de la fase de Ejecución con el motor de fases y con las specs siguientes

Qué ofrece la spec 007 a las specs 008 a 012 y qué cambia en el [contrato del motor de fases](../../003-portafolio-fases/contracts/motor-fases.md). Al integrar cada PR, ese contrato se actualiza en el mismo PR (constitución XIV).

## Servicio de lectura para la spec 008

`App\Services\ExecutionProgress::forProject(Project $project): array` no escribe y lee solo `tasks` y `work_logs`.

```text
[
  'tasks' => [
    <task_id> => [
      'name', 'status', 'progress', 'activity_id', 'backlog_item_id',
      'hours', 'actual_cost_cents',
    ],
  ],
  'activities' => [
    <activity_id> => [
      'progress',            // promedio simple del avance de sus tareas (0 a 100, con decimales)
      'hours', 'actual_cost_cents', 'tasks_count',
    ],
  ],
  'backlog_items' => [ <backlog_item_id> => [ igual que activities ] ],
  'unlinked' => [ 'tasks_count', 'hours', 'actual_cost_cents' ],
  'totals' => [ 'tasks_count', 'hours', 'actual_cost_cents', 'progress' ],
]
```

- Las claves de `activities` y `backlog_items` son los ids estables de la 006; solo aparecen las que tienen tareas.
- `actual_cost_cents` es la suma exacta de `work_logs.amount_cents`; `hours`, la de `work_logs.hours`.
- `progress` del proyecto es el promedio simple de todas las tareas (0 sin tareas). La 008 puede ponderarlo con otra regla leyendo `tasks`.
- Las tareas sin vínculo no entran en ninguna actividad: la 008 las trata como costo real sin actividad.

| Servicio | Para qué | Quién lo usa fuera de la 007 |
|---|---|---|
| `ExecutionProgress::forProject()` | Avance y costo real agrupados. | 008 (AC y EV), 009 (informe final). |
| `IncidentService::forProject(Project $p)` (PR 2) | Incidentes ordenados por prioridad y fecha. | 008 (seguimiento), 009 (informe final). |
| `DeliveryService::items(Project $p)` (PR 2) | Entregables con su estado y su historial. | 009 (informe final). |

## Cambios en el motor de fases y en archivos de otras specs

| Elemento | Cambio | Compatibilidad |
|---|---|---|
| `config/deliverables.php` | Añade `task_board` y `actuals_log` (PR 1) e `issue_log` y `client_acceptance` (PR 2) a `managed_keys`, con su artefacto, ruta y texto del enlace. | Cambio de comportamiento solo para esas claves: `DeliverableService::complete()` y `reopen()` lanzan `DeliverableManagedByArtifact`. |
| `PhaseEngine` y `DeliverableService` (spec 003) | **Sin cambios.** | |
| `DemoProjectSeeder` (spec 003) | Siembra la ejecución con `ExecutionDemoSeeder` y deja de completar a mano las claves gestionadas. | |
| `PlanningService`, `ScopeTree`, `TeamService`, `QualityService` (spec 006) | **Sin cambios.** Solo se leen. | |

## Claves gestionadas y cuándo se completan

| Clave | Completa cuando | Reabre cuando | PR |
|---|---|---|---|
| `task_board` | existe al menos una tarea | se elimina la última | 1 |
| `actuals_log` | existe al menos un registro de trabajo | se elimina el último | 1 |
| `issue_log` | no hay incidentes sin resolver y hay al menos uno o la declaración | se registra o reabre un incidente sin resolver | 2 |
| `client_acceptance` | hay al menos un entregable y todos están aceptados | un entregable vuelve a trabajo (rechazo o cambio en sus tareas) o aparece uno nuevo sin aceptar | 2 |

`ExecutionDeliverableSync::sync(Project $p, User $by)` es idempotente y solo actúa con el proyecto Activo en Ejecución. En Seguimiento y control no actúa: los cuatro entregables de Ejecución conservan su estado (FR-018). Lo llaman los servicios de escritura de la 007 después de cada cambio. La evidencia es un enlace a la sección correspondiente.

## Reglas para las specs siguientes

1. Ninguna spec escribe directamente en `tasks`, `work_logs`, `incidents`, `incident_declarations` ni `delivery_items`: se usan los servicios de la 007.
2. El avance y el costo real se leen con `ExecutionProgress`; el valor ganado y los semáforos se calculan en la 008, no aquí.
3. Un cambio de alcance, cronograma o costo que surja del trabajo real se tramita como solicitud de cambio (008); la 007 no modifica el plan.
4. Todo responsable (de una tarea o un incidente) es un miembro del equipo y se guarda como `{type, id, name}` con el nombre copiado.
