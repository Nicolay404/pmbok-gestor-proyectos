# Tareas: Fase de Planificación y líneas base

**Entrada**: documentos de diseño en `specs/006-fase-planificacion/`: `spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/` y `quickstart.md`, más el [ADR-006](../../docs/decisions/ADR-006-congelacion-de-lineas-base.md).

**Prerrequisitos**:
- Specs 001 a 005 integradas en `main`.
- Entorno Docker Compose operativo en `src/`.

**Enfoque TDD (constitución IV)**: en cada fase, las tareas de test van antes que las de implementación y deben fallar primero (rojo, verde, refactorizar).

**Entrega en dos PR de implementación** (plan, "Plan de entrega"):
- **PR 1 (P1)**: Fases 1 a 9, historias US1 a US5.
- **PR 2 (P2)**: Fases 10 a 15, historias US6 a US8.

## Formato: `[ID] [P?] [Story] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos y sin depender de tareas incompletas).
- **[Story]**: historia de usuario de la spec (`US1` a `US8`).
- Todas las rutas de código están dentro de `src/`. Los comandos se ejecutan con `docker compose exec app ...` desde `src/`.
- Las referencias del tipo `ScopeItem.position` remiten a la definición del campo en `data-model.md`.

---

## Fase 1: Preparación

**Propósito**: soporte de pruebas.

- [X] T001 Verificar que la suite actual (specs 001 a 005) pasa con `composer test` antes de empezar
- [X] T002 [P] Añadir `cleanSpec006Collections()` al trait de limpieza: llama a `cleanSpec004Collections()` y vacía `project_plans`, `plan_baselines`, `team_members`, `raci_assignments`, `risks`, `risk_categories`, `communications` y `quality_criteria`, en `src/tests/Concerns/CleansMongoCollections.php`
- [X] T003 [P] Añadir las ayudas de Pest en `src/tests/Pest.php`, con nombres que no choquen con los existentes (`initiationProject`, `initiationStatuses`, `createStakeholderFor`, `approvedCharterFor`, ...):
  - `planningProject(User $manager, array $statuses = [], ProjectStatus $status = ProjectStatus::Active): Project`, un proyecto en Planificación con los 8 entregables de la plantilla con sus claves, pendientes salvo los indicados;
  - `planningStatuses(Project $project): array`, el estado de cada entregable por clave;
  - `createPlanFor(Project $project, array $overrides = []): ProjectPlan`;
  - `completePlanFor(Project $project, User $manager): ProjectPlan`, un plan abierto con enfoque, declaración de alcance, un paquete de trabajo, una actividad, un hito y una partida.

---

## Fase 2: Base de la parte P1 (PR 1)

**Propósito**: modelos, reglas puras, servicios base y permisos que necesitan todas las historias de P1.

**Importante**: ninguna historia puede empezar hasta terminar esta fase.

### Tests de la base

- [X] T004 [P] Test unitario de `ScopeTree`:
  - códigos jerárquicos 1, 1.1 y 1.2.1 según `ScopeItem.position` y `ScopeItem.parent_id`;
  - los elementos `wbs` sin hijos son paquetes de trabajo;
  - la profundidad máxima de 6 (`config('planning.max_wbs_depth')`) se rechaza;
  - mover un elemento bajo uno de sus descendientes se rechaza;
  - mover y reordenar renumera `ScopeItem.position` sin huecos;
  - el backlog se ordena por `ScopeItem.position`.

  Archivo: `src/tests/Unit/ScopeTreeTest.php`
- [X] T005 [P] Test unitario de `ScheduleRules`:
  - `Activity.end` anterior a `Activity.start` se rechaza y un hito (`Activity.is_milestone`) tiene una sola fecha;
  - el mismo día entre el fin de la predecesora y el inicio de la sucesora se permite;
  - un inicio anterior al fin de una predecesora se rechaza y nombra la dependencia;
  - ciclos en `Activity.predecessor_ids`: a sí misma, directo e indirecto;
  - predecesora repetida o inexistente;
  - quitar una dependencia;
  - los avisos de fechas fuera del proyecto y de actividades sin `Activity.scope_item_id`.

  Archivo: `src/tests/Unit/ScheduleRulesTest.php`
- [X] T006 [P] Test unitario de `BudgetSummary`: total, subtotales por `BudgetLine.category` y por `BudgetLine.activity_id`, diferencia en valor y en porcentaje frente a `ProjectCharter.preliminary_budget_cents`, sin acta (sin diferencia) y centavos exactos. Archivo: `src/tests/Unit/BudgetSummaryTest.php`
- [X] T007 [P] Test unitario de `GanttBuilder`: rango de fechas con margen, marcas del eje por semanas o por meses según la duración, posición y ancho en porcentaje de cada fila, hito como marca de una sola fecha, conexiones de dependencia y orden por `Activity.order`. Archivo: `src/tests/Unit/GanttBuilderTest.php`
- [X] T008 [P] Test del acceso atómico al plan (`PlanningService`):
  - el primer guardado crea el plan con `ProjectPlan.version` 1 y `ProjectPlan.status` `open`;
  - una escritura con una versión desactualizada lanza `StalePlan` y no cambia nada;
  - una escritura con `ProjectPlan.status` `freezing` o `frozen` lanza `PlanFrozen`;
  - superar los topes de `config('planning.limits')` lanza `PlanLimitReached`;
  - un proyecto no Activo lanza `ProjectNotActive`.

  Archivo: `src/tests/Feature/Planning/PlanningServiceTest.php`
- [X] T009 [P] Test del protocolo de congelación (`BaselineService`), según [ADR-006](../../docs/decisions/ADR-006-congelacion-de-lineas-base.md):
  - la congelación favorable pasa el plan por `open`, `freezing` y `frozen`, y crea las 3 versiones 1 con su `PlanBaseline.source`;
  - deja `ProjectPlan.baseline_version` en 1, `ProjectPlan.frozen_by_transition_id` y la auditoría `baseline.frozen`;
  - si el motor lanza una excepción, el plan vuelve a `open` y se relanza la excepción;
  - finalizar dos veces no duplica las versiones (`PlanBaseline.version` único);
  - `reconcile()` finaliza un plan en `freezing` cuyo proyecto ya tiene la aprobación favorable de Planificación, libera uno con el bloqueo vencido (`config('planning.freeze_lock_seconds')`) y no toca uno con bloqueo reciente;
  - una escritura del plan durante `freezing` se rechaza;
  - aprobar con el plan en `freezing` reciente lanza `PlanFreezing`;
  - `current()` e `history()` devuelven las versiones.

  Archivo: `src/tests/Feature/Planning/BaselineFreezeTest.php`
- [X] T010 [P] Test unitario de `PlanningDeliverableSync::sync()` para las 4 claves del PR 1: completa y reabre `development_approach`, `scope_wbs`, `schedule` y `cost_baseline` según sus condiciones (research R5); la evidencia es un enlace que termina en `/proyectos/{id}/planificacion/...`; es idempotente (sin auditoría nueva ni cambio de `updated_at`); no hace nada fuera de Planificación ni con el proyecto no Activo. Archivo: `src/tests/Unit/PlanningDeliverableSyncTest.php`
- [X] T011 [P] Tests de `ProjectPlanPolicy`: `editBaselines` (gerente asignado, Activo y en Planificación; SA solo ve; gerente ajeno nada; En pausa, Cerrado y Cancelado; fuera de Planificación) y `manageRegisters` (gerente asignado y Activo en cualquier fase; SA solo ve; gerente ajeno nada; gerente desactivado nada). Archivo: `src/tests/Feature/Policies/ProjectPlanPolicyTest.php`

