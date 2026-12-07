# Tareas: Fase de Inicio

**Entrada**: documentos de diseño en `specs/004-fase-inicio/`: `spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/` y `quickstart.md`.

**Prerrequisitos**:
- Specs 001, 002 y 003 integradas en `main`.
- Entorno Docker Compose operativo en `src/`.

**Enfoque TDD (constitución IV)**: en cada fase, las tareas de test van antes que las de implementación y deben fallar primero (rojo, verde, refactorizar).

## Formato: `[ID] [P?] [Story] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos y sin depender de tareas incompletas).
- **[Story]**: historia de usuario de la spec (`US1` a `US4`).
- Todas las rutas de código están dentro de `src/`. Los comandos se ejecutan con `docker compose exec app ...` desde `src/`.
- Las referencias del tipo `Stakeholder.power` remiten a la definición del campo en `data-model.md`.

---

## Fase 1: Preparación

**Propósito**: soporte de pruebas.

- [X] T001 Verificar que la suite actual (specs 001 a 003) pasa con `composer test` antes de empezar
- [X] T002 [P] Añadir `cleanSpec004Collections()` al trait de limpieza, para que vacíe `stakeholders` y `project_charters`, en `src/tests/Concerns/CleansMongoCollections.php`
- [X] T003 [P] Añadir las ayudas `createStakeholderFor(Project $project, array $overrides = []): Stakeholder` y `approvedCharterFor(Project $project, Stakeholder $sponsor): ProjectCharter` en `src/tests/Pest.php`, para usarlas en los tests de la 004 y de la 003

---

## Fase 2: Fundacional (bloquea todas las historias)

**Propósito**: enums, modelos, índices, cambios compatibles en el motor de la 003, sincronización de entregables y Policies.

### Tests de la fase fundacional

- [X] T004 [P] Test unitario de `StakeholderQuadrant::from(power, interest)` con los bordes 3 y 4 de los dos ejes (las 4 esquinas y los valores 3/4), etiquetas y sugerencias en español, en `src/tests/Unit/StakeholderQuadrantTest.php`
- [X] T005 [P] Test de `DeliverableService::reopenByKey()`:
  - reabre la clave de la fase actual y devuelve `true`;
  - devuelve `false` si la clave no está en la fase actual o ya está pendiente;
  - escribe `deliverable.reopened` en la auditoría, también con actor nulo.

  Archivo: `src/tests/Feature/Deliverables/ReopenByKeyTest.php`
- [X] T006 [P] Test de `PhaseEngine::recordApproval()` con `ApprovalData` que trae `stakeholderId`: guarda `approver.stakeholder_id`, `name` y `role`; sin `stakeholderId` el registro queda igual que antes (FR-018). Archivo: `src/tests/Unit/PhaseEngineTest.php` (añadir casos)
- [X] T007 [P] Test unitario de `InitiationDeliverableSync::sync()`:
  - con un interesado activo completa `stakeholder_register`;
  - sin interesados activos lo reabre;
  - con el acta Aprobada completa `project_charter` y `sponsor_approval`; con el acta en Borrador los reabre;
  - no escribe si nada cambia (idempotente);
  - no hace nada si el proyecto no está en Inicio o no está Activo.

  Archivo: `src/tests/Unit/InitiationDeliverableSyncTest.php`
- [X] T008 [P] Tests de `StakeholderPolicy` y `ProjectCharterPolicy`:
  - SA puede ver pero no escribir;
  - el gerente asignado puede escribir si el proyecto está Activo, y en el acta además solo en Inicio;
  - un gerente ajeno no puede nada;
  - un usuario inactivo no puede nada.

  Archivos: `src/tests/Feature/Policies/StakeholderPolicyTest.php` y `src/tests/Feature/Policies/ProjectCharterPolicyTest.php`

### Implementación fundacional

