# Plan de implementación: Base técnica y pipeline de calidad

**Rama**: `001-base-y-ci` | **Fecha**: 2026-12-06 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación en `specs/001-base-y-ci/spec.md` (con 5 clarificaciones del 2026-12-06).

## Resumen

Crear el esqueleto ejecutable de la aplicación (Laravel 13 + MongoDB 8.0 en Docker Compose) con una página de estado pública, y un pipeline de GitHub Actions que en cada PR ejecuta formato, análisis estático, tests con cobertura y SonarQube Cloud con Quality Gate bloqueante, y publica un único comentario con los resultados. Detalle de decisiones en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4; Node.js 22 LTS (solo para compilar activos).

**Dependencias principales**: Laravel 13.x, `mongodb/laravel-mongodb` ^5.7, Tailwind CSS 4 con Vite. Desarrollo: Pest, Larastan, Laravel Pint.

**Almacenamiento**: MongoDB 8.0. Esta spec no crea colecciones (ver [data-model.md](data-model.md)).

**Pruebas**: Pest con informes JUnit y Clover; cobertura con PCOV.

**Plataforma**: contenedores Linux (Docker Compose) en local y en el runner `ubuntu-latest` de GitHub Actions.

**Tipo de proyecto**: aplicación web monolítica (MVC, renderizado en servidor con Blade).

**Objetivos de rendimiento**: pipeline completo en 10 minutos o menos (FR-015, SC-002); página de estado en menos de 1 s con la base de datos disponible y como máximo unos 2 s si no responde (tiempo máximo del `ping`).

**Restricciones**: sin secretos versionados (`.env.example`, secreto `SONAR_TOKEN` en GitHub); la página de estado no expone datos internos; cobertura de código nuevo ≥ 80 % y duplicación < 3 %.

**Escala/alcance**: 3 personas; 1 página, 1 Service y 1 workflow nuevo.

## Constitution Check

*Puerta: debe pasar antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. PMBOK 7 | No aplica a esta spec técnica (no hay fases ni entregables de proyecto). | N/A |
| II. Aislamiento por proyecto | No hay datos de proyectos ni usuarios (spec 002). La única ruta es pública por decisión explícita (clarificación 2) y no expone datos. | Cumple |
| III. Trazabilidad | Sin acciones de negocio que auditar. | N/A |
| IV. Test-first | Tests de la página de estado y del Service antes del código; cobertura medida en CI. | Cumple |
| V. Calidad continua | Es el objetivo de la spec: Pint, Larastan, tests con cobertura, SonarQube Cloud bloqueante y comentario. Prometheus y Grafana quedan para 011 (permitido). | Cumple |
| VI. Usabilidad y accesibilidad | Página de estado en español, estado con texto e icono además de color, contraste AA, foco visible. | Cumple |
| VII. MVC simple | Controller delgado, `SystemStatusService` con la lógica, sin capas extra. Dependencias solo del stack aprobado; `actions/github-script` es oficial de GitHub. | Cumple |
| VIII. Specs pequeñas | Un PR; demostrable con `docker compose up -d` y un PR de prueba. No necesita datos semilla. | Cumple |
| IX. ADR-002 | Versiones fijadas; SonarQube Cloud en CI y Community local en el perfil `calidad`. | Cumple |
| X. Diseño | Tokens de la guía en `@theme`; solo colores de base y semáforo. | Cumple |
| XI. Modelo de datos | `data-model.md` documenta que no hay colecciones ni índices nuevos. | Cumple |
| XII. Seguridad | `.env.example`, sin secretos; la ruta no recibe entrada del usuario (no requiere Form Request). | Cumple |
| XIII. Entorno reproducible | Todo con `docker compose`; comandos en `AGENTS.md`. | Cumple |
| XIV. SDD | Ciclo completo, sin marcas abiertas; protección de `main` ampliada con el nuevo check. | Cumple |
| XV. Idioma | Interfaz y documentación en español; código en inglés. | Cumple |

**Resultado:** sin violaciones. Revisión posterior al diseño: sin cambios.

## Arquitectura

```mermaid
flowchart LR
  subgraph Local["docker compose"]
    APP[app: Laravel 13 / PHP 8.4] --> DB[(mongodb 8.0)]
    SQ[sonarqube Community<br/>perfil calidad]
  end
  subgraph CI["GitHub Actions: workflow Calidad"]
    direction TB
    J1[verificaciones: Pint, Larastan,<br/>Pest + cobertura, SonarCloud + Quality Gate] --> J2[informe: comentario único en el PR]
  end
  PR[Pull Request a main] --> CI
  J1 -->|escaneo| SC[SonarQube Cloud]
  J2 -->|crea o actualiza| PR
```

Flujo de la página de estado: `GET /estado` → `StatusController` → `SystemStatusService::check()` → `ping` a MongoDB (2 s máx.) → vista Blade o JSON. Contrato en [contracts/estado.md](contracts/estado.md).

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/001-base-y-ci/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   ├── estado.md
│   └── comentario-pr.md
├── checklists/requirements.md
└── tasks.md            # lo crea speckit-tasks
```

### Código fuente (raíz del repositorio)

```text
app/
├── Http/Controllers/StatusController.php
└── Services/SystemStatusService.php
resources/
├── css/app.css               # Tailwind 4 con los tokens en @theme
└── views/
    ├── layouts/base.blade.php
    └── estado.blade.php
routes/web.php                # GET /estado
tests/
├── Feature/StatusPageTest.php
└── Unit/SystemStatusServiceTest.php
config/database.php           # conexión mongodb
docker/app/Dockerfile
compose.yaml
.env.example
VERSION
phpstan.neon
pint.json
sonar-project.properties
.github/workflows/calidad.yml
.github/scripts/informe-pr.cjs # lógica del comentario para actions/github-script
```

**Decisión de estructura:** monolito Laravel en la raíz (research R1). Después de integrar la spec, el código se movió a `src/` ([ADR-003](../../docs/decisions/ADR-003-codigo-en-src.md)); las rutas de este plan se leen con el prefijo `src/`. `.github/workflows/flujo-equipo.yml` no se toca; el nuevo workflow se llama "Calidad".

## Cambios en archivos compartidos

- `AGENTS.md` §1 y §3: estado actual y comandos del proyecto (FR-010).
- `scripts/spec.py`: `TESTS_POR_DEFECTO`.
- Protección de `main`: añadir el check `verificaciones` (se muestra como "Calidad / verificaciones") a los obligatorios (FR-014). Lo hace la persona administradora tras integrar el PR.
- `.gitignore`: artefactos de Laravel (`storage/*.key`, `public/build`, `junit.xml`, `coverage.xml`).

## Riesgos

| Riesgo | Mitigación |
|---|---|
| Sin `SONAR_TOKEN` configurado, todos los PR quedan bloqueados | Crear el proyecto en SonarCloud y el secreto antes de abrir el PR de implementación (paso en [quickstart.md](quickstart.md)). |
| La primera ejecución del workflow en el PR que lo añade (lección de la spec 000) | El workflow se ejecuta en `pull_request` desde la rama del mismo repositorio, que ya tiene Actions activo y workflows en `main`. |
| La imagen tarda en construirse y empuja el pipeline sobre 10 minutos | Caché de capas de Docker y de Composer en Actions. |
| Cobertura de código nuevo < 80 % en el primer PR por archivos de arranque de Laravel | Excluir de Sonar los archivos generados del esqueleto (`bootstrap/`, `config/`, `public/index.php`) en `sonar-project.properties`. |

## Complexity Tracking

Sin violaciones que justificar.