### Implementación de la base

- [X] T012 [P] Crear los enums `DevelopmentApproach` (con `label()`), `ScopeItemKind`, `BudgetCategory` (con `label()`), `PlanStatus` y `BaselineKind`, en `src/app/Enums/`
- [X] T013 [P] Crear `src/config/planning.php` con `max_wbs_depth` (6), `limits` (`scope_items` 300, `activities` 500, `budget_lines` 1000) y `freeze_lock_seconds` (120)
- [X] T014 [P] Crear la migración de índices `project_plans_project_unique` y `plan_baselines_project_kind_version_unique` (secciones "Índices" de `data-model.md`), idempotente con `hasIndex`, en `src/database/migrations/2026_12_09_000001_create_spec006_mongodb_indexes.php`
- [X] T015 [P] Crear el modelo `ProjectPlan`:
  - implementa `ProjectScoped`, usa `AppliesAtomicUpdates` y tiene la relación `project()`;
  - campos `ProjectPlan.project_id`, `ProjectPlan.approach`, `ProjectPlan.approach_rationale`, `ProjectPlan.scope_statement`, `ProjectPlan.scope_items`, `ProjectPlan.activities`, `ProjectPlan.budget_lines`, `ProjectPlan.status`, `ProjectPlan.version`, `ProjectPlan.baseline_version`, `ProjectPlan.freezing_at`, `ProjectPlan.frozen_at`, `ProjectPlan.frozen_by_transition_id`, `ProjectPlan.created_by` y `ProjectPlan.updated_by` de `data-model.md`;
  - `isOpen()` e `isFrozen()`.

  Archivos: `src/app/Models/ProjectPlan.php` y su fábrica en `src/database/factories/ProjectPlanFactory.php`
- [X] T016 [P] Crear el modelo `PlanBaseline` (implementa `ProjectScoped`) con los campos `PlanBaseline.project_id`, `PlanBaseline.kind`, `PlanBaseline.version`, `PlanBaseline.snapshot`, `PlanBaseline.source`, `PlanBaseline.frozen_by` y `PlanBaseline.frozen_at` de `data-model.md`. Archivos: `src/app/Models/PlanBaseline.php` y `src/database/factories/PlanBaselineFactory.php`
- [X] T017 [P] Crear las excepciones de dominio `PlanningException` (base), `PlanFrozen`, `PlanFreezing`, `StalePlan`, `PlanLimitReached`, `ScopeItemInUse`, `InvalidScopeMove`, `ScopeKindNotAllowed`, `ActivityInUse` e `InvalidSchedule` (esta con el motivo y la actividad que lo impide), en `src/app/Exceptions/Planning/`. Mensajes en español, los de `contracts/rutas.md`
- [X] T018 [P] Crear `ScopeTree`: código jerárquico calculado, `is_work_package`, validación de `ScopeItem.parent_id` (existencia, ciclos y profundidad) y renumeración de `ScopeItem.position`. Archivo: `src/app/Services/Planning/ScopeTree.php`
- [X] T019 [P] Crear `ScheduleRules` según research R7 (fechas, hitos, dependencias de fin a inicio, ciclos por búsqueda en profundidad y avisos). Archivo: `src/app/Services/Planning/ScheduleRules.php`
- [X] T020 [P] Crear `BudgetSummary`, que reutiliza `CharterData::formatBudget()` para mostrar importes. Archivo: `src/app/Services/Planning/BudgetSummary.php`
- [X] T021 [P] Crear `GanttBuilder` según research R8. Archivo: `src/app/Services/Planning/GanttBuilder.php`
- [X] T022 Crear `PlanningService` junto con T023 (se hacen juntas porque `forProject()` llama a `BaselineService::reconcile()`): `forProject()` (reconcilia antes de devolver), creación del plan en el primer guardado y el método privado de escritura atómica de research R2 (filtro por `_id`, `version` y `status = open`; si no modifica, relee y lanza `StalePlan` o `PlanFrozen`), con los topes de `config('planning.limits')`. Archivo: `src/app/Services/PlanningService.php`
- [X] T023 Crear, junto con T022, `BaselineService` con `current`, `history`, `freezeWith`, `reconcile` y la firma documentada de `applyApprovedChange` (sin implementar, para la spec 008), según el [ADR-006](../../docs/decisions/ADR-006-congelacion-de-lineas-base.md). Archivo: `src/app/Services/BaselineService.php`
- [X] T024 Crear `PlanningDeliverableSync` con las 4 claves del PR 1, usando `completeByKey()` con `Evidence::link()` hacia `scope.index`, `schedule.index` y `budget.index` (y `planning.show` para el enfoque), y `reopenByKey()`. Archivo: `src/app/Services/PlanningDeliverableSync.php`
- [X] T025 Crear `ProjectPlanPolicy` (`editBaselines` y `manageRegisters` sobre `ProjectPolicy::work`; la primera, además, en la fase `planning`), según la matriz de `contracts/rutas.md`. Archivo: `src/app/Policies/ProjectPlanPolicy.php`
- [X] T026 Crear el componente `planning-nav` (Resumen, Alcance, Cronograma, Presupuesto y Líneas base, con `aria-current` en la activa) en `src/resources/views/components/planning-nav.blade.php`. Cada enlace se muestra solo si su ruta existe (`Route::has()`), porque las rutas llegan con cada historia y así la suite sigue en verde entre una tarea y otra. Añadir también los iconos de flecha arriba y abajo que falten en `src/resources/views/components/icon.blade.php` (archivo de la 003: cambio mínimo)

**Checkpoint**: T004 a T011 en verde y la suite anterior sigue en verde.

---

## Fase 3: Historia 1, elegir el enfoque de desarrollo (P1) 🎯 MVP

**Objetivo**: el gerente elige el enfoque con su justificación y el entregable "Enfoque de desarrollo" se sincroniza; el resumen de la planificación muestra el estado de la fase.

**Prueba independiente**: en un proyecto en Planificación, elegir "Ágil" con una justificación y comprobar que el entregable queda completo y que Alcance ofrece el backlog.

### Tests de la historia 1

- [X] T027 [P] [US1] Test del enfoque:
  - elegir cada enfoque con su `ProjectPlan.approach_rationale` completa el entregable `development_approach`;
  - la justificación vacía o de más de 2000 caracteres se rechaza junto al campo;
  - cambiar el enfoque con datos del otro modelo conserva los datos y deja la auditoría con el valor anterior y el nuevo;
  - el resumen lista los 8 entregables con su estado y enlace;
  - el Superadmin y un gerente ajeno no pueden cambiarlo (403) y el Superadmin lo ve en lectura;
  - con el proyecto En pausa responde 403.

  Archivo: `src/tests/Feature/Planning/ApproachTest.php`

### Implementación de la historia 1