- [X] T009 [P] Crear los enums `StakeholderStatus`, `StakeholderQuadrant` (con `from(int $power, int $interest)`, `label()` y `suggestion()` según la tabla de cuadrantes de `data-model.md`), `CharterStatus` y `CharterEventType`, en `src/app/Enums/`
- [X] T010 [P] Crear la migración de índices `stakeholders_project_status_name_idx` y `project_charters_project_unique` (sección "Índices" de `data-model.md`), idempotente con `hasIndex`, en `src/database/migrations/2026_12_08_000001_create_spec004_mongodb_indexes.php`
- [X] T011 [P] Crear el modelo `Stakeholder`:
  - implementa `ProjectScoped` y tiene la relación `project()`;
  - campos `Stakeholder.project_id`, `Stakeholder.name`, `Stakeholder.role`, `Stakeholder.organization`, `Stakeholder.email`, `Stakeholder.power`, `Stakeholder.interest`, `Stakeholder.engagement_strategy`, `Stakeholder.status`, `Stakeholder.deactivated_on`, `Stakeholder.deactivation_reason`, `Stakeholder.used` y `Stakeholder.created_by` de `data-model.md`;
  - accesor `quadrant`.

  Archivos: `src/app/Models/Stakeholder.php` y su fábrica en `src/database/factories/StakeholderFactory.php`
- [X] T012 [P] Crear el modelo `ProjectCharter`:
  - implementa `ProjectScoped`;
  - campos `ProjectCharter.project_id`, `ProjectCharter.objective`, `ProjectCharter.business_justification`, `ProjectCharter.high_level_scope`, `ProjectCharter.preliminary_budget_cents`, `ProjectCharter.preliminary_start`, `ProjectCharter.preliminary_end`, `ProjectCharter.sponsor_id`, `ProjectCharter.assumptions`, `ProjectCharter.constraints`, `ProjectCharter.status`, `ProjectCharter.version`, `ProjectCharter.history`, `ProjectCharter.created_by` y `ProjectCharter.updated_by` de `data-model.md`;
  - `missingFields(): list<string>` con las etiquetas en español de los campos obligatorios que faltan para la decisión;
  - `applyAtomicUpdate()` igual al de `Project`.

  Archivos: `src/app/Models/ProjectCharter.php` y su fábrica en `src/database/factories/ProjectCharterFactory.php`
- [X] T013 [P] Crear las excepciones de dominio `StakeholderInUse`, `SponsorCannotBeDeactivated`, `StakeholderInactive`, `CharterIncomplete` (con la lista de campos), `CharterNotEditable` y `StaleCharter` en `src/app/Exceptions/Initiation/`, y `DeliverableManagedByArtifact` en `src/app/Exceptions/Phases/`. Mensajes en español, los de `contracts/rutas.md`
- [X] T014 Añadir `?string $stakeholderId = null` al final de `src/app/Data/ApprovalData.php` y guardar `approver.stakeholder_id` cuando venga informado (`data-model.md`, sección "Cambios en `projects`": `Project.phase_transitions[].approver.stakeholder_id`), en `src/app/Services/PhaseEngine.php` (research R5; archivo de la 003: cambio mínimo)
- [X] T015 Añadir `reopenByKey(Project, string $key, ?User): bool` a `src/app/Services/DeliverableService.php`, gemelo de `completeByKey()` (research R3; archivo de la 003: cambio mínimo)
- [X] T016 Crear `InitiationDeliverableSync` según research R3, usando `completeByKey()` con `Evidence::link()` hacia `stakeholders.index` o `charter.show`, y `reopenByKey()`. Archivo: `src/app/Services/InitiationDeliverableSync.php`
- [X] T017 Crear `StakeholderPolicy` (`create`, `update`, `deactivate`, `delete` sobre `ProjectPolicy::work`) y `ProjectCharterPolicy` (`edit`, `decide`, `reopen` sobre `work` y fase `initiation`), según la matriz de `contracts/rutas.md`. Archivos: `src/app/Policies/StakeholderPolicy.php` y `src/app/Policies/ProjectCharterPolicy.php`
- [X] T018 Crear el componente de navegación de la carpeta del proyecto (Fases, Interesados y Acta, con `aria-current` en la activa) en `src/resources/views/components/project-nav.blade.php`, e incluirlo en `src/resources/views/projects/phase.blade.php` (archivo de la 003: cambio mínimo)

