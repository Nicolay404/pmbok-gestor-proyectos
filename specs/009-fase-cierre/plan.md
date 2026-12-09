# Implementation Plan: Fase de Cierre

**Branch**: `009-fase-cierre` | **Date**: 2026-12-08 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/009-fase-cierre/spec.md`

## Summary

Implementar la fase de **Cierre** del ciclo de vida PMBOK 7.ª edición (dominios **Entrega** y **Medición**) sobre la base de las specs 003 a 008. El motor de fases ya sabe cerrar un proyecto (`PhaseEngine::recordApproval()` pasa a `Closed` al aprobar el paso de Cierre) y la plantilla ya define los tres entregables obligatorios de la fase (`formal_acceptance`, `final_report`, `lessons_learned`). Esta spec añade el contenido que los completa y la regla de cierre:

1. **Condiciones de cierre** (`ClosingConditions`): lectura en vivo de entregas aceptadas (`DeliveryService::items()`), solicitudes de cambio pendientes (`ChangeRequestService::hasPending()`), incidentes abiertos (solo advertencia) y entregables obligatorios de la fase. Nada se guarda: se recalcula en cada consulta.
2. **Informe final** (`ClosingReportService` y `ClosingReportBuilder`): compara alcance, cronograma, costo y calidad contra las líneas base vigentes y los indicadores finales de `EarnedValueService::calculate()`. Cada guardado crea una versión inmutable en `closing_reports` con las cifras congeladas y la conclusión del gerente.
3. **Consolidación de lecciones** (`LessonConsolidationService`): confirma el conjunto de lecciones de la spec 008 (agrupadas por dominio y categoría) y registra autor, fecha y cantidad en `lesson_consolidations`.
4. **Aprobación y archivo**: se reutiliza `PhaseApprovalService` (aprobación ligada a un interesado, ADR-002 D1). `ClosingDeliverableSync` completa o reabre los tres entregables por su clave y se ejecuta justo antes de registrar la aprobación de Cierre. Un barrido de pruebas sobre todas las rutas de escritura garantiza que un proyecto Cerrado rechaza cualquier cambio y que la consulta sigue disponible, con un aviso visible de archivo.
5. **Biblioteca de lecciones** (`LessonLibraryService`): consulta transversal, con filtros por dominio, categoría y texto, de las lecciones de proyectos Cerrados. La publicación es derivada (proyecto con estado `closed`), sin copiar datos.

## Technical Context

**Language/Version**: PHP 8.4 con Laravel 13.x (ADR-002 D6)

**Primary Dependencies**: `mongodb/laravel-mongodb` ^5.7, Blade, Tailwind CSS v4. Sin nuevas dependencias de Composer ni npm.

**Storage**: MongoDB 8.0. Colecciones nuevas: `closing_reports` y `lesson_consolidations`. Se leen `projects`, `plan_baselines`, `project_plans`, `tasks`, `work_logs`, `delivery_items`, `incidents`, `change_requests`, `quality_criteria`, `lessons_learned`, `evm_snapshots` y `audit_logs`.

**Testing**: Pest 4 con TDD (pruebas antes de la implementación), casos numéricos conocidos para el informe, pruebas de Policy y aislamiento, barrido de rutas de escritura sobre un proyecto Cerrado, cobertura >= 80 % en Services y Policies.

**Target Platform**: Aplicación web en Docker Compose (`src/compose.yaml`), escritorio y tableta.

**Project Type**: Aplicación web monolítica MVC en Laravel dentro de `src/` (ADR-003).

**Performance Goals**: Consultas acotadas por `project_id` indexado, sin N+1; la biblioteca consulta primero los ids de proyectos Cerrados y luego las lecciones con `whereIn`.

**Constraints**: Sin transacciones multi-documento (ADR-004 y ADR-006): versionado del informe con índice único `(project_id, version)` y reintento; consolidación con índice único por proyecto; la aprobación del cierre es la actualización condicional atómica que ya hace el motor. WCAG 2.2 AA, Larastan, Pint y Quality Gate de SonarCloud.

**Scale/Scope**: Rutas bajo `/proyectos/{project}/cierre/*` (5 de lectura, 3 de escritura) y `/lecciones` (lectura transversal).

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Estado | Cumplimiento en Spec 009 |
|---|---|---|
| I. Marco PMBOK 7.ª edición | Pasa | Fase de Cierre con dominios Entrega y Medición; completa `formal_acceptance`, `final_report` y `lessons_learned` por `DeliverableService`. |
| II. Aislamiento por proyecto y mínimo privilegio | Pasa | `ClosingPolicy` delega en `ProjectPolicy`; `Route::bind` acotado al proyecto (404 en cruces); Superadmin solo lectura; la biblioteca expone solo la lección y su proyecto de origen. |
| III. Trazabilidad y control de líneas base | Pasa | Las líneas base solo se leen; informe, consolidación y aprobación se auditan con `AuditLogger`; los informes son versiones inmutables. |
| IV. Test-first (NO NEGOCIABLE) | Pasa | `tasks.md` ordena las pruebas antes de cada implementación. |
| V. Calidad continua en cada PR | Pasa | Pint, Larastan, Pest con cobertura y `pre-pr` antes de cada PR. |
| VI. Usabilidad y accesibilidad | Pasa | Estados con texto e icono, tablas con `<th scope>`, diálogo nativo `<dialog>`, aviso de solo lectura visible. |
| VII. Arquitectura MVC simple en Laravel | Pasa | Controllers delgados, Form Requests, Services, una Policy; sin capas nuevas. |
| VIII. Specs pequeñas y entrega incremental | Pasa | Dos PR (ver abajo) y datos de demostración. |
| IX. Decisiones de base (ADR-002) | Pasa | Solo Superadmin y Administrador; aprobador del cierre es un interesado activo con evidencia. |
| X. Diseño coherente | Pasa | Tokens de `context/design/design-guidelines.md`, pestañas de fase existentes. |
| XI. Modelo de datos documentado | Pasa | [data-model.md](data-model.md) con embebido, referenciado e índices. |
| XII. Seguridad de base | Pasa | Form Requests, CSRF, sin entradas sin validar. |
| XIII. Entorno reproducible | Pasa | Todo vía `docker compose` desde `src/`. |
| XIV. SDD y flujo de equipo | Pasa | Rama `009-fase-cierre` y carpeta `specs/009-fase-cierre/`. |
| XV. Idioma y conocimiento compartido | Pasa | Documentación e interfaz en español, código en inglés. |

**Post-Design Re-Check**: Sin violaciones. Un cambio mínimo en un archivo compartido (`PhaseApprovalService`, una llamada previa a la aprobación de Cierre) se señala en el PR.

## Project Structure

### Documentation

```text
specs/009-fase-cierre/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   ├── cierre-y-motor.md
│   └── rutas.md
├── checklists/requirements.md
└── tasks.md   (lo genera /speckit-tasks)
```

### Source Code (dentro de `src/`)

```text
app/Models/ClosingReport.php, LessonConsolidation.php
app/Services/Closing/ClosingConditions.php, ClosingReportBuilder.php
app/Services/ClosingReportService.php, LessonConsolidationService.php,
             LessonLibraryService.php, ClosingDeliverableSync.php
app/Exceptions/Closing/ (extienden PlanningException)
app/Policies/ClosingPolicy.php
app/Http/Controllers/ClosingController.php, ClosingReportController.php,
                      ClosingLessonsController.php, LessonLibraryController.php
app/Http/Requests/StoreClosingReportRequest.php
resources/views/projects/closing/ (index, report, lessons, partials) y lessons/library.blade.php
database/migrations/ (índices), database/seeders/ClosingDemoSeeder.php
tests/Feature/Closing/, tests/Unit/Closing/
```

## División en PR

- **PR 1**: condiciones de cierre, informe final, consolidación, sincronización de entregables, aprobación del cierre y estado Cerrado en la interfaz (historias 1 a 4 y 6).
- **PR 2**: biblioteca de lecciones, barrido de solo lectura sobre todas las rutas de escritura, datos de demostración y documentación (historia 5 y cierre de la spec).

## Desviaciones del PR 1

- **Cronograma del informe**: en vez del SPI final (que siempre vale 1 con el trabajo terminado), el estado compara la duración planificada con la real (fin real de las tareas menos inicio) y se evalúa con los umbrales de la spec 008. Ver `research.md`, R4.
- **Calidad del informe**: se informan criterios definidos, incidentes resueltos y abiertos; sin criterios es "Sin datos", con incidentes abiertos es Ámbar.
- **Lecciones en el cierre**: ruta propia `closing.lessons.store` para volver a la pantalla de cierre, en lugar de reutilizar `lessons.store`.
- **Guardado del informe**: formulario en línea en vez de diálogo.
- **Aprobación**: `PhaseApprovalService` sincroniza los entregables de Cierre antes de decidir y acepta la versión enviada solo si era la leída al empezar la petición; la verificación (`closing.index`) también sincroniza al abrirse.
- **Aviso de archivo**: va dentro de `x-project-nav`, así aparece en todas las pantallas del proyecto cerrado.

## Desviaciones del PR 2

- **Demostración**: se añadió el proyecto "Plataforma de becas universitarias" (Activo en Cierre, condiciones cumplidas, sin informe ni consolidación) para poder recorrer el cierre; por eso los proyectos de demostración pasan de 5 a 6. `ClosingDemoSeeder::run()` completa con registros directos el informe y la consolidación de un proyecto Cerrado sembrado antes de esta spec.
- **Solo lectura**: el barrido (`ClosedProjectReadOnlyTest`) recorre todas las rutas de escritura con hijos reales y exige 403; no encontró huecos, así que no hubo que tocar servicios ni policies.
- **Biblioteca**: la búsqueda de texto cubre título, situación, recomendación y nombre del proyecto; el enlace al proyecto de origen solo aparece a quien puede verlo.

