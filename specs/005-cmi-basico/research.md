# Investigación técnica: CMI básico de proyecto y de portafolio

**Spec**: `specs/005-cmi-basico/spec.md` | **Fecha**: 2026-12-07

## R1. Librería de gráficos en JavaScript (`chart.js`)

- **Decisión**: Instalar `chart.js` (^4.4) en `src/package.json` y crear un módulo dedicado `src/resources/js/cmi-charts.js` importado desde `src/resources/js/app.js`, registrando únicamente los módulos necesarios (barras, dona, escalas, tooltip y leyenda).
- **Justificación**: Cumple el enunciado §6, la constitución y `specs/001-base-y-ci/research.md` ("La librería de gráficos del CMI se elige en la spec 005"). Se empaqueta con Vite (sin CDN externos), respeta `prefers-reduced-motion` desactivando animaciones cuando el usuario lo solicita y utiliza exclusivamente la paleta de tokens de `context/design/design-guidelines.md`. Los datos se inyectan de forma segura mediante JSON en un `<script type="application/json">` o atributo `data-chart` escapado por Blade, y cada gráfico incluye su equivalente tabular/textual accesible para lectores de pantalla y entornos sin JavaScript.
- **Alternativas consideradas**: ECharts (paquete demasiado pesado para 3 gráficos básicos), SVG manual sin librería (incumple la exigencia de librería JS de gráficos del enunciado §6).

## R2. Cálculo exacto de días en la fase actual

- **Decisión**: Calcular `daysInCurrentPhase` dentro de `App\Services\ProjectScorecardService` (o helper dedicado `App\Services\PhaseDurationCalculator` / método en `ProjectHealthEvaluator`) inspeccionando el arreglo embebido `phase_transitions` del proyecto:
  1. Recorrer `phase_transitions` desde el último elemento hacia atrás buscando la primera transición cuyo `to_phase === $project->current_phase->value` y cuyo `type` sea `advance` o `retreat` (los `rejection` no cambian de fase ni reinician el reloj).
  2. Usar `Project::toCarbon($transition['recorded_at'])` como fecha de ingreso a la fase; si no existe transición de ingreso (proyecto recién creado en Inicio), usar `$project->created_at` (o `$project->planned_start` como respaldo).
  3. Determinar la fecha de corte (`referenceDate`): si el proyecto está `Closed`, usar `recorded_at` de la transición de cierre (`from_phase === 'closing'`, `type === 'advance'`, respaldo `updated_at`); si está `Cancelled`, usar `updated_at`; en otro caso usar `now()` (inyectable para tests deterministas).
  4. Retornar `max(0, (int) $enteredAt->copy()->startOfDay()->diffInDays($referenceDate->copy()->startOfDay()))`.
- **Justificación**: Reutiliza exactamente el historial atómico embebido de la spec 003 (ADR-004) sin añadir columnas ni duplicar escrituras en `PhaseEngine`. Al inyectar opcionalmente `$asOf` (`?CarbonInterface`) en el servicio, todas las pruebas de bordes (0, 14, 15, 29, 30 días) son 100 % deterministas.

## R3. Reglas y umbrales por defecto del semáforo de salud

- **Decisión**: Crear el enum `App\Enums\HealthStatus` (`green`, `amber`, `red` con etiquetas obligatorias "En curso", "En riesgo", "Crítico", iconos `check-circle`, `alert-triangle`, `x-circle` y clases Tailwind de los tokens `--color-salud-*`) y el servicio `App\Services\ProjectHealthEvaluator` leyendo los umbrales desde `src/config/cmi.php`:
  - `phase_days_warning = 15`
  - `phase_days_critical = 30`
  - `schedule_warning_days = 7`
  - Reglas de severidad:
    - Si `status === Closed`: `Green` sin alertas (proyecto culminado formalmente).
    - Condiciones **Rojo (`Red`)**:
      1. `status === Cancelled` ("Proyecto cancelado").
      2. `status === Active` y el gerente asignado está inactivo o no existe ("El gerente asignado está desactivado o no existe").
      3. `status === Active` y `planned_end` ya venció respecto a hoy ("La fecha fin planificada venció el DD/MM/AAAA").
      4. `status === Active`, `daysInPhase >= 30` y existen entregables obligatorios pendientes ("Lleva N días en la fase X con M entregables obligatorios pendientes").
    - Condiciones **Ámbar (`Amber`)**:
      1. `status === Paused` ("Proyecto en pausa").
      2. `status === Active`, `daysInPhase >= 15` (y `< 30`) y existen entregables obligatorios pendientes ("Lleva N días en la fase X con M entregables obligatorios pendientes").
      3. `status === Active`, `planned_end` vence en los próximos 7 días (incluyendo hoy) ("Faltan N días para la fecha fin planificada").
      4. `status === Active` y la última transición registrada para la fase actual es un rechazo (`rejection`) sin avance posterior ("Última solicitud de paso en esta fase fue rechazada").
    - Si hay al menos una alerta roja -> `Red`; si no hay rojas pero hay al menos una ámbar -> `Amber`; en caso contrario -> `Green`.