**Checkpoint**: T004 a T008 en verde y la suite de la 003 sigue en verde.

---

## Fase 3: Historia 1, registrar a los interesados (P1) 🎯 MVP

**Objetivo**: el gerente registra, edita, desactiva, reactiva y elimina interesados en cualquier fase con el proyecto Activo; el entregable "Registro de interesados" se sincroniza.

**Prueba independiente**: en un proyecto en Inicio sin interesados, registrar uno y comprobar que aparece y que el entregable queda completo.

### Tests de la historia 1

- [X] T019 [P] [US1] Test de alta y edición de interesados:
  - el gerente registra con todos los campos; hay un caso por cada error de validación de `Stakeholder.name`, `Stakeholder.power`, `Stakeholder.interest` y `Stakeholder.email`, mostrado junto al campo;
  - el registro se permite en Planificación;
  - el registro se rechaza En pausa;
  - la auditoría guarda el valor anterior y el nuevo;
  - el primer interesado completa `stakeholder_register` estando en Inicio y no toca nada estando en Planificación.

  Archivo: `src/tests/Feature/Initiation/StakeholderRegisterTest.php`
- [X] T020 [P] [US1] Test del ciclo de vida:
  - desactivar con fecha y motivo;
  - reactivar;
  - eliminar uno sin usar;
  - rechazar con `StakeholderInUse` la eliminación de uno usado;
  - rechazar con `SponsorCannotBeDeactivated` la desactivación del sponsor en Inicio, y permitirla en Planificación;
  - desactivar al último activo en Inicio reabre `stakeholder_register`.

  Archivo: `src/tests/Feature/Initiation/StakeholderLifecycleTest.php`
- [X] T021 [P] [US1] Test de aislamiento de las rutas de interesados:
  - un gerente ajeno recibe 403;
  - un interesado de otro proyecto en la URL da 404;
  - SA ve el registro sin botones de edición y recibe 403 al escribir.

  Archivo: `src/tests/Feature/Initiation/StakeholderRegisterTest.php` (bloque aparte)

### Implementación de la historia 1

- [X] T022 [US1] Crear `StakeholderService` con `activeFor`, `create`, `update`, `deactivate`, `reactivate`, `delete` (condicionado a `Stakeholder.used = false` en la escritura) y `markUsed`. Cada escritura llama a `AuditLogger` y luego a `InitiationDeliverableSync`. Archivo: `src/app/Services/StakeholderService.php`
- [X] T023 [P] [US1] Crear los Form Requests:
  - `StoreStakeholderRequest` (alta y edición), con las reglas de `Stakeholder.name`, `Stakeholder.role`, `Stakeholder.organization`, `Stakeholder.email`, `Stakeholder.power`, `Stakeholder.interest` y `Stakeholder.engagement_strategy`;
  - `DeactivateStakeholderRequest`, con `Stakeholder.deactivated_on` y `Stakeholder.deactivation_reason`.

  Mensajes en español. Carpeta: `src/app/Http/Requests/`
- [X] T024 [US1] Crear `StakeholderController` (`index`, `store`, `update`, `deactivate`, `reactivate`, `destroy`), que traduce las excepciones a mensajes de formulario, y registrar sus rutas según `contracts/rutas.md`. Archivos: `src/app/Http/Controllers/StakeholderController.php` y `src/routes/web.php` (archivo compartido)
- [X] T025 [US1] Crear la vista del registro y sus diálogos:
  - tabla con nombre, rol, organización, poder, interés, cuadrante, estrategia y estado (texto e icono); insignia "Sponsor";
  - filtro "Mostrar inactivos" y estado vacío;
  - diálogos nativos de alta, edición y desactivación, con confirmación antes de eliminar.

  Archivos: `src/resources/views/projects/stakeholders/index.blade.php` y parciales en `src/resources/views/projects/stakeholders/partials/`

**Checkpoint**: la historia 1 se demuestra sola (escenarios 1 a 3 y 9 a 11 de `quickstart.md`).

---

## Fase 4: Historia 2, acta de constitución y aprobación del sponsor (P1)

**Objetivo**: el gerente redacta el acta en borrador, registra la decisión del sponsor y la reabre con motivo; los entregables del acta se sincronizan.

