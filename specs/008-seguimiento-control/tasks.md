---
description: "Lista de tareas TDD para la implementación de la spec 008: Seguimiento, control y cambios"
---

# Tasks: Seguimiento, control y cambios

**Input**: Design documents from `/specs/008-seguimiento-control/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/seguimiento-y-motor.md`, `contracts/rutas.md`

**Tests**: Obligatorios y escritos antes de la implementación (Constitución IV, TDD rojo -> verde -> refactorizar).

**Organization**: Agrupadas por fase de infraestructura y luego por Historia de Usuario (`US1` a `US6`) para entrega incremental y verificación independiente.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Ejecutable en paralelo (archivos independientes).
- **[Story]**: Historia de usuario asociada (`[US1]` a `[US6]`).

---

## Phase 1: Setup (Configuración e infraestructura base)

**Purpose**: Configuración de umbrales EVM, claves gestionadas, migraciones de índices y ayudas de prueba.

- [X] T001 Crear configuración de umbrales EVM y límites de adjuntos en `src/config/monitoring.php`
- [X] T002 Registrar las claves gestionadas `earned_value_report`, `change_log` y `risk_followup` en `src/config/deliverables.php`
- [X] T003 [P] Crear migración de índices MongoDB para `evm_snapshots`, `change_requests`, `change_declarations`, `risks` y `lessons_learned` en `src/database/migrations/2026_12_12_000001_create_spec008_mongodb_indexes.php`
- [X] T004 [P] Crear migración de reapertura de entregables manuales de Seguimiento y control en proyectos activos en `src/database/migrations/2026_12_12_000002_reopen_spec008_monitoring_deliverables.php`
- [X] T005 [P] Añadir `cleanSpec008Collections()` en `src/tests/Concerns/CleansMongoCollections.php` y helpers de pruebas de la spec 008 en `src/tests/Pest.php`

---

## Phase 2: Foundational (Enums, excepciones, política y sincronizador)

**Purpose**: Componentes compartidos bloqueantes para todas las historias de usuario.

- [X] T006 [P] Crear enums `ChangeRequestStatus`, `RiskStatus` y `LessonCategory` en `src/app/Enums/ChangeRequestStatus.php`, `src/app/Enums/RiskStatus.php` y `src/app/Enums/LessonCategory.php`
- [X] T007 [P] Crear excepciones de dominio `BaselineNotFrozen`, `ChangeRequestAlreadyDecided`, `InvalidChangeProposal` y `PendingChangesExist` en `src/app/Exceptions/Monitoring/`
- [X] T008 Escribir pruebas unitarias de `MonitoringPolicy` (acceso permitido y denegado para gerente asignado, gerente ajeno, Superadmin y proyectos no activos) en `src/tests/Unit/MonitoringPolicyTest.php`
- [X] T009 Implementar `MonitoringPolicy` en `src/app/Policies/MonitoringPolicy.php` y registrar los Gates `monitoring.*` en `src/app/Providers/AppServiceProvider.php`
- [X] T010 Crear modelos y fábricas base `EvmSnapshot`, `ChangeRequest`, `ChangeDeclaration` y `LessonLearned` en `src/app/Models/` y `src/database/factories/`, cumpliendo las restricciones de campos de `data-model.md` (`EvmSnapshot.project_id`, `EvmSnapshot.cut_off_date`, `EvmSnapshot.note`, `EvmSnapshot.bac_cents`, `EvmSnapshot.pv_cents`, `EvmSnapshot.ev_cents`, `EvmSnapshot.ac_cents`, `EvmSnapshot.cv_cents`, `EvmSnapshot.sv_cents`, `EvmSnapshot.cpi`, `EvmSnapshot.spi`, `EvmSnapshot.eac_cents`, `EvmSnapshot.etc_cents`, `EvmSnapshot.vac_cents`, `EvmSnapshot.cpi_status`, `EvmSnapshot.spi_status`, `EvmSnapshot.overall_status`, `EvmSnapshot.baseline_versions`, `EvmSnapshot.activities`, `EvmSnapshot.unlinked_actual_cost_cents`, `EvmSnapshot.recorded_by`, `ChangeRequest.project_id`, `ChangeRequest.sequence`, `ChangeRequest.code`, `ChangeRequest.title`, `ChangeRequest.description`, `ChangeRequest.justification`, `ChangeRequest.affected_baselines`, `ChangeRequest.impact`, `ChangeRequest.proposed_changes`, `ChangeRequest.status`, `ChangeRequest.decision`, `ChangeRequest.resulting_baselines`, `ChangeRequest.created_by`, `ChangeRequest.updated_by`, `ChangeDeclaration.project_id`, `ChangeDeclaration.declared_by`, `ChangeDeclaration.declared_at`, `LessonLearned.project_id`, `LessonLearned.title`, `LessonLearned.domain`, `LessonLearned.phase`, `LessonLearned.category`, `LessonLearned.situation`, `LessonLearned.recommendation`, `LessonLearned.recorded_on`, `LessonLearned.created_by`, `LessonLearned.updated_by`)
- [X] T011 Escribir pruebas unitarias de `MonitoringDeliverableSync` (idempotencia y sincronización de `earned_value_report`, `change_log` y `risk_followup`) en `src/tests/Unit/MonitoringDeliverableSyncTest.php`
- [X] T012 Implementar `MonitoringDeliverableSync` en `src/app/Services/MonitoringDeliverableSync.php`

