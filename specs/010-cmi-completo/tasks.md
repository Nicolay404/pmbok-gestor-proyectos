# Tareas de implementación: CMI completo (Balanced Scorecard)

**Entrada**: Documentos de diseño en `/specs/010-cmi-completo/` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/cmi-completo.md`, `contracts/rutas.md`, `quickstart.md`) y `docs/decisions/ADR-007-exportacion-y-personalizacion-cmi.md`.

**Estado de la Fase 1**: Planificación completa y lista para revisión de PR 1. **Ninguna tarea de implementación se ejecuta en la Fase 1**; todas permanecen pendientes hasta la aprobación del PR 1.

**Pruebas (TDD obligatorio)**: Conforme a la constitución (Principio IV y Principio V), en cada historia de usuario las pruebas unitarias y de integración en Pest se escriben primero y deben fallar antes de implementar el código de producción. Cobertura mínima exigida: >= 80 % en Services y Policies.

## Formato: `- [ ] [ID] [P?] [Historia] Descripción con ruta exacta`

- **[P]**: Ejecutable en paralelo (archivos distintos, sin dependencia directa).
- **[US1..US6]**: Historia de usuario de `spec.md` a la que corresponde la tarea.

---

## Fase 1: Preparación e infraestructura compartida (Fase 2 de ejecución)

**Propósito**: Instalar las dependencias aprobadas en ADR-007 y configurar el catálogo de valores por defecto y los índices de MongoDB.

- [ ] T001 Añadir `barryvdh/laravel-dompdf` (^3.1) y `openspout/openspout` (^4.28) en `src/composer.json` y actualizar `src/composer.lock` vía Docker Compose (ADR-007)
- [ ] T002 [P] Ampliar `src/config/cmi.php` con la definición por defecto de los 13 KPIs del Balanced Scorecard (código, perspectiva, dirección, unidad, fórmula, fuente, meta, umbral verde y umbral ámbar según `spec.md` §Catálogo maestro)
- [ ] T003 [P] Crear migración de índices MongoDB en `src/database/migrations/2026_12_09_000001_create_cmi_completo_indexes.php` para `kpi_settings`, `dashboard_defaults`, `sponsor_satisfactions`, `training_records` y `kpi_snapshots` según `data-model.md` §2

---

## Fase 2: Base de dominio bloqueante (Prerrequisito para todas las historias)

**Propósito**: Enums, DTOs, modelos MongoDB, factories, extensión del catálogo de widgets y ampliación de políticas y Gates necesarios para todas las historias.

- [ ] T004 [P] Crear enums `src/app/Enums/BscPerspective.php` y `src/app/Enums/KpiDirection.php` con etiquetas en español y mapeo de dominios PMBOK 7 según `data-model.md` §5
- [ ] T005 [P] Crear DTOs inmutables en `src/app/Data/KpiMetric.php`, `src/app/Data/BalancedScorecardReport.php`, `src/app/Data/PortfolioRankingRow.php`, `src/app/Data/PortfolioBscReport.php` y `src/app/Data/ResolvedWidget.php` según `data-model.md` §5
- [ ] T006 [P] Crear modelos MongoDB `src/app/Models/KpiSetting.php` (`KpiSetting.code`, `perspective`, `direction`, `target`, `green_threshold`, `amber_threshold`, `updated_by`) y `src/app/Models/DashboardDefault.php` (`DashboardDefault.scope`, `role`, `layout`, `mandatory_widget_ids`, `updated_by`) según `data-model.md` §2.1-§2.2
- [ ] T007 [P] Crear modelos `ProjectScoped` `src/app/Models/SponsorSatisfaction.php` (`SponsorSatisfaction.project_id`, `stakeholder_id`, `stakeholder_name`, `stakeholder_role`, `score`, `evaluated_on`, `context`, `comment`, `recorded_by`), `src/app/Models/TrainingRecord.php` (`TrainingRecord.project_id`, `team_member_id`, `team_member_name`, `topic`, `hours`, `trained_on`, `notes`, `recorded_by`) y `src/app/Models/KpiSnapshot.php` (`KpiSnapshot.project_id`, `cut_off_date`, `note`, `metrics`, `health_score`, `recorded_by`) según `data-model.md` §2.3-§2.5
- [ ] T008 [P] Crear factories de prueba en `src/database/factories/SponsorSatisfactionFactory.php`, `src/database/factories/TrainingRecordFactory.php` y `src/database/factories/KpiSnapshotFactory.php`
- [ ] T009 Extender `src/app/Models/User.php` para soportar el campo opcional embebido `User.dashboard_preferences` según `data-model.md` §3 sin romper pruebas existentes
- [ ] T010 Ampliar `src/app/Services/CmiWidgetCatalog.php` añadiendo los 6 widgets BSC de proyecto y los 3 widgets BSC de portafolio conservando intactos todos los IDs de la spec 005 según `contracts/cmi-completo.md` §2
- [ ] T011 Ampliar `src/app/Policies/ScorecardPolicy.php` y registrar los nuevos Gates (`cmi.configure-kpis`, `cmi.configure-defaults`, `cmi.export-project`, `cmi.export-portfolio`, `cmi.record-measurements`, `cmi.personalize`) en `src/app/Providers/AppServiceProvider.php` según `contracts/rutas.md`

**Punto de control**: Base de dominio lista; las historias de usuario pueden implementarse siguiendo TDD.

---

## Fase 3: Historia de usuario 2 - Configurar metas y umbrales por el Superadmin (Prioridad: P1)

**Objetivo**: Permitir al Superadmin gestionar metas y umbrales de los 13 KPIs y restaurar valores por defecto, con recálculo inmediato de semáforos y auditoría (base para evaluar todos los KPIs en US1 y US3).

**Prueba independiente**: Modificar el umbral verde de `cpi` de `0.95` a `0.98`, verificar que `0.96` pasa de `green` a `amber`, comprobar el rechazo de umbrales invertidos, validar la restauración a valores de fábrica y confirmar registros en `audit_logs`.

### Pruebas TDD para Historia 2

- [ ] T012 [P] [US2] Escribir pruebas unitarias de evaluación de umbrales (ambas direcciones `higher_is_better` y `lower_is_better`, valores frontera exactos, valores `null`, actualización y reset auditado) en `src/tests/Unit/KpiSettingsServiceTest.php`
- [ ] T013 [P] [US2] Escribir pruebas de integración de pantalla y rutas `/configuracion/cmi/indicadores` (acceso Superadmin, rechazo 403 a Administrador, validación de umbrales invertidos, actualización y restablecimiento) en `src/tests/Feature/KpiSettingsConfigurationTest.php`

### Implementación para Historia 2

- [ ] T014 [US2] Implementar `src/app/Services/KpiSettingsService.php` (`all`, `operationalThresholds`, `forCode`, `evaluate`, `updateAll`, `resetDefaults` sobre `KpiSetting` con respaldo en `config/cmi.php` e inyección en `ProjectHealthEvaluator` y auditoría) según `contracts/cmi-completo.md` §1
- [ ] T015 [P] [US2] Crear `src/app/Http/Requests/UpdateKpiSettingsRequest.php` y `src/app/Http/Requests/ResetKpiSettingsRequest.php` validando los 13 códigos BSC, `operational_health` (`phase_days_warning < phase_days_critical`, `schedule_warning_days >= 0`) y la coherencia `green_threshold` frente a `amber_threshold` por dirección según `contracts/rutas.md` §2
- [ ] T016 [US2] Crear controlador delgado `src/app/Http/Controllers/KpiSettingsController.php` (`index`, `update`, `reset`), registrar sus rutas en `src/routes/web.php` y crear la vista `src/resources/views/scorecards/settings/kpis.blade.php` y enlace de navegación en `src/resources/views/layouts/app.blade.php`

**Punto de control**: Metas y umbrales configurables y auditados funcionando con pruebas en verde.

---

## Fase 4: Historia de usuario 1 - CMI completo del proyecto en cuatro perspectivas (Prioridad: P1) 🎯 MVP

**Objetivo**: Mostrar las cuatro perspectivas del Balanced Scorecard con los 13 KPIs reales, sus fórmulas, metas, semáforos y tendencias históricas, además de capturar satisfacción del sponsor (1 a 5), capacitación del equipo y cortes históricos del CMI.

**Prueba independiente**: Abrir `/proyectos/{project}/cmi` en un proyecto completo y verificar coincidencia exacta de los 13 KPIs con Specs 005, 006, 007 y 008, casos sin datos sin división por cero, alta/baja de satisfacción y capacitación, registro de corte histórico y renderizado de gráficos de línea con tablas accesibles.

### Pruebas TDD para Historia 1

- [ ] T017 [P] [US1] Escribir pruebas unitarias con casos numéricos deterministas de los 13 KPIs, reutilización de `EarnedValueService`, cálculo de rotación con `joined_on`/`left_on`, división por cero ("Sin datos"), puntaje compuesto y fusión de tendencias `evm_snapshots` + `kpi_snapshots` en `src/tests/Unit/BalancedScorecardServiceTest.php`
- [ ] T018 [P] [US1] Escribir pruebas de integración del CMI de proyecto (las 4 perspectivas, filtros `corte`/`desde`/`hasta`/`perspectiva`, alta y baja de `SponsorSatisfaction`, alta y baja de `TrainingRecord`, registro de `KpiSnapshot` y auditoría) en `src/tests/Feature/BalancedScorecardProjectTest.php`

### Implementación para Historia 1

- [ ] T019 [P] [US1] Implementar `src/app/Services/SponsorSatisfactionService.php` (`forProject`, `record`, `delete` sobre `SponsorSatisfaction.stakeholder_id`, `score`, `evaluated_on`, `context`, `comment`) y `src/app/Services/TeamTrainingService.php` (`forProject`, `record`, `delete` sobre `TrainingRecord.team_member_id`, `topic`, `hours`, `trained_on`, `notes`) con verificación de proyecto activo y auditoría
- [ ] T020 [US1] Implementar `src/app/Services/BalancedScorecardService.php` (`forProject`, `recordSnapshot`, `snapshotsFor` reutilizando `ProjectScorecardService`, `EarnedValueService`, `DeliveryService`, `IncidentService`, `ExecutionProgress`, `BaselineService`, `ChangeRequestService`, `RiskTrackingService`, `LessonLearnedService` y `KpiSettingsService`) según `research.md` R2-R3 y `contracts/cmi-completo.md` §1
- [ ] T021 [P] [US1] Crear Form Requests `src/app/Http/Requests/ProjectScorecardFilterRequest.php`, `src/app/Http/Requests/StoreSponsorSatisfactionRequest.php`, `src/app/Http/Requests/StoreTeamTrainingRequest.php` y `src/app/Http/Requests/StoreKpiSnapshotRequest.php` según `contracts/rutas.md` §2
- [ ] T022 [US1] Crear controladores delgados `src/app/Http/Controllers/SponsorSatisfactionController.php`, `src/app/Http/Controllers/TeamTrainingController.php`, `src/app/Http/Controllers/KpiSnapshotController.php`, ampliar `src/app/Http/Controllers/ProjectScorecardController.php` y registrar rutas y *bindings* acotados a `project_id` en `src/routes/web.php`
- [ ] T023 [P] [US1] Ampliar `src/resources/js/cmi-charts.js` registrando `LineController`, `LineElement` y `PointElement` de `chart.js` (ADR-005/ADR-007) respetando `prefers-reduced-motion`
- [ ] T024 [US1] Crear componentes Blade `src/resources/views/components/cmi/widgets/bsc-perspective.blade.php`, `src/resources/views/components/cmi/widgets/bsc-trends.blade.php` (con tabla HTML accesible junto a cada gráfico) y `src/resources/views/components/cmi/widgets/bsc-measurements-capture.blade.php`, y ampliar `src/resources/views/scorecards/project.blade.php` con filtros de fecha de corte, rango y perspectiva

**Punto de control**: MVP completo del CMI de proyecto en 4 perspectivas funcionando y validado con pruebas.

---

## Fase 5: Historia de usuario 3 - CMI completo del portafolio (Prioridad: P2)

**Objetivo**: Incorporar en `/cmi/portafolio` el ranking compuesto de salud (0 a 100), el comparativo de presupuesto total planificado frente a ejecutado y el consolidado general de las cuatro perspectivas, con carga en bloque sin N+1 y filtros combinables.

**Prueba independiente**: Con proyectos en distintas fases, presupuestos (línea base congelada, plan abierto y acta) y niveles de salud, verificar ordenación determinista del ranking (`best_first` y `critical_first`), exactitud de sumas presupuestarias y consistencia de filtros `salud`, `fase`, `gerente` y `corte`.

### Pruebas TDD para Historia 3

- [ ] T025 [P] [US3] Escribir pruebas unitarias de puntaje compuesto de salud, desempates del ranking, jerarquía de origen presupuestario (`baseline` -> `plan` -> `charter`), porcentaje de ejecución y consolidado de perspectivas en `src/tests/Unit/PortfolioBscServiceTest.php`
- [ ] T026 [P] [US3] Escribir pruebas de integración de `/cmi/portafolio` (ranking, alternancia de orden, presupuesto total frente a ejecutado, indicadores generales y filtros `salud`, `fase`, `gerente`, `corte`) en `src/tests/Feature/PortfolioBscScorecardTest.php`

### Implementación para Historia 3

- [ ] T027 [US3] Implementar `src/app/Services/PortfolioBscService.php` (`build` reutilizando `PortfolioScorecardService`, `BalancedScorecardService` y consultas agrupadas por `project_id` sin N+1) según `research.md` R4 y `contracts/cmi-completo.md` §1
- [ ] T028 [P] [US3] Ampliar `src/app/Http/Requests/PortfolioScorecardFilterRequest.php` añadiendo validación de `gerente`, `corte`, `orden` (`best_first`, `critical_first`) y `vista` según `contracts/rutas.md` §2
- [ ] T029 [US3] Ampliar `src/app/Http/Controllers/PortfolioScorecardController.php`, crear los componentes Blade `src/resources/views/components/cmi/widgets/portfolio-bsc-overview.blade.php`, `src/resources/views/components/cmi/widgets/portfolio-health-ranking.blade.php` y `src/resources/views/components/cmi/widgets/portfolio-budget-execution.blade.php` (gráfico Chart.js + tabla accesible), y actualizar `src/resources/views/scorecards/portfolio.blade.php`

**Punto de control**: CMI completo del portafolio validado e integrado con los bloques de la spec 005.

---

## Fase 6: Historia de usuario 5 - Personalización por usuario, teclado y diseños por rol (Prioridad: P3, prerrequisito técnico de exportación fiel)

**Objetivo**: Permitir a cada usuario personalizar sus tableros (mostrar/ocultar, reordenar con teclado y puntero, cambiar tamaño 1/2/4, guardar hasta 10 vistas con filtros y restablecer) y permitir al Superadmin definir diseños predeterminados por rol e indicadores obligatorios no ocultables. Se ejecuta antes de la Fase 7 para que la exportación PDF y Excel consuma directamente `DashboardLayoutService::resolve()`.

**Prueba independiente**: Fijar un indicador obligatorio para el rol Administrador desde `/configuracion/cmi/disenos`, personalizar el tablero como Administrador (incluyendo reordenamiento con teclado y guardado de vista con filtros), comprobar que el servidor rechaza ocultar el obligatorio, verificar persistencia entre sesiones y comprobar el restablecimiento al diseño del rol.

### Pruebas TDD para Historia 5

- [ ] T030 [P] [US5] Escribir pruebas unitarias de resolución de diseño (`CmiWidgetCatalog` + `DashboardDefault` + `User.dashboard_preferences`), refuerzo de `mandatory_widget_ids` incluso en vistas guardadas antiguas, límite de 10 vistas, unicidad de nombre y restablecimiento en `src/tests/Unit/DashboardLayoutServiceTest.php`
- [ ] T031 [P] [US5] Escribir pruebas de integración de preferencias de usuario (`/cmi/preferencias/{scope}`, vistas guardadas, restablecimiento) y diseños por rol del Superadmin (`/configuracion/cmi/disenos`, bloqueo de ocultación de obligatorios y rechazo 403 a Administrador) en `src/tests/Feature/DashboardPersonalizationTest.php`

### Implementación para Historia 5

- [ ] T032 [US5] Implementar `src/app/Services/DashboardLayoutService.php` (`resolve`, `saveUserLayout`, `resetUserLayout`, `saveUserView`, `deleteUserView`, `defaultFor`, `saveRoleDefault` sobre `User.dashboard_preferences` y `DashboardDefault`) con auditoría según `data-model.md` §2.2/§3 y `contracts/cmi-completo.md` §1
- [ ] T033 [P] [US5] Crear Form Requests `src/app/Http/Requests/UpdateDashboardPreferenceRequest.php`, `src/app/Http/Requests/StoreSavedDashboardViewRequest.php` y `src/app/Http/Requests/UpdateDashboardDefaultRequest.php` validando IDs del catálogo, tamaños (`1`, `2`, `4`), límite de 10 vistas y protección de `mandatory_widget_ids` según `contracts/rutas.md` §2
- [ ] T034 [US5] Crear controladores delgados `src/app/Http/Controllers/DashboardPreferenceController.php` y `src/app/Http/Controllers/DashboardDefaultController.php`, integrar `DashboardLayoutService::resolve()` en `ProjectScorecardController` y `PortfolioScorecardController`, y registrar rutas en `src/routes/web.php`
- [ ] T035 [P] [US5] Implementar `src/resources/js/cmi-personalization.js` (controles accesibles "Mover antes"/"Mover después" con conservación de foco y región `aria-live="polite"`, cambio de tamaño, visibilidad y arrastre opcional progresivo conforme a WCAG 2.2 criterio 2.5.7) e importarlo en `src/resources/js/app.js`
- [ ] T036 [US5] Crear vistas y parciales `src/resources/views/scorecards/partials/personalization-drawer.blade.php`, `src/resources/views/scorecards/partials/saved-views-bar.blade.php` y `src/resources/views/scorecards/settings/defaults.blade.php`, integrarlos en `project.blade.php`, `portfolio.blade.php` y menú de Configuración en `src/resources/views/layouts/app.blade.php`

**Punto de control**: Personalización completa y accesible por teclado + gobierno de diseños por rol en verde.

---

## Fase 7: Historia de usuario 4 - Exportación a PDF y Excel fiel a la pantalla (Prioridad: P2)

**Objetivo**: Exportar ambos cuadros de mando (proyecto y portafolio) a PDF y a Excel (`.xlsx`) desde la misma fuente de cálculo y resolución de layout que las vistas web, garantizando coincidencia exacta de cifras, filtros, umbrales y bloques visibles, con auditoría de descargas.

**Prueba independiente**: Exportar CMI de proyecto y de portafolio con filtros activos y personalización de bloques en PDF y en `.xlsx`, leer de vuelta el archivo `.xlsx` con `OpenSpout\Reader\XLSX\Reader` y comprobar que las cifras y proyectos coinciden 100 % con los datos visibles en pantalla, además del registro `scorecard.exported` en auditoría.

### Pruebas TDD para Historia 4

- [ ] T037 [P] [US4] Escribir pruebas unitarias de generación PDF (cabeceras, contenido binario `%PDF-`, exclusión de bloques ocultos) y generación `.xlsx` (lectura de hojas y celdas con `OpenSpout`) en `src/tests/Unit/ScorecardExportServiceTest.php`
- [ ] T038 [P] [US4] Escribir pruebas de integración de las 4 rutas de exportación (`/proyectos/{project}/cmi/exportar/{pdf|excel}` y `/cmi/portafolio/exportar/{pdf|excel}`), coincidencia con filtros activos y layout visible, bloqueo 403 a roles no autorizados y auditoría `scorecard.exported` en `src/tests/Feature/ScorecardExportTest.php`

### Implementación para Historia 4

- [ ] T039 [P] [US4] Crear plantillas PDF en HTML/CSS puro (sin imágenes rasterizadas ni `ext-gd`, ADR-007) en `src/resources/views/exports/cmi/project-pdf.blade.php` y `src/resources/views/exports/cmi/portfolio-pdf.blade.php`
- [ ] T040 [US4] Implementar `src/app/Services/ScorecardExportService.php` (`projectPdf`, `projectExcel`, `portfolioPdf`, `portfolioExcel` usando `barryvdh/laravel-dompdf`, `openspout/openspout`, `BalancedScorecardService`, `PortfolioBscService`, `DashboardLayoutService` y `AuditLogger`) según `research.md` R5 y `contracts/cmi-completo.md` §1
- [ ] T041 [US4] Crear controladores delgados `src/app/Http/Controllers/ProjectScorecardExportController.php` y `src/app/Http/Controllers/PortfolioScorecardExportController.php`, registrar rutas en `src/routes/web.php` y añadir botones de descarga PDF y Excel preservando los parámetros query activos en `src/resources/views/scorecards/project.blade.php` y `src/resources/views/scorecards/portfolio.blade.php`

**Punto de control**: Exportación PDF y Excel de proyecto y portafolio validada y 100 % consistente con pantalla.

---

## Fase 8: Historia de usuario 6 - Matriz de seguridad, aislamiento y solo lectura (Prioridad: P3)

**Objetivo**: Verificar exhaustivamente aislamiento por proyecto, permisos por rol, protección de recursos hijos (404 para IDs de otro proyecto), modo solo lectura en proyectos cerrados/cancelados y registro de auditoría en todas las operaciones nuevas.

**Prueba independiente**: Ejecutar la batería completa de matriz de autorización cubriendo Superadmin, Administrador asignado, Administrador ajeno, usuario desactivado, invitado y proyectos cerrados/cancelados.

### Pruebas TDD y verificación de seguridad para Historia 6

- [ ] T042 [US6] Escribir matriz integral de pruebas de seguridad, aislamiento por proyecto, *binding* 404 cruzado (`sponsorSatisfaction` y `trainingRecord` de otro proyecto), modo solo lectura en proyectos cerrados/cancelados y auditoría completa en `src/tests/Feature/ScorecardSecurityAndIsolationTest.php`
- [ ] T043 [US6] Corregir cualquier brecha de autorización, validación o auditoría detectada por `ScorecardSecurityAndIsolationTest.php` en `ScorecardPolicy`, controladores y servicios

**Punto de control**: Seguridad y aislamiento 100 % verificados.

---

## Fase 9: Datos de demostración, pulido y cierre de calidad (Fase 2)

**Propósito**: Poblar datos de demostración idempotentes para exhibir las 4 perspectivas y tendencias, compilar activos, validar accesibilidad, cobertura >= 80 %, Pint, Larastan y ausencia de regresiones.

- [ ] T044 [P] Crear seeder idempotente `src/database/seeders/DemoCmiCompletoSeeder.php` (evaluaciones de satisfacción, sesiones de capacitación, al menos 3 cortes históricos en `kpi_snapshots` para proyectos avanzados y diseños por defecto iniciales) y enlazarlo desde `src/database/seeders/DatabaseSeeder.php`
- [ ] T045 Compilar activos con `docker compose exec app npm run build` y ejecutar la validación manual y automatizada de `specs/010-cmi-completo/quickstart.md`
- [ ] T046 Ejecutar `composer lint`, `composer analyse`, `composer test:coverage` (verificando cobertura >= 80 % en Services y Policies y 0 regresiones en Specs 001 a 009) y pruebas del informe de CI
- [ ] T047 Actualizar `docs/lecciones-aprendidas.md`, la fila `010` de `docs/equipo/responsables.md` (sin alterar filas de otros integrantes) y ejecutar `python3 scripts/spec.py pre-pr --push` para abrir el PR 2 de implementación

---

## Dependencias y orden de ejecución

### Dependencias entre fases

- **Fase 1 (Preparación)** -> **Fase 2 (Base bloqueante)**: deben completarse primero.
- **Fase 3 (US2: Umbrales configurables)** debe completarse antes de **Fase 4 (US1: CMI proyecto)** porque `BalancedScorecardService` consume `KpiSettingsService::evaluate()`.
- **Fase 5 (US3: CMI portafolio)** depende de **Fase 4 (US1)** para reutilizar `BalancedScorecardService` y el puntaje compuesto.
- **Fase 6 (US5: Personalización)** depende de **Fase 2** (`CmiWidgetCatalog` y `User.dashboard_preferences`) y se integra en las vistas de **Fase 4** y **Fase 5**.
- **Fase 7 (US4: Exportación PDF/Excel)** depende de **Fase 4 (US1)**, **Fase 5 (US3)** y **Fase 6 (US5)** para garantizar que PDF y Excel reflejen los mismos filtros y bloques visibles que la pantalla.
- **Fase 8 (US6: Seguridad y aislamiento)** valida de extremo a extremo todas las rutas de Fases 3 a 7.
- **Fase 9 (Demostración y pulido)** cierra la implementación de la Fase 2.

### Estrategia de entrega en dos PR

1. **PR 1 (esta entrega, Fase 1 - solo documentación):** `spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/`, `quickstart.md`, `checklists/`, `tasks.md` y `docs/decisions/ADR-007-exportacion-y-personalizacion-cmi.md`. Espera revisión y aprobación antes de escribir código.
2. **PR 2 (Fase 2 - implementación, tras aprobación del PR 1):** ejecuta T001 a T047 con TDD, cobertura >= 80 %, Pint, Larastan y SonarCloud Quality Gate en verde.