- **Justificación**: Cumple el dominio de Medición del PMBOK 7 (señales accionables con explicación, no estados opacos), cubre todos los estados reales existentes tras la spec 004, y deja la estructura lista para que la spec 010 incorpore CPI/SPI y umbrales editables.

## R4. Arquitectura de widgets (preparación para la spec 010)

- **Decisión**: Crear `App\Data\CmiWidgetDefinition` y `App\Services\CmiWidgetCatalog` declarando los widgets de proyecto (`project`) y portafolio (`portfolio`) con `id`, `title`, `scope`, `span` (`1`, `2` o `4`), `order` y `component`. Cada widget se renderiza mediante un componente Blade independiente envuelto por `<x-cmi.widget-card>`.
- **Justificación**: Cumple `context/design/design-guidelines.md` §6 y la constitución (principio X) sin adelantar la personalización interactiva que pertenece a la spec 010.

## R5. Autorización y rutas de los CMI

- **Decisión**: Crear `App\Policies\ScorecardPolicy` con `viewIndex(User)`, `viewPortfolio(User)` y `viewProject(User, Project)` (delegando `viewProject` en `ProjectPolicy::view`). Registrar explícitamente las habilidades mediante `Gate::define` o Policy en `AppServiceProvider` sin ningún `Gate::before` global:
  - `GET /cmi` (`scorecards.index`): Superadmin redirige a `/cmi/portafolio`; Administrador muestra "Mis cuadros de mando" con solo sus proyectos asignados.
  - `GET /cmi/portafolio` (`scorecards.portfolio`): exclusivo de Superadmin; cualquier Administrador recibe HTTP 403 con `errors/403.blade.php`.
  - `GET /proyectos/{project}/cmi` (`projects.scorecard`): permitido para Superadmin (lectura) y gerente asignado; cualquier gerente ajeno recibe HTTP 403.
- **Justificación**: Respeta el principio II (aislamiento por proyecto y mínimo privilegio), reutiliza `ProjectPolicy` sin duplicar lógica y ofrece navegación clara en español para ambos roles.

## R6. Reutilización de servicios existentes sin colecciones nuevas

- **Decisión**: `ProjectScorecardService` reutiliza `Project::deliverablesFor()`, `Project::mandatoryFor()`, `Project::missingMandatory()`, `PhaseEngine::canAdvance()`, `ProjectCharterService::forProject()` y el catálogo `ProjectStatusSetting`. `PortfolioScorecardService` consulta `projects` y `users` en una sola carga eficiente (evitando consultas N+1) y delega cada proyecto en `ProjectScorecardService`.
- **Justificación**: Garantiza 0 % de divergencia entre los CMI y los registros reales, cumple ADR-004 y evita colecciones redundantes.

## R7. Integración visual en la interfaz existente

- **Decisión**:
  - Añadir el enlace "Cuadro de mando" en `src/resources/views/layouts/app.blade.php` (usando un nuevo icono `bar-chart` en `x-icon`).
  - Añadir la pestaña "Cuadro de mando" en `src/resources/views/components/project-nav.blade.php`.
  - Mantener intactas las pantallas existentes de las specs 001 a 004 y añadir un acceso directo opcional desde `/inicio` al CMI correspondiente según rol.
- **Justificación**: Mantiene consistencia visual con las specs 002, 003 y 004 y sigue `context/design/design-guidelines.md` §3.