- [X] T028 [P] [US1] Crear `SetApproachRequest` con las reglas de `ProjectPlan.approach` (uno de `DevelopmentApproach`) y `ProjectPlan.approach_rationale` (obligatoria, hasta 2000 caracteres) y la `ProjectPlan.version`. Mensajes en español. Archivo: `src/app/Http/Requests/SetApproachRequest.php`
- [X] T029 [US1] Añadir `setApproach()` a `PlanningService` (escribe, audita y llama a `PlanningDeliverableSync`), crear `PlanningController` (`show` y `approach`, que traduce `PlanningException` en mensajes de formulario) y registrar las rutas `planning.show` y `planning.approach` según `contracts/rutas.md`. Archivos: `src/app/Services/PlanningService.php`, `src/app/Http/Controllers/PlanningController.php` y `src/routes/web.php` (archivo compartido)
- [X] T030 [US1] Crear la vista del resumen y el diálogo del enfoque:
  - enfoque elegido y su justificación;
  - los 8 entregables con estado y enlace a su artefacto, y una nota de cuáles se completan desde su artefacto y cuáles, por ahora, a mano;
  - estado de las líneas base;
  - aviso al cambiar de enfoque con datos del otro modelo.

  Además, añadir la sección "Planificación" a `src/resources/views/components/project-nav.blade.php` (archivo de la 004: cambio mínimo), ya con `planning.show` registrada.

  Archivos: `src/resources/views/projects/planning/show.blade.php`, `src/resources/views/projects/planning/partials/approach-dialog.blade.php` y `src/resources/views/components/project-nav.blade.php`

**Checkpoint**: escenarios 1 a 3 de `quickstart.md`.

---

## Fase 4: Historia 2, descomponer el alcance en una EDT o un backlog (P1)

**Objetivo**: declaración de alcance, EDT con códigos y backlog priorizado; el entregable "Alcance y EDT o backlog" se sincroniza.

**Prueba independiente**: en un proyecto predictivo, crear una EDT de dos niveles con la declaración de alcance y comprobar los códigos y el entregable completo.

### Tests de la historia 2

- [X] T031 [P] [US2] Test del alcance:
  - crear elementos y subelementos de la EDT con código y marca de paquete de trabajo;
  - cada error de validación de `ScopeItem.name`, `ScopeItem.description`, `ScopeItem.acceptance_criterion` y `ScopeItem.estimate`, mostrado junto al campo;
  - la declaración de alcance (`ProjectPlan.scope_statement`);
  - mover a otro padre y rechazar mover bajo un descendiente;
  - eliminar un elemento con hijos o con actividades asociadas se rechaza con el motivo (`ScopeItemInUse`);
  - el backlog se reordena con "Subir" y "Bajar";
  - los elementos de ambos tipos conviven con el enfoque híbrido;
  - crear un elemento de un tipo que el enfoque no admite (backlog con enfoque predictivo, EDT con enfoque ágil, o cualquiera sin enfoque elegido) se rechaza con `ScopeKindNotAllowed`;
  - el entregable `scope_wbs` queda completo con la declaración y al menos un paquete de trabajo o elemento de backlog, y vuelve a pendiente si deja de cumplirse;
  - topes (`PlanLimitReached`) y versión desactualizada (`StalePlan`) conservan el texto del formulario;
  - cada cambio (alta, edición, movimiento, eliminación y declaración) deja su entrada de auditoría con el valor anterior y el nuevo (FR-026);
  - aislamiento: gerente ajeno 403, elemento inexistente 404 y SA solo lectura.

  Archivo: `src/tests/Feature/Planning/ScopeTest.php`

### Implementación de la historia 2

- [X] T032 [US2] Crear `ScopeService` (crear, editar, mover, reordenar y eliminar elementos, y guardar la declaración), que usa `ScopeTree`, audita cada cambio y llama a `PlanningDeliverableSync`; al eliminar un elemento comprueba que no tenga actividades, y rechaza con `ScopeKindNotAllowed` el `ScopeItem.kind` que el enfoque no admite. Archivo: `src/app/Services/ScopeService.php`
- [X] T033 [P] [US2] Crear los Form Requests:
  - `SaveScopeStatementRequest`, con `ProjectPlan.scope_statement` (incluido y excluido, hasta 4000 caracteres cada uno);
  - `StoreScopeItemRequest` (alta y edición), con `ScopeItem.kind` (admitido por `ProjectPlan.approach`), `ScopeItem.parent_id`, `ScopeItem.name` (de 1 a 160), `ScopeItem.description` (hasta 1000), `ScopeItem.acceptance_criterion` (hasta 500) y `ScopeItem.estimate` (de 1 a 999);
  - `MoveScopeItemRequest`, con la dirección o el nuevo `ScopeItem.parent_id`.

  Todos con `ProjectPlan.version`. Mensajes en español. Carpeta: `src/app/Http/Requests/`
- [X] T034 [US2] Crear `ScopeController` (`index`, `statement`, `store`, `update`, `move` y `destroy`) y registrar sus rutas según `contracts/rutas.md`. Archivos: `src/app/Http/Controllers/ScopeController.php` y `src/routes/web.php` (archivo compartido)
- [X] T035 [US2] Crear la vista del alcance:
  - declaración de alcance;
  - EDT como árbol anidado con códigos y la marca de paquete de trabajo;
  - backlog en orden de prioridad;
  - botones "Subir", "Bajar" y "Mover a..." operables con teclado;
  - diálogos de alta, edición y eliminación con confirmación;
  - estados vacíos que explican qué hacer según el enfoque;
  - con el plan congelado, solo lectura con un aviso.

  Archivos: `src/resources/views/projects/planning/scope/index.blade.php` y parciales en `src/resources/views/projects/planning/scope/partials/`

**Checkpoint**: escenarios 4 y 5 de `quickstart.md`.

---

## Fase 5: Historia 3, construir el cronograma en vista de Gantt (P1)

**Objetivo**: actividades, hitos y dependencias; Gantt de consulta con tabla equivalente; el entregable "Cronograma con hitos" se sincroniza.

**Prueba independiente**: crear tres actividades encadenadas y un hito, y comprobar que el Gantt y la tabla muestran los mismos datos.

### Tests de la historia 3

- [X] T036 [P] [US3] Test de las actividades:
  - crear con `Activity.name`, `Activity.start`, `Activity.end` y `Activity.scope_item_id` opcional, y editar;
  - cada error de validación junto al campo (fin anterior al inicio, nombre vacío, alcance de otro proyecto);
  - un hito se guarda con una sola fecha;
  - una dependencia no cumplida se rechaza nombrando la predecesora, y un ciclo también;
  - mover una actividad que rompería a una sucesora se rechaza nombrándola;
  - eliminar una actividad con partidas o que es predecesora de otra se rechaza (`ActivityInUse`);
  - los avisos de fechas fuera del proyecto y de actividades sin alcance no impiden guardar;
  - `schedule` queda completo con una actividad y un hito, y vuelve a pendiente si deja de cumplirse;
  - cada cambio deja su entrada de auditoría con el valor anterior y el nuevo (FR-026);
  - versión desactualizada conserva el texto; aislamiento (403, 404, SA en lectura).

  Archivo: `src/tests/Feature/Planning/ScheduleTest.php`
