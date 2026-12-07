# Plan de implementación: CMI básico de proyecto y de portafolio

**Rama**: `005-cmi-basico` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: Especificación en `specs/005-cmi-basico/spec.md`, investigación en [research.md](research.md), modelo de datos en [data-model.md](data-model.md), contratos en `contracts/` y [ADR-005](../../docs/decisions/ADR-005-libreria-graficos-y-salud-cmi.md).

## Resumen

Implementar el CMI básico de proyecto y el CMI básico del portafolio cerrando el MVP (iteración 1): evaluación determinista de salud y tiempo en fase con umbrales predeterminados (`config/cmi.php`), servicios de indicadores de proyecto y portafolio construidos sobre los datos reales de las specs 002 a 004 sin duplicar lógica ni crear colecciones nuevas, autorización estricta por rol y proyecto (`ScorecardPolicy` sobre `ProjectPolicy`), arquitectura modular de bloques independientes declarados en `CmiWidgetCatalog` (preparada para la spec 010) y vistas Blade + Tailwind + `chart.js` accesibles conforme a WCAG 2.2 AA.

## Contexto técnico

**Lenguaje/versión**: PHP 8.4; Node.js 22 LTS (Vite + Tailwind CSS 4 + `chart.js`).

**Dependencias principales**: Laravel 13.x, `mongodb/laravel-mongodb` ^5.7, Tailwind CSS 4, `chart.js` ^4.4 (aprobada en el enunciado §6 y delegada a la spec 005 en `specs/001-base-y-ci/research.md`, documentada en `ADR-005`). Desarrollo: Pest 4, Larastan 3 nivel 6, Laravel Pint.

**Almacenamiento**: MongoDB 8.0 en modo solo lectura sobre `projects`, `users`, `project_statuses` y `project_charters` usando los índices ya creados (ver [data-model.md](data-model.md)).

**Pruebas**: Pest (unitarias para cálculos/umbrales/catálogo/Policy y feature HTTP para aislamiento por rol, filtros y vistas), escritas primero (TDD) con cobertura ≥ 80 % en Services y Policies.

**Plataforma**: Docker Compose (`src/compose.yaml`) y GitHub Actions (`ubuntu-latest`).

**Tipo de proyecto**: Aplicación web monolítica MVC renderizada en servidor con Blade y mejora progresiva para gráficos.

**Objetivos de rendimiento**: Carga del CMI de portafolio y de proyecto en menos de 2 s con los datos de demostración; sin consultas N+1 al resolver gerentes y estados.

**Restricciones**: Sin características de la spec 010 (sin personalización interactiva, sin exportación PDF/Excel, sin 4 perspectivas completas ni EVM); sin `Gate::before` global; WCAG 2.2 AA con equivalentes tabulares/textuales junto a cada gráfico.

## Constitution Check

*Puerta verificada antes de la fase 0 y revalidada después de la fase 1.*

