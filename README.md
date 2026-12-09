# Gestor de proyectos de software (PMBOK 7.ª edición)

Aplicación web para gestionar varios proyectos de desarrollo de software siguiendo el PMBOK 7: roles Superadmin (PMO) y gerente, flujo estricto por fases (Inicio → Planificación → Ejecución → Seguimiento y control → Cierre), cuadros de mando integrales y un pipeline de calidad con SonarQube, Prometheus y Grafana.

Proyecto de la materia de Arquitectura de Software, UTPL. Stack: Laravel (MVC), Blade y Tailwind, MongoDB, Docker Compose y GitHub Actions.

> **Estado:** specs 001 a 004, 006, 007 y 009 implementadas (base técnica, pipeline de calidad, usuarios, roles, auditoría, portafolio de proyectos, motor de fases, fase de Inicio con interesados y acta de constitución, y fase de Planificación con enfoque, alcance, cronograma, presupuesto, líneas base congeladas, equipo, RACI, riesgos, comunicaciones y calidad, y fase de Ejecución con tablero de tareas, horas y costos reales, incidentes y aceptación del cliente, y fase de Cierre con verificación de condiciones, informe final contra las líneas base, consolidación de lecciones, aprobación del cierre con el proyecto archivado en solo lectura y biblioteca de lecciones de proyectos cerrados). La aplicación se construye spec por spec según el [roadmap](docs/roadmap.md); las instrucciones completas se cierran en la spec 012.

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

El seeder también crea 5 proyectos de demostración, uno en cada fase, repartidos entre los tres gerentes.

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
