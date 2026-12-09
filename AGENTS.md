# AGENTS.md

Instrucciones compartidas para **todos** los agentes de IA del equipo (Claude Code, Codex CLI, Antigravity CLI y cualquier otro compatible con `AGENTS.md`).

> **Fuente única.** Codex y Antigravity leen este archivo directamente y `CLAUDE.md` solo lo importa. Toda regla nueva o cambio se escribe **aquí**. Si un agente escribe algo en `CLAUDE.md` o crea un `GEMINI.md`, `scripts/agents_sync.py` lo mueve a la sección final de este archivo para que el equipo lo revise. Detalle en [ADR-001](docs/decisions/ADR-001-flujo-multiagente.md).

## 1. Proyecto

Proyecto académico (UTPL, Arquitectura de Software): aplicación web para gestionar varios proyectos de desarrollo de software con el **PMBOK 7.ª edición**, con roles Superadmin (PMO) y Administrador (gerente), flujo estricto por fases, cuadros de mando integrales (CMI) y pipeline de calidad con SonarQube, Prometheus y Grafana.

**Estado actual:** specs 001 a 004, 006, 007, 009 y 011 implementadas (la 008 la documenta su responsable): esqueleto Laravel 13 en Docker, página `/estado`, pipeline de calidad en cada PR, inicio de sesión, gestión de usuarios con los roles Superadmin y Administrador, aislamiento por proyecto (`ProjectScoped` y `ProjectScopePolicy`) y bitácora de auditoría (`AuditLogger`). La spec 003 añade el portafolio con filtros, el motor de fases (`PhaseEngine`, `DeliverableService`), la plantilla de entregables por fase, el catálogo de estados y 6 proyectos de demostración; las specs 004 a 009 completan entregables solo a través de su contrato ([motor-fases.md](specs/003-portafolio-fases/contracts/motor-fases.md)). La spec 004 añade la fase de Inicio: registro de interesados con matriz de poder e interés, acta de constitución con la decisión del sponsor y aprobaciones de paso ligadas a un interesado (`StakeholderService`, `ProjectCharterService`, `PhaseApprovalService`). La spec 006 añade la fase de Planificación: plan embebido con enfoque, alcance (EDT y backlog), cronograma con Gantt, presupuesto, congelación de líneas base en tres pasos (`BaselineService`, ADR-006), equipo con matriz RACI, riesgos con catálogo, plan de comunicaciones y criterios de calidad, todos entregables gestionados por `PlanningDeliverableSync`. La spec 007 añade la fase de Ejecución: tablero Kanban de tareas, registros de horas y costos reales (`ExecutionProgress` para las specs 008 y 009), incidentes con la declaración "Sin incidentes por ahora" y entregables con la aceptación del cliente, todos entregables gestionados por `ExecutionDeliverableSync` (`TaskService`, `WorkLogService`, `IncidentService`, `DeliveryService`). La spec 009 añade la fase de Cierre: verificación de condiciones (`ClosingConditions`), informe final versionado contra las líneas base (`ClosingReportService`), consolidación de lecciones (`LessonConsolidationService`), aprobación del cierre con el proyecto archivado en solo lectura y biblioteca de lecciones de proyectos cerrados (`LessonLibraryService`), con sus entregables gestionados por `ClosingDeliverableSync`. La spec 011 añade la observabilidad: métricas de Prometheus por petición (`MetricsRegistry`, `RecordRequestMetrics`, `/metrics` con token), imagen de producción con FrankenPHP (ADR-008), job `monitoreo` en el PR con prueba de carga y panel de Grafana, publicación de la imagen en GHCR (`publicar.yml`) y alertas de producción con rutas de diagnóstico. Las demás specs se construyen sobre esta base.

| Documento | Para qué |
|---|---|
| [`context/requirements/prompt.md`](context/requirements/prompt.md) | Enunciado del ingeniero. Es la fuente de requisitos; no se modifica. |
| [`docs/roadmap.md`](docs/roadmap.md) | Las 12 specs, iteraciones, dependencias y prompts de `specify`. |
| [`docs/equipo/responsables.md`](docs/equipo/responsables.md) | Quién es dueño de cada spec y su estado. |
| [`docs/equipo/flujo-de-trabajo.md`](docs/equipo/flujo-de-trabajo.md) | Ciclo completo de una spec, de la rama al PR. |
| [`.specify/memory/constitution.md`](.specify/memory/constitution.md) | Principios no negociables (se genera con `speckit-constitution`). |
| `specs/NNN-nombre/` | Artefactos de cada spec: `spec.md`, `plan.md`, `tasks.md`, etc. |
| [`docs/decisions/`](docs/decisions/) | ADR con las decisiones de arquitectura. **ADR-002** resuelve los vacíos del enunciado (aprobaciones, KPIs, despliegue, SonarCloud, versiones, reparto). |
| [`context/design/design-guidelines.md`](context/design/design-guidelines.md) | Dirección visual base: metáfora de carpetas, paleta morada, tokens con contraste AA, responsive y dashboard personalizable por widgets. |
| [`docs/lecciones-aprendidas.md`](docs/lecciones-aprendidas.md) | Registro continuo de lecciones (insumo del cierre y del video). Añade una entrada en tu PR cuando aprendas algo. |

