# Plan de implementación: Observabilidad en CI/CD

**Rama**: `011-observabilidad` | **Fecha**: 2026-12-08 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación en `specs/011-observabilidad/spec.md` (con 3 clarificaciones del 2026-12-08).

## Resumen

La aplicación registra con un middleware una métrica de Prometheus por petición (histograma de duración por ruta genérica, método y código) en memoria compartida APCu, y la expone en `/metrics` solo dentro de la red interna. Un Dockerfile multi-stage añade una imagen de producción con FrankenPHP en modo clásico ([ADR-008](../../docs/decisions/ADR-008-observabilidad-y-servidor-de-produccion.md)). En cada PR, un job `monitoreo` en paralelo a las verificaciones levanta esa imagen con `compose.prod.yaml` (app, MongoDB, Prometheus, Grafana, cAdvisor), aplica 60 s de carga con k6, consulta las cuatro métricas a Prometheus, captura el panel con el renderizador de Grafana y amplía el comentario del PR. Al fusionar en `main`, `publicar.yml` publica la imagen en GHCR, y el mismo `compose.prod.yaml` es el modo producción con el panel versionado y dos alertas de Grafana notificadas por Discord. Detalle en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4; JavaScript (k6 y el script del comentario en Node.js 22); YAML de Compose, GitHub Actions y provisioning de Grafana.

**Dependencias principales**: Laravel 13.x. Nuevas: `promphp/prometheus_client_php` ^2.15 (Composer) y la extensión PECL `apcu` 5.1.28. Servicios nuevos (versiones en research): Prometheus 3.16, Grafana 13.4, renderizador de imágenes de Grafana 5.12, cAdvisor 0.61, k6 2.4. Imagen base de producción `dunglas/frankenphp:1.14.1-php8.4`.

**Almacenamiento**: sin colecciones nuevas en MongoDB. Series de tiempo en Prometheus (retención 15 días en producción; se descartan en el PR). Contadores de la app en APCu ([data-model.md](data-model.md)).

**Pruebas**: Pest (Feature: middleware, `/metrics`, rutas de diagnóstico; Unit: normalización de etiquetas y servicio de métricas). `node:test` para `informe-pr.cjs` y un test que comprueba que las consultas de las reglas de alerta usan las métricas del contrato. Validación de extremo a extremo con el [quickstart.md](quickstart.md) y el propio PR.

**Plataforma**: contenedores Linux con Docker Compose en local (Windows con Docker Desktop y WSL2), en el runner `ubuntu-latest` de GitHub Actions y en la máquina de demostración del equipo.

**Tipo de proyecto**: aplicación web monolítica (sin cambios) más infraestructura de CI/CD y monitoreo.

**Objetivos de rendimiento**: sobrecarga del registro menor de 5 ms en el p95 (SC-007); job de monitoreo en menos de 6 minutos (SC-002); publicación en menos de 15 minutos (SC-005); alerta disparada en menos de 7 minutos (SC-006).

**Restricciones**: sin servicios de pago ni nube (ADR-002 D3); solo ramas de spec y `main` (sin ramas para imágenes); `/metrics` nunca publicado fuera; secretos solo en `.env.prod` y secretos de GitHub; las métricas del PR no bloquean (FR-011).

**Escala/alcance**: 1 middleware, 1 servicio, 1 controlador, 2 rutas de diagnóstico condicionales; 2 workflows (uno nuevo); 1 Compose nuevo; 1 panel; 2 reglas de alerta; 2 guiones de k6.

**Dependencias de otras specs**: 001 (pipeline y comentario del PR, que se amplían sin romper su contrato) y 003 (usuarios y proyectos de demostración para la carga). No depende de 004 a 010; las rutas nuevas que añadan se miden solas por el middleware.

## Constitution Check

