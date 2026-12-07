# Tareas: Portafolio de proyectos y motor de fases

**Entrada**: documentos de diseño en `specs/003-portafolio-fases/` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/`, `quickstart.md`).

**Prerrequisitos**: specs 001 y 002 integradas en `main`; entorno Docker Compose operativo en `src/`.

**Enfoque TDD (constitución IV)**: en cada historia, las tareas de test van antes que las de implementación y deben fallar primero (rojo, verde, refactorizar).

## Formato: `[ID] [P?] [Story] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin depender de tareas incompletas).
- **[Story]**: historia de usuario de la spec (`US1` a `US5`).
- Todas las rutas de código están dentro de `src/`. Los comandos se ejecutan con `docker compose exec app ...` desde `src/`.

---

## Fase 1: Preparación

**Propósito**: soporte de pruebas, dependencias de frontend y tokens visuales.

- [X] T001 Verificar que la suite actual (specs 001 y 002) pasa con `composer test` antes de empezar
- [X] T002 [P] Ampliar el trait de limpieza con un método `cleanSpec003Collections()` que vacíe `projects`, `deliverable_templates` y `project_statuses` y borre `storage/app/private/evidence` del disco de pruebas, en `src/tests/Concerns/CleansMongoCollections.php`
- [X] T003 [P] Añadir `@fontsource-variable/inter` y `@fontsource/jetbrains-mono` a `src/package.json` e importarlas en `src/resources/css/app.css` (research R10, plan "Complexity Tracking")
- [X] T004 [P] Añadir a `src/resources/css/app.css` los tokens de fase (fondo y acento de las 5 fases) y los pares de la tabla "Estados de proyecto" (`primary`, `primary-strong`, `neutral`, `dark`, `outline`) de `context/design/design-guidelines.md` §4 (research R5)

---

## Fase 2: Fundacional (bloquea todas las historias)

**Propósito**: enumeraciones, modelos, índices, plantilla inicial, catálogo de estados y Policy base del proyecto.

### Tests de la fase fundacional

- [X] T005 [P] Test unitario de `Phase` (orden, `next()`, `previous()`, `next()` de `closing` y `previous()` de `initiation` nulos, etiquetas en español) y de `ProjectStatus` (`allowsWork()`, `isFinal()`) en `src/tests/Unit/PhaseTest.php`
- [X] T006 [P] Test de `DeliverableTemplateSeeder` y `ProjectStatusSeeder`: al menos un obligatorio por fase (FR-009), claves de research R4, 4 estados, idempotentes al ejecutarse dos veces, en `src/tests/Feature/Seeders/CatalogSeedersTest.php`

### Implementación fundacional

- [X] T007 [P] Crear los enums `Phase`, `ProjectStatus`, `PerformanceDomain` y `TransitionType` según `data-model.md` (sección "Enumeraciones") en `src/app/Enums/`
- [X] T008 [P] Crear la migración de índices de `projects`, `deliverable_templates` y `project_statuses` según `data-model.md` (sección "Índices") en `src/database/migrations/2026_12_07_000001_create_spec003_mongodb_indexes.php`
- [X] T009 [P] Crear el modelo `DeliverableTemplate` con los campos `DeliverableTemplate.key`, `DeliverableTemplate.phase`, `DeliverableTemplate.name`, `DeliverableTemplate.description`, `DeliverableTemplate.domains`, `DeliverableTemplate.mandatory`, `DeliverableTemplate.active`, `DeliverableTemplate.order` de `data-model.md`, con casts a enum, en `src/app/Models/DeliverableTemplate.php` y su fábrica en `src/database/factories/DeliverableTemplateFactory.php`
- [X] T010 [P] Crear el modelo `ProjectStatusSetting` (colección `project_statuses`) con `ProjectStatusSetting.key`, `ProjectStatusSetting.label`, `ProjectStatusSetting.description`, `ProjectStatusSetting.color_token` de `data-model.md` y un método estático que devuelva el catálogo indexado por `key`, en `src/app/Models/ProjectStatusSetting.php`
- [X] T011 Crear el modelo `Project` que implementa `App\Contracts\ProjectScoped`, con los campos de `data-model.md` (`Project.name`, `Project.description`, `Project.planned_start`, `Project.planned_end`, `Project.manager_id`, `Project.current_phase`, `Project.status`, `Project.status_reason`, `Project.version`, `Project.deliverables`, `Project.phase_transitions`, `Project.created_by`), casts a enum y fechas, y ayudantes de lectura (`deliverablesFor(Phase)`, `missingMandatory()`, `transitionsFor(Phase)`), en `src/app/Models/Project.php` y su fábrica con estados por fase en `src/database/factories/ProjectFactory.php`
- [X] T012 [P] Crear los objetos de valor `ApprovalData`, `DeliverableData` y `Evidence` (readonly) en `src/app/Data/`
- [X] T013 [P] Crear las excepciones de dominio `MandatoryDeliverablesPending` (con la lista de faltantes), `ProjectNotActive`, `StaleProject`, `CannotRetreat`, `EvidenceRequired`, `DeliverableNotInCurrentPhase`, `PhaseAlreadyCompleted` y `CannotRemoveDeliverable` en `src/app/Exceptions/Phases/`
- [X] T014 Crear `DeliverableTemplateSeeder` con la plantilla de research R4 y `ProjectStatusSeeder` con los 4 estados (insertan solo lo que falta por `key`) en `src/database/seeders/`, y llamarlos desde `src/database/seeders/DatabaseSeeder.php` después de `UserSeeder`
- [X] T015 Añadir al layout autenticado las entradas "Portafolio" (todos) y "Configuración" con "Plantilla de entregables" y "Estados de proyecto" (solo Superadmin), visibles solo si la ruta existe, en `src/resources/views/layouts/app.blade.php` (archivo compartido: cambio mínimo, avisar en el PR)