## 2. Marco de referencia: PMBOK 7.ª edición

Todos los entregables de gestión de proyectos siguen la **7.ª edición del PMBOK**: 12 principios, 8 dominios de desempeño (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición, incertidumbre), modelos, métodos y artefactos, y adaptación (tailoring). No estructurar el trabajo por los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

## 3. Stack aprobado (enunciado §6)

- **Backend:** Laravel (última versión estable), MVC: Controllers delgados, Policies para autorización por proyecto, Form Requests para validación, Services para la lógica de negocio (EVM y KPIs).
- **Frontend:** Blade con Tailwind CSS y una librería de gráficos en JavaScript para los CMI.
- **Versiones fijadas (ADR-002 D6):** Laravel 13.x, PHP 8.4, `mongodb/laravel-mongodb` ^5.7, MongoDB 8.0.
- **Datos:** MongoDB con `mongodb/laravel-mongodb`. Documentar qué se embebe, qué se referencia y los índices.
- **Tests:** Pest o PHPUnit, escritos antes de la implementación. Cobertura de al menos 80 % en Services y Policies.
- **Entorno:** Docker Compose (app, MongoDB, SonarQube, Prometheus, Grafana). Nadie necesita PHP instalado en su equipo.
- **CI/CD:** GitHub Actions con Pint, Larastan, tests con cobertura, SonarQube con Quality Gate bloqueante y comentario automático en el PR.

No añadir dependencias, capas ni tecnologías fuera de este stack sin justificarlas en el `plan.md` de la spec y en un ADR.

**Estructura:** el código de la aplicación (Laravel, Docker, `compose.yaml`, configuración de Sonar) vive en **`src/`** ([ADR-003](docs/decisions/ADR-003-codigo-en-src.md)). En la raíz quedan solo documentación, specs, scripts del equipo, CI y skills. No crees código de la aplicación fuera de `src/`.

**Comandos del proyecto** (siempre vía `docker compose` y **desde `src/`**, con `cd src`; no hace falta PHP, Composer ni MongoDB en tu equipo):

| Qué | Comando |
|---|---|
| Primer arranque | `cp .env.example .env` y `docker compose up -d`. La primera vez el contenedor instala dependencias y compila activos (unos minutos; sigue el avance con `docker compose logs -f app`) |
| Base de datos y datos de demostración | `docker compose exec app php artisan migrate --seed` (idempotente; usuarios de demostración en [`specs/002-usuarios-roles/quickstart.md`](specs/002-usuarios-roles/quickstart.md)) |
| Ver la app | http://localhost:8000 (inicio de sesión) y http://localhost:8000/estado. Si el 8000 está ocupado, cambia `APP_PORT` en `.env` |
| Formato (Pint) | `docker compose exec app composer lint` (corregir: `docker compose exec app vendor/bin/pint`) |
| Análisis estático (Larastan) | `docker compose exec app composer analyse` |
| Tests | `docker compose exec app composer test` |
| Tests con cobertura | `docker compose exec app composer test:coverage` (genera `junit.xml` y `coverage.xml`) |
| Tests del informe del PR | `docker compose exec app node --test "/var/www/ci-scripts/*.test.cjs"` |
| SonarQube local (opcional) | `docker compose --profile calidad up -d sonarqube` y abrir http://localhost:9000 |
| Monitoreo local (opcional) | `docker compose --profile monitoreo up -d`; panel "PMBOK · Aplicación" en http://localhost:3000 (usuario y contraseña de `GF_ADMIN_*` en `.env`) y Prometheus en http://localhost:9090 |
| Prueba de carga y métricas (con el monitoreo levantado) | `docker compose --profile carga run --rm k6 run /scripts/pr.js` y luego `docker compose run --rm --no-deps -e PROMETHEUS_URL=http://prometheus:9090 app node /var/www/ci-scripts/monitoreo.cjs` (imprime latencia p95, tasa de errores, peticiones por segundo y memoria máxima) |
| Modo producción (máquina de demostración) | `cp .env.prod.example .env.prod`, completar los valores obligatorios y `docker compose -f compose.prod.yaml --env-file .env.prod up -d`: app en el 8080, Grafana en el 3000 (administrador y usuario de solo lectura), Prometheus solo en `127.0.0.1:9090`. La imagen sale de `publicar.yml` (GHCR) |
| Probar las alertas de producción | Definir `DIAGNOSTICO_TOKEN` en `.env.prod`, reiniciar la app y ejecutar `docker compose -f compose.prod.yaml --env-file .env.prod --profile carga run --rm k6 run /scripts/alertas.js` (6 minutos; la alerta de errores salta a los 5 minutos y se resuelve sola) |

