# Investigación (fase 0): Observabilidad en CI/CD

**Spec**: [spec.md](spec.md) | **Fecha**: 2026-12-08

Versiones verificadas el 2026-12-08 en Packagist, PECL, Docker Hub y las páginas de releases de GitHub. Se fijan en los archivos para que el entorno sea reproducible (principio XIII).

| Componente | Versión fijada |
|---|---|
| `promphp/prometheus_client_php` | ^2.15 (2.15.1) |
| Extensión PECL `apcu` | 5.1.28 |
| FrankenPHP (imagen base de producción) | `dunglas/frankenphp:1.14.1-php8.4` |
| Prometheus | `prom/prometheus:v3.16.0` |
| Grafana | `grafana/grafana:13.4.0` |
| Renderizador de imágenes de Grafana | `grafana/grafana-image-renderer:v5.12.13` |
| cAdvisor | `ghcr.io/google/cadvisor:v0.61.1` |
| k6 | `grafana/k6:2.4.0` |
| Acciones | `docker/setup-buildx-action@v4`, `docker/build-push-action@v7`, `docker/login-action@v4`, `docker/metadata-action@v6`, `actions/upload-artifact@v7` |

---

## R1. Cómo exponer las métricas de la aplicación

- **Decisión:** `promphp/prometheus_client_php` con el adaptador **APCng** sobre la extensión `apcu`, y un middleware global propio (`RecordRequestMetrics`) que mide con `hrtime(true)` y registra una sola métrica: el histograma `pmbok_http_request_duration_seconds` con las etiquetas `route`, `method` y `status`. Su `_count` sirve de contador de peticiones, así que no hace falta un contador aparte. Buckets: `0.001, 0.0025, 0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10` (incluye `le="1"`, que usa la alerta de latencia; los dos primeros se añadieron al medir la imagen de producción, que responde en unos 5 ms y dejaba el p95 sin resolución).
- **Justificación:** APCu guarda los contadores en memoria compartida del proceso. Funciona con el servidor embebido de desarrollo (con `apc.enable_cli=1`, porque es un proceso de larga vida) y con FrankenPHP en producción (hilos de un mismo proceso). Cada observación son unas pocas operaciones atómicas (decenas de microsegundos), muy por debajo de los 5 ms de FR-004. El registro va dentro de `try/catch (\Throwable)` con un aviso en el log; nunca relanza (FR-004). Si el contenedor se reinicia, los contadores vuelven a cero y `rate()` lo gestiona.
- **Alternativas descartadas:**
  - Adaptador Redis: añade un servicio fuera del stack, con su ADR y latencia de red.
  - Adaptador PDO/SQLite o fichero: una escritura con bloqueo por petición; con concurrencia se serializa.
  - Adaptador InMemory: se pierde al terminar cada petición.
  - `spatie/laravel-prometheus`: solo expone gauges calculados al consultar; no mide la latencia por petición (FR-001).
  - Métricas del servidor web (Caddy o nginx): no conocen la plantilla de ruta de Laravel y no cumplen el caso límite de rutas con identificadores.

## R2. Servidor de la imagen publicable y del entorno del PR

- **Decisión:** **FrankenPHP 1.14 en modo clásico** (sin modo worker) para el target `prod` del Dockerfile. El mismo target se usa en el entorno efímero del PR y en producción. `php artisan serve` queda solo para desarrollo local (target `dev`, sin cambios). Ver [ADR-007](../../docs/decisions/ADR-007-observabilidad-y-servidor-de-produccion.md).
- **Justificación:** `artisan serve` atiende las peticiones de una en una; con carga, el p95 mediría la cola y no la aplicación, y el manual de PHP lo desaconseja en producción. FrankenPHP es un solo contenedor con concurrencia real por hilos, sirve `public/build` sin otra imagen y comparte APCu entre hilos. En modo clásico Laravel se ejecuta igual que con php-fpm (cada petición arranca limpia), así que no hay riesgo de estado compartido entre peticiones. Que el PR use la misma imagen que producción hace que sus métricas signifiquen algo.
- **Alternativas descartadas:**
  - php-fpm con nginx: dos contenedores; nginx necesita los activos compilados, lo que obliga a publicar una segunda imagen o a compartir un volumen. Es más configuración que mantener.
  - `artisan serve` con `PHP_CLI_SERVER_WORKERS`: sigue sin ser apto para producción y no está documentado que los procesos hijos compartan APCu.
  - FrankenPHP en modo worker: más rendimiento, pero cambia el ciclo de vida de Laravel (estado entre peticiones) y exigiría Octane.