**Prueba independiente**: con un sponsor registrado, redactar el acta, aprobarla y comprobar que "Acta de constitución" y "Aprobación del sponsor" quedan completos y la decisión en el historial.

### Tests de la historia 2

- [X] T026 [P] [US2] Test unitario de la conversión del importe preliminar a centavos y de vuelta, para `ProjectCharter.preliminary_budget_cents` (R7): `12500` y `12500,5` se aceptan; `0`, un valor negativo y 3 decimales se rechazan; también el formato de salida `US$ 12.500,00`. Archivo: `src/tests/Unit/CharterBudgetTest.php`
- [X] T027 [P] [US2] Test del borrador:
  - crear el acta con campos parciales, que propone las fechas del proyecto;
  - editarla;
  - `ProjectCharter.preliminary_end` anterior a `ProjectCharter.preliminary_start` da error;
  - un sponsor inactivo o de otro proyecto da error;
  - supuestos y restricciones se guardan uno por línea (R9), con un máximo de 20;
  - una versión desactualizada responde con `StaleCharter` y el texto del formulario se conserva;
  - fuera de Inicio responde 403;
  - cada guardado deja `charter.saved` en la auditoría con el valor anterior y el nuevo (FR-020).

  Archivo: `src/tests/Feature/Initiation/CharterDraftTest.php`
- [X] T028 [P] [US2] Test de la decisión del sponsor:
  - un acta incompleta se rechaza con la lista de faltantes;
  - la aprobada completa los dos entregables y marca al sponsor como usado;
  - la rechazada vuelve a borrador sin completar nada;
  - fecha futura da error;
  - el adjunto se guarda en el disco privado y se descarga con Policy (un gerente ajeno recibe 403);
  - el historial tiene `CharterEvent.sponsor` con la copia del nombre y el rol;
  - un acta aprobada no se puede guardar directamente;
  - cada decisión deja `charter.approved` o `charter.rejected` en la auditoría con el estado anterior y el nuevo (FR-020).

  Archivo: `src/tests/Feature/Initiation/CharterDecisionTest.php`
- [X] T029 [P] [US2] Test de la reapertura:
  - exige motivo;
  - deja el acta en borrador con `CharterEvent.type = reopened`, la aprobación anterior se conserva y los dos entregables vuelven a pendiente;
  - no se permite con el acta en borrador ni fuera de Inicio;
  - tras un retroceso del SA de Planificación a Inicio, el acta aprobada puede reabrirse;
  - la reapertura deja `charter.reopened` en la auditoría con el motivo (FR-020).

  Archivo: `src/tests/Feature/Initiation/CharterReopenTest.php`

### Implementación de la historia 2

- [X] T030 [P] [US2] Crear el objeto de valor `CharterData`, que normaliza el importe a centavos (R7) y las listas uno por línea (R9), en `src/app/Data/CharterData.php`
- [X] T031 [US2] Crear `ProjectCharterService`:
  - `forProject`, `saveDraft`, `recordDecision` y `reopen`, con una sola actualización condicional por `ProjectCharter.version` y `ProjectCharter.status` y `$push` a `ProjectCharter.history` (R2);
  - cada elemento de `ProjectCharter.history` se construye con los campos de `CharterEvent` en `data-model.md`: `CharterEvent.id` (ObjectId en texto), `CharterEvent.type`, `CharterEvent.sponsor` (copia de `stakeholder_id`, nombre y rol; null en `reopened`), `CharterEvent.decided_on`, `CharterEvent.comment`, `CharterEvent.attachment`, `CharterEvent.recorded_by` y `CharterEvent.recorded_at`;
  - en la decisión, el adjunto se guarda con `Evidence::storeFile()` y se borra si la escritura falla;
  - después de cada escritura: `markUsed` del sponsor, auditoría y sincronización.

  Archivo: `src/app/Services/ProjectCharterService.php`