El pipeline del PR (workflow "Calidad") ejecuta las mismas verificaciones, más SonarQube Cloud con Quality Gate y un job `monitoreo` (prueba de carga de 60 s sobre la imagen de producción, con métricas informativas), y publica un único comentario con el resumen. Si una verificación no se puede ejecutar, el PR no queda integrable. Escribe los archivos de texto con finales de línea LF (Pint lo exige).

## 4. Flujo de trabajo (Spec-Driven Development con Spec Kit)

Cada spec del roadmap tiene **un responsable, una rama `NNN-nombre`, una carpeta `specs/NNN-nombre/` y uno o dos PR**. El ciclo es:

1. `python scripts/spec.py iniciar NNN`: actualiza `main`, crea la rama y deja lista la carpeta de la spec. Imprime el prompt de `specify` para cada agente.
2. `specify` → `clarify` → `plan` → `checklist` (opcional) → `tasks` → `analyze` → `implement` → `converge`.
3. `python scripts/spec.py pre-pr`: trae lo último de `main`, verifica artefactos y sincronización de agentes, y prepara el PR.

Cómo invocar los comandos de Spec Kit en cada agente:

| Agente | Forma | Ejemplo |
|---|---|---|
| Claude Code | skill con `/` | `/speckit-specify ...` |
| Codex CLI | skill con `$` | `$speckit-specify ...` |
| Antigravity CLI (`agy`) | skill con `/` | `/speckit-specify ...` |

Reglas para el agente durante el ciclo:

- Al ejecutar `specify`, usa **siempre** el `SPECIFY_FEATURE_DIRECTORY` que imprime `scripts/spec.py` (por ejemplo `specs/004-fase-inicio`). No generes un número nuevo: los números de spec están fijados en el roadmap.
- `spec.md` describe solo el **qué** y el **por qué**. La tecnología entra en `plan.md`.
- No dejes marcas `[NEEDS CLARIFICATION]` abiertas antes de `plan`.
- `tasks.md` pone los tests antes de la implementación (TDD).
- No implementes si `analyze` reporta inconsistencias críticas.
- Si una decisión aprobada cambia, actualiza `spec.md`, `plan.md`, `tasks.md` y el ADR afectado en el mismo PR.

## 5. Reglas de Git obligatorias

Estas reglas aplican a personas y agentes. El agente **debe** cumplirlas aunque nadie se lo recuerde:

1. **Nunca** hacer commit ni push directo a `main`. Todo entra por Pull Request.
2. Trabajar solo en la rama de la spec activa. No modificar `specs/` de otra persona sin acordarlo con su responsable.
3. **Antes de abrir o actualizar un PR**, ejecutar `python scripts/spec.py pre-pr`. Esto hace `git fetch` y fusiona `origin/main` en la rama. Si hay conflictos, resolverlos, ejecutar los tests y repetir. No abrir el PR con la rama desactualizada: el CI lo rechaza.
4. Integrar `main` con **merge** (`python scripts/spec.py actualizar`), no con rebase, y **nunca** `git push --force` en ramas compartidas.
5. Commits pequeños con mensaje en español y prefijo: `feat(004): ...`, `fix(002): ...`, `docs(006): ...`, `test(008): ...`, `chore: ...`.
6. No hacer commit de secretos (`.env`, tokens, contraseñas). Usar `.env.example`.
7. **Sin atribución de IA:** los commits, PR, comentarios y documentos no llevan líneas como `Co-Authored-By` de un agente, "Generated with ...", enlaces de sesión ni firmas de herramientas de IA. El autor del commit es la persona responsable. (Claude Code ya lo tiene desactivado en `.claude/settings.json`; en otros agentes, revisa su configuración.)
8. La constitución (`.specify/memory/constitution.md`), `AGENTS.md` y la configuración de CI son **archivos compartidos**: cambiarlos requiere un PR propio aprobado por el equipo.
9. Si una tarea toca archivos compartidos de la aplicación (rutas, `composer.json`, layouts, modelos base), avisar en el PR y mantener el cambio mínimo para reducir conflictos.
10. **Las ramas de spec se conservan:** `NNN-nombre` no se borra al fusionar su PR (no usar `--delete-branch` en ellas) y queda en origin como historial de la spec. Para retomarla se usa `python scripts/spec.py cambiar NNN`. Las ramas `chore/*` sí pueden borrarse.
11. **PR sin revisor fijo:** no se asigna una persona concreta ni se la menciona con `@` en el PR; aprueba quien del equipo esté disponible (la protección de `main` exige 1 aprobación). La columna "Revisor/a" de `docs/equipo/responsables.md` es solo una sugerencia.