**Checkpoint**: T005 y T006 en verde; `migrate --seed` crea los catálogos.

---

## Fase 3: Historia 1, registrar proyectos y asignarles un gerente (P1) 🎯 MVP

**Objetivo**: el Superadmin crea, edita y reasigna proyectos; cada gerente solo ve los suyos.

**Prueba independiente**: con un Superadmin y dos gerentes, crear un proyecto para el gerente A y comprobar que A lo ve y B recibe 403.

### Tests de la historia 1

- [X] T016 [P] [US1] Test de `ProjectPolicy` con la matriz de `contracts/rutas.md` (habilidades `viewAny`, `view`, `create`, `update`, `changeStatus`, `work`, `retreat`, `downloadEvidence` para Superadmin, gerente asignado, otro gerente, usuario inactivo y proyectos en cada estado) en `src/tests/Feature/Policies/ProjectPolicyTest.php`
- [X] T017 [P] [US1] Test de `ProjectService::create`: queda en `initiation` y `active`, `version` 1, copia solo los entregables activos de la plantilla con `key` y `template_id`, audita `project.created` (FR-001, FR-008) en `src/tests/Unit/ProjectServiceTest.php`
- [X] T018 [P] [US1] Test de alta y edición por HTTP: validación con error junto a cada campo (nombre vacío, fin anterior al inicio, gerente inexistente, inactivo o Superadmin), gerente que intenta crear o reasignar recibe 403, reasignación audita `project.manager_changed` con valor anterior y nuevo, edición rechazada en `closed` y `cancelled`, conflicto de `version` (FR-001 a FR-003) en `src/tests/Feature/Projects/CreateProjectTest.php`
- [X] T019 [P] [US1] Test de aislamiento: el gerente B recibe 403 en todas las rutas de `contracts/rutas.md` sobre un proyecto del gerente A, y tras una reasignación el gerente anterior pierde el acceso en su siguiente petición (FR-004, SC-002) en `src/tests/Feature/Projects/IsolationTest.php`

### Implementación de la historia 1

- [X] T020 [US1] Implementar `ProjectPolicy` delegando `view` y la base de `work` en `App\Policies\ProjectScopePolicy` y añadiendo las reglas de estado y rol de `contracts/rutas.md` en `src/app/Policies/ProjectPolicy.php`
- [X] T021 [US1] Implementar `ProjectService` (`create`, `update` con reasignación y control de `version`, auditoría con `AuditLogger`) en `src/app/Services/ProjectService.php`
- [X] T022 [P] [US1] Crear `StoreProjectRequest` y `UpdateProjectRequest` con las reglas de `data-model.md` (`Project.name`, `Project.description`, `Project.planned_start`, `Project.planned_end`, `Project.manager_id`; en `UpdateProjectRequest` además `Project.version`), mensajes en español, en `src/app/Http/Requests/`
- [X] T023 [US1] Crear `ProjectController` (`create`, `store`, `edit`, `update`, `show` que redirige a la fase actual) y registrar sus rutas de `contracts/rutas.md` dentro de `['auth', 'active']` en `src/app/Http/Controllers/ProjectController.php` y `src/routes/web.php`
- [X] T024 [US1] Crear las vistas de alta y edición (formulario accesible, errores junto al campo, selector de gerentes activos) en `src/resources/views/projects/create.blade.php` y `src/resources/views/projects/edit.blade.php`

