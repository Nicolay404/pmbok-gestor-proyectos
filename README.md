# Gestor de proyectos de software (PMBOK 7.ª edición)

Aplicación web para gestionar varios proyectos de desarrollo de software siguiendo el PMBOK 7: roles Superadmin (PMO) y gerente, flujo estricto por fases (Inicio → Planificación → Ejecución → Seguimiento y control → Cierre), cuadros de mando integrales y un pipeline de calidad con SonarQube, Prometheus y Grafana.

Proyecto de la materia de Arquitectura de Software, UTPL. Stack: Laravel (MVC), Blade y Tailwind, MongoDB, Docker Compose y GitHub Actions.

> **Estado:** implementadas las specs 001 a 011: base técnica y pipeline de calidad, usuarios y roles, portafolio con motor de fases, las cinco fases del PMBOK (Inicio, Planificación, Ejecución, Seguimiento y control y Cierre), cuadros de mando integrales (CMI) con exportación y personalización, y observabilidad con Prometheus y Grafana. La spec 012 (auditoría de UX y accesibilidad, datos de demostración y documentación) está en curso. El avance por spec está en [`docs/equipo/responsables.md`](docs/equipo/responsables.md) y el plan completo en el [roadmap](docs/roadmap.md).

## Qué hace

| Rol | Qué puede hacer |
|---|---|
| **Superadmin (PMO)** | Ve todo el portafolio, crea proyectos y asigna gerentes, aprueba los pasos entre fases, administra usuarios, estados, plantilla de entregables y metas del CMI, y consulta la bitácora de auditoría. |
| **Administrador (gerente)** | Gestiona solo sus proyectos: interesados y acta, plan y líneas base, tareas, horas, incidentes, valor ganado, cambios, cierre y su cuadro de mando. |

Cada proyecto avanza por cinco fases en orden estricto: no se pasa a la siguiente sin cumplir los entregables obligatorios y la aprobación del paso. Al cerrarse, el proyecto queda archivado en solo lectura y sus lecciones pasan a una biblioteca compartida.

## Arranque rápido

Solo necesitas Docker. El código de la aplicación está en `src/`; el resto del repositorio es documentación, specs y herramientas del equipo. Los comandos completos (tests, análisis estático, cobertura) están en [`AGENTS.md`](AGENTS.md) §3 y la guía de validación en [`specs/001-base-y-ci/quickstart.md`](specs/001-base-y-ci/quickstart.md).

```bash
cd src
cp .env.example .env
docker compose up -d
# La primera vez instala dependencias y compila activos (unos minutos): docker compose logs -f app
docker compose exec app php artisan migrate --seed
# Abrir http://localhost:8000 e iniciar sesión
```

Usuarios de demostración (contraseña `Pmbok2026!`, solo para el entorno local):

| Rol | Correo |
|---|---|
| Superadmin (PMO) | `pmo@pmbok.local` |
| Administrador (gerente) | `gerente1@pmbok.local`, `gerente2@pmbok.local`, `gerente3@pmbok.local` |

El seeder también crea proyectos de demostración en distintas fases y estados de salud, repartidos entre los tres gerentes.

## Calidad

Todos los comandos corren con Docker y desde `src/` (no hace falta PHP, Composer ni MongoDB en tu equipo):

```bash
docker compose exec app composer lint        # formato (Pint)
docker compose exec app composer analyse     # análisis estático (Larastan)
docker compose exec app composer test        # tests (Pest)
docker compose exec app composer test:coverage
```

Cada Pull Request ejecuta las mismas verificaciones más SonarQube Cloud con Quality Gate, una prueba de carga con métricas y un único comentario de resumen. Detalle en [`AGENTS.md`](AGENTS.md) §3.

## Documentación técnica