**Checkpoint**: Base lista; las historias de usuario pueden desarrollarse en orden TDD.

---

## Phase 3: User Story 1 y User Story 2 - Valor ganado (EVM) y semáforos de desempeño (Priority: P1) 🎯 MVP

**Goal**: Calcular PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC y BAC en una fecha de corte real con casos numéricos verificados, semáforos según umbrales predeterminados y guardado de cortes formales.

**Independent Test**: `EarnedValueServiceTest` verifica todos los cálculos EVM con casos numéricos conocidos y bordes de división por cero, y `EarnedValueTest` verifica consulta por fecha de corte, semáforos, guardado de cortes y sincronización de `earned_value_report`.

### Tests for US1 y US2 (TDD primero)

- [X] T013 [P] [US1] Escribir pruebas unitarias de cálculo EVM con casos numéricos conocidos (en curso, sobrecosto, atraso, hitos, costos sin actividad vinculada, bordes de división por cero y cortes guardados) y evaluación de semáforos (US2: Verde >= 0,95, Ámbar >= 0,85, Rojo < 0,85, Sin datos) en `src/tests/Unit/EarnedValueServiceTest.php`
- [X] T014 [P] [US1] Escribir pruebas de integración de consulta de valor ganado por fecha de corte, estado sin líneas base, semáforos visibles y guardado de cortes formales en `src/tests/Feature/Monitoring/EarnedValueTest.php`

### Implementation for US1 y US2

- [X] T015 [P] [US1] Crear DTO inmutable `EvmReport` en `src/app/Data/EvmReport.php`
- [X] T016 [US1] Implementar `EarnedValueService` (cálculo EVM a fecha de corte, evaluación de semáforos según `config/monitoring.php` y guardado de `EvmSnapshot` con auditoría) en `src/app/Services/EarnedValueService.php`
- [X] T017 [P] [US2] Crear `StoreEvmSnapshotRequest` (validación de `EvmSnapshot.cut_off_date` y `EvmSnapshot.note` per `data-model.md`) en `src/app/Http/Requests/StoreEvmSnapshotRequest.php`
- [X] T018 [US1] Implementar `MonitoringController` y `EarnedValueController` en `src/app/Http/Controllers/MonitoringController.php` y `src/app/Http/Controllers/EarnedValueController.php`

**Checkpoint**: Cálculo EVM, semáforos y cortes guardados verificados en pruebas unitarias y de integración.

---

## Phase 4: User Story 3 - Solicitudes de cambio y versionado de líneas base (Priority: P1)

**Goal**: Tramitar solicitudes de cambio con descripción, justificación, análisis de impacto y modificaciones estructuradas; aprobar con evidencia de interesado creando versión `n + 1` en `plan_baselines` y conservando `1..n`; rechazar sin alterar líneas base; consultar historial de versiones y soportar declaración "Sin cambios pendientes".

**Independent Test**: `BaselineChangeServiceTest`, `ChangeRequestServiceTest` y `ChangeRequestTest` verifican creación, aprobación (creación de v2 y conservación de v1), rechazo (sin mutar líneas base), inmutabilidad de decisiones, concurrencia, adjuntos autorizados y sincronización de `change_log`.

### Tests for US3 (TDD primero)

