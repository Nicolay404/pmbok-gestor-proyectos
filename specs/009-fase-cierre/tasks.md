---
description: "Lista de tareas TDD para la implementación de la spec 009: Fase de Cierre"
---

# Tasks: Fase de Cierre

**Input**: Design documents from `/specs/009-fase-cierre/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/cierre-y-motor.md`, `contracts/rutas.md`

**Tests**: Obligatorios y escritos antes de la implementación (Constitución IV, rojo, verde, refactorizar).

**Organization**: Setup y base, luego una fase por historia de usuario (`US1` a `US6`). Entrega en dos PR: el PR 1 cubre las fases 1 a 6 (historias 1 a 4 y 6) y el PR 2 las fases 7 y 8 (historia 5, solo lectura, demostración y documentación).

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Ejecutable en paralelo (archivos independientes).
- **[Story]**: Historia de usuario asociada.
- Todas las rutas de código son relativas a `src/`.

---

## Phase 1: Setup (PR 1)

- [X] T001 Registrar las claves gestionadas `formal_acceptance`, `final_report` y `lessons_learned` en `config/deliverables.php` (rutas `closing.index`, `closing.report`, `closing.lessons`)
- [X] T002 [P] Migración de índices únicos `closing_reports (project_id, version)` y `lesson_consolidations (project_id)` en `database/migrations/2026_12_13_000001_create_spec009_indexes.php`
- [X] T003 [P] Migración que reabre `formal_acceptance`, `final_report` y `lessons_learned` completados a mano en proyectos activos en `database/migrations/2026_12_13_000002_reopen_spec009_closing_deliverables.php`
- [X] T004 [P] Añadir `cleanSpec009Collections()` en `tests/Concerns/CleansMongoCollections.php` y helpers de la spec 009 con nombres únicos en `tests/Pest.php` (proyecto en Cierre con líneas base, entregas y lecciones)

## Phase 2: Foundational (PR 1)

- [X] T005 [P] Crear excepciones `LessonsRequired` y `NotInClosingPhase` (las otras dos las cubre el bloqueo del motor por entregables obligatorios) en `app/Exceptions/Closing/` (extienden `PlanningException`)
- [X] T006 Pruebas unitarias de `ClosingPolicy` (gerente asignado, ajeno, Superadmin solo lectura, proyecto no Activo; ver permitido en Cierre y Cerrado, escribir solo Activo y en Cierre) en `tests/Unit/Closing/ClosingPolicyTest.php`
- [X] T007 Implementar `ClosingPolicy` en `app/Policies/ClosingPolicy.php` (delega en `ProjectPolicy`) y Gates `closing.view` y `closing.manage` en `app/Providers/AppServiceProvider.php`
- [X] T008 [P] Modelos `ClosingReport` y `LessonConsolidation` (con `ProjectScoped`) y factories en `app/Models/` y `database/factories/`

---

## Phase 3: US1 Verificación de condiciones de cierre (P1, PR 1)

**Goal**: ver en vivo qué condiciones se cumplen y qué falta.
**Independent Test**: proyecto con todo cumplido y variantes que incumplen cada condición.

- [X] T009 [US1] Pruebas de `ClosingConditions` (entregas sin aceptar o rechazadas, cambio pendiente, incidentes abiertos como advertencia, recálculo, enlaces) en `tests/Unit/Closing/ClosingConditionsTest.php`
- [X] T010 [US1] Implementar `ClosingConditions` en `app/Services/Closing/ClosingConditions.php` usando `DeliveryService::items()`, `ChangeRequestService::hasPending()` e `IncidentService`
- [X] T011 [US1] Pruebas de `ClosingController::index` (200 gerente y Superadmin en Cierre y también con el proyecto Cerrado, 404 ajeno, 404 si el proyecto aún no llegó a Cierre) en `tests/Feature/Closing/ClosingPageTest.php`
- [X] T012 [US1] (incluye revisar contraste y foco visible de las pantallas de Cierre, SC-007) Implementar `ClosingController`, rutas `closing.index` en `routes/web.php`, vista `resources/views/projects/closing/index.blade.php` y componente `closing-nav` (estado con texto e icono, enlaces a lo pendiente)

## Phase 4: US2 Informe final (P1, PR 1)

