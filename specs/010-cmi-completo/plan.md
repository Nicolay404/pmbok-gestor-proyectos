# Plan de implementación: CMI completo (Balanced Scorecard)

**Rama**: `010-cmi-completo` | **Fecha**: 2026-12-09 | **Spec**: [`specs/010-cmi-completo/spec.md`](spec.md)
**Entrada**: Especificación funcional en `specs/010-cmi-completo/spec.md` (Fase 1: planificación previa a implementación).

## Resumen

Ampliar los cuadros de mando de proyecto y de portafolio introducidos en la spec 005 hasta el Cuadro de Mando Integral (Balanced Scorecard) completo definido en `prompt.md` §4 y PMBOK 7.ª edición (dominio de Medición): cuatro perspectivas con 13 KPIs (reutilizando sin duplicar los servicios de valor ganado, cambios, riesgos y lecciones de la spec 008, entregas e incidentes de la spec 007 y equipo/cronograma de la spec 006), captura propia de satisfacción del sponsor (1 a 5), capacitación del equipo y cortes históricos consolidados, metas y umbrales editables por el Superadmin, ranking compuesto de salud y ejecución presupuestaria del portafolio, exportación fiel a PDF (`barryvdh/laravel-dompdf`) y Excel (`openspout/openspout`), y personalización accesible de tableros por usuario con diseños predeterminados e indicadores obligatorios por rol (ADR-007).

## Contexto técnico

**Lenguaje / Versión**: PHP 8.4, Laravel 13.x (`laravel/framework` ^13.17)
**Dependencias principales**: `mongodb/laravel-mongodb` ^5.7 (existente), `chart.js` ^4.6.3 vía Vite (existente, ADR-005), más `barryvdh/laravel-dompdf` ^3.1 y `openspout/openspout` ^4.28 propuestas y justificadas en [`docs/decisions/ADR-007-exportacion-y-personalizacion-cmi.md`](../../docs/decisions/ADR-007-exportacion-y-personalizacion-cmi.md)
**Almacenamiento**: MongoDB 8.0; nuevas colecciones `kpi_settings`, `dashboard_defaults`, `sponsor_satisfactions`, `training_records`, `kpi_snapshots` y campo embebido `users.dashboard_preferences` (ver [`data-model.md`](data-model.md))
**Pruebas**: Pest 4 / PHPUnit 12 con cobertura PCOV (`composer test:coverage`), objetivo >= 80 % en Services y Policies, TDD estricto
**Plataforma destino**: Contenedor Docker `php:8.4-cli` (`src/compose.yaml`, `src/docker/app/Dockerfile`) sin requerir nuevas extensiones del sistema (`ext-zip` y `ext-xml` ya disponibles, PDF sin dependencia de `ext-gd`)
**Tipo de proyecto**: Aplicación web Laravel MVC con Blade + Tailwind CSS v4 + JavaScript ligero compilado con Vite
**Objetivos de rendimiento**: Carga consolidada del portafolio en bloque por colección (sin consultas N+1) y generación de exportaciones PDF/Excel en < 3 s para portafolios académicos de decenas de proyectos
**Restricciones**: Interfaz 100 % en español, accesibilidad WCAG 2.2 nivel AA (incluyendo criterio 2.5.7 con reordenamiento por teclado), aislamiento estricto por proyecto, sin modificar código ni contratos internos de las specs 005, 006, 007, 008 ni 009 salvo extensiones compatibles hacia atrás en el catálogo de widgets y controladores/políticas de CMI
**Alcance / Escala**: 13 KPIs en 4 perspectivas, 2 alcances de tablero (`project` y `portfolio`), 2 roles (`superadmin` y `manager`), hasta 10 vistas guardadas por usuario y alcance

## Verificación contra la constitución

*Verificación obligatoria antes de diseñar e implementar (`.specify/memory/constitution.md` v1.0.1).*