- [X] T037 [P] [US3] Test de la vista del cronograma:
  - el Gantt (`vista=gantt`) y la tabla (`vista=tabla`) muestran los mismos nombres, fechas, hitos y avisos;
  - la tabla trae "Predecesoras";
  - el hito se presenta como hito y no como barra;
  - cada fila lleva sus fechas en texto;
  - sin ids duplicados en el HTML generado;
  - con 200 actividades la página se genera en menos de 2 segundos (SC-004).

  Archivo: `src/tests/Feature/Planning/ScheduleViewTest.php`

### Implementación de la historia 3

- [X] T038 [US3] Crear `ScheduleService` (crear, editar y eliminar actividades e hitos), que usa `ScheduleRules`, calcula `Activity.order`, audita y llama a `PlanningDeliverableSync`; al eliminar comprueba las partidas y las sucesoras. Archivo: `src/app/Services/ScheduleService.php`
- [X] T039 [P] [US3] Crear `StoreActivityRequest` (alta y edición) con las reglas de `Activity.name` (de 1 a 160), `Activity.is_milestone`, `Activity.start`, `Activity.end` (no anterior al inicio; omitido en un hito), `Activity.scope_item_id` (opcional, del mismo proyecto), `Activity.predecessor_ids` y `ProjectPlan.version`. Mensajes en español. Archivo: `src/app/Http/Requests/StoreActivityRequest.php`
- [X] T040 [US3] Crear `ScheduleController` (`index`, `store`, `update` y `destroy`) y registrar sus rutas según `contracts/rutas.md`. Archivos: `src/app/Http/Controllers/ScheduleController.php` y `src/routes/web.php` (archivo compartido)
- [X] T041 [US3] Crear la vista del cronograma:
  - el componente `gantt-chart` como lista de filas con CSS grid, con el SVG decorativo de dependencias oculto para tecnologías de apoyo (`aria-hidden`);
  - la tabla alternativa con "Predecesoras";
  - cambio entre Gantt y Tabla (enlaces con `aria-current`);
  - avisos con texto e icono;
  - diálogos de alta, edición y eliminación con confirmación;
  - estado vacío; sin `tabindex` en contenedores no interactivos ni ids repetidos en bucles.

  Archivos: `src/resources/views/components/gantt-chart.blade.php`, `src/resources/views/projects/planning/schedule/index.blade.php` y parciales en `src/resources/views/projects/planning/schedule/partials/`

**Checkpoint**: escenarios 6 a 8 de `quickstart.md`, recorrido con teclado y lector de pantalla.

---

## Fase 6: Historia 4, estimar el presupuesto por partidas (P1)

**Objetivo**: partidas ligadas a actividades con totales, subtotales y comparación con el acta; el entregable "Presupuesto y línea base de costos" se sincroniza.

**Prueba independiente**: registrar tres partidas en dos actividades y comprobar total, subtotales y diferencia frente al acta.

### Tests de la historia 4

- [X] T042 [P] [US4] Test del presupuesto:
  - crear y editar partidas con `BudgetLine.activity_id`, `BudgetLine.category`, `BudgetLine.description` y `BudgetLine.amount_cents`;
  - el importe se convierte a centavos y se rechazan 0, un valor negativo y 3 decimales;
  - cada error junto al campo;
  - total, subtotales y diferencia frente al presupuesto preliminar del acta, con y sin acta;
  - el aviso de que el total supera el presupuesto preliminar no impide guardar;
  - eliminar una partida;
  - una actividad de otro proyecto se rechaza;
  - `cost_baseline` queda completo con una partida y vuelve a pendiente si deja de cumplirse;
  - cada cambio deja su entrada de auditoría con el valor anterior y el nuevo (FR-026);
  - versión desactualizada y aislamiento (403, 404, SA en lectura).

  Archivo: `src/tests/Feature/Planning/BudgetTest.php`

### Implementación de la historia 4

- [X] T043 [US4] Crear `BudgetService` (crear, editar y eliminar partidas), que reutiliza `CharterData::budgetToCents()`, audita y llama a `PlanningDeliverableSync`. Archivo: `src/app/Services/BudgetService.php`
- [X] T044 [P] [US4] Crear `StoreBudgetLineRequest` (alta y edición) con las reglas de `BudgetLine.activity_id` (del mismo proyecto), `BudgetLine.category` (uno de `BudgetCategory`), `BudgetLine.description` (de 1 a 200), `BudgetLine.amount_cents` (el importe `amount` con hasta 2 decimales, mayor que 0 y hasta 999 999 999,99) y `ProjectPlan.version`. Mensajes en español. Archivo: `src/app/Http/Requests/StoreBudgetLineRequest.php`
- [X] T045 [US4] Crear `BudgetController` (`index`, `store`, `update` y `destroy`) y registrar sus rutas según `contracts/rutas.md`. Archivos: `src/app/Http/Controllers/BudgetController.php` y `src/routes/web.php` (archivo compartido)
- [X] T046 [US4] Crear la vista del presupuesto:
  - tabla de partidas con actividad, categoría, descripción y monto (`US$ 12.500,00`);
  - total, subtotales por categoría y por actividad;
  - diferencia frente al acta con texto e icono;
  - diálogos de alta, edición y eliminación con confirmación;
  - estado vacío que explica que primero se crean las actividades.

  Archivos: `src/resources/views/projects/planning/budget/index.blade.php` y parciales en `src/resources/views/projects/planning/budget/partials/`

**Checkpoint**: escenario 9 de `quickstart.md`.

---

## Fase 7: Historia 5, congelar las líneas base al aprobar la planificación (P1)

**Objetivo**: la aprobación favorable del paso de Planificación a Ejecución congela las tres líneas base como versión 1; después, el plan no se edita directamente.

**Prueba independiente**: con la planificación completa, aprobar el paso y comprobar la versión 1 de las tres líneas base y el rechazo de cualquier edición.

### Tests de la historia 5

- [X] T047 [P] [US5] Test de la aprobación con congelación:
  - con obligatorios pendientes se rechaza y se lista lo que falta, sin dejar el plan bloqueado;
  - la aprobación favorable con un interesado activo avanza a Ejecución y congela las tres líneas base como versión 1, con fecha y aprobación de origen (`PlanBaseline.source`);
  - la aprobación rechazada no congela nada;
  - una versión del proyecto desactualizada libera el plan;
  - un plan en `freezing` reciente responde con el mensaje de congelación;
  - un proyecto sin plan en Planificación sigue el flujo de la spec 004 sin congelar.

  Archivo: `src/tests/Feature/Planning/FreezeApprovalTest.php`
- [X] T048 [P] [US5] Test del plan congelado:
  - toda ruta de escritura de enfoque, alcance, cronograma y presupuesto se rechaza con "La planificación está congelada..." sin cambiar datos, también con una petición forzada;
  - el retroceso del Superadmin a Planificación no descongela;
  - la nueva aprobación favorable tras el retroceso no crea otra versión;
  - el gerente ajeno recibe 403 y el Superadmin solo lectura;
  - un proyecto que pasó de Planificación antes de esta spec muestra "Sin línea base registrada" y no admite ediciones.

  Archivo: `src/tests/Feature/Planning/FrozenPlanTest.php`