- [X] T032 [P] [US2] Crear los Form Requests:
  - `SaveCharterRequest`, con los campos de `ProjectCharter` en `data-model.md`, todos opcionales;
  - `RecordCharterDecisionRequest`, con `CharterEvent.decided_on`, `CharterEvent.comment` y `CharterEvent.attachment` (este con `RecordApprovalRequest::ATTACHMENT_RULES`);
  - `ReopenCharterRequest`, con `CharterEvent.comment` como motivo.

  Carpeta: `src/app/Http/Requests/`
- [X] T033 [US2] Crear `ProjectCharterController` (`show`, `update`, `decide`, `reopen`) y `CharterAttachmentController`, y registrar sus rutas según `contracts/rutas.md`. Archivos: `src/app/Http/Controllers/` y `src/routes/web.php` (archivo compartido)
- [X] T034 [US2] Crear la vista del acta:
  - formulario editable o lectura según la Policy;
  - aviso con los campos que faltan para registrar la decisión;
  - estado Borrador o Aprobada con texto e icono;
  - historial con descarga de adjuntos;
  - diálogos de decisión y de reapertura (este con confirmación);
  - estado vacío "Redactar el acta".

  Archivos: `src/resources/views/projects/charter/show.blade.php` y parciales en `src/resources/views/projects/charter/partials/`

**Checkpoint**: escenarios 4, 5 y 7 de `quickstart.md`.

---

## Fase 5: Historia 3, matriz de poder e interés (P2)

**Objetivo**: ver a los interesados activos en los cuatro cuadrantes, accesibles sin depender de la posición ni del color.

**Prueba independiente**: con cuatro interesados de niveles distintos, cada uno aparece en su cuadrante y la matriz se recorre como encabezados y listas.

### Tests de la historia 3

- [X] T035 [P] [US3] Test de la vista de la matriz con `vista=matriz`:
  - cada interesado aparece bajo el encabezado de su cuadrante con `P{poder} · I{interés}`;
  - orden por poder + interés de mayor a menor;
  - los inactivos solo aparecen con `inactivos=1`;
  - estado vacío;
  - tras cambiar el poder, el interesado aparece en el nuevo cuadrante.

  Archivo: `src/tests/Feature/Initiation/StakeholderMatrixTest.php`

### Implementación de la historia 3

- [X] T036 [US3] Crear la matriz según research R8: cuadrícula de 2 × 2 con `<section>` y encabezado por cuadrante, sugerencia, lista de interesados (cada uno enlaza con su fila en la vista Tabla, que es la alternativa textual de FR-007) y ejes rotulados en texto, con los tokens de la guía y sin el semáforo. Archivo: `src/resources/views/components/stakeholder-matrix.blade.php`
- [X] T037 [US3] Añadir el cambio entre Tabla y Matriz (enlaces con `aria-current`, que conservan el filtro de inactivos) y el agrupado por cuadrante en `StakeholderController::index`. Archivos: `src/resources/views/projects/stakeholders/index.blade.php` y `src/app/Http/Controllers/StakeholderController.php`

**Checkpoint**: escenario 2 de `quickstart.md`, recorrido con teclado y lector de pantalla.

---

## Fase 6: Historia 4, avanzar con la aprobación ligada a un interesado (P2)

**Objetivo**: toda aprobación de paso de fase elige a un interesado activo y guarda su copia; Inicio no avanza sin el acta aprobada.

**Prueba independiente**: con el acta aprobada y un interesado, registrar la aprobación del paso eligiendo al sponsor y comprobar que el proyecto pasa a Planificación con el interesado en el registro.

### Tests de la historia 4

- [X] T038 [P] [US4] Test de la aprobación con interesado:
  - `stakeholder_id` es obligatorio;
  - un interesado inactivo o de otro proyecto da error;
  - el registro guarda la referencia y la copia, que se conserva tras editar al interesado;
  - el interesado queda marcado como usado;
  - un registro antiguo sin `stakeholder_id` se muestra con nombre y rol.

  Archivo: `src/tests/Feature/Phases/ApprovalWithStakeholderTest.php`
- [X] T039 [P] [US4] Test de avance desde Inicio:
  - sin acta aprobada o sin interesados activos, la aprobación favorable se rechaza con la lista de faltantes;
  - con todo completo, el proyecto pasa a Planificación.

  Cubre SC-001. Archivo: `src/tests/Feature/Initiation/InitiationAdvanceTest.php`
