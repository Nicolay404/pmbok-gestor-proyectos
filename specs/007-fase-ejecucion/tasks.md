# Tareas: Fase de Ejecución

**Entrada**: documentos de diseño en `specs/007-fase-ejecucion/`: `spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/` y `quickstart.md`.

**Prerrequisitos**:
- Specs 001 a 006 integradas en `main` (PR #22 de la 006 ya fusionado).
- Entorno Docker Compose operativo en `src/`.

**Enfoque TDD (constitución IV)**: en cada fase, las tareas de test van antes que las de implementación y deben fallar primero (rojo, verde, refactorizar).

**Entrega en dos PR de implementación** (plan, "Plan de entrega"):
- **PR 1 (P1)**: Fases 1 a 6, historias US1 y US2.
- **PR 2 (P2)**: Fases 7 a 11, historias US3 y US4.

## Formato: `[ID] [P?] [Story] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos y sin depender de tareas incompletas).
- **[Story]**: historia de usuario de la spec (`US1` a `US4`).
- Todas las rutas de código están dentro de `src/`. Los comandos se ejecutan con `docker compose exec app ...` desde `src/`.
- Las referencias del tipo `Task.progress` remiten a la definición del campo en `data-model.md`.

---

## Fase 1: Preparación

**Propósito**: soporte de pruebas.

- [X] T001 Verificar que la suite actual (specs 001 a 006) pasa con `composer test` antes de empezar
- [X] T002 [P] Añadir `cleanSpec007Collections()` al trait de limpieza: llama a `cleanSpec006Collections()` y vacía `tasks`, `work_logs`, `incidents`, `incident_declarations` y `delivery_items`, en `src/tests/Concerns/CleansMongoCollections.php`
- [X] T003 [P] Añadir las ayudas de Pest en `src/tests/Pest.php`, con nombres que no choquen con los existentes (`planningProject`, `createPlanFor`, `completePlanFor`, ...):
  - `executionProject(User $manager, array $statuses = [], ProjectStatus $status = ProjectStatus::Active, Phase $phase = Phase::Execution): Project`, un proyecto en esa fase con los 4 entregables de Ejecución de la plantilla con sus claves, pendientes salvo los indicados;
  - `executionStatuses(Project $project): array`, el estado de cada entregable por clave;
  - `executionPlanFor(Project $project): ProjectPlan`, un plan congelado con un paquete de trabajo, un elemento de backlog, dos actividades (una vinculada al paquete) y un hito;
  - `createMemberFor(Project $project, array $overrides = []): TeamMember` si no existe una ayuda equivalente;
  - `createTaskFor(Project $project, array $overrides = []): Task` y `createWorkLogFor(Task $task, array $overrides = []): WorkLog`.

---

## Fase 2: Base de la parte P1 (PR 1)

**Propósito**: configuración, modelos, reglas puras, permiso y sincronización que necesitan las historias US1 y US2.

**Importante**: ninguna historia puede empezar hasta terminar esta fase.

### Tests de la base

- [X] T004 [P] Test unitario de `TaskRules::transition()`:
  - "Por hacer" fija `Task.progress` en 0 y borra `Task.actual_start` y `Task.actual_end`;
  - "Hecha" fija `Task.progress` en 100 y `Task.actual_end` en la fecha de hoy;
  - "En curso" y "En revisión" admiten de 0 a 99 de `Task.progress`, y 100 se rechaza;
  - sin `progress`, conservan el actual con tope 99;
  - `Task.actual_start` se fija al primer estado distinto de "Por hacer" y no se sobrescribe;
  - salir de "Hecha" borra `Task.actual_end`;
  - el salto de "Por hacer" a "Hecha" fija ambas fechas reales.

  Archivo: `src/tests/Unit/TaskRulesTest.php`
- [X] T005 [P] Test unitario de `KanbanBoard`:
  - agrupa las tareas en las cuatro columnas de `Task.status` con su conteo;
  - lista las actividades que no son hito y no tienen tarea;
  - lista los elementos de backlog sin tarea y los paquetes de trabajo sin tareas;
  - marca las tareas sin `Task.activity_id` ni `Task.backlog_item_id`;
  - marca las tareas con un responsable dado de baja como "sin responsable activo".

  Archivo: `src/tests/Unit/KanbanBoardTest.php`
- [X] T006 [P] Test de `TaskPolicy::manage()` y de `view`:
  - el gerente asignado con el proyecto Activo lo logra en Ejecución y en Seguimiento y control;
  - se deniega en Inicio, Planificación y Cierre;
  - se deniega con el proyecto En pausa o Cerrado;
  - el Superadmin solo ve, un gerente ajeno no ve ni gestiona;
  - un Administrador inactivo no gestiona.

  Archivo: `src/tests/Feature/Policies/TaskPolicyTest.php`
- [X] T007 [P] Test de `ExecutionDeliverableSync` para `task_board` y `actuals_log` (research R7):
  - sin tareas ni registros, ambos quedan pendientes;
  - con una tarea, `task_board` pasa a completo con la evidencia como enlace al tablero;
  - con un registro de trabajo, `actuals_log` pasa a completo con el enlace a los registros;
  - al eliminar el último, vuelven a pendiente;
  - es idempotente y no escribe si nada cambia;
  - no actúa en Seguimiento y control ni con el proyecto no Activo.

  Archivo: `src/tests/Feature/Execution/ExecutionDeliverableSyncTest.php`
- [X] T008 [P] Test de los índices de `tasks` y `work_logs`: existen `{project_id, status}`, `{project_id, activity_id}`, `{project_id, backlog_item_id}`, `{project_id, task_id, worked_on}` y `{project_id, worked_on}`, y la migración es idempotente. Archivo: `src/tests/Feature/Execution/Spec007IndexesTest.php`

### Implementación de la base

- [X] T009 [P] Crear `src/config/execution.php` con los topes (`limits.tasks` 500, `limits.work_logs` 10000, `limits.incidents` 500) y `max_hours` (24), según [data-model.md](data-model.md) (`WorkLog.hours`)
- [X] T010 [P] Crear `app/Enums/TaskStatus.php` con `todo`, `in_progress`, `in_review` y `done`, su `label()` en español, `column()` (orden del tablero) e `isOpen()` ([data-model.md](data-model.md), `Task.status`)
- [X] T011 [P] Crear las excepciones en `app/Exceptions/Execution/`, todas con mensaje en español, que extienden una base `ExecutionException` que a su vez extiende `PlanningException` para reutilizar `HandlesPlanningActions`: `InvalidTaskTransition`, `TaskInUse`, `MemberNotAssignable`, `InvalidTaskLink`, `InvalidWorkLog` y `ExecutionLimitReached`
- [X] T012 [P] Crear los modelos `Task` y `WorkLog` en `app/Models/` con `BelongsToProject`, `ProjectScoped`, los casts de fecha y de `TaskStatus`, y sus factories en `database/factories/` ([data-model.md](data-model.md), `Task`, `WorkLog`)
- [X] T013 Crear la migración de índices de `tasks` y `work_logs` en `database/migrations/2026_12_10_000001_create_spec007_task_indexes.php`, idempotente
- [X] T014 [P] Crear `app/Services/Execution/TaskRules.php` con `transition(array $task, TaskStatus $to, ?int $progress, CarbonInterface $today): array` y `validateCoherence(TaskStatus, int)` ([research.md](research.md) R3; `Task.progress`, `Task.actual_start`, `Task.actual_end`)
- [X] T015 [P] Crear `app/Services/Execution/KanbanBoard.php` con `build(array $plan, Collection $tasks, Collection $members): array` ([research.md](research.md) R2 y R6)
- [X] T016 Crear `app/Policies/TaskPolicy.php` con `manage()` según [research.md](research.md) R9. Se descubre sola por el modelo `Task`; los controladores y Form Requests autorizan con `Gate::authorize('manage', [Task::class, $project])`, como la 006 con `ProjectPlan`, sin tocar `AppServiceProvider`
- [X] T017 Crear `app/Services/ExecutionDeliverableSync.php` con `sync(Project, User)` para `task_board` y `actuals_log` ([research.md](research.md) R7), con el mismo patrón que `PlanningDeliverableSync`

**Punto de control**: los tests de la base pasan.

---

## Fase 3: Historia 1, tablero Kanban de tareas (P1, PR 1)

**Objetivo**: crear, mover, editar y eliminar tareas en un tablero accesible.

**Prueba independiente**: crear una tarea desde una actividad, asignarla, moverla a "Hecha" y comprobar el avance y que `task_board` queda completo.

### Tests de la historia 1

- [ ] T018 [P] [US1] Test de feature de tareas (escenarios de la historia 1):
  - crear una tarea desde una actividad propone el nombre y las fechas y queda en "Por hacer" con 0 %;
  - mover con `PATCH .../estado` aplica `TaskRules` y las fechas reales;
  - editar con `status` y `progress` incoherentes se rechaza junto al campo;
  - `Task.assignee` solo acepta miembros activos del mismo proyecto; las tareas de un miembro con baja se marcan;
  - `Task.activity_id` y `Task.backlog_item_id` son excluyentes, existen en el plan, y una actividad hito se rechaza;
  - eliminar una tarea con registros de trabajo se rechaza;
  - cada alta, cambio, movimiento y eliminación queda en la auditoría con el valor anterior y el nuevo;
  - Superadmin 403, gerente ajeno 403 o 404, proyecto no Activo 403;
  - el tope `limits.tasks` se rechaza con `ExecutionLimitReached`.

  Archivo: `src/tests/Feature/Execution/TaskTest.php`
- [ ] T019 [P] [US1] Test de la sección "Ejecución" y del tablero: antes de Ejecución muestra el mensaje de que se habilita en esa fase; en Ejecución y en Seguimiento y control es editable; en Cierre es de solo lectura; el aviso de actividades y de elementos de backlog sin tarea ofrece "Crear tarea" con `?crear=actividad:{id}`; el diálogo único se abre con `?tarea={id}`; el Superadmin ve sin botones. Archivo: `src/tests/Feature/Execution/BoardPageTest.php`
- [ ] T020 [P] [US1] Test de volumen: con 200 tareas, el tablero se genera en menos de 2 s (SC-003) y solo hay un diálogo de edición en la página. Archivo: `src/tests/Feature/Execution/BoardVolumeTest.php`

### Implementación de la historia 1

- [ ] T021 [US1] Crear `app/Services/TaskService.php` con `forProject()`, `board()`, `create()`, `update()`, `move()` y `delete()`: validan los vínculos (`Task.activity_id` y `Task.backlog_item_id`, según [data-model.md](data-model.md)) contra `PlanningService::forProject()`, el responsable (`Task.assignee`, según [data-model.md](data-model.md)) contra `TeamService::activeFor()`, aplican `TaskRules`, respetan `limits.tasks`, escriben en la auditoría con `AuditLogger` y llaman a `ExecutionDeliverableSync::sync()`
- [ ] T022 [P] [US1] Crear `StoreTaskRequest` y `MoveTaskRequest` en `app/Http/Requests/` con los campos y los topes de [data-model.md](data-model.md) (`Task.name` 120, `Task.description` 1000, `Task.planned_end` no anterior a `Task.planned_start`, `Task.progress` coherente con `Task.status`) y la autorización con `TaskPolicy::manage`
- [ ] T023 [US1] Crear `ExecutionController` (resumen) y `TaskController` en `app/Http/Controllers/`, delgados, con `HandlesPlanningActions`
- [ ] T024 [US1] Añadir las rutas `execution.show`, `tasks.index`, `tasks.store`, `tasks.update`, `tasks.move` y `tasks.destroy` y el `Route::bind('task', ...)` limitado al proyecto en `src/routes/web.php` (cambio mínimo, a avisar en el PR) según [contracts/rutas.md](contracts/rutas.md)
- [ ] T025 [US1] Crear las vistas `resources/views/projects/execution/{show,board}.blade.php` y `partials/task-dialog.blade.php`: columnas con listas de tarjetas, "Mover a" con `select` y botón, un solo diálogo por query, avisos de actividades sin tarea y de tareas sin vínculo o sin responsable activo, ids únicos con el índice del bucle, sin `tabindex`, `autofocus` ni `role="status"`
- [ ] T026 [P] [US1] Añadir la sección "Ejecución" a `src/resources/views/components/project-nav.blade.php` y, si hace falta, un icono en `components/icon.blade.php`
- [ ] T027 [P] [US1] Crear `resources/js/kanban.js`, mejora progresiva de arrastre entre columnas sin dependencias, que envía el mismo formulario de "Mover a"; cargarlo solo en el tablero. Es opcional y retirable (plan, riesgos)

**Punto de control**: `task_board` queda completo al crear la primera tarea y el tablero funciona con el teclado.

---

## Fase 4: Historia 2, horas y costos reales (P1, PR 1)

**Objetivo**: registrar el trabajo real y dejar el avance y el costo real disponibles para la 008.

**Prueba independiente**: registrar 6 horas con 120 y 2 horas con 40 en una tarea y comprobar 8 horas y 160 de costo real, igual que el total del proyecto.

### Tests de la historia 2

- [ ] T028 [P] [US2] Test de feature de registros de trabajo:
  - crear, corregir y eliminar recalcula las horas y el costo real de la tarea y del proyecto con suma exacta;
  - `WorkLog.hours` y `WorkLog.amount_cents` sin valor (ambos 0), negativos o fuera de rango se rechazan junto al campo;
  - un registro solo de costo (horas 0, monto mayor que 0) es válido y el monto 0 con horas se acepta;
  - `WorkLog.hours` solo en múltiplos de 0,25 y hasta `max_hours`;
  - `WorkLog.worked_on` futura se rechaza;
  - `WorkLog.member` dado de baja solo vale para fechas anteriores a su baja;
  - la auditoría guarda el valor anterior y el nuevo;
  - Superadmin 403, gerente ajeno 403 o 404, tope `limits.work_logs`.

  Archivo: `src/tests/Feature/Execution/WorkLogTest.php`
- [ ] T029 [P] [US2] Test de `ExecutionProgress::forProject()` con casos numéricos conocidos:
  - horas y costo por tarea, por actividad, por elemento de backlog y total;
  - avance de actividad como promedio simple de sus tareas, 0 sin tareas;
  - las tareas sin vínculo en `unlinked` y fuera de las actividades;
  - los ids de las claves son los ids estables del plan;
  - proyecto sin tareas devuelve estructuras vacías y totales en 0.

  Archivo: `src/tests/Feature/Execution/ExecutionProgressTest.php`

### Implementación de la historia 2

- [ ] T030 [US2] Crear `app/Services/WorkLogService.php` con `forProject()`, `create()`, `update()` y `delete()`: convierte el monto con `CharterData::budgetToCents()` salvo vacío o cero, valida `WorkLog.hours`, `WorkLog.worked_on`, `WorkLog.member` y `WorkLog.task_id` (según [data-model.md](data-model.md)), respeta `limits.work_logs`, audita y llama a la sincronización
- [ ] T031 [P] [US2] Crear `StoreWorkLogRequest` con los campos de [data-model.md](data-model.md) (`WorkLog.note` 500, `WorkLog.hours` y `WorkLog.amount_cents`) y la autorización con `TaskPolicy::manage`
- [ ] T032 [US2] Crear `app/Services/ExecutionProgress.php` con `forProject()` según [contracts/ejecucion-y-motor.md](contracts/ejecucion-y-motor.md)
- [ ] T033 [US2] Crear `WorkLogController` y añadir las rutas `worklogs.index`, `worklogs.store`, `worklogs.update` y `worklogs.destroy` y el `Route::bind('log', ...)` en `src/routes/web.php`
- [ ] T034 [US2] Crear la vista `resources/views/projects/execution/work-logs.blade.php` y `partials/work-log-dialog.blade.php`: registros con filtro por tarea, horas y costo por tarea y total, un solo diálogo por query (`?registro=`), montos con 2 decimales
- [ ] T035 [US2] Mostrar en el resumen de Ejecución (`show.blade.php`) los totales de horas, costo real y avance de `ExecutionProgress`, y el estado de los cuatro entregables con su enlace

**Punto de control**: los totales coinciden con la suma de los registros, incluido tras corregir y eliminar.

---

## Fase 5: Datos de demostración y migraciones de la parte P1 (PR 1)

**Propósito**: que las claves gestionadas funcionen con los proyectos de demostración y con bases ya sembradas.

### Tests

- [ ] T036 [P] Test de `task_board` y `actuals_log` como entregables gestionados: `DeliverableService::complete()` y `reopen()` lanzan `DeliverableManagedByArtifact`; `completeByKey()` y `reopenByKey()` funcionan; la tabla de entregables de Ejecución enlaza a "Ir al tablero" y "Ir a los registros" y no ofrece "Marcar como completo". Archivo: `src/tests/Feature/Execution/ManagedExecutionDeliverablesTest.php`
- [ ] T037 [P] Test de la migración que reabre `task_board` y `actuals_log` completados a mano: solo en proyectos Activos en Ejecución, con actor nulo, sin tocar los de otras fases ni los pendientes, e idempotente. Archivo: `src/tests/Feature/Execution/ReopenManualMigrationTest.php`
- [ ] T038 [P] Test de `ExecutionDemoSeeder` (parte P1): el proyecto en Ejecución recibe tareas en distintos estados y registros de trabajo; los que ya pasaron por Ejecución, tareas "Hechas" con sus registros; Inicio y Planificación, nada; una segunda ejecución no duplica. Archivo: `src/tests/Feature/Seeders/ExecutionDemoSeederTest.php`

### Implementación

- [ ] T039 Añadir `task_board` y `actuals_log` a `managed_keys` de `src/config/deliverables.php`, con sus rutas `tasks.index` y `worklogs.index` y los textos de enlace. Va después de crear esas rutas (T024 y T033), para que la tabla de entregables pueda generar sus enlaces
- [ ] T040 Crear la migración `database/migrations/2026_12_10_000002_reopen_spec007_manual_deliverables.php` (claves `task_board` y `actuals_log`, proyectos Activos en Ejecución, `reopenByKey(..., null)`), siguiendo `2026_12_09_000004_reopen_spec006_register_deliverables.php`
- [ ] T041 Crear `database/seeders/ExecutionDemoSeeder.php` con `tasksFor(Project, bool $complete)` estático (tareas desde las actividades del plan, responsables del equipo y registros de trabajo) y un `run()` que siembra los proyectos que ya tienen plan y no tienen tareas, y llama a la sincronización para el que sigue en Ejecución ([research.md](research.md) R11)
- [ ] T042 Ajustar `database/seeders/DemoProjectSeeder.php` y `DatabaseSeeder.php` (spec 003): llamar a `ExecutionDemoSeeder::tasksFor()` y a la sincronización, y dejar de completar a mano `task_board` y `actuals_log`; `issue_log` y `client_acceptance` siguen a mano hasta el PR 2
- [ ] T043 Corregir los tests existentes que completaban a mano `task_board` o `actuals_log` (por ejemplo los de la 003): usar una clave que ninguna spec gestiona o los artefactos reales, y anotar el cambio en la descripción del PR

---

## Fase 6: Cierre del PR 1

- [ ] T044 [P] Anotar las claves gestionadas por la 007 en `specs/003-portafolio-fases/contracts/motor-fases.md` y poner la fila 007 de `docs/equipo/responsables.md` en "En implementación"
- [ ] T045 [P] Revisar la accesibilidad de las vistas del PR 1 en `src/resources/views/projects/execution/` (tablero con teclado, estados con texto e icono, diálogo único) y los hallazgos típicos de SonarCloud (ids únicos en bucles, sin `tabindex`, sin `autofocus`, sin `role="status"` donde `output` sirva)
- [ ] T046 Ejecutar `composer lint`, `composer analyse` y `composer test:coverage`. Corregir hasta tener todo en verde y cobertura de al menos 80 % en `TaskService`, `WorkLogService`, `ExecutionProgress`, `ExecutionDeliverableSync`, `TaskPolicy`, `TaskRules` y `KanbanBoard`
- [ ] T047 Recorrer los escenarios 1 a 8 de `specs/007-fase-ejecucion/quickstart.md` y la prueba "Base ya sembrada" sobre una base recién sembrada y sobre una ya sembrada
- [ ] T048 Anotar en `specs/007-fase-ejecucion/plan.md` las desviaciones del PR 1
- [ ] T049 Ejecutar `python scripts/spec.py pre-pr` y abrir el PR 1 avisando de los archivos compartidos (`routes/web.php`, `project-nav`, `config/deliverables.php`) y de la 003 que se toca. Si supera unos 70 archivos, avisarlo en la descripción

---

## Fase 7: Base de la parte P2 (PR 2)

**Propósito**: modelos, reglas y permisos que necesitan US3 y US4. Parte de `main` con el PR 1 integrado.

**Importante**: ninguna historia de P2 puede empezar hasta terminar esta fase.

### Tests de la base

- [ ] T050 [P] Test unitario de `DeliveryItems::derive()`:
  - un paquete de trabajo con una actividad vinculada que tiene tareas es entregable;
  - un elemento de backlog con una tarea directa es entregable;
  - un elemento sin tareas no lo es;
  - un paquete con tareas por dos actividades las reúne todas;
  - `tasksOf()` devuelve las tareas faltantes (no "Hechas");
  - las tareas sin vínculo no pertenecen a ningún entregable.

  Archivo: `src/tests/Unit/DeliveryItemsTest.php`
- [ ] T051 [P] Test de los índices de `incidents`, `incident_declarations` y `delivery_items`, incluidos los únicos `{project_id}` y `{project_id, scope_item_id}`. Archivo: `src/tests/Feature/Execution/Spec007IncidentIndexesTest.php`

### Implementación de la base

- [ ] T052 [P] Crear `app/Enums/{IncidentPriority,IncidentStatus,DeliveryStatus}.php` con etiquetas en español, orden de prioridad e iconos ([data-model.md](data-model.md), `Incident.priority`, `Incident.status`, `DeliveryItem.status`)
- [ ] T053 [P] Crear las excepciones de P2 en `app/Exceptions/Execution/`: `ResolutionRequired`, `OpenIncidentsRemain`, `DeliveryNotReady`, `DeliveryAccepted`, `InvalidDecision` y `NotADelivery`
- [ ] T054 [P] Crear los modelos `Incident`, `IncidentDeclaration` y `DeliveryItem` en `app/Models/` y sus factories ([data-model.md](data-model.md), `Incident`, `IncidentDeclaration`, `DeliveryItem`, `DeliveryEvent`)
- [ ] T055 Crear la migración de índices en `database/migrations/2026_12_11_000001_create_spec007_incident_indexes.php`, idempotente
- [ ] T056 [P] Crear `app/Services/Execution/DeliveryItems.php` con `derive()` y `tasksOf()` ([research.md](research.md) R5)

---

## Fase 8: Historia 3, incidentes (P2, PR 2)

**Objetivo**: registrar y resolver incidentes, con la declaración "Sin incidentes por ahora".

**Prueba independiente**: registrar un incidente alto, resolverlo con su resolución y comprobar que `issue_log` queda completo.

### Tests de la historia 3

- [ ] T057 [P] [US3] Test de feature de incidentes:
  - crear deja el incidente "Abierto" con la fecha de reporte de hoy;
  - `Incident.resolution` es obligatoria para pasar a "Resuelto" y fija `Incident.resolved_on`;
  - reabrir devuelve a "En resolución", borra `Incident.resolved_on` y conserva el valor anterior en la auditoría;
  - `Incident.assignee` solo acepta miembros activos y `Incident.task_id` debe ser del proyecto;
  - los filtros `estado` y `prioridad` y su combinación;
  - "Sin incidentes por ahora" se rechaza con incidentes sin resolver (con el número), se acepta sin ellos y la elimina un incidente nuevo;
  - eliminar una tarea con incidentes asociados (`Incident.task_id`) se rechaza con `TaskInUse`;
  - Superadmin 403, gerente ajeno 403 o 404, tope `limits.incidents`.

  Archivo: `src/tests/Feature/Execution/IncidentTest.php`
- [ ] T058 [P] [US3] Ampliar `ExecutionDeliverableSyncTest` con `issue_log`: completo con todo resuelto y al menos un incidente o la declaración; vuelve a pendiente al registrar o reabrir uno sin resolver; la declaración deja de valer al crear un incidente

### Implementación de la historia 3

- [ ] T059 [US3] Crear `app/Services/IncidentService.php` con `forProject()`, `create()`, `update()`, `changeStatus()`, `delete()` y `declareNone()` ([research.md](research.md) R8; [data-model.md](data-model.md), `Incident.assignee`, `Incident.task_id`, `Incident.reported_on` y `Incident.resolved_on`): audita y llama a la sincronización
- [ ] T060 [P] [US3] Crear `StoreIncidentRequest` y `ChangeIncidentStatusRequest` con los campos de [data-model.md](data-model.md) (`Incident.title` 160, `Incident.description` 2000, `Incident.priority`, `Incident.resolution`)
- [ ] T061 [US3] Crear `IncidentController` y añadir las rutas `incidents.*` y el `Route::bind('incident', ...)` en `src/routes/web.php`
- [ ] T062 [US3] Crear las vistas `resources/views/projects/execution/incidents.blade.php` y `partials/incident-dialog.blade.php`: lista con filtros, prioridad con texto e icono, un solo diálogo por query (`?incidente=`) y la acción "Sin incidentes por ahora"
- [ ] T063 [US3] Ampliar `ExecutionDeliverableSync` con `issue_log` y añadirlo a `managed_keys` en `src/config/deliverables.php` con la ruta `incidents.index`

**Punto de control**: `issue_log` queda completo con los incidentes resueltos o con la declaración.

---

## Fase 9: Historia 4, entregables y aceptación del cliente (P2, PR 2)

**Objetivo**: presentar entregables y registrar la decisión del cliente.

**Prueba independiente**: presentar un entregable, rechazarlo con motivo, terminarlo de nuevo, presentarlo y aceptarlo.

### Tests de la historia 4

- [ ] T064 [P] [US4] Test de feature de entregas:
  - presentar con alguna tarea sin "Hecha" se rechaza con las tareas que faltan;
  - presentar muestra los criterios de calidad de `QualityService::forProject()`;
  - aceptar registra al interesado activo, la fecha y deja el entregable "Aceptado";
  - rechazar sin `DeliveryEvent.reason` se rechaza; con motivo vuelve a "En trabajo", las tareas "Hechas" pasan a "En curso" con avance 99 y conservan sus horas y costos;
  - repetir el rechazo no duplica el evento (`DeliveryEvent.id`) y termina de reabrir las tareas que quedaron "Hechas";
  - mover o eliminar una tarea de un entregable aceptado se rechaza (`DeliveryAccepted`);
  - cambiar el estado, reabrir, añadir o eliminar una tarea de un entregable presentado lo devuelve a "En trabajo" con un evento `returned` en su historial (FR-025);
  - el interesado debe ser activo y del proyecto; `{delivery}` que no es entregable responde 404;
  - la auditoría guarda cada presentación y decisión;
  - Superadmin 403, gerente ajeno 403 o 404.

  Archivo: `src/tests/Feature/Execution/DeliveryTest.php`
- [ ] T065 [P] [US4] Ampliar `ExecutionDeliverableSyncTest` con `client_acceptance`: completo con al menos un entregable y todos aceptados; vuelve a pendiente al rechazar uno o aparecer uno nuevo sin aceptar

### Implementación de la historia 4

- [ ] T066 [US4] Crear `app/Services/DeliveryService.php` con `items()`, `present()` y `decide()` ([research.md](research.md) R5): rechazo idempotente con el id del evento fijado por el servicio, una escritura por tarea, auditoría y sincronización (`DeliveryItem.status`, `DeliveryEvent.id`, `DeliveryEvent.kind`, `DeliveryEvent.on`, `DeliveryEvent.by` y `DeliveryEvent.stakeholder`, según [data-model.md](data-model.md))
- [ ] T067 [P] [US4] Crear `DecideDeliveryRequest` con `decision`, `stakeholder_id`, `decided_on` y `reason` ([data-model.md](data-model.md), `DeliveryEvent.reason` 1000)
- [ ] T068 [US4] Crear `DeliveryController` y añadir las rutas `deliveries.*` y el `Route::bind('delivery', ...)` que devuelve 404 si no es un entregable del proyecto, en `src/routes/web.php`
- [ ] T069 [US4] Crear las vistas `resources/views/projects/execution/deliveries.blade.php` y `partials/decision-dialog.blade.php`, tituladas "Entregables" (la ruta sigue siendo `entregas`): entregables con estado en texto e icono, tareas que faltan, criterios, historial de decisiones y un solo diálogo (`?entrega=`)
- [ ] T070 [US4] Ampliar `TaskService` con `DeliveryService`: `create()`, `update()`, `move()` y `delete()` devuelven a "En trabajo" (evento `returned`) el entregable presentado de la tarea afectada, rechazan con `DeliveryAccepted` mover o eliminar una tarea de un entregable aceptado y `delete()` rechaza con `TaskInUse` si la tarea tiene incidentes asociados (FR-007 y FR-025)
- [ ] T071 [US4] Ampliar `ExecutionDeliverableSync` con `client_acceptance` y añadirlo a `managed_keys` con la ruta `deliveries.index`

**Punto de control**: `client_acceptance` queda completo al aceptar el último entregable y se reabre al rechazar uno.

---

## Fase 10: Datos de demostración y migraciones de la parte P2 (PR 2)

### Tests

- [ ] T072 [P] Ampliar `ManagedExecutionDeliverablesTest` con `issue_log` y `client_acceptance`: ya no se completan a mano y la tabla enlaza a "Ir a los incidentes" y "Ir a los entregables"
- [ ] T073 [P] Test de la migración que reabre `issue_log` y `client_acceptance` completados a mano en proyectos Activos en Ejecución. Archivo: `src/tests/Feature/Execution/ReopenIncidentMigrationTest.php`
- [ ] T074 [P] Ampliar `ExecutionDemoSeederTest` con incidentes y entregas: los proyectos que pasaron por Ejecución, incidentes resueltos y entregables aceptados; el de Ejecución, un incidente abierto, entregables sin aceptar y uno rechazado con su historial; sin duplicar

### Implementación

- [ ] T075 Crear la migración `database/migrations/2026_12_11_000002_reopen_spec007_incident_deliverables.php`
- [ ] T076 Ampliar `ExecutionDemoSeeder` con `incidentsFor()` y `deliveriesFor()` y su idempotencia
- [ ] T077 Ajustar `database/seeders/DemoProjectSeeder.php` para dejar de completar a mano `issue_log` y `client_acceptance`

---

## Fase 11: Cierre del PR 2

- [ ] T078 [P] Actualizar el "Estado actual" de `AGENTS.md` §1 y del `README.md`, la fila de la 007 en `docs/equipo/responsables.md` ("En revisión" con el número del PR) y, si hubo aprendizajes, `docs/lecciones-aprendidas.md`
- [ ] T079 [P] Revisar la accesibilidad de las vistas del PR 2 (incidentes, entregas y diálogos) y los hallazgos típicos de SonarCloud
- [ ] T080 Ejecutar `composer lint`, `composer analyse` y `composer test:coverage`, con cobertura de al menos 80 % en `IncidentService`, `DeliveryService`, `DeliveryItems` y los servicios del PR 1
- [ ] T081 Recorrer los escenarios 9 a 14 de `specs/007-fase-ejecucion/quickstart.md` y la prueba "Base ya sembrada" sobre una base recién sembrada y sobre una ya sembrada
- [ ] T082 Anotar en `specs/007-fase-ejecucion/plan.md` las desviaciones del PR 2 y actualizar `specs/003-portafolio-fases/contracts/motor-fases.md` con las claves del PR 2
- [ ] T083 Ejecutar `python scripts/spec.py pre-pr` y abrir el PR 2 avisando de los archivos compartidos (`routes/web.php`, `config/deliverables.php`, `AGENTS.md`, `README.md`) y de la 003 que se toca

---

## Dependencias y orden de ejecución

### Entre fases

- La **Fase 1** va antes que la **Fase 2**, y esta antes que las historias.
- **US1** (tablero) y **US2** (horas y costos) dependen de la Fase 2. US2 necesita tareas, así que su test de feature usa `createTaskFor` y puede avanzar en paralelo con US1, pero su vista se integra con el tablero.
- La **Fase 5** va después de US1 y US2, porque el seeder usa sus servicios.
- La **Fase 6** cierra el PR 1.
- La **Fase 7** parte de `main` con el PR 1 integrado y va antes que US3 y US4.
- **US3** (incidentes) y **US4** (entregas) son independientes entre sí, pero US4 modifica `TaskService` (T070).
- La **Fase 10** va después de US3 y US4, y la **Fase 11** al final.

### Dentro de cada fase

- Primero los tests, en rojo. Después los modelos y servicios, luego los Form Requests y controladores, y al final las vistas.

### Oportunidades de paralelo

- Fase 1: T002 y T003.
- Fase 2: T004 a T008 (tests); T009 a T012, T014 y T015 (archivos distintos).
- US1 y US2: T018 a T020 y T028 y T029 (tests); T022, T026 y T027; T031.
- Fase 5: T036 a T038.
- Fase 7: T050 y T051; T052 a T054 y T056.
- US3 y US4 en paralelo, salvo T070.
- Fase 10: T072 a T074.

## Estrategia de implementación

1. **PR 1 primero**: Fases 1 a 6. El valor visible es un tablero Kanban con horas y costos reales y el avance listo para la 008. Hasta el PR 2, `issue_log` y `client_acceptance` se completan a mano.
2. **PR 2 después**: Fases 7 a 11, con `main` ya actualizado. Si el PR 1 supera unos 70 archivos, se divide en tablero (US1) y horas y costos (US2).
3. **Comprobar al cerrar cada PR**: `composer test` completo, el quickstart y `pre-pr`.
4. **No marcar una tarea sin ejecutar sus tests** (AGENTS.md §6) y mantener los commits pequeños con el prefijo `feat(007)`, `test(007)` y `docs(007)`.