- [X] T049 [P] [US5] Test de la vista de líneas base: versión vigente de las tres, fecha, persona que aprobó, detalle congelado (alcance, cronograma y costo) y el estado "Sin línea base registrada". Archivo: `src/tests/Feature/Planning/BaselinesViewTest.php`

### Implementación de la historia 5

- [X] T050 [US5] Cambiar `PhaseApprovalService::record()` para que, en Planificación y con decisión favorable, delegue en `BaselineService::freezeWith()` con el cierre que llama a `PhaseEngine::recordApproval()` (misma firma; archivo de la 004: cambio mínimo), y hacer que `PhaseApprovalController` también traduzca `PlanningException` en mensaje de formulario. Archivos: `src/app/Services/PhaseApprovalService.php` y `src/app/Http/Controllers/PhaseApprovalController.php`
- [X] T051 [US5] Crear `BaselineController` (`index`) y registrar `baselines.index`. Archivos: `src/app/Http/Controllers/BaselineController.php` y `src/routes/web.php` (archivo compartido)
- [X] T052 [US5] Crear la vista de líneas base (versión, fecha, aprobación de origen y detalle congelado) y mostrar en el resumen, en Alcance, Cronograma y Presupuesto el estado `frozen` o `freezing`, con el botón de edición oculto y un aviso con texto e icono que explica que los cambios se tramitan como solicitud de cambio. Archivos: `src/resources/views/projects/planning/baselines/index.blade.php` y las vistas de T030, T035, T041 y T046

**Checkpoint**: escenarios 11 a 13 de `quickstart.md`.

---

## Fase 8: Entregables gestionados, migración y datos de demostración de P1

**Propósito**: bloquear el completado manual de las 4 claves con artefacto (FR-024), reabrir lo completado a mano antes de la spec (FR-024a) y dejar los proyectos de demostración coherentes (FR-028). Va después de las historias para que la suite siga en verde mientras el seeder de la 003 completa entregables a mano.

### Tests

- [X] T053 [P] Test de entregables gestionados:
  - `complete()` y `reopen()` lanzan `DeliverableManagedByArtifact` en las 4 claves;
  - las rutas `deliverables.complete` y `deliverables.reopen` vuelven con el mensaje "Este entregable se completa desde ...";
  - la tabla de la pestaña Planificación muestra el enlace al artefacto en esas filas y los botones normales en las 4 claves aún manuales.

  Archivo: `src/tests/Feature/Planning/ManagedDeliverablesTest.php`
- [X] T054 [P] Test de la migración de FR-024a: un proyecto Activo en Planificación con las 4 claves completadas a mano queda con las 4 pendientes y 4 entradas de auditoría con actor nulo; un proyecto en otra fase no cambia; ejecutarla dos veces no duplica nada. Archivo: `src/tests/Feature/Planning/ReopenManualMigrationTest.php`
- [X] T055 [P] Test de los datos de demostración:
  - los 3 proyectos que pasaron de Planificación tienen plan congelado con las líneas base versión 1, aprobación con `approver.stakeholder_id` y entregables completos;
  - el proyecto en Planificación tiene un plan parcial abierto (enfoque, alcance y actividades) y sin líneas base;
  - `PlanningDemoSeeder` completa proyectos ya sembrados sin duplicar.

  Archivos: `src/tests/Feature/Seeders/PlanningDemoSeederTest.php` y ajuste de `src/tests/Feature/Seeders/DemoProjectSeederTest.php`

### Implementación

- [X] T056 Añadir `development_approach`, `scope_wbs`, `schedule` y `cost_baseline` a `managed_keys` en `src/config/deliverables.php`, con su artefacto, ruta y texto del enlace (research R5; archivo de la 004)
- [X] T057 Crear la migración de FR-024a según research R5 en `src/database/migrations/2026_12_09_000002_reopen_spec006_planning_deliverables.php`
- [X] T058 Ajustar `src/database/seeders/DemoProjectSeeder.php` para que, en Planificación, construya el plan con los servicios de la 006 (enfoque, alcance, actividades con un hito y partidas) antes de aprobar el paso con `PhaseApprovalService`, y deje un plan parcial en el proyecto que se queda en Planificación (archivo de la 003). Las 4 claves restantes se siguen completando a mano
- [X] T059 Crear `src/database/seeders/PlanningDemoSeeder.php` (research R13, idempotente por proyecto, escribe con los modelos para los proyectos En pausa o Cerrados y reconcilia las líneas base) y llamarlo desde `src/database/seeders/DatabaseSeeder.php` (archivo compartido)

**Checkpoint**: escenarios 10 y 12 de `quickstart.md`; la suite completa en verde.

---

## Fase 9: Cierre del PR 1

- [X] T060 [P] Actualizar `specs/003-portafolio-fases/contracts/motor-fases.md` y `specs/004-fase-inicio/contracts/interesados-y-motor.md` con las claves gestionadas de la 006 y el nuevo comportamiento de `PhaseApprovalService` (constitución XIV)
- [X] T061 [P] Revisar la accesibilidad de las vistas nuevas de `src/resources/views/projects/planning/` y `src/resources/views/components/` (teclado, foco visible, contraste, estados con texto e icono) y los hallazgos típicos de SonarCloud que tumbaron el PR #16: ids únicos en los bucles Blade, sin `tabindex` en contenedores no interactivos, sin `autofocus` y `output` o `aria-live` en lugar de `role="status"` cuando proceda
- [X] T062 Ejecutar `composer lint`, `composer analyse` y `composer test:coverage`. Corregir hasta tener todo en verde y cobertura de al menos 80 % en `PlanningService`, `ScopeService`, `ScheduleService`, `BudgetService`, `BaselineService`, `PlanningDeliverableSync` y `ProjectPlanPolicy`
- [ ] T063 Recorrer los escenarios 1 a 13 de `specs/006-fase-planificacion/quickstart.md` sobre una base recién sembrada (`migrate:fresh --seed`) y sobre una base ya sembrada (`migrate --seed`)
- [X] T064 Anotar en `specs/006-fase-planificacion/plan.md`, sección "Desviaciones durante la implementación", todo lo que se haya apartado del plan
- [X] T065 Ejecutar `python scripts/spec.py pre-pr` y abrir el PR 1 avisando de los archivos compartidos y de las specs 003 y 004 que se tocan, y a rafapalacios5 por el [ADR-006](../../docs/decisions/ADR-006-congelacion-de-lineas-base.md), que condiciona la spec 008. Pasar el ADR-006 de "Propuesta" a "Aceptada" en el mismo PR, una vez aprobado por el equipo

---

## Fase 10: Base de la parte P2 (PR 2)

**Propósito**: modelos, enumeraciones y permisos de equipo, RACI, riesgos, comunicaciones y calidad.

**Importante**: el PR 2 parte de `main` con el PR 1 ya integrado.

### Tests de la base