**Checkpoint**: T016 a T019 en verde.

---

## Fase 4: Historia 2, avanzar de fase con entregables completos y aprobación (P1)

**Objetivo**: el gerente completa entregables con evidencia, adapta su lista con opcionales y registra la aprobación; el Superadmin puede retroceder.

**Prueba independiente**: con un proyecto en Inicio, intentar avanzar con un obligatorio pendiente (falla), completarlo con evidencia, registrar la aprobación y comprobar que queda en Planificación con el registro guardado.

### Tests de la historia 2

- [X] T025 [P] [US2] Test de `PhaseEngine` con un dataset de las 5 fases: no avanza con obligatorios pendientes y devuelve cuáles faltan (SC-001), avanza a `next()` y registra `advance` con `PhaseTransition.approver`, `PhaseTransition.approved_on`, `PhaseTransition.comment`; el rechazo registra `rejection` sin cambiar de fase; la aprobación en `closing` deja `status = closed`; fase sin obligatorios avanza solo con la aprobación; `ProjectNotActive` en `paused`, `closed` y `cancelled`; retroceso a `previous()` con motivo, conservando el historial, prohibido desde `initiation`; el historial solo crece (ningún registro anterior cambia tras nuevas operaciones) y no existe ninguna ruta que lo edite o borre (FR-006, FR-006a, FR-011 a FR-015) en `src/tests/Unit/PhaseEngineTest.php`
- [X] T026 [P] [US2] Test de concurrencia: dos `recordApproval` con la misma `version` sobre el mismo proyecto, solo uno aplica y el otro lanza `StaleProject`, y el historial tiene un único `advance` (caso límite) en `src/tests/Feature/Phases/ConcurrentAdvanceTest.php`
- [X] T027 [P] [US2] Test HTTP de aprobación: faltantes listados en el formulario, comentario obligatorio, fecha futura rechazada, adjunto de tipo o tamaño no permitido rechazado (research R6), Superadmin y otro gerente reciben 403, auditoría `project.phase_advanced` y `project.phase_rejected`, en `src/tests/Feature/Phases/ApprovalTest.php`
- [X] T028 [P] [US2] Test HTTP de retroceso: solo Superadmin, motivo obligatorio, los entregables de la fase destino vuelven a ser editables por el gerente, auditoría `project.phase_retreated`, en `src/tests/Feature/Phases/RetreatTest.php`
- [X] T029 [P] [US2] Test de completar y reabrir: obligatorio sin evidencia rechazado (`EvidenceRequired`), con enlace o archivo aceptado, opcional sin evidencia aceptado, solo en la fase actual, reabrir limpia `ProjectDeliverable.evidence` y audita el valor anterior; `completeByKey` completa el entregable de la fase actual por su `key` y devuelve `false` si está en otra fase (FR-010, `contracts/motor-fases.md`) en `src/tests/Feature/Deliverables/CompleteDeliverableTest.php`
- [X] T030 [P] [US2] Test de entregables opcionales: el gerente añade en la fase actual o futura con al menos un dominio, no en fases completadas; solo quita los suyos pendientes; no puede quitar ni volver opcional uno de plantilla; no cuentan para la regla de avance; el alta y la baja quedan en la auditoría como `deliverable.added` y `deliverable.removed` (FR-008a, FR-020) en `src/tests/Feature/Deliverables/OptionalDeliverableTest.php`
- [X] T031 [P] [US2] Test de descarga de evidencias y adjuntos: el gerente asignado y el Superadmin descargan; otro gerente recibe 403; no existe URL pública del archivo (principio XII) en `src/tests/Feature/Deliverables/EvidenceDownloadTest.php`

### Implementación de la historia 2