*Puerta: debe pasar antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. PMBOK 7 | No aplica: no toca la gestión de proyectos. Corresponde al dominio de medición en el sentido técnico del equipo. | No aplica |
| II. Aislamiento | `/metrics` no expone datos de proyectos ni usuarios: solo plantillas de ruta, método y código. Grafana con inicio de sesión y rol de solo lectura. | Cumple |
| III. Trazabilidad | No cambia la bitácora. El historial de alertas queda en Grafana. | Cumple |
| IV. Test-first | `tasks.md` pondrá los tests de Pest del middleware, `/metrics` y diagnóstico, y los de `node:test` del comentario, antes de implementar. Cobertura ≥ 80 % en el servicio nuevo. | Cumple |
| V. Calidad continua | La tabla "Entorno" de la constitución hace obligatorios Prometheus y Grafana desde esta spec en el pipeline; en local siguen siendo un perfil opcional (FR-015). Es la spec que activa la parte de monitoreo de este principio: entorno efímero, carga, métricas de Prometheus y captura de Grafana en el comentario. Si el monitoreo no se ejecuta, el pipeline queda en rojo. Además, los tests de los scripts del CI pasan a ejecutarse en el pipeline. | Cumple |
| VI. Usabilidad | Comentario con unidades, coma decimal y "sin datos" en vez de 0; panel con títulos en español. | Cumple |
| VII. MVC simple | Un middleware y un servicio (`MetricsRegistry`); sin capas nuevas. Dependencias nuevas (promphp, APCu, FrankenPHP) justificadas en ADR-008 y en la tabla de complejidad. | Cumple con justificación |
| VIII. Specs pequeñas | Dos PR: (1) métricas, imagen `prod`, monitoreo local y del PR (historias 1 y 2); (2) publicación, modo producción y alertas (historias 3 y 4). | Cumple |
| IX. ADR-002 | Sigue D3 (Compose en el runner, k6 de 60 s, `/metrics`, memoria del contenedor, captura como artefacto, GHCR). ADR-008 precisa el exportador y que el perfil `prod` es un archivo aparte. | Cumple |
| X. Diseño | El panel de Grafana usa la paleta de la guía de diseño en sus series y umbrales. | Cumple |
| XI. Modelo de datos | [data-model.md](data-model.md) documenta métricas, JSON y reglas; no hay colecciones nuevas. | Cumple |
| XII. Seguridad | `/metrics` en puerto interno con token; rutas de diagnóstico que no existen sin token; Grafana sin acceso anónimo ni contraseñas por defecto (`${VAR:?}`); imagen sin dependencias de desarrollo, sin `.env` (`.dockerignore`) y con usuario no root; `APP_DEBUG=false`. | Cumple |
| XIII. Entorno reproducible | Todo con `docker compose`, versiones fijadas; k6 también como servicio, así que la prueba se reproduce en local. | Cumple |
| XIV. SDD | Ciclo completo; ADR-008 para las decisiones de arquitectura; cambios en archivos compartidos avisados en el PR. | Cumple |
| XV. Idioma | Documentación, panel, alertas y comentario en español; código y nombres de métricas en inglés. | Cumple |

**Resultado:** sin violaciones. Revisión posterior al diseño: sin cambios; las dependencias nuevas quedan en la tabla de complejidad.

## Arquitectura

```mermaid
flowchart LR
  subgraph App[Imagen prod: FrankenPHP]
    MW[RecordRequestMetrics<br/>middleware] --> REG[MetricsRegistry<br/>promphp + APCu]
    PUB[":8080 público<br/>/metrics = 404"]
    INT[":9180 interno<br/>/metrics + token"] --> REG
  end
  K6[k6<br/>pr.js / alertas.js] --> PUB
  PROM[(Prometheus)] -->|raspa 5 s| INT
  PROM -->|raspa| CAD[cAdvisor<br/>memoria]
  GRAF[Grafana<br/>panel + alertas] --> PROM
  GRAF -->|webhook| DISC[Discord del equipo]
  REN[Renderizador] --> GRAF
```

**Flujo del PR (job `monitoreo`):** checkout → buildx `target: prod` con caché gha (`pmbok-app:ci`) mientras se descargan las imágenes del perfil → `compose.prod.yaml up --wait` (app, mongodb, prometheus, grafana, cadvisor) → `migrate --seed` → k6 `pr.js` (10 s de calentamiento + 60 s) → espera 10 s → 4 consultas a Prometheus → `renderer` up y captura de `pmbok-app` → `monitoreo.json` + `panel.png` como artefacto → `down -v`. El job `informe` (`needs: [verificaciones, monitoreo]`) amplía el comentario ([contracts/comentario-monitoreo.md](contracts/comentario-monitoreo.md)).

**Flujo de `main`:** `publicar.yml` → build `prod` → prueba de humo → push `sha-<commit>` y `latest` a GHCR. En la máquina de demostración: `docker compose -f compose.prod.yaml --env-file .env.prod up -d`.

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/011-observabilidad/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   ├── metricas.md
│   ├── monitoreo-json.md
│   ├── comentario-monitoreo.md
│   └── alertas.md
├── checklists/requirements.md
└── tasks.md              # lo crea /speckit-tasks
```

### Código fuente

```text
.github/
├── workflows/
│   ├── calidad.yml                 # COMPARTIDO: job monitoreo, informe con needs nuevos, node --test
│   └── publicar.yml                # nuevo: GHCR al fusionar en main
└── scripts/
    ├── informe-pr.cjs              # COMPARTIDO: sección Monitoreo y aprobación
    ├── informe-pr.test.cjs
    ├── monitoreo.cjs               # nuevo: consultas a Prometheus → monitoreo.json (funciones puras + CLI)
    ├── monitoreo.test.cjs
    └── fixtures/monitoreo-{ok,error}.json