## R3. Protección de `/metrics` (FR-003)

- **Decisión:** en producción y en el PR, el Caddyfile tiene dos sitios: `:8080` (publicado) responde 404 en `/metrics`, y `:9180` (solo `expose` en la red interna de Compose, nunca `ports`) sirve únicamente `/metrics`. Como segunda barrera, el controlador exige el token `METRICS_TOKEN` (comparado con `hash_equals`) cuando la variable no está vacía. Prometheus no expande variables en su configuración, así que el token le llega como secret de Compose (`secrets: metrics_token: environment: METRICS_TOKEN`, montado en `/run/secrets/metrics_token`) y lo envía con `authorization.credentials_file`. En desarrollo `METRICS_TOKEN` está vacío por defecto: `/metrics` está en el puerto normal sin token y `prometheus.dev.yml` raspa sin autenticación. La ruta se registra fuera del grupo `web` (sin sesión ni cookies), para no crear una sesión en cada raspado.
- **Alternativas descartadas:** lista blanca por IP (con la NAT de Docker la IP de origen no es fiable); ruta pública sin protección.

## R4. Memoria del contenedor (FR-002)

- **Decisión:** cAdvisor con `--docker_only=true --housekeeping_interval=5s --store_container_labels=true` y los montajes estándar de solo lectura. Se consulta `container_memory_working_set_bytes` filtrada por `container_label_com_docker_compose_service="app"` (el nombre del contenedor cambia según el proyecto de Compose; la etiqueta no).
- **Justificación:** `working_set` excluye la caché de páginas reclamable (`usage_bytes` sobrestima). En el runner `ubuntu-latest` Docker es nativo. En Docker Desktop con WSL2 suele funcionar, pero las etiquetas a veces faltan: el quickstart incluye comprobarlo.
- **Plan B (solo si cAdvisor falla en CI):** muestrear `docker stats --no-stream` cada 5 s durante la prueba y guardar el máximo. No se usa salvo que la verificación del PR lo demuestre necesario.
- **Descartado:** `memory_get_peak_usage()` (mide desde la propia app; FR-002 lo prohíbe).

## R5. Cardinalidad de las etiquetas

- **Decisión:** `route` = `$request->route()?->uri()` (la plantilla, por ejemplo `proyectos/{project}`), o el valor fijo `unmatched` si no hay ruta. `method` se limita a GET, POST, PUT, PATCH, DELETE, HEAD y OPTIONS (otro valor = `OTHER`). `status` es el código exacto. No se registran `/metrics`, `/up` ni `build/*`.
- **Justificación:** se usa la URI y no el nombre porque no todas las rutas tienen nombre. Un 404 dentro de una ruta existente conserva su plantilla.

## R6. Estructura del pipeline del PR

- **Decisión:** un job nuevo `monitoreo` en el workflow `calidad.yml`, **en paralelo** a `verificaciones` (sin `needs`), con `timeout-minutes: 7`. El job `informe` pasa a `needs: [verificaciones, monitoreo]` y sigue con `if: always()`. La imagen `prod` se construye con buildx y caché `type=gha` (`load: true`, etiqueta `pmbok-app:ci`). El job sube el artefacto `informe-monitoreo` con `monitoreo.json` y `panel.png`. Se añade además `node --test .github/scripts/` en `verificaciones` (hoy esos tests no corren en CI). Se ejecutan dentro del contenedor con el glob de AGENTS.md (`node --test "/var/www/ci-scripts/*.test.cjs"`), igual en local y en CI (constitución XIII). `monitoreo` debe añadirse como check obligatorio en la protección de `main` (acción manual del dueño del repositorio).
- **Justificación:** en serie sumaría unos 5 minutos; en paralelo se solapa con SonarCloud, el paso más lento. Estimación del job: 4 a 5 minutos (FR-012, SC-002).
- **Ajuste de la spec:** FR-005 decía "después de las verificaciones de calidad"; pasa a "en la misma ejecución que las verificaciones de calidad", porque el orden no aporta nada y alarga el pipeline.
- **Descartado:** `needs: verificaciones` (más lento); compartir la imagen con `docker save` (más lento que la caché gha); un Compose distinto solo para CI (rompe FR-013).

