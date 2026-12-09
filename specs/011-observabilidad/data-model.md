# Modelo de datos: Observabilidad en CI/CD

**Spec**: [spec.md](spec.md) | **Investigación**: [research.md](research.md)

Esta spec **no añade colecciones a MongoDB**. Sus datos son series de tiempo en Prometheus, archivos JSON de la ejecución del pipeline y configuración versionada de Grafana. Este documento fija los nombres, tipos y reglas de validación de cada uno, porque los comparten el exportador, las consultas, las alertas, el panel y el comentario del PR.

## 1. MétricaDePetición (serie de Prometheus)

Origen: middleware `RecordRequestMetrics` de la aplicación, almacenado en APCu y expuesto en `/metrics` ([contracts/metricas.md](contracts/metricas.md)).

| Campo | Tipo | Regla |
|---|---|---|
| `name` | constante | `pmbok_http_request_duration_seconds` (histograma). Genera `_bucket`, `_sum` y `_count` |
| `route` | etiqueta, texto | Plantilla de la ruta de Laravel (`proyectos/{project}`) o `unmatched`. Nunca la URL con identificadores |
| `method` | etiqueta, enum | `GET`, `POST`, `PUT`, `PATCH`, `DELETE`, `HEAD`, `OPTIONS` u `OTHER` |
| `status` | etiqueta, texto | Código HTTP de la respuesta, de `100` a `599` |
| `le` | etiqueta, enum | Límites del bucket en segundos: `0.001, 0.0025, 0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10, +Inf` |

- **Exclusiones:** no se registran `/metrics`, `/up` ni `build/*`.
- **Ciclo de vida:** los contadores son acumulativos desde el arranque del contenedor; se reinician al recrearlo (Prometheus lo gestiona con `rate()` e `increase()`).
- **Cardinalidad máxima esperada:** unas 60 rutas × 3 métodos habituales × 6 códigos habituales × 12 buckets; muy por debajo de lo que soporta Prometheus.

## 2. MemoriaDelContenedor (serie de Prometheus)

Origen: cAdvisor.

| Campo | Tipo | Regla |
|---|---|---|
| `name` | constante | `container_memory_working_set_bytes` |
| `container_label_com_docker_compose_service` | etiqueta | `app` para la aplicación |

## 3. ResultadoDeCarga (`monitoreo.json`)

Origen: job `monitoreo` del workflow `calidad.yml`; lo consume `informe-pr.cjs`. Contrato completo en [contracts/monitoreo-json.md](contracts/monitoreo-json.md).

| Campo | Tipo | Regla |
|---|---|---|
| `version` | entero | `1` |
| `status` | enum | `ok` (se midió) o `error` (no se pudo medir) |
| `reason` | texto o `null` | Obligatorio si `status = error`; `null` si `ok` |
| `sha` | texto | Commit del PR (40 caracteres hexadecimales) |
| `window` | objeto o `null` | `null` solo si `status = error` |
| `window.start`, `window.end` | fecha ISO 8601 UTC | `end > start` |
| `window.seconds` | entero | Duración del escenario `carga`, de 30 a 120 |
| `metrics.p95_ms` | número ≥ 0 o `null` | Latencia p95 en milisegundos |
| `metrics.error_rate_pct` | número de 0 a 100 o `null` | Respuestas 5xx sobre el total |
| `metrics.rps` | número ≥ 0 o `null` | Peticiones por segundo |
| `metrics.memory_max_mb` | número ≥ 0 o `null` | Memoria máxima de la app en MB |
| `k6.requests` | entero ≥ 0 o `null` | Peticiones que envió k6 (control) |
| `k6.p95_ms` | número ≥ 0 o `null` | p95 visto por el cliente (control) |
| `panel.available` | booleano | `true` si se generó `panel.png` |
| `panel.reason` | texto o `null` | Motivo si `available = false` |

- **Regla `null` frente a 0:** `null` significa "sin datos" (vector vacío o `NaN`); `0` es una medición real.
- **Transición:** el archivo se escribe una sola vez al final del job. Si el job se cancela por tiempo, no existe, y `informe-pr.cjs` lo trata como `status = error` con el motivo "tiempo agotado".

## 4. PanelDeMonitoreo (JSON de Grafana versionado)

Origen: `src/monitoring/grafana/dashboards/pmbok.json`. Lo cargan los tres entornos por provisioning.

| Campo | Regla |
|---|---|
| `uid` | `pmbok-app` (fijo: lo usan la captura del PR y los enlaces de las alertas) |
| `title` | `PMBOK · Aplicación` |
| Paneles obligatorios (FR-014) | Peticiones por segundo, latencia p50 y p95, tasa de errores 5xx, memoria de la app, rutas más lentas (tabla p95 por `route`) |
| Variables | Ninguna obligatoria; el rango de tiempo por defecto es de 15 minutos |
| Edición | `allowUiUpdates: false` en producción; los cambios entran por PR |

## 5. ReglaDeAlerta (provisioning de Grafana)

Origen: `src/monitoring/grafana/provisioning/alerting/rules.yaml` ([contracts/alertas.md](contracts/alertas.md)).

| Campo | Tipo | Regla |
|---|---|---|
| `uid` | texto | `pmbok-errores-5xx` o `pmbok-latencia-p95` |
| `expr` | PromQL | Ventana `[1m]` sobre `pmbok_http_request_duration_seconds` |
| `threshold` | número | `0.05` (proporción de errores) o `1` (segundos) |
| `for` | duración | `5m` |
| `noDataState` / `execErrState` | enum | `OK` / `Error` |

**Estados:** `Normal → Pendiente` (supera el umbral) `→ Disparada` (lo supera durante `for`) `→ Normal` (vuelve por debajo; se notifica la resolución). `Pendiente → Normal` si baja antes de `for`. El historial queda en Grafana (FR-023).

## 6. VersiónPublicada (imagen en GHCR)

| Campo | Regla |
|---|---|
| Repositorio | `ghcr.io/nicolay404/pmbok-gestor-proyectos` |
| Etiquetas | `sha-<commit de 40 caracteres>` (inmutable) y `latest` (la última de `main`) |
| Plataforma | `linux/amd64` |
| Etiqueta OCI | `org.opencontainers.image.source` = URL del repositorio |
| Regla | Solo se publica si el build y la prueba de humo pasan; si falla, `latest` sigue apuntando a la versión anterior |