**Goal**: comparar alcance, cronograma, costo y calidad y guardar versiones.
**Independent Test**: cifras de referencia calculadas a mano, versión 2 conserva la 1, bordes "Sin datos".

- [X] T013 [US2] Pruebas de `ClosingReportBuilder` con casos numéricos (R4 de research.md): todo aceptado, entrega rechazada, retraso en días, sin criterios, sin líneas base, EVM nulo en `tests/Unit/Closing/ClosingReportBuilderTest.php`
- [X] T014 [US2] Implementar `ClosingReportBuilder` en `app/Services/Closing/ClosingReportBuilder.php` (usa `EarnedValueService::calculate()`, `QualityService`, `IncidentService`)
- [X] T015 [US2] Pruebas de `ClosingReportService` (guardar versión 1 y 2, conserva cifras, conclusión obligatoria, auditoría `closing_report.created`, reintento por índice único, fuera de Cierre rechazado) en `tests/Unit/Closing/ClosingReportServiceTest.php`
- [X] T016 [US2] Implementar `ClosingReportService` (`latest`, `versions`, `save`) en `app/Services/ClosingReportService.php`
- [X] T017 [US2] Pruebas HTTP de informe (ver, guardar, validación, ver versión anterior, 403 Superadmin, 404 ajeno) en `tests/Feature/Closing/ClosingReportTest.php`
- [X] T018 [US2] `StoreClosingReportRequest`, `ClosingReportController`, rutas `closing.report*` y vista `resources/views/projects/closing/report.blade.php` con tabla accesible y diálogo de guardado

## Phase 5: US3 Consolidación de lecciones (P1, PR 1)

**Goal**: revisar, completar y confirmar las lecciones.
**Independent Test**: lecciones agrupadas, alta durante el cierre, confirmación exige al menos una.

- [X] T019 [US3] Pruebas de `LessonConsolidationService` (confirmar, exigir al menos una, reconfirmar actualiza, desactualizada si cambia la cantidad, auditoría) en `tests/Unit/Closing/LessonConsolidationServiceTest.php`
- [X] T020 [US3] Implementar `LessonConsolidationService` en `app/Services/LessonConsolidationService.php`
- [X] T021 [US3] Pruebas HTTP de `closing.lessons` y `closing.lessons.confirm` (agrupadas, alta con `lessons.store` durante Cierre, confirmación, 403 y 404) en `tests/Feature/Closing/ClosingLessonsTest.php`
- [X] T022 [US3] `ClosingLessonsController`, rutas y vista `resources/views/projects/closing/lessons.blade.php` (agrupación por dominio y categoría, diálogo para nueva lección)

## Phase 6: US4 y US6 Aprobación, archivo y seguridad (P1, PR 1)

**Goal**: cerrar el proyecto con aval de un interesado y dejarlo archivado; todo auditado y aislado.
**Independent Test**: aprobación completa pasa a Cerrado; con condiciones incumplidas se impide; rechazo conserva la fase.

- [X] T023 [US4] Pruebas de `ClosingDeliverableSync` (completa y reabre los tres entregables, idempotente, no actúa fuera de Cierre, reabre por cambio pendiente nuevo, por entrega rechazada y por lección nueva tras confirmar) en `tests/Unit/Closing/ClosingDeliverableSyncTest.php`
- [X] T024 [US4] Implementar `ClosingDeliverableSync` en `app/Services/ClosingDeliverableSync.php` y llamarlo desde `ClosingReportService`, `LessonConsolidationService` y las páginas de cierre
- [X] T025 [US4] Pruebas de aprobación del Cierre (aprobar con todo cumplido pasa a `Closed`, bloqueo por entregas o cambios pendientes, sin informe, sin consolidación, rechazo conserva Cierre y se puede reintentar, aprobación concurrente, auditoría) en `tests/Feature/Closing/ClosingApprovalTest.php`
- [X] T026 [US4] Cambio mínimo en `app/Services/PhaseApprovalService.php`: sincronizar los entregables de Cierre antes de registrar una aprobación favorable con el proyecto en Cierre; mostrar el diálogo de aprobación en `closing/index.blade.php` reutilizando `projects.partials.approval-dialog`
- [X] T027 [US6] Pruebas de aislamiento y auditoría de toda la fase (404 en cruces, 403 de escritura del Superadmin, `closing_report.created`, `lesson_consolidation.confirmed`) en `tests/Feature/Closing/ClosingSecurityTest.php`
- [X] T028 [US4] Aviso visible de proyecto archivado en solo lectura en el layout del proyecto Cerrado (`resources/views/components/project-folder.blade.php` o la vista de fase) con prueba en `tests/Feature/Closing/ArchivedBannerTest.php`
- [X] T029 Migración y pruebas de la reapertura de entregables (T003) en `tests/Feature/Closing/ClosingMigrationTest.php`
- [X] T030 PR 1: ejecutar `composer test`, `composer lint`, `composer analyse` y `python scripts/spec.py pre-pr`; marcar tareas, actualizar `plan.md` con desviaciones