- [X] T066 [P] Test unitario de `RiskLevel::fromSeverity()` y de la severidad: `Risk.probability` por `Risk.impact` para los 25 pares, niveles bajo (1 a 4), medio (5 a 12) y alto (15 a 25), y etiquetas con texto e icono. Archivo: `src/tests/Unit/RiskLevelTest.php`
- [X] T067 [P] Test unitario de `RaciService::matrix()`: una fila con exactamente una `RaciAssignment.role` A y al menos una R está completa; sin A, con dos A y sin R, incompleta con su motivo; las celdas de un miembro con baja se marcan; una matriz sin filas o sin miembros no está completa. Archivo: `src/tests/Unit/RaciMatrixTest.php`
- [X] T068 [P] Test de `RiskCategoryPolicy`: el Superadmin activo puede ver y gestionar el catálogo; el gerente y el Superadmin desactivado, no. Archivo: `src/tests/Feature/Policies/RiskCategoryPolicyTest.php`
- [X] T069 [P] Ampliar `src/tests/Unit/PlanningDeliverableSyncTest.php` con las 4 claves del PR 2 (`raci_matrix`, `risk_register`, `communications_plan` y `quality_criteria`) y sus condiciones

### Implementación de la base

- [X] T070 [P] Crear los enums `RaciRole`, `RiskResponseStrategy`, `RiskLevel` (con `fromSeverity()`, `label()` e `icon()`), `CommunicationFrequency`, `CommunicationMedium` y `OwnerType`, en `src/app/Enums/`
- [X] T071 [P] Crear la migración de índices de `team_members`, `raci_assignments`, `risks`, `risk_categories`, `communications` y `quality_criteria` (secciones "Índices" de `data-model.md`), idempotente con `hasIndex`, en `src/database/migrations/2026_12_09_000003_create_spec006_register_indexes.php`
- [X] T072 [P] Crear los modelos y sus fábricas, todos con `ProjectScoped` salvo `RiskCategory`:
  - `TeamMember` con `TeamMember.project_id`, `TeamMember.name`, `TeamMember.role`, `TeamMember.email`, `TeamMember.allocation`, `TeamMember.joined_on`, `TeamMember.left_on` y `TeamMember.created_by`;
  - `RaciAssignment` con `RaciAssignment.project_id`, `RaciAssignment.scope_item_id`, `RaciAssignment.member_id` y `RaciAssignment.role`;
  - `Risk` con `Risk.project_id`, `Risk.description`, `Risk.category_id`, `Risk.category_name`, `Risk.probability`, `Risk.impact`, `Risk.severity`, `Risk.response_strategy`, `Risk.response_plan`, `Risk.owner`, `Risk.created_by` y `Risk.updated_by`;
  - `RiskCategory` con `RiskCategory.name`, `RiskCategory.name_key`, `RiskCategory.active` y `RiskCategory.order`;
  - `Communication` con `Communication.project_id`, `Communication.information`, `Communication.stakeholder_ids`, `Communication.frequency`, `Communication.medium`, `Communication.owner`, `Communication.created_by` y `Communication.updated_by`;
  - `QualityCriterion` con `QualityCriterion.project_id`, `QualityCriterion.scope_item_id`, `QualityCriterion.description`, `QualityCriterion.metric`, `QualityCriterion.verification_method`, `QualityCriterion.created_by` y `QualityCriterion.updated_by`.

  Archivos: `src/app/Models/` y `src/database/factories/`
- [X] T073 [P] Crear las excepciones `MemberInUse` y `MemberHasLeft` en `src/app/Exceptions/Planning/`, con los mensajes de `contracts/rutas.md`
- [X] T074 [P] Crear `RiskCategoryPolicy` (solo Superadmin activo) en `src/app/Policies/RiskCategoryPolicy.php`
- [X] T075 Ampliar `PlanningDeliverableSync` con las 4 claves del PR 2, con enlaces hacia `raci.index`, `risks.index`, `communications.index` y `quality.index`. Archivo: `src/app/Services/PlanningDeliverableSync.php`
- [X] T076 Añadir a `src/routes/web.php` (archivo compartido) los enlaces de ruta `member`, `risk`, `communication`, `criterion` y `category`, que limitan cada modelo a su proyecto y responden 404 para otro proyecto (como `stakeholder` en la spec 004), y ampliar `planning-nav` con Equipo, RACI, Riesgos, Comunicaciones y Calidad

**Checkpoint**: T066 a T069 en verde y la suite del PR 1 sigue en verde.

---

## Fase 11: Historia 6, definir el equipo y la matriz RACI (P2)

**Objetivo**: miembros del equipo con alta y baja y matriz RACI con su regla de completitud; el entregable "Matriz RACI" se sincroniza.

**Prueba independiente**: registrar tres miembros, asignar roles en dos paquetes de trabajo y comprobar que una fila sin A se marca incompleta y que, al corregirla, el entregable queda completo.

### Tests de la historia 6

- [X] T077 [P] [US6] Test del equipo:
  - alta y edición con `TeamMember.name`, `TeamMember.role`, `TeamMember.email`, `TeamMember.allocation` (de 1 a 100) y `TeamMember.joined_on`;
  - cada error junto al campo;
  - la baja con `TeamMember.left_on` (no anterior al alta ni futura) conserva las asignaciones y las marca;
  - un miembro con baja no recibe asignaciones nuevas (`MemberHasLeft`);
  - eliminar solo si ningún RACI, riesgo ni comunicación lo referencia (`MemberInUse`);
  - la auditoría de cada cambio;
  - permitido con las líneas base congeladas (FR-023);
  - aislamiento: gerente ajeno 403, miembro de otro proyecto 404, SA solo lectura.

  Archivo: `src/tests/Feature/Planning/TeamTest.php`
- [X] T078 [P] [US6] Test de la matriz RACI: guardar celdas `RaciAssignment.role` por paquete de trabajo y elemento de backlog, guardar solo las celdas que cambiaron, quitar una celda, filas incompletas marcadas con el motivo, `raci_matrix` completo con todas las filas completas y vuelve a pendiente si se rompe, borrar un elemento de alcance elimina sus celdas, cada guardado deja su entrada de auditoría con las celdas anteriores y las nuevas (FR-026), la vista usa encabezados de fila y de columna y los fija al desplazarse, y permitido con las líneas base congeladas. Archivo: `src/tests/Feature/Planning/RaciTest.php`

### Implementación de la historia 6

- [X] T079 [US6] Crear `TeamService` (`activeFor`, alta, edición, baja y eliminación condicionada a no tener referencias) y `RaciService` (`matrix()` y guardado en lote de las celdas que cambian), que auditan y llaman a `PlanningDeliverableSync`; `ScopeService` elimina las celdas RACI de un elemento borrado. Archivos: `src/app/Services/TeamService.php`, `src/app/Services/RaciService.php` y `src/app/Services/ScopeService.php`
- [X] T080 [P] [US6] Crear los Form Requests `StoreTeamMemberRequest` (alta y edición, con las reglas de `TeamMember.name`, `TeamMember.role`, `TeamMember.email`, `TeamMember.allocation` y `TeamMember.joined_on`), `LeaveTeamRequest` (`TeamMember.left_on`) y `UpdateRaciRequest` (`RaciAssignment.role`, `RaciAssignment.scope_item_id` y `RaciAssignment.member_id` del mismo proyecto). Mensajes en español. Carpeta: `src/app/Http/Requests/`
- [X] T081 [US6] Crear `TeamController` y `RaciController` y registrar sus rutas según `contracts/rutas.md`. Archivos: `src/app/Http/Controllers/` y `src/routes/web.php` (archivo compartido)
- [X] T082 [US6] Crear las vistas del equipo (tabla con alta, baja y estado con texto e icono, filtro de bajas y diálogos) y de la matriz RACI (tabla con encabezados de fila y de columna fijos al desplazarse, desplazamiento horizontal sin `tabindex` en contenedores no interactivos, filas incompletas con su motivo y un selector accesible por celda). Archivos: `src/resources/views/projects/planning/team/index.blade.php`, `src/resources/views/projects/planning/raci/index.blade.php` y sus parciales

