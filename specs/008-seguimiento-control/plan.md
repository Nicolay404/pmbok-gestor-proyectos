# Implementation Plan: Seguimiento, control y cambios

**Branch**: `008-seguimiento-control` | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/008-seguimiento-control/spec.md`

## Summary

Implementar la fase de **Seguimiento y control** del ciclo de vida PMBOK 7.ª edición (dominios de desempeño **Medición** e **Incertidumbre**) con cuatro capacidades integradas sobre la base existente de las specs 001 a 007:

1. **Valor ganado (EVM) y semáforos**: cálculo en tiempo real y guardado de cortes históricos (`evm_snapshots`) para una fecha de corte dada, leyendo las líneas base vigentes de cronograma y costo (`plan_baselines`, spec 006) junto con el avance real y los costos reales (`ExecutionProgress` y `work_logs`, spec 007). Calcula BAC, PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC y VAC con protección frente a divisiones por cero y semáforos con umbrales centralizados (`config/monitoring.php`).
2. **Control integrado de cambios y versionado de líneas base**: registro de solicitudes de cambio (`change_requests`) con código correlativo por proyecto, análisis de impacto en alcance, cronograma y costo, propuesta estructurada de modificación y flujo de decisión (aprobación o rechazo con evidencia ligada a un interesado activo conforme a ADR-002 D1). Al aprobarse, implementa `BaselineService::applyApprovedChange()` (contrato de ADR-006 y spec 006) para crear la versión `n + 1` en `plan_baselines` y actualizar `project_plans` de forma condicional por versión, conservando intacto el historial `1..n`. Incluye declaración opcional "Sin solicitudes de cambio pendientes" (`change_declarations`).
3. **Seguimiento de riesgos**: reutiliza la colección `risks` y el modelo `Risk` de la spec 006, incorporando estado de seguimiento (`RiskStatus`), disparadores, registro de materialización (fecha y notas) e historial embebido de revisiones (`followups[]`) con compatibilidad hacia atrás.
4. **Lecciones aprendidas en curso**: colección `lessons_learned` asociada a `project_id`, dominio PMBOK 7 (`PerformanceDomain`), fase (`Phase`) y tipo (`LessonCategory`), con filtros y trazabilidad completa para Cierre (spec 009) y CMI completo (spec 010).

Los tres entregables obligatorios de la fase (`earned_value_report`, `change_log` y `risk_followup`) se gestionan automáticamente mediante `MonitoringDeliverableSync` usando `DeliverableService::completeByKey()` y `reopenByKey()`.

## Technical Context

**Language/Version**: PHP 8.4 con Laravel 13.x (ADR-002 D6)

**Primary Dependencies**: `mongodb/laravel-mongodb` ^5.7, Blade, Tailwind CSS v4 (Vite + Node.js 22 LTS), `chart.js` v4 (ya instalada en `src/package.json` por ADR-005). Sin nuevas dependencias de Composer ni npm.

**Storage**: MongoDB 8.0 (`evm_snapshots`, `change_requests`, `change_declarations`, `lessons_learned`, reutilización de `risks`, `project_plans`, `plan_baselines`, `tasks`, `work_logs`, `stakeholders`, `audit_logs`); adjuntos de decisiones de cambio en disco `local` (`storage/app/private/change-requests/...`) servidos únicamente mediante descarga autorizada.

**Testing**: Pest 4 sobre PHPUnit con enfoque TDD (tests escritos antes de la implementación), casos numéricos conocidos de EVM con bordes de división por cero, pruebas de versionado de líneas base, pruebas de Policy y aislamiento por proyecto, cobertura >= 80 % en Services y Policies.

**Target Platform**: Aplicación web ejecutada en Docker Compose (`src/compose.yaml`, contenedores `app` y `mongodb`), accesible en escritorio (>= 1280 px) y tableta (768 px a 1279 px) sin roturas bajo 768 px.

**Project Type**: Aplicación web monolítica MVC en Laravel dentro de `src/` (ADR-003).

**Performance Goals**: Cálculo de EVM y renderizado de vistas de seguimiento con consultas acotadas por `project_id` indexado (sin N+1), tiempo de respuesta percibido inmediato en proyectos de hasta cientos de actividades y miles de registros de trabajo.

**Constraints**: Sin transacciones multi-documento en MongoDB servidor único (escritura condicional por `version` según ADR-006); sin edición directa de líneas base congeladas; cumplimiento estricto de WCAG 2.2 AA, Larastan nivel 6, Laravel Pint y SonarQube Cloud Quality Gate (duplicación < 3 %, cobertura nueva >= 80 %).

**Scale/Scope**: Múltiples proyectos gestionados por gerentes independientes y supervisados en lectura por Superadmin (PMO); 6 rutas de lectura y 9 acciones de escritura bajo `/proyectos/{project}/seguimiento/*`.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Estado | Cumplimiento en Spec 008 |
|---|---|---|
| I. Marco PMBOK 7.ª edición | Pasa | Cubre la fase Seguimiento y control (dominios Medición e Incertidumbre), gestiona `earned_value_report`, `change_log` y `risk_followup` mediante `DeliverableService` sin saltar fases. |
| II. Aislamiento por proyecto y mínimo privilegio | Pasa | `MonitoringPolicy` autoriza lectura/escritura por proyecto; Route Model Binding acotado a `project_id` (404 en cruces); Superadmin solo lectura; pruebas explícitas de 403/404. |
| III. Trazabilidad y control de líneas base | Pasa | Toda mutación escribe en `AuditLogger`; las líneas base congeladas solo avanzan a `n + 1` mediante `BaselineService::applyApprovedChange()` al aprobar una solicitud de cambio. |
| IV. Test-first (NO NEGOCIABLE) | Pasa | `tasks.md` ordena pruebas unitarias y de integración antes de la implementación; casos numéricos conocidos y bordes de división por cero en `EarnedValueServiceTest`; cobertura >= 80 %. |
| V. Calidad continua en cada PR | Pasa | Se validan Pint, Larastan, Pest con cobertura y ausencia de duplicación/complejidad cognitiva antes de `pre-pr --push`. |
| VI. Usabilidad y accesibilidad | Pasa | Vistas en español, semáforos con texto e icono, tablas accesibles con `<section>` y `<th scope>`, diálogos nativos `<dialog>`, foco visible y responsive. |
| VII. Arquitectura MVC simple en Laravel | Pasa | Controllers delgados, Form Requests para validación, Services para lógica de negocio, `MonitoringPolicy` para autorización, MongoDB únicamente, sin dependencias nuevas. |
| VIII. Specs pequeñas y entrega incremental | Pasa | `MonitoringDemoSeeder` siembra datos demostrables completos sin carga manual. |
| IX. Decisiones de base (ADR-002) | Pasa | Solo roles Superadmin y Administrador; aprobadores de cambios ligados a interesados activos (`Stakeholder`) con evidencia y adjunto opcional. |
| X. Diseño coherente | Pasa | Usa exclusivamente tokens de `context/design/design-guidelines.md`, pestañas `project-nav` y `monitoring-nav`, y badge de salud existente. |
| XI. Modelo de datos documentado | Pasa | `data-model.md` documenta colecciones, embebido vs referenciado e índices creados en migración dedicada. |
| XII. Seguridad de base | Pasa | Form Requests en todas las entradas, CSRF, validación MIME y tamaño en adjuntos, descarga privada autorizada. |
| XIII. Entorno reproducible | Pasa | Todo corre vía `docker compose` desde `src/`. |
| XIV. SDD y flujo de equipo | Pasa | Ciclo completo en rama `008-seguimiento-control` y carpeta `specs/008-seguimiento-control/`. |
| XV. Idioma y conocimiento compartido | Pasa | Documentación e interfaz en español, código en inglés, sin guion largo. |

**Post-Design Re-Check**: Sin violaciones ni excepciones pendientes.

## Project Structure

### Documentation (this feature)

```text
specs/008-seguimiento-control/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── checklists/
│   └── requirements.md
├── contracts/
│   ├── seguimiento-y-motor.md
│   └── rutas.md
└── tasks.md
```

### Source Code (repository root)

```text
src/
├── config/
│   ├── deliverables.php                      # Añade 3 claves gestionadas de Seguimiento y control
│   └── monitoring.php                        # Umbrales EVM por defecto y límites de adjuntos
├── app/
│   ├── Data/
│   │   └── EvmReport.php                     # DTO inmutable con métricas EVM, semáforos y desglose
│   ├── Enums/
│   │   ├── ChangeRequestStatus.php           # pending, approved, rejected
│   │   ├── LessonCategory.php                # positive, improvement
│   │   └── RiskStatus.php                    # identified, monitoring, mitigated, materialized, closed
│   ├── Exceptions/
│   │   └── Monitoring/
│   │       ├── BaselineNotFrozen.php
│   │       ├── ChangeRequestAlreadyDecided.php
│   │       ├── InvalidChangeProposal.php
│   │       └── PendingChangesExist.php
│   ├── Models/
│   │   ├── ChangeDeclaration.php
│   │   ├── ChangeRequest.php
│   │   ├── EvmSnapshot.php
│   │   ├── LessonLearned.php
│   │   └── Risk.php                          # Ampliado de forma compatible con seguimiento
│   ├── Policies/
│   │   └── MonitoringPolicy.php
│   ├── Services/
│   │   ├── BaselineService.php               # Implementa applyApprovedChange() (contrato ADR-006)
│   │   ├── ChangeRequestService.php
│   │   ├── EarnedValueService.php
│   │   ├── LessonLearnedService.php
│   │   ├── MonitoringDeliverableSync.php
│   │   ├── RiskTrackingService.php
│   │   └── Monitoring/
│   │       └── BaselineChangeApplier.php     # Aplica y valida mutaciones estructuradas al plan
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── BaselineHistoryController.php
│   │   │   ├── ChangeRequestController.php
│   │   │   ├── EarnedValueController.php
│   │   │   ├── LessonLearnedController.php
│   │   │   ├── MonitoringController.php
│   │   │   └── RiskTrackingController.php
│   │   └── Requests/
│   │       ├── DecideChangeRequest.php
│   │       ├── RecordRiskFollowupRequest.php
│   │       ├── StoreChangeRequest.php
│   │       ├── StoreEvmSnapshotRequest.php
│   │       └── StoreLessonLearnedRequest.php
│   └── Providers/
│       └── AppServiceProvider.php            # Registra Gates de MonitoringPolicy
├── database/
│   ├── factories/
│   │   ├── ChangeRequestFactory.php
│   │   ├── EvmSnapshotFactory.php
│   │   └── LessonLearnedFactory.php
│   ├── migrations/
│   │   ├── 2026_12_12_000001_create_spec008_mongodb_indexes.php
│   │   └── 2026_12_12_000002_reopen_spec008_monitoring_deliverables.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── DemoProjectSeeder.php
│       └── MonitoringDemoSeeder.php
├── resources/views/
│   ├── components/
│   │   ├── monitoring-nav.blade.php
│   │   └── project-nav.blade.php             # Añade pestaña Seguimiento
│   └── projects/monitoring/
│       ├── show.blade.php
│       ├── evm.blade.php
│       ├── changes.blade.php
│       ├── baselines.blade.php
│       ├── risks.blade.php
│       └── lessons.blade.php
├── routes/
│   └── web.php                               # Bindings acotados y rutas de Seguimiento
└── tests/
    ├── Concerns/CleansMongoCollections.php   # Añade cleanSpec008Collections()
    ├── Pest.php                              # Helpers de pruebas de la spec 008
    ├── Unit/
    │   ├── EarnedValueServiceTest.php
    │   ├── BaselineChangeServiceTest.php
    │   ├── ChangeRequestServiceTest.php
    │   ├── RiskTrackingServiceTest.php
    │   ├── LessonLearnedServiceTest.php
    │   ├── MonitoringDeliverableSyncTest.php
    │   └── MonitoringPolicyTest.php
    └── Feature/Monitoring/
        ├── EarnedValueTest.php
        ├── ChangeRequestTest.php
        ├── RiskTrackingTest.php
        ├── LessonLearnedTest.php
        ├── MonitoringAuthorizationTest.php
        └── MonitoringDemoSeederTest.php
```

**Structure Decision**: Todo el código de la aplicación reside dentro de `src/` respetando ADR-003 y el patrón MVC de Laravel 13 usado por las specs 001 a 007. Se mantiene `BaselineChangeApplier` como clase de apoyo interna del servicio `BaselineService` para evitar archivos monolíticos y mantener baja complejidad cognitiva.

## Complexity Tracking

No hay violaciones a la Constitución que justificar.
