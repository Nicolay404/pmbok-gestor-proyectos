# Contrato: `monitoreo.json` y consultas del job `monitoreo`

**Requisitos:** FR-005 a FR-010 | **Investigación:** R6 a R9 | **Entidad:** [data-model.md §3](../data-model.md)

El job `monitoreo` de `calidad.yml` escribe este archivo y lo sube en el artefacto `informe-monitoreo` junto a `panel.png`. El job `informe` lo pasa a `informe-pr.cjs`.

## Ejemplos

Medición correcta:

```json
{
  "version": 1,
  "status": "ok",
  "reason": null,
  "sha": "3970d31c0f6c5b2e9e7c1d1a4b0f2f3a5c6d7e8f",
  "window": { "start": "2026-12-08T15:02:10Z", "end": "2026-12-08T15:03:10Z", "seconds": 60 },
  "metrics": { "p95_ms": 182.4, "error_rate_pct": 0, "rps": 14.8, "memory_max_mb": 96.3 },
  "k6": { "requests": 890, "p95_ms": 190.1 },
  "panel": { "available": true, "reason": null }
}
```

No se pudo medir:

```json
{
  "version": 1,
  "status": "error",
  "reason": "La aplicación no respondió en /estado en 120 s",
  "sha": "3970d31c0f6c5b2e9e7c1d1a4b0f2f3a5c6d7e8f",
  "window": null,
  "metrics": { "p95_ms": null, "error_rate_pct": null, "rps": null, "memory_max_mb": null },
  "k6": { "requests": null, "p95_ms": null },
  "panel": { "available": false, "reason": "No se ejecutó la prueba de carga" }
}
```

## Consultas a Prometheus

Consulta instantánea `GET http://prometheus:9090/api/v1/query?query=<q>&time=<window.end>`, 10 s después del fin del escenario `carga`. `W` = `window.seconds` con sufijo `s`.

| Métrica | PromQL |
|---|---|
| `p95_ms` | `1000 * histogram_quantile(0.95, sum by (le) (rate(pmbok_http_request_duration_seconds_bucket[W])))` |
| `error_rate_pct` | `100 * sum(increase(pmbok_http_request_duration_seconds_count{status=~"5.."}[W])) / clamp_min(sum(increase(pmbok_http_request_duration_seconds_count[W])), 1)` |
| `rps` | `sum(rate(pmbok_http_request_duration_seconds_count[W]))` |
| `memory_max_mb` | `max(max_over_time(container_memory_working_set_bytes{container_label_com_docker_compose_service="app"}[W])) / 1048576` |

- Resultado vacío o `NaN` → `null`. Redondeo a 1 decimal.
- `error_rate_pct` es `0` (no `null`) si hubo peticiones y ninguna fue 5xx.

## Cuándo `status = error`

- La imagen no compila o el entorno no arranca (`docker compose up --wait` falla o agota su tiempo).
- Las migraciones o los seeders fallan.
- k6 no se puede ejecutar o termina con un error de ejecución (no por errores de la app).
- Prometheus no responde a las consultas.

Que la app devuelva errores durante la carga **no** es `status = error`: se informa en `error_rate_pct`.

## Captura

`panel.png`, 1600 × 1000, del panel `pmbok-app` con `from`/`to` = la ventana de la prueba. Se sube como artefacto sin comprimir (`archive: false`); su URL llega al job `informe` como salida del job (`panel-url`). Si falla, `panel.available = false` con el motivo; no cambia `status`.

## Guion de carga (`src/monitoring/k6/pr.js`)

| Elemento | Valor |
|---|---|
| Flujos | login (primera iteración de cada usuario virtual), `/proyectos`, `/proyectos/{id}`, `/estado` |
| Escenario `calentamiento` | 10 s, no cuenta en `window` |
| Escenario `carga` | `constant-arrival-rate`, 4 iteraciones/s, 60 s, `preAllocatedVUs: 10`, `maxVUs: 30` |
| Pausa | `sleep(1)` fijo por iteración |
| Datos | Usuarios y proyectos de demostración de los seeders (specs 002 y 003) |
| Thresholds | Ninguno que haga fallar el proceso |
| Salida | `--summary-export /out/k6.json` |