**Checkpoint**: escenario 14 de `quickstart.md`.

---

## Fase 12: Historia 7, registrar los riesgos (P2)

**Objetivo**: riesgos con severidad calculada y catálogo de categorías del Superadmin; el entregable "Registro de riesgos" se sincroniza.

**Prueba independiente**: registrar un riesgo con probabilidad 4 e impacto 5 y comprobar severidad 20, nivel alto y primer lugar del registro.

### Tests de la historia 7

- [X] T083 [P] [US7] Test de los riesgos:
  - alta y edición con `Risk.description`, `Risk.category_id`, `Risk.probability`, `Risk.impact`, `Risk.response_strategy`, `Risk.response_plan` y `Risk.owner` (miembro o interesado del proyecto);
  - cada error junto al campo;
  - `Risk.severity` es el producto, se recalcula al cambiar y la auditoría guarda el valor anterior y el nuevo;
  - el registro se ordena por severidad y muestra el nivel con texto e icono;
  - una categoría inactiva no se acepta en riesgos nuevos pero se conserva en los existentes;
  - `risk_register` queda completo con un riesgo y vuelve a pendiente al borrar el último;
  - responsable de otro proyecto o inactivo se rechaza;
  - permitido con las líneas base congeladas; aislamiento (403, 404, SA en lectura).

  Archivo: `src/tests/Feature/Planning/RiskTest.php`
- [X] T084 [P] [US7] Test del catálogo de categorías: el Superadmin añade, renombra, desactiva y reactiva; `RiskCategory.name` único sin distinguir mayúsculas ni tildes (`RiskCategory.name_key`); el renombrado no cambia la copia en los riesgos existentes; el gerente recibe 403; cada cambio del catálogo deja su entrada de auditoría con el valor anterior y el nuevo (FR-026); el catálogo inicial tiene 7 categorías y `RiskCategorySeeder` es idempotente. Archivo: `src/tests/Feature/Settings/RiskCategoryTest.php`

### Implementación de la historia 7

- [X] T085 [US7] Crear `RiskCategoryService` (alta, renombrado, desactivación y reactivación) y `RiskService` (`forProject()` ordenado por severidad, alta, edición y eliminación), que calculan `Risk.severity`, copian `Risk.category_name` y `Risk.owner`, auditan y llaman a `PlanningDeliverableSync`. Archivos: `src/app/Services/RiskCategoryService.php` y `src/app/Services/RiskService.php`
- [X] T086 [P] [US7] Crear los Form Requests `StoreRiskRequest` (con las reglas de `Risk.description`, `Risk.category_id`, `Risk.probability`, `Risk.impact`, `Risk.response_strategy`, `Risk.response_plan` y `Risk.owner`) y `StoreRiskCategoryRequest` (`RiskCategory.name`, de 1 a 80). Mensajes en español. Carpeta: `src/app/Http/Requests/`
- [X] T087 [P] [US7] Crear `src/database/seeders/RiskCategorySeeder.php` (7 categorías, idempotente por `RiskCategory.name_key`) y llamarlo desde `src/database/seeders/DatabaseSeeder.php` (archivo compartido)
- [X] T088 [US7] Crear `RiskController` y `RiskCategoryController` y registrar sus rutas según `contracts/rutas.md`. Archivos: `src/app/Http/Controllers/` y `src/routes/web.php` (archivo compartido)
- [X] T089 [US7] Crear las vistas del registro de riesgos (ordenado por severidad, nivel con texto e icono, diálogos de alta, edición y eliminación) y del catálogo de categorías del Superadmin, y añadir el enlace "Categorías de riesgo" a Configuración en `src/resources/views/layouts/app.blade.php` (archivo compartido). Archivos: `src/resources/views/projects/planning/risks/index.blade.php`, `src/resources/views/settings/risk-categories/index.blade.php` y sus parciales

**Checkpoint**: escenarios 15 y 16 de `quickstart.md`.

---

## Fase 13: Historia 8, plan de comunicaciones y criterios de calidad (P2)

**Objetivo**: comunicaciones y criterios de calidad y de aceptación; los entregables "Plan de comunicaciones" y "Criterios de calidad y de aceptación" se sincronizan.

**Prueba independiente**: registrar una comunicación para dos interesados y un criterio de aceptación para un paquete de trabajo, y comprobar que ambos entregables quedan completos.

### Tests de la historia 8

- [X] T090 [P] [US8] Test de las comunicaciones:
  - alta y edición con `Communication.information`, `Communication.stakeholder_ids` (al menos uno, del proyecto y activos), `Communication.frequency`, `Communication.medium` y `Communication.owner`;
  - cada error junto al campo;
  - destinatarios inactivos marcados y no ofrecidos;
  - `communications_plan` completo con una comunicación y vuelve a pendiente al borrar la última;
  - auditoría, permitido con las líneas base congeladas y aislamiento.

  Archivo: `src/tests/Feature/Planning/CommunicationTest.php`
- [X] T091 [P] [US8] Test de los criterios de calidad: alta y edición con `QualityCriterion.scope_item_id` (opcional, del mismo proyecto), `QualityCriterion.description`, `QualityCriterion.metric` y `QualityCriterion.verification_method`; cada error junto al campo; `quality_criteria` completo con un criterio y vuelve a pendiente al borrar el último; auditoría, permitido con las líneas base congeladas y aislamiento. Archivo: `src/tests/Feature/Planning/QualityTest.php`

### Implementación de la historia 8

- [X] T092 [US8] Crear `CommunicationService` y `QualityService` (`forProject`, alta, edición y eliminación), que auditan y llaman a `PlanningDeliverableSync`. Archivos: `src/app/Services/CommunicationService.php` y `src/app/Services/QualityService.php`
- [X] T093 [P] [US8] Crear los Form Requests `StoreCommunicationRequest` (con las reglas de `Communication.information`, `Communication.stakeholder_ids`, `Communication.frequency`, `Communication.medium` y `Communication.owner`) y `StoreQualityCriterionRequest` (con las de `QualityCriterion.scope_item_id`, `QualityCriterion.description`, `QualityCriterion.metric` y `QualityCriterion.verification_method`). Mensajes en español. Carpeta: `src/app/Http/Requests/`
- [X] T094 [US8] Crear `CommunicationController` y `QualityController` y registrar sus rutas según `contracts/rutas.md`. Archivos: `src/app/Http/Controllers/` y `src/routes/web.php` (archivo compartido)
- [X] T095 [US8] Crear las vistas del plan de comunicaciones (destinatarios como lista, frecuencia, medio y responsable) y de los criterios de calidad, con diálogos de alta, edición y eliminación con confirmación y estados vacíos. Archivos: `src/resources/views/projects/planning/communications/index.blade.php`, `src/resources/views/projects/planning/quality/index.blade.php` y sus parciales