- [X] T040 [US4] Ajustar los tests de la 003 que envían `approver_name` y `approver_role` para que creen un interesado y envíen `stakeholder_id`. Archivos: `src/tests/Feature/Phases/ApprovalTest.php`, `src/tests/Feature/Phases/ConcurrentAdvanceTest.php` y `src/tests/Feature/Phases/RetreatTest.php`

### Implementación de la historia 4

- [X] T041 [US4] Crear `PhaseApprovalService::record()` según `contracts/interesados-y-motor.md`. Archivo: `src/app/Services/PhaseApprovalService.php`
- [X] T042 [US4] Cambiar `approver_name` y `approver_role` por `stakeholder_id` (interesado activo del proyecto) en `src/app/Http/Requests/RecordApprovalRequest.php`, y delegar en `PhaseApprovalService` desde `src/app/Http/Controllers/PhaseApprovalController.php` (archivos de la 003)
- [X] T043 [US4] Cambiar el diálogo de aprobación:
  - selector de interesados activos con su rol;
  - si no hay ninguno, un mensaje con enlace al registro;
  - el historial de la fase muestra el interesado.

  Archivos: `src/resources/views/projects/partials/approval-dialog.blade.php`, `src/app/Http/Controllers/ProjectPhaseController.php` (pasar `activeStakeholders`) y `src/resources/views/projects/phase.blade.php` (archivos de la 003)

**Checkpoint**: escenario 8 de `quickstart.md`.

---

## Fase 7: Entregables gestionados, migración y datos de demostración

**Propósito**: bloquear el completado manual de los tres entregables (FR-016), reabrir lo completado a mano antes de la spec (FR-016a) y dejar los proyectos de demostración coherentes (FR-021). Va después de las historias para que la suite siga en verde mientras el seeder de la 003 completa entregables a mano.

### Tests

- [X] T044 [P] Test de entregables gestionados:
  - `complete()` y `reopen()` lanzan `DeliverableManagedByArtifact` en las tres claves;
  - las rutas `deliverables.complete` y `deliverables.reopen` vuelven con el mensaje;
  - la tabla de la pestaña Inicio muestra "Ir al acta" o "Ir al registro" en lugar de los botones.

  Archivo: `src/tests/Feature/Initiation/ManagedDeliverablesTest.php`
- [X] T045 [P] Test de la migración de FR-016a:
  - un proyecto Activo en Inicio con las tres claves completadas a mano queda con las tres pendientes y 3 entradas de auditoría;
  - un proyecto en Planificación no cambia;
  - ejecutarla dos veces no duplica nada.

  Archivo: `src/tests/Feature/Initiation/ReopenManualMigrationTest.php`
- [X] T046 [P] Test de los datos de demostración:
  - cada proyecto que pasó de Inicio tiene el acta aprobada, el sponsor y al menos un interesado, y sus pasos tienen `approver.stakeholder_id`;
  - el que está en Inicio tiene interesados y un acta en borrador;
  - `InitiationDemoSeeder` completa proyectos ya sembrados sin duplicar.

  Archivos: `src/tests/Feature/Seeders/InitiationDemoSeederTest.php` y ajuste de `src/tests/Feature/Seeders/DemoProjectSeederTest.php`

### Implementación

- [X] T047 Crear `src/config/deliverables.php` con `managed_keys` (R4) y aplicar el bloqueo en `complete()` y `reopen()` de `src/app/Services/DeliverableService.php` (archivo de la 003)
- [X] T048 Mostrar el enlace al artefacto en las filas con clave gestionada, en `src/resources/views/components/deliverable-table.blade.php` (archivo de la 003)
- [X] T049 Crear la migración de FR-016a según research R6 en `src/database/migrations/2026_12_08_000002_reopen_spec004_initiation_deliverables.php`
- [X] T050 Ajustar `src/database/seeders/DemoProjectSeeder.php`:
  - en Inicio, registrar de 3 a 4 interesados repartidos en los 4 cuadrantes, y redactar y aprobar el acta con `ProjectCharterService`;
  - en cada paso, aprobar con `PhaseApprovalService`.

  Crear también `src/database/seeders/InitiationDemoSeeder.php` (R11) y llamarlo desde `src/database/seeders/DatabaseSeeder.php` (archivos compartidos)