| Documento | Para qué |
|---|---|
| [`docs/arquitectura.md`](docs/arquitectura.md) | Capas de la aplicación, entorno Docker, CI/CD y observabilidad, con diagramas. |
| [`docs/modelo-de-datos.md`](docs/modelo-de-datos.md) | Colecciones de MongoDB, qué se embebe, qué se referencia e índices. |
| [`docs/decisions/`](docs/decisions/) | Decisiones de arquitectura (ADR-001 a ADR-008). |
| [`context/design/design-guidelines.md`](context/design/design-guidelines.md) | Dirección visual: carpetas, paleta morada, tokens con contraste AA. |
| [`specs/`](specs/) | Spec, plan, tareas y contratos de cada módulo. |

## Monitoreo y prueba de carga (opcional)

La app expone métricas de Prometheus en `/metrics` (spec 011). Para verlas en local:

```bash
cd src
docker compose --profile monitoreo up -d      # Prometheus, Grafana y cAdvisor
# Panel "PMBOK · Aplicación": http://localhost:3000 (usuario y contraseña: GF_ADMIN_* en .env)
docker compose --profile carga run --rm k6 run /scripts/pr.js
docker compose run --rm --no-deps -e PROMETHEUS_URL=http://prometheus:9090 app node /var/www/ci-scripts/monitoreo.cjs
```

Sin el perfil `monitoreo` no se levanta nada adicional. En cada PR, el job `monitoreo` ejecuta la misma prueba sobre la imagen de producción y añade latencia p95, tasa de errores, peticiones por segundo y memoria máxima al comentario. Detalle en [`specs/011-observabilidad/quickstart.md`](specs/011-observabilidad/quickstart.md).

### Producción y alertas

Cada fusión a `main` publica la imagen en GHCR (`.github/workflows/publicar.yml`). Para levantarla con su panel: `cp src/.env.prod.example src/.env.prod`, completar los valores obligatorios y `docker compose -f compose.prod.yaml --env-file .env.prod up -d` desde `src/`. Grafana trae dos reglas (errores 5xx mayores al 5 % y latencia p95 mayor a 1 s durante 5 minutos); si `DISCORD_WEBHOOK_URL` tiene valor, avisan al canal del equipo y avisan también al resolverse. Para probarlas, definir `DIAGNOSTICO_TOKEN` y ejecutar `k6 run /scripts/alertas.js` con el perfil `carga`.

Acciones manuales tras el primer despliegue: marcar `monitoreo` como check obligatorio en la protección de `main`, poner público el paquete de GHCR y crear el webhook de Discord.

## Empezar (integrantes del equipo)

1. Prepara tu equipo: [`docs/equipo/configuracion-entorno.md`](docs/equipo/configuracion-entorno.md).
2. Lee cómo trabajamos: [`docs/equipo/flujo-de-trabajo.md`](docs/equipo/flujo-de-trabajo.md).
3. Busca tu spec en [`docs/equipo/responsables.md`](docs/equipo/responsables.md) y arranca:

```powershell
python scripts/spec.py iniciar 004      # crea tu rama desde main actualizado
# ... specify, clarify, plan, tasks, analyze, implement con tu agente ...
python scripts/spec.py pre-pr --push    # trae main, verifica y publica antes del PR
```

## Mapa del repositorio

| Ruta | Contenido |
|---|---|
| `AGENTS.md` | Reglas para todos los agentes de IA (fuente única). Codex y Antigravity lo leen directo; `CLAUDE.md` solo lo importa. |
| `context/` | Enunciado del ingeniero, indicaciones de entrega y referencias. |
| `docs/roadmap.md` | Las 12 specs, iteraciones, dependencias y prompts de Spec Kit. |
| `docs/equipo/` | Flujo de trabajo, configuración, responsables y skills. |
| `docs/decisions/` | Decisiones de arquitectura (ADR). |
| `docs/lecciones-aprendidas.md` | Registro continuo para el informe final y el video. |
| `specs/` | Artefactos de cada spec generados con Spec Kit. |
| `.specify/` | Configuración, plantillas y scripts de Spec Kit. |
| `.claude/skills/`, `.agents/skills/` | Skills de los agentes (Claude Code; Codex y Antigravity). |
| `scripts/` | `spec.py` (flujo Git por spec) y `agents_sync.py` (sincronización de instrucciones). |
| `.github/` | Plantilla de PR y workflows de CI. |