**Checkpoint**: escenario 17 de `quickstart.md`.

---

## Fase 14: Entregables gestionados, migración y demostración de P2

### Tests

- [X] T096 [P] Ampliar `src/tests/Feature/Planning/ManagedDeliverablesTest.php` con las 4 claves del PR 2, y `src/tests/Feature/Planning/ReopenManualMigrationTest.php` con la migración de P2 (4 claves, 4 auditorías con actor nulo, idempotente)
- [X] T097 [P] Ampliar `src/tests/Feature/Seeders/PlanningDemoSeederTest.php` y `src/tests/Feature/Seeders/DemoProjectSeederTest.php`: cada proyecto de demostración tiene miembros, una RACI completa en los que pasaron de Planificación, riesgos con varios niveles, comunicaciones y criterios, y el proyecto en Planificación tiene registros parciales

### Implementación

- [X] T098 Añadir `raci_matrix`, `risk_register`, `communications_plan` y `quality_criteria` a `managed_keys` en `src/config/deliverables.php`
- [X] T099 Crear la migración de FR-024a para P2 en `src/database/migrations/2026_12_09_000004_reopen_spec006_register_deliverables.php`
- [X] T100 Ajustar `src/database/seeders/DemoProjectSeeder.php` y `src/database/seeders/PlanningDemoSeeder.php` para que carguen el equipo, la RACI, los riesgos, las comunicaciones y los criterios con los servicios (o con los modelos en los proyectos En pausa o Cerrados), de modo que ya no haya claves completadas a mano en Planificación

**Checkpoint**: la suite completa en verde y los 8 entregables de Planificación gestionados por sus artefactos.

---

## Fase 15: Cierre del PR 2

- [X] T101 [P] Actualizar el "Estado actual" de `AGENTS.md` §1 y del `README.md`, la fila de la 006 en `docs/equipo/responsables.md` y, si hubo aprendizajes, añadir entradas a `docs/lecciones-aprendidas.md`
- [X] T102 [P] Revisar la accesibilidad de las vistas del PR 2 en `src/resources/views/projects/planning/` y `src/resources/views/settings/risk-categories/` (matriz RACI con teclado, niveles de riesgo con texto e icono, diálogos) y los hallazgos típicos de SonarCloud (ids únicos en bucles, sin `tabindex`, sin `autofocus`, sin `role="status"` donde `output` sirva)
- [X] T103 Ejecutar `composer lint`, `composer analyse` y `composer test:coverage`. Corregir hasta tener todo en verde y cobertura de al menos 80 % en `TeamService`, `RaciService`, `RiskService`, `RiskCategoryService`, `CommunicationService`, `QualityService`, `RiskCategoryPolicy` y los servicios del PR 1
- [X] T104 Recorrer los escenarios 14 a 17 de `specs/006-fase-planificacion/quickstart.md` y la prueba "Base ya sembrada" sobre una base recién sembrada y sobre una ya sembrada
- [X] T105 Anotar en `specs/006-fase-planificacion/plan.md` las desviaciones del PR 2
- [ ] T106 Ejecutar `python scripts/spec.py pre-pr` y abrir el PR 2 avisando de los archivos compartidos y de la 003 y la 004 que se tocan

---

## Dependencias y orden de ejecución

### Entre fases

- La **Fase 1** va antes que la **Fase 2**, y esta antes que las historias.
- **US1** (enfoque) no depende de otras historias.
- **US2** (alcance) depende de la Fase 2 y se puede hacer en paralelo con US1.
- **US3** (cronograma) usa los elementos de alcance como vínculo opcional: puede empezar tras la Fase 2, pero su test de vínculo necesita US2.
- **US4** (presupuesto) depende de US3, porque cada partida se asigna a una actividad.
- **US5** (congelación) depende de US1 a US4 para el test de punta a punta, y de la Fase 2 para el protocolo.
- La **Fase 8** va después de US1 a US5, porque el seeder usa sus servicios.
- La **Fase 9** cierra el PR 1.
- La **Fase 10** parte de `main` con el PR 1 integrado y va antes que US6 a US8.
- **US6** (equipo y RACI) usa los elementos de alcance. **US7** (riesgos) y **US8** (comunicaciones y calidad) usan el equipo y los interesados; US7 y US8 pueden ir en paralelo con US6 una vez hecha la Fase 10, salvo el selector de responsable, que necesita `TeamService`.
- La **Fase 14** va después de US6 a US8.
- La **Fase 15** va al final.

### Dentro de cada fase

- Primero los tests, en rojo. Después los modelos y servicios, luego los Form Requests y controladores, y al final las vistas.

### Oportunidades de paralelo

- Fase 1: T002 y T003.
- Fase 2: T004 a T011 (tests); T012 a T021 (archivos distintos).
- US1 y US2 en paralelo una vez terminada la Fase 2.
- US3: T036 y T037 (tests); T039 junto con T038.
- US4: T044 junto con T043.
- US5: T047 a T049 (tests).
- Fase 8: T053 a T055 (tests).
- Fase 10: T066 a T069 (tests); T070 a T074 (archivos distintos).
- US6, US7 y US8 en paralelo tras la Fase 10.
- Fase 14: T096 y T097 (tests).

### Ejemplo de paralelo en la Fase 2

```text
Lanzar a la vez los tests:
  T004 tests/Unit/ScopeTreeTest.php
  T005 tests/Unit/ScheduleRulesTest.php
  T006 tests/Unit/BudgetSummaryTest.php
  T007 tests/Unit/GanttBuilderTest.php
  T008 tests/Feature/Planning/PlanningServiceTest.php
  T009 tests/Feature/Planning/BaselineFreezeTest.php
  T010 tests/Unit/PlanningDeliverableSyncTest.php
  T011 tests/Feature/Policies/ProjectPlanPolicyTest.php
Después: T012 enums, T013 configuración, T014 migración, T015 ProjectPlan, T016 PlanBaseline, T017 excepciones y T018 a T021 ayudantes puros (archivos distintos).
Por último: T022 PlanningService, T023 BaselineService, T024 sincronización, T025 Policy y T026 navegación.
```

## Estrategia de implementación

1. **PR de especificación (antes de implementar):** `spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/`, `quickstart.md`, este `tasks.md` y el [ADR-006](../../docs/decisions/ADR-006-congelacion-de-lineas-base.md), para que el equipo revise el protocolo de congelación, que condiciona la spec 008.
2. **PR 1, MVP:** Fases 1 y 2, US1 y US2. El gerente elige el enfoque y define el alcance.
3. **PR 1, incremento:** US3 (cronograma), US4 (presupuesto) y US5 (congelación), y después la Fase 8 y el cierre de la Fase 9. Al terminar, un proyecto puede pasar de Planificación a Ejecución con líneas base, y las 4 claves de P2 se siguen completando a mano.
4. **PR 2:** Fase 10 y US6 a US8, la Fase 14 y el cierre de la Fase 15.
5. Si el PR 1 pasa de unos 70 archivos cambiados, se divide en (a) Fases 1 y 2, US1 a US3, y (b) US4, US5, Fase 8 y Fase 9 (plan, "Plan de entrega").
6. Antes de cada PR: `python scripts/spec.py pre-pr`.