- [X] T019 [P] [US3] Escribir pruebas unitarias de `BaselineService::applyApprovedChange()` y `BaselineChangeApplier` (cambios de alcance, cronograma y costo, versión `n + 1`, conservación de v1, validación de reglas y control optimista de versión) en `src/tests/Unit/BaselineChangeServiceTest.php`
- [X] T020 [P] [US3] Escribir pruebas unitarias de `ChangeRequestService` (código correlativo, aprobación que actualiza líneas base y audita, rechazo sin mutar líneas base, inmutabilidad, declaración sin cambios) en `src/tests/Unit/ChangeRequestServiceTest.php`
- [X] T021 [P] [US3] Escribir pruebas de integración de solicitudes de cambio, descarga autorizada de adjuntos e historial de versiones de líneas base en `src/tests/Feature/Monitoring/ChangeRequestTest.php`

### Implementation for US3

- [X] T022 [US3] Implementar `BaselineChangeApplier` en `src/app/Services/Monitoring/BaselineChangeApplier.php` y completar `BaselineService::applyApprovedChange()` en `src/app/Services/BaselineService.php`
- [X] T023 [US3] Implementar `ChangeRequestService` en `src/app/Services/ChangeRequestService.php`
- [X] T024 [P] [US3] Crear `StoreChangeRequest` y `DecideChangeRequest` (validación de `ChangeRequest.title`, `ChangeRequest.description`, `ChangeRequest.justification`, `ChangeRequest.affected_baselines`, `ChangeRequest.impact`, `ChangeRequest.proposed_changes` y `ChangeRequest.decision` per `data-model.md`) en `src/app/Http/Requests/StoreChangeRequest.php` y `src/app/Http/Requests/DecideChangeRequest.php`
- [X] T025 [US3] Implementar `ChangeRequestController` y `BaselineHistoryController` en `src/app/Http/Controllers/ChangeRequestController.php` y `src/app/Http/Controllers/BaselineHistoryController.php`

**Checkpoint**: Flujo completo de solicitudes de cambio y versionado inmutable de líneas base en verde.

---

## Phase 5: User Story 4 - Seguimiento de riesgos (Priority: P2)

**Goal**: Reutilizar los riesgos de Planificación permitiendo actualizar estado, registrar disparadores, marcar riesgos materializados con fecha y notas, reevaluar severidad y consultar el historial de seguimiento.

**Independent Test**: `RiskTrackingServiceTest` y `RiskTrackingTest` verifican compatibilidad con riesgos existentes, cambios de estado, disparadores, materialización con campos obligatorios, auditoría e historial de revisiones.

### Tests for US4 (TDD primero)

- [X] T026 [P] [US4] Escribir pruebas unitarias de `RiskTrackingService` (estado por defecto en riesgos heredados, actualización de estado y disparadores, materialización con fecha y notas, recálculo de severidad y resumen) en `src/tests/Unit/RiskTrackingServiceTest.php`
- [X] T027 [P] [US4] Escribir pruebas de integración de seguimiento y materialización de riesgos en `src/tests/Feature/Monitoring/RiskTrackingTest.php`

### Implementation for US4

- [X] T028 [US4] Ampliar `Risk` de forma compatible hacia atrás en `src/app/Models/Risk.php` cumpliendo `data-model.md` (`Risk.status`, `Risk.triggers`, `Risk.materialized_on`, `Risk.materialization_notes`, `Risk.last_reviewed_at`, `Risk.followups`)
- [X] T029 [US4] Implementar `RiskTrackingService` en `src/app/Services/RiskTrackingService.php`
- [X] T030 [P] [US4] Crear `RecordRiskFollowupRequest` (validación de `Risk.status`, `Risk.triggers`, `Risk.materialized_on`, `Risk.materialization_notes` per `data-model.md`) en `src/app/Http/Requests/RecordRiskFollowupRequest.php`
- [X] T031 [US4] Implementar `RiskTrackingController` en `src/app/Http/Controllers/RiskTrackingController.php`

---

## Phase 6: User Story 5 - Lecciones aprendidas en curso (Priority: P2)

**Goal**: Registrar, editar, filtrar y eliminar lecciones aprendidas vinculadas al proyecto por dominio PMBOK 7, fase y categoría, sincronizando `risk_followup`.

**Independent Test**: `LessonLearnedServiceTest` y `LessonLearnedTest` verifican CRUD auditado, filtros por dominio y categoría, y sincronización de `risk_followup` junto con el seguimiento de riesgos.

### Tests for US5 (TDD primero)