src/
├── app/
│   ├── Http/Middleware/RecordRequestMetrics.php
│   ├── Http/Controllers/MetricsController.php
│   ├── Http/Controllers/DiagnosticsController.php
│   └── Services/MetricsRegistry.php        # normaliza etiquetas y envuelve promphp/APCng
├── bootstrap/app.php                       # COMPARTIDO: registra el middleware global
├── config/metrics.php                      # enabled, token, buckets, exclusiones
├── routes/web.php                          # COMPARTIDO: /metrics y diagnóstico condicional
├── composer.json                           # COMPARTIDO: promphp/prometheus_client_php
├── compose.yaml                            # COMPARTIDO: perfiles monitoreo y carga para desarrollo
├── compose.prod.yaml                       # nuevo: PR y producción
├── .env.example / .env.prod.example        # variables nuevas
├── .dockerignore                           # nuevo
├── docker/app/
│   ├── Dockerfile                          # COMPARTIDO: stages dev y prod
│   ├── Caddyfile                           # nuevo: :8080 y :9180
│   ├── start-prod.sh                       # nuevo
│   └── php/apcu.ini
├── monitoring/
│   ├── prometheus/prometheus.yml           # PR y producción (app:9180)
│   ├── prometheus/prometheus.dev.yml       # desarrollo (app:8000)
│   ├── grafana/provisioning/datasources/prometheus.yaml
│   ├── grafana/provisioning/dashboards/pmbok.yaml
│   ├── grafana/provisioning/alerting/rules.yaml
│   ├── grafana/provisioning/alerting-discord/{contact-point,policies}.yaml
│   ├── grafana/dashboards/pmbok.json
│   ├── grafana/entrypoint.sh               # copia el contact point solo con webhook
│   ├── grafana/init-viewer.sh              # usuario de solo lectura
│   └── k6/{pr.js,alertas.js}
└── tests/
    ├── Feature/Metrics/MetricsEndpointTest.php
    ├── Feature/Metrics/RecordRequestMetricsTest.php
    ├── Feature/Metrics/DiagnosticsTest.php
    └── Unit/MetricsRegistryTest.php

.gitignore                                  # COMPARTIDO: !.env.prod.example
AGENTS.md, README.md                        # COMPARTIDOS: comandos nuevos (FR-026)
docs/decisions/ADR-008-...md                # nuevo
```

**Decisión de estructura:** el código de la app sigue en `src/` (ADR-003); la configuración de monitoreo se agrupa en `src/monitoring/` porque la montan los tres entornos. Los scripts del CI siguen en `.github/scripts/` junto a `informe-pr.cjs`.

**Archivos compartidos que se tocan** (aviso obligatorio en el PR, regla 9 de AGENTS.md; `AGENTS.md` y la CI son además archivos de la regla 8, que exige la aprobación del equipo: como en la spec 001, se cambian dentro del PR de la spec, que ya requiere una aprobación, con una sección del PR que los lista, en lugar de abrir una rama aparte, porque el equipo solo usa ramas de spec): `calidad.yml`, `informe-pr.cjs`, `bootstrap/app.php`, `routes/web.php`, `composer.json`, `compose.yaml`, `Dockerfile`, `.gitignore`, `AGENTS.md` y `README.md`. Los cambios en `routes/web.php` y `bootstrap/app.php` son de pocas líneas para no chocar con la spec 009.

## Entrega en dos PR

| PR | Historias | Contenido |
|---|---|---|
| 1 | 1 y 2 (P1, P2) | Middleware y `/metrics`, Dockerfile `prod`, `compose.prod.yaml` sin alertas, monitoreo local, panel, k6, job `monitoreo`, comentario ampliado |
| 2 | 3 y 4 (P3, P4) | `publicar.yml`, `.env.prod.example`, `grafana-init`, reglas y contact point, rutas de diagnóstico, `alertas.js`, documentación de producción |

## Acciones manuales (no se pueden hacer desde el código)

1. Añadir el check `monitoreo` a la protección de `main` (tras el PR 1).
2. Poner público el paquete de GHCR tras la primera publicación (tras el PR 2).
3. Crear el webhook de Discord del equipo y ponerlo en `.env.prod` de la máquina de demostración.

## Complexity Tracking

| Añadido | Por qué hace falta | Alternativa más simple descartada |
|---|---|---|
| `promphp/prometheus_client_php` + extensión `apcu` | FR-001: latencia por ruta con concurrencia y < 5 ms | Contadores propios en MongoDB: una escritura por petición, más lento y más código |
| FrankenPHP en el target `prod` | Concurrencia real para que la carga mida la app; servidor apto para producción | `artisan serve`: atiende de una en una y no es para producción. php-fpm + nginx: dos contenedores y otra imagen para los activos (ADR-008) |
| Servicios Prometheus, Grafana, cAdvisor, k6 y renderizador | Los exige el enunciado §7.4 y ADR-002 D3 | Ninguna: son el requisito |
| `compose.prod.yaml` aparte | El override de desarrollo montaría el código sobre la imagen | Perfil en `compose.yaml` (ADR-008) |

## Resultado de SC-007 (sobrecarga del registro de métricas)

Medido el 2026-12-09 con la imagen `prod` en local (prueba `pr.js`, p95 de k6 en ms), dos corridas cada una:

| Corrida | Con métricas | Sin métricas (`METRICS_ENABLED=false`) | Diferencia |
|---|---|---|---|
| 1 | 9,6 | 8,3 | 1,3 |
| 2 | 8,2 | 8,1 | 0,1 |

La diferencia de p95 es menor de 5 ms: cumple SC-007.