---

## Phase 7: US5 Biblioteca de lecciones (P2, PR 2)

**Goal**: consultar lecciones de proyectos cerrados con filtros.
**Independent Test**: dos proyectos cerrados y uno activo.

- [X] T031 [US5] Pruebas de `LessonLibraryService` (solo proyectos cerrados, filtros por dominio, categoría y texto, datos expuestos limitados) en `tests/Unit/Closing/LessonLibraryServiceTest.php`
- [X] T032 [US5] Implementar `LessonLibraryService` en `app/Services/LessonLibraryService.php`
- [X] T033 [US5] Pruebas HTTP de `lessons.library` (usuario activo de cualquier rol, anónimo redirige, usuario inactivo, filtros, proyecto activo no aparece, sin enlaces a proyectos ajenos) en `tests/Feature/Closing/LessonLibraryTest.php`
- [X] T034 [US5] `LessonLibraryController`, ruta `/lecciones`, vista `resources/views/lessons/library.blade.php` y enlace en la navegación principal

## Phase 8: Solo lectura, demostración y documentación (PR 2)

- [X] T035 Barrido de solo lectura: prueba que recorre todas las rutas con método distinto de GET sobre un proyecto Cerrado como gerente asignado y exige rechazo, y que las rutas GET responden 200, en `tests/Feature/Closing/ClosedProjectReadOnlyTest.php`
- [X] T036 Corregir cada hueco que revele T035 (el barrido no encontró ninguno) en el servicio o policy afectado (señalar en el PR si toca archivos compartidos)
- [X] T037 [P] `database/seeders/ClosingDemoSeeder.php` idempotente: un proyecto en Cierre listo para cerrar, uno con condiciones incumplidas y uno Cerrado con lecciones; registrarlo en `DatabaseSeeder` y probarlo en `tests/Feature/Closing/ClosingDemoSeederTest.php`
- [X] T038 [P] Documentar en `specs/003-portafolio-fases/contracts/motor-fases.md` la gestión de los entregables de Cierre, actualizar `AGENTS.md` §1 y `README.md`, `docs/lecciones-aprendidas.md` y `docs/equipo/responsables.md`
- [ ] T039 Recorrido manual de `quickstart.md` en el navegador (escenarios 1 a 7). Pendiente a propósito: los escenarios están cubiertos por pruebas automáticas
- [X] T040 PR 2: `composer test`, `composer lint`, `composer analyse`, cobertura de Services y Policies >= 80 % y `python scripts/spec.py pre-pr`

---

## Dependencies & Execution Order

- Fases 1 y 2 bloquean todo. US1 es la base de US2 a US4 (usan la misma página y el mismo servicio de condiciones).
- US2 y US3 son independientes entre sí; US4 necesita US1, US2 y US3.
- Fase 7 depende de que existan proyectos cerrados (US4); la fase 8 se hace al final.
- Dentro de cada historia: prueba, implementación, controlador y vista.

## Parallel Example

- T002, T003, T004 y T005 en paralelo.
- Tras T010: US2 (T013 a T018) y US3 (T019 a T022) en paralelo.

## Implementation Strategy

1. MVP: fases 1 a 3 (ver condiciones), luego US2 y US3.
2. US4 cierra el PR 1 con la aprobación y el archivo.
3. PR 2 añade la biblioteca y verifica de forma sistemática el solo lectura.