## R7. Prueba de carga

- **Decisión:** k6 (`grafana/k6:2.4.0`) como servicio de Compose con el perfil `carga`, en la misma red que la app. Guion `src/monitoring/k6/pr.js`:
  - `setup()`: inicia sesión una vez y extrae los identificadores de proyecto de `/proyectos`.
  - Login con CSRF: `GET /iniciar-sesion`, leer `input[name=_token]`, `POST /iniciar-sesion`; el cookie jar de cada usuario virtual conserva la sesión. Usuarios de demostración repartidos entre los usuarios virtuales.
  - Iteración: login (solo la primera), `/proyectos`, `/proyectos/{id}`, `/estado`, `sleep(1)`; cada petición con la etiqueta `name`.
  - Escenarios: `calentamiento` de 10 s que no cuenta, y `carga` con `constant-arrival-rate` de 4 iteraciones/s durante 60 s (`preAllocatedVUs: 10`, `maxVUs: 30`).
  - Sin `thresholds` que hagan fallar el proceso: las métricas son informativas (FR-011).
- **Justificación:** una tasa de llegada fija genera el mismo tráfico aunque cambie la latencia, lo que da cifras comparables (SC-003). La carga ligera evita saturar la CPU del runner. Como servicio de Compose, el mismo comando funciona en local (FR-016).
- **Descartado:** `constant-vus` (el RPS depende de la latencia); think time aleatorio; k6 instalado en el runner.

## R8. Cálculo de las cuatro métricas

- **Decisión:** `monitoreo.cjs` corre en el runner contra `PROMETHEUS_URL` (en el PR, `http://127.0.0.1:9090`: Prometheus se publica solo en la interfaz local); en local se ejecuta dentro del contenedor `app` con `PROMETHEUS_URL=http://prometheus:9090`. Las cuatro métricas salen de Prometheus (ADR-002 D3) con una consulta instantánea `GET /api/v1/query?time=<fin>`, 10 s después del fin del escenario `carga` (dos raspados). `W` es la duración del escenario. Prometheus raspa cada 5 s. El resumen de k6 (`--summary-export`) solo se guarda como control y para distinguir "no hubo peticiones" de un fallo. Las consultas están en [contracts/monitoreo-json.md](contracts/monitoreo-json.md). Un vector vacío o `NaN` se escribe como `null` ("sin datos"); un 0 es un 0 real.
- **Descartado:** solo el resumen de k6 (no da la memoria y contradice el ADR); `docker stats` (una sola muestra).

## R9. Captura del panel en el PR

- **Decisión:** el renderizador de imágenes de Grafana se levanta **después** de k6 (para no competir por CPU durante la medición). Grafana usa `GF_RENDERING_SERVER_URL`, `GF_RENDERING_CALLBACK_URL` y un token compartido con el renderizador. Como Grafana no tiene acceso anónimo, la captura se pide con autenticación básica del admin del `.env.ci` efímero: `GET /render/d/<uid>/<slug>?orgId=1&from=<ms>&to=<ms>&width=1600&height=1000&tz=UTC&kiosk=1&theme=light` (3 reintentos, 45 s máximo) y se sube con `actions/upload-artifact@v7` y `archive: false`. El comentario enlaza el `artifact-url`. Que falle la captura no bloquea: el comentario muestra "Captura no disponible" con el motivo.
- **Justificación:** cumple ADR-002 D3, no crea ramas (regla del equipo) y no necesita permisos de escritura. El enlace exige haber iniciado sesión en GitHub, lo que vale para el equipo y el evaluador.
- **Descartado:** acceso anónimo a Grafana (difiere de producción); imagen en data URI (GitHub no la muestra); asset de una pre-release (crea etiquetas, necesita `contents: write` y falla en forks).

