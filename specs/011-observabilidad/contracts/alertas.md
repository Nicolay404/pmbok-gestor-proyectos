# Contrato: alertas, panel y modo producción

**Requisitos:** FR-013, FR-014, FR-017 a FR-025 | **Investigación:** R11 a R15

## Reglas de alerta (`src/monitoring/grafana/provisioning/alerting/rules.yaml`)

| uid | Nombre visible | Consulta | Umbral | `for` |
|---|---|---|---|---|
| `pmbok-errores-5xx` | Tasa de errores 5xx alta | `sum(rate(pmbok_http_request_duration_seconds_count{status=~"5.."}[1m])) / sum(rate(pmbok_http_request_duration_seconds_count[1m]))` | `> 0.05` | `5m` |
| `pmbok-latencia-p95` | Latencia p95 alta | `histogram_quantile(0.95, sum by (le) (rate(pmbok_http_request_duration_seconds_bucket[1m])))` | `> 1` | `5m` |

- Grupo `pmbok`, `interval: 30s`, carpeta `PMBOK`.
- `noDataState: OK` (sin tráfico no hay alerta), `execErrState: Error`.
- Anotación `summary`, por ejemplo: `Errores 5xx: {{ humanizePercentage $values.B.Value }} (umbral 5 %)` y `Latencia p95: {{ humanizeDuration $values.B.Value }} (umbral 1 s)`.
- Anotaciones `__dashboardUid__ = pmbok-app` y `__panelId__` del panel correspondiente (enlace al panel en la notificación).

## Notificación (FR-023a)

| Archivo | Contenido |
|---|---|
| `provisioning/alerting-discord/contact-point.yaml` | Contact point `equipo-discord`, `type: discord`, `url: $DISCORD_WEBHOOK_URL` |
| `provisioning/alerting-discord/policies.yaml` | Política por defecto → `equipo-discord`, `group_by: [alertname]`, `repeat_interval: 4h` |

El provisioning del repositorio se monta de solo lectura en `/etc/grafana/provisioning-src`; el entrypoint lo copia a `/etc/grafana/provisioning` y añade esa carpeta **solo si** `DISCORD_WEBHOOK_URL` no está vacía (nunca escribe en la copia de trabajo). Sin webhook, Grafana arranca igual y las alertas se ven en Alerting → Alert rules y en su historial. La resolución también se notifica.

## Panel (`src/monitoring/grafana/dashboards/pmbok.json`)

Ver [data-model.md §4](../data-model.md). Lo cargan desarrollo, PR y producción con el mismo provisioning (`provisioning/dashboards/pmbok.yaml`, `allowUiUpdates: false`). Datasource provisionado `Prometheus` con `uid: prometheus`.

## Acceso a Grafana en producción (FR-020)

| Variable de `.env.prod` | Uso |
|---|---|
| `GF_ADMIN_USER`, `GF_ADMIN_PASSWORD` | Administrador del equipo. Obligatorias (`${VAR:?}`) |
| `GF_VIEWER_USER`, `GF_VIEWER_PASSWORD` | Usuario de solo lectura para el ingeniero; lo crea `grafana-init`. Obligatorias |
| `DISCORD_WEBHOOK_URL` | Opcional |

`GF_AUTH_ANONYMOUS_ENABLED=false`, `GF_USERS_ALLOW_SIGN_UP=false`, `GF_SERVER_ROOT_URL` definido para que los enlaces de las notificaciones funcionen.

## Modo producción (`src/compose.prod.yaml`)

| Servicio | Imagen | Publicado | Notas |
|---|---|---|---|
| `app` | `${APP_IMAGE:-ghcr.io/nicolay404/pmbok-gestor-proyectos:latest}` | `${APP_PORT:-8080}:8080` | `APP_ENV=production`, `APP_DEBUG=false`; `:9180` solo `expose` |
| `mongodb` | `mongo:8.0` | No | Volumen persistente |
| `prometheus` | `prom/prometheus:v3.16.0` | Solo `127.0.0.1:${PROMETHEUS_PORT:-9090}` | Retención 15 días, raspado cada 5 s; token de `/run/secrets/metrics_token` |
| `grafana` | `grafana/grafana:13.4.0` | `${GRAFANA_PORT:-3000}:3000` | Provisioning de datasource, panel y alertas |
| `grafana-init` (PR 2) | `curlimages/curl` (versión fijada) | No | Crea el usuario de solo lectura y termina |
| `cadvisor` | `ghcr.io/google/cadvisor:v0.61.1` | No | Memoria del contenedor |
| `renderer` (perfil `captura`) | `grafana/grafana-image-renderer:v5.12.13` | No | Solo en el PR |
| `k6` (perfil `carga`) | `grafana/k6:2.4.0` | No | Prueba de carga y de alertas |

Comando único: `docker compose -f compose.prod.yaml --env-file .env.prod up -d`. En el PR, el job `monitoreo` usa el mismo archivo con un `.env.ci` efímero generado con valores aleatorios.

**PR 1** incluye `app`, `mongodb`, `prometheus`, `grafana` (sin alertas), `cadvisor`, `renderer` y `k6`; **PR 2** añade `grafana-init`, las variables obligatorias con `${VAR:?}`, las reglas y el contact point.

## Rutas de diagnóstico (FR-025)

| Ruta | Efecto | Condición |
|---|---|---|
| `GET /_diagnostico/error` | Responde 500 | Registrada solo si `config('metrics.diagnostics_token')` no está vacío; cabecera `X-Diagnostico-Token` válida; throttle 600/min |
| `GET /_diagnostico/lento?ms=1500` | Responde 200 tras esperar `ms` | Igual; `ms` validado con `SlowDiagnosticRequest` (entero de 0 a 3000, por defecto 1500; 422 si no) |

Sin el token, ambas rutas no existen (404). Tests Pest: no registradas sin token; 403 con token incorrecto; 500 con token correcto; 422 con `ms` inválido y espera con `ms` válido.

## Publicación (`.github/workflows/publicar.yml`)

`push` a `main` y `workflow_dispatch`; permisos `contents: read` y `packages: write`; build `target: prod`, prueba de humo, push de `sha-<commit>` y `latest`. Ver [data-model.md §6](../data-model.md).