- [X] T032 [US2] Implementar `PhaseEngine` (`missingMandatory`, `canAdvance`, `recordApproval`, `retreat`) con una sola actualización condicional por operación (`$set`, `$inc` de `Project.version`, `$push` de `Project.phase_transitions`) según research R1 y R2 y los invariantes de `data-model.md`; cada registro rellena `PhaseTransition.id`, `PhaseTransition.type`, `PhaseTransition.from_phase`, `PhaseTransition.to_phase`, `PhaseTransition.recorded_by` y `PhaseTransition.recorded_at` de `data-model.md`, en `src/app/Services/PhaseEngine.php`
- [X] T033 [US2] Implementar `DeliverableService` (`complete`, `completeByKey`, `reopen`, `addOptional`, `removeOptional`) sobre `Project.deliverables` con actualizaciones posicionales condicionadas al estado del proyecto y a la fase, respetando `ProjectDeliverable.id`, `ProjectDeliverable.key`, `ProjectDeliverable.template_id`, `ProjectDeliverable.origin`, `ProjectDeliverable.phase`, `ProjectDeliverable.mandatory` (nunca se modifica), `ProjectDeliverable.order`, `ProjectDeliverable.status`, `ProjectDeliverable.completed_by`, `ProjectDeliverable.completed_at` y `ProjectDeliverable.added_by` de `data-model.md`, y guardado de archivos en el disco privado (`evidence/{project_id}/`), en `src/app/Services/DeliverableService.php`
- [X] T034 [P] [US2] Crear `RecordApprovalRequest`, `RetreatRequest`, `CompleteDeliverableRequest` y `StoreOptionalDeliverableRequest` con las reglas de `data-model.md` (`PhaseTransition.approver`, `PhaseTransition.approved_on`, `PhaseTransition.comment`, `PhaseTransition.attachment`, `ProjectDeliverable.evidence`, `ProjectDeliverable.comment`, `ProjectDeliverable.name`, `ProjectDeliverable.description`, `ProjectDeliverable.domains`); el adjunto se restringe además a `pdf, png, jpg, jpeg, docx, xlsx` y 10 MB (research R6), en `src/app/Http/Requests/`
- [X] T035 [US2] Crear `PhaseApprovalController`, `PhaseRetreatController`, `DeliverableController` y `EvidenceDownloadController` que traducen las excepciones de `src/app/Exceptions/Phases/` en mensajes de formulario, y registrar sus rutas de `contracts/rutas.md` en `src/routes/web.php`
- [X] T036 [US2] Crear los diálogos de completar entregable, añadir opcional, registrar aprobación y retroceder (`<dialog>` nativo con formulario que también funciona como página aparte, foco gestionado) en `src/resources/views/projects/partials/`

**Checkpoint**: T025 a T031 en verde. El criterio central del enunciado (no avanzar sin obligatorios y aprobación) queda probado.

---

## Fase 5: Historia 3, ver en qué fase está el proyecto y qué falta (P1)

**Objetivo**: carpeta del proyecto con indicador de las 5 fases, pestañas, banner de faltantes y fases anteriores en solo lectura.

**Prueba independiente**: un proyecto en Planificación con 2 de 4 obligatorios completos muestra Inicio "Completada", Planificación "Actual", el resto "Bloqueada" y "Te faltan 2 de 4 entregables obligatorios para avanzar".

### Tests de la historia 3

- [X] T037 [P] [US3] Test de la vista de fase: textos "Completada", "Actual" y "Bloqueada" (no solo color), `aria-current` en la fase actual, banner con N de M y lista de pendientes, mensaje "Ya puedes registrar la aprobación" cuando no faltan, fase anterior en solo lectura con su registro de aprobación, fase futura con "Bloqueada hasta aprobar {fase}", Superadmin sin botones de acción (FR-005, FR-016, FR-017) en `src/tests/Feature/Projects/PhaseViewTest.php`

### Implementación de la historia 3

- [X] T038 [P] [US3] Crear los componentes `x-phase-stepper` (lista ordenada con estado en texto e icono) y `x-phase-tabs` (pestañas de carpeta con los tokens de fase) en `src/resources/views/components/phase-stepper.blade.php` y `src/resources/views/components/phase-tabs.blade.php`
- [X] T039 [P] [US3] Crear el componente `x-deliverable-table` (nombre, dominios PMBOK, origen, estado, evidencia, quién y cuándo, acciones según la Policy) en `src/resources/views/components/deliverable-table.blade.php`
- [X] T040 [US3] Crear `ProjectPhaseController@show` y la vista de carpeta del proyecto con banner, tabla, historial de la fase y los diálogos de la historia 2, registrando la ruta `projects.phase`, en `src/app/Http/Controllers/ProjectPhaseController.php`, `src/resources/views/projects/phase.blade.php` y `src/routes/web.php`

**Checkpoint**: historias 1, 2 y 3 funcionan juntas: MVP demostrable (PR 1 del plan, junto con la historia 5).