| Principio | Cumplimiento | Evidencia en este plan |
|---|---|---|
| **I. PMBOK 7.ª edición** | Cumple | Los 13 KPIs se mapean a los dominios de desempeño de PMBOK 7 (Medición, Entrega, Interesados, Planificación, Trabajo del proyecto, Incertidumbre y Equipo) sin usar procesos de la 6.ª edición. |
| **II. Mínimo privilegio y aislamiento** | Cumple | `ScorecardPolicy` extendida con habilidades explícitas por acción y alcance; `sponsor_satisfactions`, `training_records` y `kpi_snapshots` implementan `ProjectScoped` con *route model binding* acotado a `project_id`; proyectos cerrados/cancelados en modo solo lectura. |
| **III. Flujo estricto por fases** | Cumple | No altera ni omite transiciones de fase ni entregables del motor de fases (`PhaseEngine`); los proyectos en fases tempranas muestran "Sin datos" en KPIs EVM sin bloquear el flujo. |
| **IV. SDD y TDD** | Cumple | Ciclo completo (`specify` -> `clarify` -> `plan` -> `checklist` -> `tasks` -> `analyze`) en PR 1 de solo documentación; `tasks.md` ordena pruebas antes de implementación en cada fase. |
| **V. Calidad automatizada** | Cumple | Planificada validación con Pint, Larastan, Pest + cobertura >= 80 % en Services y Policies y SonarCloud en la Fase 2. |
| **VI. Observabilidad** | Cumple | No introduce procesos paralelos ni bloquea la instrumentación de la spec 011; consultas agrupadas en bloque evitan degradación de latencia p95. |
| **VII. Simplicidad y stack aprobado** | Cumple (con ADR-007) | Mantiene Laravel 13 MVC + Blade + Tailwind + `chart.js` + MongoDB; los únicos dos paquetes nuevos (`barryvdh/laravel-dompdf` y `openspout/openspout`) son indispensables para PDF/Excel y están justificados en ADR-007 sin añadir capas ni dependencias del sistema. |
| **VIII. Colaboración y alcance por spec** | Cumple | Solo toca la rama `010-cmi-completo` y su carpeta `specs/010-cmi-completo/`; no modifica specs ajenas ni duplica lógica de 005/008; archivos compartidos mínimos (`routes/web.php`, `layouts/app.blade.php`, `User.php`, `composer.json`) documentados de antemano. |
| **IX. Diseño, UX y WCAG 2.2 AA** | Cumple | Sigue `context/design/design-guidelines.md` §6 (tokens morados, semáforos con texto + icono + color, cuadrícula de 1/2/4 columnas, tablas accesibles junto a cada gráfico, reordenamiento con teclado y `aria-live`). |
| **X. Idioma y redacción** | Cumple | Interfaz, mensajes de validación, exportaciones y documentación en español; código, clases, rutas internas y migraciones en inglés; sin guiones largos. |
| **XI. Gestión de datos MongoDB** | Cumple | `data-model.md` documenta cada decisión embebida vs. referenciada y todos los índices con migración idempotente. |
| **XII. Seguridad y auditoría** | Cumple | Toda escritura de umbrales, diseños por rol, satisfacción, capacitación, cortes, preferencias y exportaciones se registra en `AuditLogger` con validación por `FormRequest`. |

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/010-cmi-completo/
├── spec.md                      # Especificación funcional y aclaraciones (Fase 1)
├── plan.md                      # Este plan técnico (Fase 1)
├── research.md                  # Investigación, fórmulas, tendencias y exportación (Fase 1)
├── data-model.md                # Colecciones MongoDB, índices, embebido y DTOs (Fase 1)
├── quickstart.md                # Escenarios de verificación end-to-end (Fase 1)
├── checklists/
│   └── requirements.md          # Checklist de calidad de especificación (Fase 1)
├── contracts/
│   ├── cmi-completo.md          # Contrato de servicios y catálogo ampliado de widgets (Fase 1)
│   └── rutas.md                 # Contrato de rutas HTTP, Form Requests y políticas (Fase 1)
└── tasks.md                     # Plan de tareas TDD ordenado por historia (Fase 1)