## 6. Reglas de trabajo para agentes

- Responde y documenta en **español**. Identificadores, comandos, nombres de archivos y código en inglés.
- No inventes requisitos, datos ni decisiones de negocio. Si algo del enunciado es ambiguo, pregunta.
- Haz preguntas de una en una durante `specify` y `clarify`.
- Cuestiona propuestas con inconsistencias o riesgos; fundamenta tus recomendaciones.
- No declares una tarea terminada sin ejecutar sus tests. No ocultes errores.
- No instales, actualices ni elimines skills ni integraciones de Spec Kit por tu cuenta.
- No edites a mano los archivos generados por Spec Kit (`.specify/scripts`, `.specify/templates`, `.claude/skills/speckit-*`, `.agents/skills/speckit-*`) ni los de skills externas.
- No ejecutes operaciones destructivas, despliegues ni acciones con costo sin autorización explícita.
- Para registrar una regla nueva del proyecto, edita **este** archivo, nunca `CLAUDE.md`. No crees `GEMINI.md`: Antigravity lo cargaría además de este archivo y duplicaría las reglas.
- Redacción: no uses el guion largo (—) en documentos ni comentarios; usa comas, dos puntos o paréntesis.

## 7. Skills del proyecto

Instaladas con `npx skills` en `.claude/skills/` (Claude Code) y `.agents/skills/` (Codex y Antigravity). `skills-lock.json` fija origen y versión; se restauran con `npx skills install`. Detalle en [`docs/equipo/skills.md`](docs/equipo/skills.md).

| Skill | Cuándo usarla |
|---|---|
| `speckit-*` | Ciclo SDD (constitution, specify, clarify, plan, checklist, tasks, analyze, implement, converge). |
| `pmbok-project-management` | `specify` y `clarify` de las specs 004 a 010: entregables, terminología y dominios de PMBOK 7. |
| `senior-architect` | `plan` de 001, 003, 008, 010 y 011: arquitectura, modelo de datos MongoDB, ADR, diagramas Mermaid. |
| `frontend-design` | `plan` e `implement` de vistas: dirección visual, sistema de diseño, componentes Blade. Siempre junto con `context/design/design-guidelines.md`. |
| `modern-web-guidance` | `implement` de HTML, CSS y JS del cliente: formularios, tablas, diálogos, accesibilidad, rendimiento. |
| `canvas-design` | Piezas visuales estáticas: diagramas para el video, portada, material de presentación. |
| `chrome-extensions` | Solo si se construye una extensión de Chrome (Manifest V3). No aplica a la app Laravel. |
| `find-skills` | Buscar una skill nueva. Proponerla al equipo antes de instalarla. |

## 8. Notas por agente

- **Claude Code:** `CLAUDE.md` importa este archivo con `@AGENTS.md`. `.claude/settings.json` ejecuta `scripts/agents_sync.py` al iniciar sesión y después de cada edición.
- **Codex CLI:** lee `AGENTS.md` de forma nativa. Las skills están en `.agents/skills/`.
- **Antigravity CLI (`agy`):** lee `AGENTS.md` de forma nativa y las skills de `.agents/skills/`, que comparte con Codex. Reemplaza a Gemini CLI, que el equipo ya no usa. `agy inspect` muestra qué reglas y skills cargó.

## 9. Pendiente de revisar

<!-- agents-sync:pendiente -->
Reglas movidas automáticamente desde `CLAUDE.md` o desde un `GEMINI.md` heredado. Revísalas en el siguiente PR: intégralas en la sección que corresponda o bórralas.