**Checkpoint**: escenarios 6, 13 y 14 de `quickstart.md`; la suite completa en verde.

---

## Fase 8: Cierre y aspectos transversales

- [X] T051 [P] Actualizar `specs/003-portafolio-fases/contracts/motor-fases.md` con los cambios de `contracts/interesados-y-motor.md` (constitución XIV)
- [X] T052 [P] Revisar la accesibilidad de las vistas nuevas y cambiadas (teclado, foco visible, contraste y estados con texto e icono), según la sección de accesibilidad de `quickstart.md`
- [X] T053 Ejecutar `composer lint`, `composer analyse` y `composer test:coverage`. Corregir hasta tener todo en verde y cobertura de al menos 80 % en los 4 servicios y las 2 Policies nuevas
- [ ] T054 Recorrer los 14 escenarios de `quickstart.md` sobre una base recién sembrada (`migrate:fresh --seed`) y sobre una base ya sembrada (`migrate --seed`)
- [X] T055 [P] Actualizar el "Estado actual" de `AGENTS.md` §1 y del `README.md`, la fila de la 004 en `docs/equipo/responsables.md` y, si hubo aprendizajes, añadir una entrada a `docs/lecciones-aprendidas.md`
- [X] T056 Ejecutar `python scripts/spec.py pre-pr` y abrir el PR de implementación avisando de los archivos compartidos y de la 003 que se tocan (sección "Cambios en archivos compartidos" del plan)

---

## Dependencias y orden de ejecución

### Entre fases

- La **Fase 1** va antes que la **Fase 2**, y esta antes que las historias.
- **US1** (interesados) va antes que **US2**, porque el acta necesita un sponsor registrado.
- **US3** solo depende de US1.
- **US4** depende de US1, y de US2 para el test de avance desde Inicio (T039).
- La **Fase 7** va después de US1, US2 y US4, porque el seeder usa sus servicios.
- La **Fase 8** va al final.

### Dentro de cada fase

- Primero los tests, en rojo. Después los modelos y servicios, luego los Form Requests y controladores, y al final las vistas.

### Oportunidades de paralelo

- Fase 1: T002 y T003.
- Fase 2: T004 a T008 (tests); T009 a T013 (archivos distintos).
- US1: T019 a T021 (tests); T023 junto con T022.
- US2: T026 a T029 (tests); T030 y T032 junto con T031.
- US3 se puede hacer en paralelo con US2 una vez terminada US1.
- Fase 7: T044 a T046 (tests).

### Ejemplo de paralelo en la Fase 2

```text
Lanzar a la vez los tests:
  T004 tests/Unit/StakeholderQuadrantTest.php
  T005 tests/Feature/Deliverables/ReopenByKeyTest.php
  T007 tests/Unit/InitiationDeliverableSyncTest.php
  T008 tests/Feature/Policies/StakeholderPolicyTest.php y ProjectCharterPolicyTest.php
Después: T009 enums, T010 migración, T011 Stakeholder, T012 ProjectCharter y T013 excepciones (archivos distintos).
```

## Estrategia de implementación

1. **PR de especificación (antes de implementar):** `spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/`, `quickstart.md` y este `tasks.md`, para que el equipo revise los cambios al motor de la 003.
2. **MVP:** Fases 1 y 2 y US1. El registro de interesados funciona solo y completa su entregable.
3. **Incremento:** US2 (acta), US3 (matriz) y US4 (paso ligado).
4. **Cierre:** Fase 7 (entregables gestionados, migración y demostración) y Fase 8.
5. Todo va en un único PR de implementación. Si pasa de unos 40 archivos cambiados, se divide en (a) Fases 1, 2, 3 y 5 (interesados y matriz) y (b) US2, US4, Fase 7 y Fase 8 (plan, "Plan de entrega").
6. Antes de cada PR: `python scripts/spec.py pre-pr`.