docs/decisions/
└── ADR-007-exportacion-y-personalizacion-cmi.md  # ADR propuesto para PDF, Excel y persistencia
```

### Código fuente (Fase 2, estrictamente dentro de `src/`)

```text
src/
├── composer.json                                        # Añadir barryvdh/laravel-dompdf y openspout/openspout (Fase 2)
├── config/
│   └── cmi.php                                          # Ampliar con catálogo de valores por defecto de los 13 KPIs
├── database/
│   ├── migrations/
│   │   └── 2026_12_09_000001_create_cmi_completo_indexes.php
│   ├── factories/
│   │   ├── SponsorSatisfactionFactory.php
│   │   ├── TrainingRecordFactory.php
│   │   └── KpiSnapshotFactory.php
│   └── seeders/
│       └── DemoCmiCompletoSeeder.php                    # Idempotente: satisfacción, capacitación, cortes históricos y defaults
├── app/
│   ├── Enums/
│   │   ├── BscPerspective.php
│   │   └── KpiDirection.php
│   ├── Data/
│   │   ├── KpiMetric.php
│   │   ├── BalancedScorecardReport.php
│   │   ├── PortfolioRankingRow.php
│   │   ├── PortfolioBscReport.php
│   │   └── ResolvedWidget.php
│   ├── Models/
│   │   ├── User.php                                     # Añadir campo opcional embebido dashboard_preferences
│   │   ├── KpiSetting.php
│   │   ├── DashboardDefault.php
│   │   ├── SponsorSatisfaction.php
│   │   ├── TrainingRecord.php
│   │   └── KpiSnapshot.php
│   ├── Policies/
│   │   └── ScorecardPolicy.php                          # Ampliar con habilidades de configuración, captura, personalización y exportación
│   ├── Providers/
│   │   └── AppServiceProvider.php                       # Registrar nuevos Gates cmi.*
│   ├── Services/
│   │   ├── CmiWidgetCatalog.php                         # Ampliar con widgets BSC de proyecto y portafolio (sin romper IDs 005)
│   │   ├── KpiSettingsService.php
│   │   ├── SponsorSatisfactionService.php
│   │   ├── TeamTrainingService.php
│   │   ├── BalancedScorecardService.php
│   │   ├── PortfolioBscService.php
│   │   ├── DashboardLayoutService.php
│   │   └── ScorecardExportService.php
│   └── Http/
│       ├── Controllers/
│       │   ├── ProjectScorecardController.php           # Ampliar para servir BalancedScorecardReport y layout resuelto
│       │   ├── PortfolioScorecardController.php         # Ampliar para servir PortfolioBscReport y layout resuelto
│       │   ├── ProjectScorecardExportController.php
│       │   ├── PortfolioScorecardExportController.php
│       │   ├── SponsorSatisfactionController.php
│       │   ├── TeamTrainingController.php
│       │   ├── KpiSnapshotController.php
│       │   ├── DashboardPreferenceController.php
│       │   ├── KpiSettingsController.php
│       │   └── DashboardDefaultController.php
│       └── Requests/
│           ├── ProjectScorecardFilterRequest.php
│           ├── PortfolioScorecardFilterRequest.php      # Ampliar con gerente, corte, orden y vista
│           ├── StoreSponsorSatisfactionRequest.php
│           ├── StoreTeamTrainingRequest.php
│           ├── StoreKpiSnapshotRequest.php
│           ├── UpdateKpiSettingsRequest.php
│           ├── ResetKpiSettingsRequest.php
│           ├── UpdateDashboardPreferenceRequest.php
│           ├── StoreSavedDashboardViewRequest.php
│           └── UpdateDashboardDefaultRequest.php
├── routes/
│   └── web.php                                          # Registrar rutas de contratos/rutas.md y bindings acotados por proyecto
├── resources/
│   ├── js/
│   │   ├── app.js                                       # Importar cmi-personalization.js
│   │   ├── cmi-charts.js                                # Registrar LineController, LineElement, PointElement (ADR-005)
│   │   └── cmi-personalization.js                       # Reordenamiento por teclado/puntero, tamaño, visibilidad y aria-live
│   └── views/
│       ├── layouts/app.blade.php                        # Enlaces de Configuración CMI para Superadmin
│       ├── scorecards/
│       │   ├── project.blade.php                        # Ampliar con filtros, barra de vistas/exportación y panel de personalización
│       │   ├── portfolio.blade.php                      # Ampliar con filtros, barra de vistas/exportación y panel de personalización
│       │   ├── settings/
│       │   │   ├── kpis.blade.php
│       │   │   └── defaults.blade.php
│       │   └── partials/
│       │       ├── personalization-drawer.blade.php
│       │       └── saved-views-bar.blade.php
│       ├── components/cmi/widgets/
│       │   ├── bsc-perspective.blade.php
│       │   ├── bsc-trends.blade.php
│       │   ├── bsc-measurements-capture.blade.php
│       │   ├── portfolio-bsc-overview.blade.php
│       │   ├── portfolio-health-ranking.blade.php
│       │   └── portfolio-budget-execution.blade.php
│       └── exports/cmi/
│           ├── project-pdf.blade.php
│           └── portfolio-pdf.blade.php
└── tests/
    ├── Unit/
    │   ├── KpiSettingsServiceTest.php
    │   ├── BalancedScorecardServiceTest.php
    │   ├── PortfolioBscServiceTest.php
    │   ├── DashboardLayoutServiceTest.php
    │   └── ScorecardExportServiceTest.php
    └── Feature/
        ├── BalancedScorecardProjectTest.php
        ├── KpiSettingsConfigurationTest.php
        ├── PortfolioBscScorecardTest.php
        ├── ScorecardExportTest.php
        ├── DashboardPersonalizationTest.php
        └── ScorecardSecurityAndIsolationTest.php