## R10. Cambios en el comentario del PR

- **Decisión:** `informe-pr.cjs` recibe un campo nuevo `monitoring` (el JSON) y `monitoringResult` (el resultado del job). Una función pura nueva `buildMonitoringSection()` arma la sección "Monitoreo" ([contracts/comentario-monitoreo.md](contracts/comentario-monitoreo.md)). `approved` exige además `monitoringResult === 'success'` y `monitoring.status === 'ok'`; los valores de las métricas nunca cuentan (FR-011). Se mantiene el marcador y el comentario único.

## R11. Imagen publicable y publicación

- **Decisión:** Dockerfile multi-stage en `src/docker/app/Dockerfile`: `dev` (el actual, sin cambios de comportamiento), `prod-base` (FrankenPHP con `install-php-extensions mongodb bcmath intl zip pcntl opcache apcu`, `php.ini-production`, opcache con `validate_timestamps=0`), `vendor` (Composer sin dev, autoload optimizado), `assets` (`node:22-bookworm-slim`, `npm ci && npm run build`, con el `vendor/` disponible porque Tailwind escanea vistas de paquetes) y `prod` (código, `vendor` y `public/build`, usuario no root, `docker/app/start-prod.sh`). `start-prod.sh` ejecuta `config:cache route:cache view:cache event:cache` y `migrate --force`, y arranca FrankenPHP. `.dockerignore` nuevo.
- Workflow nuevo `.github/workflows/publicar.yml`: `push` a `main` y `workflow_dispatch`; `permissions: contents: read, packages: write`; build con `load: true` y prueba de humo (`php artisan --version`), luego push a `ghcr.io/nicolay404/pmbok-gestor-proyectos` con las etiquetas `sha-<commit>` y `latest` y la etiqueta OCI `org.opencontainers.image.source`. Solo `linux/amd64`.
- **Paso manual:** GHCR crea el paquete como privado la primera vez; el dueño del repositorio lo pone en público una vez (documentado en el quickstart).
- **Descartado:** publicar en tags (la spec no lo pide); multiarquitectura con QEMU (supera los 15 minutos); un PAT en lugar de `GITHUB_TOKEN`.

## R12. Modo producción

- **Decisión:** archivo aparte `src/compose.prod.yaml` con nombre de proyecto propio. En el PR no hay `.env.prod` ni secretos (tampoco en forks): el job genera un `.env.ci` con valores aleatorios (`openssl rand`) para todas las variables obligatorias y lo pasa con `--env-file`; los datos de demostración se cargan con `db:seed --force` (en producción Laravel pide confirmación). Se levanta con `docker compose -f compose.prod.yaml --env-file .env.prod up -d`. Servicios: `app` (`image: ${APP_IMAGE:-ghcr.io/nicolay404/pmbok-gestor-proyectos:latest}`), `mongodb`, `prometheus` (retención 15 días), `grafana`, `grafana-init` y `cadvisor`; con perfiles, `renderer` (`captura`) y `k6` (`carga`). El mismo archivo se usa en el PR con `APP_IMAGE=pmbok-app:ci`, así que PR y producción comparten definición (FR-013). Secretos en `.env.prod` (ignorado por git) con `.env.prod.example` versionado; las obligatorias usan `${VAR:?mensaje}` para que Compose falle si faltan (FR-020). Solo se publican la app y Grafana.
- **Justificación:** `compose.override.yaml` se carga solo con `compose.yaml` y montaría el código encima de la imagen; un archivo aparte lo evita. ADR-002 D3 decía "perfil `prod`"; ADR-007 registra que se implementa como este archivo.
- **Descartado:** perfiles dentro de `compose.yaml` (choque con el override y con el servicio `app` de desarrollo).

## R13. Alertas