| Principio | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. PMBOK 7 | Aplica el dominio de Medición mostrando fase actual, permanencia en fase, entregables pendientes con su dominio PMBOK y alertas accionables. | Cumple |
| II. Aislamiento por proyecto | `ScorecardPolicy` restringe `/cmi/portafolio` al Superadmin y delega `/proyectos/{project}/cmi` en `ProjectPolicy::view`; tests cubren acceso permitido y denegado incluido gerente sobre proyecto ajeno. | Cumple |
| III. Trazabilidad | El CMI es de solo consulta (no muta proyectos ni líneas base); refleja de inmediato el historial real de fases y entregables. | Cumple |
| IV. Test-first | En `tasks.md`, cada historia escribe primero tests unitarios y de integración (rojo -> verde -> refactorizar) incluyendo casos numéricos límite; cobertura ≥ 80 %. | Cumple |
| V. Calidad continua | Pint, Larastan nivel 6, Pest con cobertura y Quality Gate en el PR. | Cumple |
| VI. Usabilidad y accesibilidad | Interfaz en español, WCAG 2.2 AA, semáforo con texto e icono, foco visible, tablas responsivas con `role="region"` y equivalentes accesibles para cada gráfico Chart.js. | Cumple |
| VII. MVC simple | Controllers delgados, `PortfolioScorecardFilterRequest` para validación, `ScorecardPolicy` para autorización y Services dedicados (`ProjectHealthEvaluator`, `ProjectScorecardService`, `PortfolioScorecardService`, `CmiWidgetCatalog`). Solo se añade `chart.js` (prevista por el stack aprobado y `ADR-005`). | Cumple |
| VIII. Specs pequeñas | Un PR acotado estrictamente al CMI básico (spec 005), demostrable sobre los 5 proyectos ya sembrados. | Cumple |
| IX. ADR-002 | Respeta los dos roles únicos (Superadmin y Administrador) y versiones fijadas. | Cumple |
| X. Diseño coherente | Usa exclusivamente los tokens de `src/resources/css/app.css` y `design-guidelines.md`; construye el CMI como cuadrícula de widgets desde la spec 005. | Cumple |
| XI. Modelo de datos | `data-model.md` documenta las colecciones e índices reutilizados y justifica no crear colecciones duplicadas. | Cumple |
| XII. Seguridad de base | Validación con Form Request en filtros, escape seguro de datos en Blade, sin rutas sin autorización. | Cumple |
| XIII. Entorno reproducible | Todo corre vía `docker compose` desde `src/`. | Cumple |
| XIV. SDD y flujo de equipo | Rama `005-cmi-basico` desde `main` actualizado; ciclo completo con `analyze` y `converge`. | Cumple |
| XV. Idioma | Documentación e interfaz en español sin guion largo; código y clases en inglés. | Cumple |

**Resultado**: Sin violaciones.

## Arquitectura

```mermaid
flowchart LR
  subgraph Web["Capa HTTP (Laravel MVC)"]
    R["routes/web.php<br/>/cmi, /cmi/portafolio, /proyectos/{p}/cmi"] --> P["ScorecardPolicy<br/>+ ProjectPolicy"]
    P --> C["Controllers delgados<br/>ScorecardController,<br/>PortfolioScorecardController,<br/>ProjectScorecardController"]
    C --> FR["PortfolioScorecardFilterRequest"]
  end
  subgraph Logic["Services y Catálogo (CMI)"]
    PSS["ProjectScorecardService"]
    PFSS["PortfolioScorecardService"]
    PHE["ProjectHealthEvaluator<br/>(config/cmi.php)"]
    CAT["CmiWidgetCatalog"]
  end
  subgraph Existing["Servicios existentes (003 y 004)"]
    PE["PhaseEngine::canAdvance"]
    PCS["ProjectCharterService::forProject"]
  end
  subgraph Data["MongoDB 8.0 (solo lectura)"]
    DB[("projects, users,<br/>project_statuses, project_charters")]
  end
  C --> PSS & PFSS & CAT
  PFSS --> PSS
  PSS --> PHE & PE & PCS
  PFSS & PSS --> DB
```

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/005-cmi-basico/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── checklists/
│   └── requirements.md
├── contracts/
│   ├── rutas-y-politicas.md
│   └── servicios-y-widgets.md
└── tasks.md
```

### Código fuente (dentro de `src/`)

```text
src/
├── config/
│   └── cmi.php
├── app/
│   ├── Data/
│   │   ├── CmiWidgetDefinition.php
│   │   ├── HealthAlert.php
│   │   ├── PortfolioScorecard.php
│   │   └── ProjectScorecard.php
│   ├── Enums/
│   │   └── HealthStatus.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── PortfolioScorecardController.php
│   │   │   ├── ProjectScorecardController.php
│   │   │   └── ScorecardController.php
│   │   └── Requests/
│   │       └── PortfolioScorecardFilterRequest.php
│   ├── Policies/
│   │   └── ScorecardPolicy.php
│   └── Services/
│       ├── CmiWidgetCatalog.php
│       ├── PortfolioScorecardService.php
│       ├── ProjectHealthEvaluator.php
│       └── ProjectScorecardService.php
├── resources/
│   ├── js/
│   │   ├── app.js                         # importa cmi-charts.js
│   │   └── cmi-charts.js                  # inicialización modular de Chart.js
│   └── views/
│       ├── components/
│       │   └── cmi/
│       │       ├── health-badge.blade.php
│       │       ├── widget-card.blade.php
│       │       └── widgets/
│       │           ├── portfolio-alerts.blade.php
│       │           ├── portfolio-by-manager.blade.php
│       │           ├── portfolio-by-phase.blade.php
│       │           ├── portfolio-projects-table.blade.php
│       │           ├── portfolio-summary-kpis.blade.php
│       │           ├── project-deliverables-chart.blade.php
│       │           ├── project-deliverables-summary.blade.php
│       │           ├── project-health.blade.php
│       │           ├── project-pending-deliverables.blade.php
│       │           ├── project-phase.blade.php
│       │           └── project-phase-days.blade.php
│       └── scorecards/
│           ├── manager.blade.php
│           ├── portfolio.blade.php
│           └── project.blade.php
├── routes/
│   └── web.php                            # rutas de Spec 005
└── tests/
    ├── Unit/
    │   ├── CmiWidgetCatalogTest.php
    │   ├── PortfolioScorecardServiceTest.php
    │   ├── ProjectHealthEvaluatorTest.php
    │   ├── ProjectScorecardServiceTest.php
    │   └── ScorecardPolicyTest.php
    └── Feature/
        └── Scorecards/
            ├── ManagerScorecardsTest.php
            ├── PortfolioScorecardTest.php
            ├── ProjectScorecardTest.php
            └── ScorecardAuthorizationTest.php