```

**Decisión de estructura**: se mantiene intacta la arquitectura monolítica MVC de Laravel en `src/` (ADR-003). Los nuevos archivos se agrupan en los directorios estándar (`Models`, `Services`, `Policies`, `Http/Controllers`, `Http/Requests`, `Data`, `Enums`, `resources/views`, `tests`) minimizando al máximo los cambios en archivos compartidos (`routes/web.php`, `AppServiceProvider.php`, `User.php`, `layouts/app.blade.php`, `composer.json`).

## Seguimiento de complejidad

| Desviación / Adición | Por qué es necesaria | Alternativa más simple descartada y motivo |
|---|---|---|
| Añadir `barryvdh/laravel-dompdf` (^3.1) en `src/composer.json` (ADR-007) | El enunciado y el roadmap exigen exportación de ambos cuadros de mando a PDF descargable y reproducible | Impresión CSS del navegador (`window.print()`) no entrega archivo PDF validable por el servidor ni auditable ni consistente entre navegadores |
| Añadir `openspout/openspout` (^4.28) en `src/composer.json` (ADR-007) | El enunciado y el roadmap exigen exportación a Excel (`.xlsx`) multi-hoja fiel a pantalla | CSV plano no soporta múltiples hojas ni tipos numéricos de Excel; `maatwebsite/excel` presenta restricciones de versión con Laravel 13 |
| Colecciones `sponsor_satisfactions`, `training_records` y `kpi_snapshots` | Cubrir la captura de satisfacción del sponsor (ausente en Spec 007), capacitación del equipo (asignada a Spec 010 en ADR-002 D2) y serie histórica de los 13 KPIs sin modificar colecciones de specs ya integradas | Alterar `delivery_items` (Spec 007) o `team_members` (Spec 006) violaría el límite de alcance por spec y generaría riesgo de regresión en trabajo ajeno |