---

## Fase 6: Historia 5, configurar los entregables de cada fase (P2)

**Objetivo**: el Superadmin gestiona la plantilla; los proyectos nuevos reciben la plantilla vigente.

**Prueba independiente**: añadir un obligatorio a Planificación y comprobar que un proyecto nuevo lo recibe y uno existente no.

### Tests de la historia 5

- [X] T041 [P] [US5] Test de la plantilla: alta, edición y desactivación auditadas; sin dominio se rechaza; `key` única e inmutable; un gerente recibe 403; un proyecto nuevo recibe el cambio y uno existente no (clarificación 2) en `src/tests/Feature/Settings/TemplateTest.php`

### Implementación de la historia 5

- [X] T042 [P] [US5] Crear `DeliverableTemplatePolicy` (solo Superadmin activo) en `src/app/Policies/DeliverableTemplatePolicy.php`
- [X] T043 [P] [US5] Crear `StoreDeliverableTemplateRequest` y `UpdateDeliverableTemplateRequest` con las reglas de `data-model.md` (`DeliverableTemplate.key`, `DeliverableTemplate.phase`, `DeliverableTemplate.name`, `DeliverableTemplate.description`, `DeliverableTemplate.domains`, `DeliverableTemplate.mandatory`, `DeliverableTemplate.active`) en `src/app/Http/Requests/`
- [X] T044 [US5] Crear `DeliverableTemplateController` con auditoría (`deliverable_template.created`, `.updated`, `.deactivated`), rutas `templates.*` de `contracts/rutas.md` y vistas agrupadas por fase en `src/app/Http/Controllers/DeliverableTemplateController.php`, `src/routes/web.php` y `src/resources/views/settings/templates/`

**Checkpoint**: PR 1 del plan completo (historias 1, 2, 3 y 5).

---

## Fase 7: Historia 4, consultar el portafolio con filtros (P2)

**Objetivo**: portafolio con filtros combinables y contadores, estados del proyecto y su catálogo editable.

**Prueba independiente**: con los 5 proyectos de demostración, filtrar por "Ejecución" y por un gerente y ver solo los que cumplen ambos.

### Tests de la historia 4

- [X] T045 [P] [US4] Test de `DemoProjectSeeder`: 5 proyectos, uno por fase, repartidos entre los gerentes de demostración, con uno En pausa y uno Cerrado, entregables de fases anteriores completos con evidencia y un `advance` por cada fase superada con aprobación completa (FR-021, SC-006) en `src/tests/Feature/Seeders/DemoProjectSeederTest.php`
- [X] T046 [P] [US4] Test de `PortfolioQuery`: visibilidad por rol, filtros combinados por fase, gerente y estado, contadores por opción aplicando los otros filtros, orden por `Project.updated_at` descendente, el filtro de gerente se ignora para un gerente (FR-018) en `src/tests/Unit/PortfolioQueryTest.php`
- [X] T047 [P] [US4] Test HTTP del portafolio: columnas de FR-018, chips con contador, estado vacío con "Quitar filtros", aviso al Superadmin de proyectos con gerente desactivado, respuesta en menos de 2 s con los datos de demostración (SC-005) en `src/tests/Feature/Projects/PortfolioTest.php`
- [X] T048 [P] [US4] Test de cambios de estado: `active ⇄ paused` y a `cancelled` con motivo obligatorio, `closed` y `cancelled` finales, gerente recibe 403, en `paused` el gerente no puede completar ni aprobar, auditoría `project.status_changed` (FR-019, research R5) en `src/tests/Feature/Projects/ProjectStatusTest.php`
- [X] T049 [P] [US4] Test del catálogo de estados: el Superadmin edita nombre, descripción y color solo de la lista cerrada; no se pueden crear ni borrar estados; el portafolio muestra el nuevo nombre; auditoría `project_status.updated` (FR-019a) en `src/tests/Feature/Settings/StatusCatalogTest.php`

### Implementación de la historia 4

