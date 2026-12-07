# Tareas: CMI básico de proyecto y de portafolio

**Entrada**: Documentos de diseño en `specs/005-cmi-basico/` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/`, `quickstart.md`) y `docs/decisions/ADR-005-libreria-graficos-y-salud-cmi.md`.
**Prerrequisitos**: Specs 001 a 004 integradas en `main`; entorno Docker Compose operativo en `src/`.
**Enfoque TDD (Constitución IV)**: En cada historia de usuario, las tareas de test preceden obligatoriamente a las de implementación (rojo, verde, refactorizar).

## Formato: `[ID] [P?] [Story] Descripción`

- **[P]**: Ejecutable en paralelo (archivos distintos, sin dependencia de tareas incompletas).
- **[Story]**: Historia de usuario a la que pertenece (`US1` a `US4`).
- Todas las rutas de código viven dentro de `src/`.

---

## Fase 1: Preparación del entorno y dependencias de gráficos

**Propósito**: Verificar la base existente y configurar `chart.js` y los umbrales predeterminados del CMI.

- [X] T001 Verificar que los 330 tests existentes de las specs 001 a 004 pasan en Docker Compose (`docker compose -f src/compose.yaml exec -T app composer test`)
- [X] T002 [P] Añadir `chart.js` en `src/package.json` y actualizar `src/package-lock.json` mediante `npm install` dentro del contenedor `app` (ADR-005)
- [X] T003 [P] Crear configuración de umbrales predeterminados del CMI (`phase_days_warning`, `phase_days_critical`, `schedule_warning_days`) en `src/config/cmi.php`

---

## Fase 2: Fundacional (bloqueante para todas las historias)

**Propósito**: Enums, DTOs, catálogo de widgets, componentes base de semáforo/bloque e inicialización modular de gráficos Chart.js.

- [X] T004 [P] Crear enum `HealthStatus` (`green`, `amber`, `red`, etiquetas obligatorias, iconos y clases de tokens) según `data-model.md` (`HealthStatus`) en `src/app/Enums/HealthStatus.php`
- [X] T005 [P] Crear DTOs inmutables `HealthAlert` (`HealthAlert.code`, `HealthAlert.severity`, `HealthAlert.message`), `CmiWidgetDefinition` (`CmiWidgetDefinition.id`, `CmiWidgetDefinition.title`, `CmiWidgetDefinition.scope`, `CmiWidgetDefinition.span`, `CmiWidgetDefinition.order`, `CmiWidgetDefinition.component`), `ProjectScorecard` y `PortfolioScorecard` según `data-model.md` en `src/app/Data/HealthAlert.php`, `src/app/Data/CmiWidgetDefinition.php`, `src/app/Data/ProjectScorecard.php` y `src/app/Data/PortfolioScorecard.php`
- [X] T006 [P] Añadir icono `bar-chart` en `src/resources/views/components/icon.blade.php` y crear componentes base `<x-cmi.health-badge>` y `<x-cmi.widget-card>` en `src/resources/views/components/cmi/health-badge.blade.php` y `src/resources/views/components/cmi/widget-card.blade.php`
- [X] T007 [P] Crear inicializador modular de Chart.js con respeto a `prefers-reduced-motion` en `src/resources/js/cmi-charts.js` e importarlo desde `src/resources/js/app.js`

**Checkpoint**: Base compartida del CMI lista; se puede iniciar TDD por historia de usuario.

---

## Fase 3: Historia de usuario 1 y 4 - Evaluación de salud, catálogo de widgets y CMI por proyecto (Prioridad: P1)

**Objetivo**: Calcular con exactitud la fase actual, días en fase, entregables completos/pendientes y semáforo con umbrales por defecto, y presentar el CMI de proyecto en bloques independientes con gráfico y lista de pendientes.

**Prueba independiente**: Ejecutar `ProjectHealthEvaluatorTest`, `ProjectScorecardServiceTest`, `CmiWidgetCatalogTest` y `ProjectScorecardTest` validando cálculos normales, bordes (0 entregables, 0 días, 14/15/29/30 días, rechazo, pausa, vencido, gerente inactivo, cerrado) y renderizado de la vista `/proyectos/{project}/cmi`.

### Tests de la Historia 1 (escribir primero y comprobar que fallan)

- [ ] T008 [P] [US1] Escribir tests unitarios de `ProjectHealthEvaluator` cubriendo días en fase (inicio, avance, retroceso, rechazo, cierre, fecha futura) y umbrales de salud (14/15/29/30 días, fecha fin vencida/próxima, pausa, cancelado, cerrado, gerente desactivado) en `src/tests/Unit/ProjectHealthEvaluatorTest.php`
- [ ] T009 [P] [US1] Escribir tests unitarios de `ProjectScorecardService` (entregables obligatorios/opcionales, división por cero con 0 obligatorios, `canAdvance`, resumen del acta cuando existe o no existe) en `src/tests/Unit/ProjectScorecardServiceTest.php`
- [ ] T010 [P] [US4] Escribir tests unitarios de `CmiWidgetCatalog` (widgets únicos y ordenados para `project` y `portfolio`, anchos válidos 1/2/4) en `src/tests/Unit/CmiWidgetCatalogTest.php`
- [ ] T011 [P] [US1] Escribir tests de integración HTTP del CMI de proyecto (fase, días, entregables, semáforo, reflejo inmediato tras completar un entregable y vista de proyecto cerrado) en `src/tests/Feature/Scorecards/ProjectScorecardTest.php`

### Implementación de la Historia 1

- [ ] T012 [P] [US1] Implementar `ProjectHealthEvaluator` leyendo `config/cmi.php` según `contracts/servicios-y-widgets.md` en `src/app/Services/ProjectHealthEvaluator.php`
- [ ] T013 [P] [US4] Implementar `CmiWidgetCatalog` declarando los bloques de `project` y `portfolio` según `contracts/servicios-y-widgets.md` en `src/app/Services/CmiWidgetCatalog.php`
- [ ] T014 [US1] Implementar `ProjectScorecardService` reutilizando `Project::deliverablesFor()`, `Project::mandatoryFor()`, `Project::missingMandatory()`, `PhaseEngine::canAdvance()` y `ProjectCharterService::forProject()` en `src/app/Services/ProjectScorecardService.php`
- [ ] T015 [P] [US1] Crear los 6 widgets independientes de proyecto (`project-health`, `project-phase`, `project-phase-days`, `project-deliverables-summary`, `project-deliverables-chart`, `project-pending-deliverables`) en `src/resources/views/components/cmi/widgets/`
- [ ] T016 [US1] Implementar `ProjectScorecardController` en `src/app/Http/Controllers/ProjectScorecardController.php`, la vista `src/resources/views/scorecards/project.blade.php` y el enlace en `src/resources/views/components/project-nav.blade.php`

**Checkpoint**: CMI de proyecto completo y validado en verde con Pest.

---

## Fase 4: Historia de usuario 3 - Control de acceso y aislamiento por rol en los CMI (Prioridad: P1)

**Objetivo**: Aplicar Policies explícitas sin `Gate::before` global para garantizar que el Superadmin acceda al CMI del portafolio y al de cualquier proyecto en modo lectura, mientras el Administrador solo accede a "Mis cuadros de mando" y al CMI de sus proyectos asignados (HTTP 403 en el portafolio y en proyectos ajenos).

**Prueba independiente**: Ejecutar `ScorecardPolicyTest`, `ScorecardAuthorizationTest` y `ManagerScorecardsTest`.

### Tests de la Historia 3 (escribir primero y comprobar que fallan)

- [ ] T017 [P] [US3] Escribir tests unitarios de `ScorecardPolicy` (Superadmin activo, gerente propio, gerente ajeno, usuarios inactivos) en `src/tests/Unit/ScorecardPolicyTest.php`
- [ ] T018 [P] [US3] Escribir tests de integración HTTP de autorización y aislamiento (403 a Administrador en `/cmi/portafolio` y en `/proyectos/{ajeno}/cmi`, 200 en proyecto propio, 200 al Superadmin y redirección de invitados/inactivos) en `src/tests/Feature/Scorecards/ScorecardAuthorizationTest.php`
- [ ] T019 [P] [US3] Escribir tests de integración HTTP de la vista de cuadros de mando del gerente (`GET /cmi` muestra solo sus proyectos y estado vacío si no tiene proyectos asignados) en `src/tests/Feature/Scorecards/ManagerScorecardsTest.php`

### Implementación de la Historia 3

- [ ] T020 [US3] Implementar `ScorecardPolicy` delegando `viewProject` en `ProjectPolicy::view` en `src/app/Policies/ScorecardPolicy.php` y registrar sus habilidades explícitas en `src/app/Providers/AppServiceProvider.php`
- [ ] T021 [US3] Implementar `ScorecardController` en `src/app/Http/Controllers/ScorecardController.php` y la vista `src/resources/views/scorecards/manager.blade.php`

**Checkpoint**: Aislamiento y control por rol en todos los CMI verificados al 100 %.

---

## Fase 5: Historia de usuario 2 - CMI consolidado del portafolio para el Superadmin (Prioridad: P1)

**Objetivo**: Entregar al Superadmin el cuadro de mando del portafolio con franja superior de KPIs de salud, proyectos con alertas priorizados, gráficos y tablas de distribución por fase y por gerente, tabla filtrable con acceso al CMI de cada proyecto y navegación desde la barra lateral.

**Prueba independiente**: Ejecutar `PortfolioScorecardServiceTest` y `PortfolioScorecardTest` verificando agregaciones exactas sobre datos reales y sobre los 5 proyectos semilla, filtros válidos e inválidos, estados vacíos y enlaces al detalle de cada proyecto.

### Tests de la Historia 2 (escribir primero y comprobar que fallan)

- [ ] T022 [P] [US2] Escribir tests unitarios de `PortfolioScorecardService` (totales de salud, distribución por las 5 fases, distribución por gerente incluyendo desactivados, priorización de alertas rojo -> ámbar, filtros por salud y fase, portafolio vacío y `forManager`) en `src/tests/Unit/PortfolioScorecardServiceTest.php`
- [ ] T023 [P] [US2] Escribir tests de integración HTTP del CMI del portafolio (datos sembrados de 5 proyectos, distribución por fase y gerente, alertas, filtros válidos e inválidos, estado vacío sin proyectos y enlace al CMI de cada proyecto) en `src/tests/Feature/Scorecards/PortfolioScorecardTest.php`

### Implementación de la Historia 2

- [ ] T024 [US2] Implementar `PortfolioScorecardService` sin consultas N+1 reutilizando `ProjectScorecardService` en `src/app/Services/PortfolioScorecardService.php`
- [ ] T025 [P] [US2] Crear `PortfolioScorecardFilterRequest` validando `salud` y `fase` según `contracts/rutas-y-politicas.md` en `src/app/Http/Requests/PortfolioScorecardFilterRequest.php`
- [ ] T026 [P] [US2] Crear los 5 widgets independientes de portafolio (`portfolio-summary-kpis`, `portfolio-alerts`, `portfolio-by-phase`, `portfolio-by-manager`, `portfolio-projects-table`) en `src/resources/views/components/cmi/widgets/`
- [ ] T027 [US2] Implementar `PortfolioScorecardController` en `src/app/Http/Controllers/PortfolioScorecardController.php`, la vista `src/resources/views/scorecards/portfolio.blade.php`, registrar las rutas de la spec 005 en `src/routes/web.php` y añadir "Cuadro de mando" en `src/resources/views/layouts/app.blade.php`

**Checkpoint**: CMI de proyecto, CMI de portafolio y vista de cuadros de mando del gerente completos y en verde.

---

## Fase 6: Pulido, activos, calidad y validación final

**Propósito**: Compilar activos con Chart.js, validar Pint, Larastan, cobertura ≥ 80 %, quickstart, documentación y convergencia.

- [ ] T028 Compilar activos frontend con `npm run build` dentro del contenedor `app` verificando el bundle de Tailwind y Chart.js
- [ ] T029 Ejecutar Laravel Pint (`composer lint`), Larastan nivel 6 (`composer analyse`), suite completa de Pest (`composer test`) y cobertura (`composer test:coverage`) verificando cobertura ≥ 80 % en Services y Policies nuevos y cero regresiones en specs 001 a 004
- [ ] T030 Validar el flujo de `specs/005-cmi-basico/quickstart.md` contra los 5 proyectos sembrados (`db:seed`)
- [ ] T031 Actualizar `docs/equipo/responsables.md` (estado de la fila 005) y añadir una entrada útil en `docs/lecciones-aprendidas.md` si aplica

---

## Dependencias y orden de ejecución

- **Fase 1 (Preparación)** -> **Fase 2 (Fundacional)** -> **Fases 3, 4 y 5 (Historias P1 y P2)** -> **Fase 6 (Pulido y validación)**.
- Dentro de cada fase: Tests primero (confirmar rojo) -> Implementación -> Confirmar verde -> Commit pequeño.