```

## Cambios en archivos compartidos

Cambios mínimos y avisados en el PR:
- `src/package.json` y `src/package-lock.json`: adición de `chart.js` (ADR-005).
- `src/resources/js/app.js`: importación de `./cmi-charts`.
- `src/resources/views/components/icon.blade.php`: añadir icono `bar-chart` para el menú del CMI.
- `src/resources/views/layouts/app.blade.php`: enlace "Cuadro de mando" en la barra lateral.
- `src/resources/views/components/project-nav.blade.php`: pestaña "Cuadro de mando" en la navegación interna del proyecto.
- `src/routes/web.php`: bloque de rutas de la spec 005 (`/cmi`, `/cmi/portafolio`, `/proyectos/{project}/cmi`).
- `src/app/Providers/AppServiceProvider.php`: registro de habilidades de `ScorecardPolicy` (`cmi.view-index`, `cmi.view-portfolio`, `cmi.view-project` o Gate explícito sin `Gate::before`).
- `docs/equipo/responsables.md` y `docs/lecciones-aprendidas.md`: actualización de estado de la fila 005 y lección aprendida si aplica.

## Riesgos y mitigaciones

| Riesgo | Mitigación |
|---|---|
| Divergencia entre el CMI y el motor de fases | Reutilizar `Project::mandatoryFor()`, `Project::missingMandatory()`, `PhaseEngine::canAdvance()` y `ProjectCharterService::forProject()` directamente, sin duplicar reglas. |
| Consultas N+1 en el CMI del portafolio | Cargar en bloque todos los proyectos, usuarios gerentes, estados de catálogo y actas en un máximo de 4 consultas totales. |
| Gráficos inaccesibles en `<canvas>` | Cada gráfico Chart.js incluye `role="img"`, `aria-label` con resumen y una tabla HTML visible o estructurada con los mismos datos exactos. |
| Invasión del alcance de la spec 010 | Limitar la UI al diseño fijo del catálogo de widgets básicos, sin controles de personalización, exportación ni métricas de EVM. |

## Complexity Tracking

Sin violaciones a la constitución que justificar (`chart.js` está dentro del stack aprobado en `AGENTS.md` §3 y documentada en `ADR-005`).