- [X] T050 [US4] Implementar `DemoProjectSeeder` (idempotente, usa `PhaseEngine` y `DeliverableService` para que el historial sea coherente) y llamarlo desde `src/database/seeders/DatabaseSeeder.php`
- [X] T051 [US4] Implementar `PortfolioQuery` con agregación `$match` y `$facet` según research R7 en `src/app/Services/PortfolioQuery.php`
- [X] T052 [US4] Añadir a `ProjectService` el cambio de estado (`changeStatus` con `Project.status`, `Project.status_reason` y `Project.version`) y crear `ChangeProjectStatusRequest`, `ProjectStatusController` y la ruta `projects.status` en `src/app/Services/ProjectService.php`, `src/app/Http/Requests/ChangeProjectStatusRequest.php`, `src/app/Http/Controllers/ProjectStatusController.php` y `src/routes/web.php`
- [X] T053 [P] [US4] Crear los componentes `x-filter-chips` y `x-status-badge` (nombre visible y token de color del catálogo, nunca solo color) en `src/resources/views/components/`
- [X] T054 [US4] Crear `ProjectController@index` y la vista del portafolio en tabla con filtros, contadores, estado vacío y paginación de 25 en `src/app/Http/Controllers/ProjectController.php` y `src/resources/views/projects/index.blade.php`
- [X] T055 [US4] Crear `ProjectStatusSettingPolicy`, `UpdateProjectStatusSettingRequest` (`ProjectStatusSetting.label`, `ProjectStatusSetting.description`, `ProjectStatusSetting.color_token` de `data-model.md`), `ProjectStatusSettingController` y la vista `settings/statuses/index.blade.php` con vista previa de la insignia

**Checkpoint**: las 5 historias funcionan de forma independiente.

---

## Fase 8: Pulido y cierre

**Propósito**: accesibilidad, documentación y verificación final.

- [X] T056 Revisión de accesibilidad de las vistas nuevas con la skill `modern-web-guidance`: teclado, foco visible, diálogos, etiquetas, contraste AA y nada por debajo de 768 px roto (FR-022, principio VI)
- [X] T057 Ejecutar `composer lint`, `composer analyse` y `composer test:coverage` y comprobar cobertura de al menos 80 % en `app/Services` y `app/Policies`
- [X] T058 Recorrer [quickstart.md](quickstart.md) completo y anotar en el PR los tiempos medidos de SC-003 y SC-004
- [X] T059 [P] Actualizar `AGENTS.md` §1 (estado actual con la spec 003), marcar la 003 en `docs/equipo/responsables.md`, cambiar ADR-004 a "Aceptada" y añadir lecciones en `docs/lecciones-aprendidas.md`

---

## Dependencias y orden de ejecución

### Entre fases

- **Fase 1** → **Fase 2** → historias.
- **US1** (proyectos) es la base de las demás historias: US2, US3, US4 y US5 necesitan proyectos creados con `ProjectService`.
- **US2** y **US3** se pueden hacer en paralelo después de US1. US3 integra los diálogos de US2 en T040, así que T040 va después de T036.
- **US5** solo depende de la Fase 2 y de `ProjectService::create` (T021).
- **US4** depende de US1. El seeder de demostración (FR-021) se implementa al principio de su fase, porque el test de rendimiento del portafolio lo usa.
- **Fase 8** al final.

### Dentro de cada historia

- Tests primero y en rojo; después modelos y servicios, luego Form Requests, controladores y vistas.

### Oportunidades de paralelo

- Fase 1: T002, T003 y T004.
- Fase 2: T005 y T006 (tests); T007, T008, T009, T010, T012 y T013 (archivos distintos).
- US1: T016 a T019 (tests); T022 junto a T020 y T021.
- US2: T025 a T031 (tests, cada uno en su archivo); T034 junto a T032 y T033.
- US3: T038 y T039.
- US4: T045 a T049 (tests); T053 junto a T051 y T052.

### Ejemplo de paralelo en la historia 2

```text
Lanzar a la vez los tests de US2:
  T025 tests/Unit/PhaseEngineTest.php
  T026 tests/Feature/Phases/ConcurrentAdvanceTest.php
  T027 tests/Feature/Phases/ApprovalTest.php
  T029 tests/Feature/Deliverables/CompleteDeliverableTest.php
Después: T032 PhaseEngine y T033 DeliverableService (archivos distintos), con T034 en paralelo.
```

## Estrategia de implementación

1. **MVP (PR 1):** Fases 1 y 2, US1, US2, US3 y US5. Se demuestra el criterio central: crear un proyecto, completar sus entregables con evidencia y avanzar de fase con aprobación registrada.
2. **Incremento (PR 2):** US4 y la Fase 8 (portafolio con filtros, estados, catálogo y datos de demostración). Si el PR 1 resulta pequeño, ambos van juntos (plan, "Plan de entrega").
3. Antes de cada PR: `python scripts/spec.py pre-pr`.