- [X] T032 [P] [US5] Escribir pruebas unitarias de `LessonLearnedService` en `src/tests/Unit/LessonLearnedServiceTest.php`
- [X] T033 [P] [US5] Escribir pruebas de integración de lecciones aprendidas y filtros en `src/tests/Feature/Monitoring/LessonLearnedTest.php`

### Implementation for US5

- [X] T034 [US5] Implementar `LessonLearnedService` en `src/app/Services/LessonLearnedService.php`
- [X] T035 [P] [US5] Crear `StoreLessonLearnedRequest` (validación de `LessonLearned.title`, `LessonLearned.domain`, `LessonLearned.phase`, `LessonLearned.category`, `LessonLearned.situation`, `LessonLearned.recommendation` y `LessonLearned.recorded_on` per `data-model.md`) en `src/app/Http/Requests/StoreLessonLearnedRequest.php`
- [X] T036 [US5] Implementar `LessonLearnedController` en `src/app/Http/Controllers/LessonLearnedController.php`

---

## Phase 7: User Story 6 - Rutas, vistas Blade accesibles y aislamiento por proyecto (Priority: P1)

**Goal**: Exponer las rutas acotadas por proyecto, las vistas Blade en español siguiendo `context/design/design-guidelines.md` y WCAG 2.2 AA, la pestaña "Seguimiento" en la navegación del proyecto y verificar el aislamiento completo entre roles y proyectos.

**Independent Test**: `MonitoringAuthorizationTest` valida HTTP 403 para gerente ajeno, HTTP 403 para escrituras de Superadmin, HTTP 404 para recursos cruzados y modo solo lectura en proyectos no activos.

### Tests for US6 (TDD primero)

- [X] T037 [US6] Escribir pruebas de integración de aislamiento por proyecto, roles Superadmin/Administrador, recursos cruzados (404) y proyectos no activos en `src/tests/Feature/Monitoring/MonitoringAuthorizationTest.php`

### Implementation for US6

- [X] T038 [US6] Registrar bindings acotados por `project_id` y rutas de Seguimiento, control y cambios en `src/routes/web.php`
- [X] T039 [P] [US6] Añadir pestaña `Seguimiento` en `src/resources/views/components/project-nav.blade.php` y crear subnavegación en `src/resources/views/components/monitoring-nav.blade.php`
- [X] T040 [P] [US6] Crear vistas Blade accesibles y responsive `show.blade.php`, `evm.blade.php`, `changes.blade.php`, `baselines.blade.php`, `risks.blade.php` y `lessons.blade.php` en `src/resources/views/projects/monitoring/` (aplicando `frontend-design` y `modern-web-guidance`)

---

## Phase 8: Polish, datos de demostración y validación final

**Purpose**: Semillas de demostración idempotentes, actualización de `docs/equipo/responsables.md`, verificación de convergencia y puertas de calidad.

- [X] T041 Escribir pruebas de integración de `MonitoringDemoSeeder` (idempotencia, cortes EVM, cambio aprobado v2 y rechazado, riesgo materializado y lecciones) en `src/tests/Feature/Monitoring/MonitoringDemoSeederTest.php`
- [X] T042 Implementar `MonitoringDemoSeeder` en `src/database/seeders/MonitoringDemoSeeder.php` e integrarlo en `src/database/seeders/DemoProjectSeeder.php` y `src/database/seeders/DatabaseSeeder.php`
- [X] T043 Ejecutar `migrate --seed`, `composer lint`, `composer analyse`, `composer test:coverage` (cobertura >= 80 % y cero regresiones en specs 001 a 007) y compilación de activos con Vite si corresponde
- [X] T044 Actualizar la fila de la spec 008 en `docs/equipo/responsables.md`, ejecutar revisión de convergencia (`speckit-converge`) y publicar la rama con `python3 scripts/spec.py pre-pr --push`

---

## Dependencies & Execution Order

- **Phase 1 (Setup)** -> **Phase 2 (Foundational)** -> bloquea US1 a US6.
- **US1/US2 (EVM y semáforos)** y **US3 (Solicitudes de cambio y líneas base)** son P1 y forman el núcleo del seguimiento.
- **US4 (Riesgos)** y **US5 (Lecciones)** son P2 e independientes entre sí; juntas alimentan el entregable `risk_followup`.
- **US6 (Rutas, vistas y autorización)** integra todos los controladores y valida el aislamiento end-to-end.
- **Phase 8 (Polish)** cierra con seeders de demostración y validación integral del pipeline local.