- **Decisión:** alerting unificado de Grafana provisionado por archivo, sin Alertmanager. Grupo con `interval: 30s`. Reglas (consulta, reducción `last`, umbral):
  - Errores: `sum(rate(pmbok_http_request_duration_seconds_count{status=~"5.."}[1m])) / sum(rate(pmbok_http_request_duration_seconds_count[1m])) > 0.05` con `for: 5m`.
  - Latencia: `histogram_quantile(0.95, sum by (le) (rate(pmbok_http_request_duration_seconds_bucket[1m]))) > 1` con `for: 5m`.
  - `noDataState: OK`, `execErrState: Error`. Anotaciones con valor, umbral y enlace al panel (`__dashboardUid__`, `__panelId__`).
  - Ventana `[1m]` y no `[5m]`: con `[5m]` la proporción tarda unos 2,5 minutos en cruzar el umbral y, sumados al `for`, se incumpliría SC-006 (menos de 7 minutos).
- Canal: contact point de Discord con `url: $DISCORD_WEBHOOK_URL`. Un contact point con URL vacía rompe el provisioning. El provisioning del repositorio se monta de solo lectura en `/etc/grafana/provisioning-src`; el entrypoint lo copia a `/etc/grafana/provisioning` (dentro del contenedor, sin tocar la copia de trabajo) y añade el contact point y la política **solo si** la variable no está vacía; sin ella, las alertas siguen visibles en el panel (FR-023a).
- **Descartado:** reglas de Prometheus con Alertmanager (dos piezas más y el historial no queda en Grafana).

## R14. Usuario de solo lectura

- **Decisión:** servicio `grafana-init` (`curlimages/curl` con versión fijada, `restart: "no"`) que espera a `/api/health`, crea el usuario `GF_VIEWER_USER` con `POST /api/admin/users` (si ya existe, actualiza la contraseña) y le asigna el rol `Viewer`. Además `GF_AUTH_ANONYMOUS_ENABLED=false`, `GF_USERS_ALLOW_SIGN_UP=false` y paneles provisionados con `allowUiUpdates: false`.
- **Descartado:** acceso anónimo (lo prohíbe la spec); crear el usuario a mano (no es reproducible).

## R15. Comprobación de las alertas (FR-025)

- **Decisión:** rutas `/_diagnostico/error` y `/_diagnostico/lento` que **solo se registran** si `config('metrics.diagnostics_token')` no está vacío (se lee de la configuración y no con `env()`, porque producción usa `config:cache`), exigen la cabecera `X-Diagnostico-Token` (`hash_equals`) y tienen throttle de 600/min. El parámetro `ms` de `/lento` se valida con un Form Request (entero de 0 a 3000; constitución XII). Un guion `src/monitoring/k6/alertas.js` envía 10 peticiones/s (1 de error y 9 normales, un 10 %) durante 6 minutos, por debajo del throttle. Procedimiento: definir el token en `.env.prod` solo en la máquina de demostración, recrear la app, ejecutar el guion y quitar el token. Comprobación sin código: `docker compose pause mongodb`.
- **Descartado:** rutas inexistentes (dan 404, no 5xx); una ruta siempre activa.

## R16. Riesgos

| Riesgo | Mitigación |
|---|---|
| Descarga de imágenes grandes en CI (renderizador con Chromium) | `pull` en paralelo al build y versiones fijadas |
| Variación del runner compartido | Calentamiento, tasa fija, opcache y cachés de Laravel, renderizador fuera de la medición |
| cAdvisor sin etiquetas en algún entorno | Filtro por etiqueta de Compose; plan B con `docker stats` |
| Paquete de GHCR privado | Paso manual documentado y verificación con `docker pull` sin login |
| Nombres de métricas distintos en reglas y exportador | Un único nombre de métrica en el contrato y un test que valida las consultas de las reglas |
| `.env.prod` subido por error | `.env.*` ya está en `.gitignore`; se añade la excepción `!.env.prod.example` |
| Cambio de servidor (FrankenPHP) poco conocido por el equipo | Solo afecta al target `prod`; el desarrollo sigue con `artisan serve`. ADR-007 explica cómo revertir |
