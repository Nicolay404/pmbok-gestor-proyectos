# Tareas: Observabilidad en CI/CD

**Entrada**: documentos de diseño en `specs/011-observabilidad/` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/`, `quickstart.md`) y [ADR-008](../../docs/decisions/ADR-008-observabilidad-y-servidor-de-produccion.md).

**Prerrequisitos**: specs 001 y 003 integradas en `main`; entorno Docker Compose operativo en `src/`.

**Enfoque TDD (constitución IV)**: en cada historia, las tareas de test van antes que las de implementación y deben fallar primero.

## Formato: `[ID] [P?] [Story] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin depender de tareas incompletas).
- **[Story]**: historia de usuario de la spec (`US1` a `US4`).
- Los comandos se ejecutan con `docker compose` desde `src/` (constitución XIII): PHP con `docker compose exec app ...` y los tests de scripts con `docker compose exec app node --test "/var/www/ci-scripts/*.test.cjs"` (el mismo glob en CI).

---

## Fase 1: Preparación

**Propósito**: dependencia de métricas, extensión APCu y configuración base.

- [X] T001 Verificar que la suite actual pasa (`composer test`, `composer lint`, `composer analyse` y `node --test "/var/www/ci-scripts/*.test.cjs"` dentro del contenedor) antes de empezar
- [X] T002 Nombrar la etapa actual del Dockerfile `dev` (`FROM php:8.4-cli AS dev`), añadirle la extensión PECL `apcu` 5.1.28 con `apc.enable_cli=1` y `apc.shm_size=32M` (`src/docker/app/php/apcu.ini`) y fijar `build.target: dev` en el servicio `app` de `src/compose.yaml`, para que `docker compose build app` (desarrollo y job `verificaciones`) siga construyendo esa etapa cuando existan las de producción (research R1)
- [X] T003 Añadir `promphp/prometheus_client_php` ^2.15 a `src/composer.json` y actualizar `src/composer.lock` (research R1)
- [X] T004 [P] Crear `src/config/metrics.php` con `enabled` (`METRICS_ENABLED`, por defecto true), `token` (`METRICS_TOKEN`), `diagnostics_token` (`DIAGNOSTICO_TOKEN`), `buckets` y `excluded_paths` según `data-model.md` MétricaDePetición.le y las exclusiones de §1; añadir a `src/.env.example` `METRICS_ENABLED=true` y `METRICS_TOKEN=` **vacío** (en desarrollo `/metrics` no exige token; research R3)

---

## Fase 2: Fundacional (bloquea todas las historias)

**Propósito**: la métrica de la aplicación, su exposición y el panel versionado, que usan las cuatro historias.

### Tests (deben fallar primero)

- [X] T005 [P] Test unitario de normalización de etiquetas en `src/tests/Unit/MetricsRegistryTest.php`: `route` es la plantilla o `unmatched` (`data-model.md` MétricaDePetición.route), métodos fuera de la lista dan `OTHER` (`data-model.md` MétricaDePetición.method), `status` es el código (`data-model.md` MétricaDePetición.status), y un fallo del almacenamiento no lanza excepción
- [X] T006 [P] Test Feature del middleware en `src/tests/Feature/Metrics/RecordRequestMetricsTest.php` con los casos de `contracts/metricas.md` §"Tests que lo cubren": ruta con parámetro, ruta inexistente (404 `unmatched`), excepción (500), rutas excluidas no registradas, y la petición sigue igual si el registro falla
- [X] T007 [P] Test Feature de `/metrics` en `src/tests/Feature/Metrics/MetricsEndpointTest.php`: formato de exposición, bucket `le="1"` presente, 403 sin token o con token incorrecto cuando `METRICS_TOKEN` está definido, 200 sin token cuando no lo está, la propia petición no se registra y la respuesta no lleva `Set-Cookie` (sin sesión) (`contracts/metricas.md`)

### Implementación

- [X] T008 Implementar `src/app/Services/MetricsRegistry.php` (envuelve promphp con el adaptador APCng; `observe(Request, Response, float $seconds)`, `render(): string`; normaliza etiquetas y captura `\Throwable` con aviso en el log) hasta que T005 pase
- [X] T009 Implementar el middleware `src/app/Http/Middleware/RecordRequestMetrics.php` (mide con `hrtime(true)`, usa `MetricsRegistry`, respeta `metrics.enabled` y las exclusiones) y registrarlo como middleware global en `src/bootstrap/app.php` hasta que T006 pase
- [X] T010 Implementar `src/app/Http/Controllers/MetricsController.php` (token de `config('metrics.token')` con `hash_equals`, `Content-Type` de Prometheus) y registrar `GET /metrics` **fuera del grupo `web`** (sin sesión, cookies ni CSRF) en el callback `then:` de `withRouting` de `src/bootstrap/app.php`, hasta que T007 pase
- [X] T011 [P] Crear el datasource provisionado `Prometheus` (`uid: prometheus`) en `src/monitoring/grafana/provisioning/datasources/prometheus.yaml` y el proveedor de paneles en `src/monitoring/grafana/provisioning/dashboards/pmbok.yaml` (`allowUiUpdates: false`)
- [X] T012 [P] Diseñar el panel `src/monitoring/grafana/dashboards/pmbok.json` con `uid` y `title` de `data-model.md` PanelDeMonitoreo.uid y PanelDeMonitoreo.title, y los paneles obligatorios de `data-model.md` PanelDeMonitoreo (FR-014), con títulos en español y la paleta de `context/design/design-guidelines.md`
- [X] T013 [P] Test `node:test` en `.github/scripts/panel.test.cjs` que lee `src/monitoring/grafana/dashboards/pmbok.json` y comprueba `data-model.md` PanelDeMonitoreo.uid y los paneles obligatorios de FR-014 (lo usan la captura y los enlaces de las alertas)
- [X] T013b Ejecutar `composer lint`, `composer analyse` y `composer test`; cobertura ≥ 80 % en el código nuevo (`MetricsRegistry`, middleware y controlador)

**Punto de control**: la app registra y expone la métrica; el panel existe como archivo.

---

## Fase 3: Historia 1, métricas de cada PR en su comentario (P1, MVP)

**Objetivo**: cada PR mide la imagen de producción con 60 s de carga y el comentario muestra p95, errores, RPS, memoria y la captura.

**Prueba independiente**: abrir un PR y ver la sección "Monitoreo" del comentario (quickstart §3).

### Tests (deben fallar primero)

- [X] T014 [P] [US1] Tests `node:test` de `buildMonitoringSection` y de la aprobación en `.github/scripts/informe-pr.test.cjs` con los casos de `contracts/comentario-monitoreo.md` §Tests, usando `.github/scripts/fixtures/monitoreo-ok.json` y `monitoreo-error.json` (campos de `data-model.md` ResultadoDeCarga.status, ResultadoDeCarga.reason, ResultadoDeCarga.metrics.p95_ms, ResultadoDeCarga.metrics.error_rate_pct, ResultadoDeCarga.metrics.rps, ResultadoDeCarga.metrics.memory_max_mb, ResultadoDeCarga.panel.available)
- [X] T015 [P] [US1] Tests `node:test` de `.github/scripts/monitoreo.test.cjs`: construcción de las 4 consultas de `contracts/monitoreo-json.md` con la ventana `W` (`data-model.md` ResultadoDeCarga.window.seconds), conversión de vector vacío o `NaN` a `null`, redondeo a 1 decimal y armado de `monitoreo.json` con `status = error` y motivo

### Implementación

- [X] T016 [US1] Implementar `.github/scripts/monitoreo.cjs` (funciones puras más un modo CLI que consulta `${PROMETHEUS_URL}/api/v1/query`, por defecto `http://127.0.0.1:9090`, y escribe `monitoreo.json` con `data-model.md` ResultadoDeCarga.version, ResultadoDeCarga.sha, ResultadoDeCarga.window.start, ResultadoDeCarga.window.end, ResultadoDeCarga.k6.requests, ResultadoDeCarga.k6.p95_ms y ResultadoDeCarga.panel.reason) hasta que T015 pase
- [X] T017 [US1] Ampliar `.github/scripts/informe-pr.cjs` con `buildMonitoringSection()` y la nueva condición de `approved` (FR-011) hasta que T014 pase, sin romper los tests existentes de la 001
- [ ] T018 [US1] Añadir los stages `prod-base`, `vendor`, `assets` y `prod` a `src/docker/app/Dockerfile` (FrankenPHP 1.14.1, extensiones con `apcu`, `php.ini-production`, opcache sin revalidación, usuario no root), manteniendo `dev` igual; `storage/` y `bootstrap/cache` con propietario el usuario no root para que `config:cache` y los logs funcionen (research R11, ADR-008)
- [ ] T019 [P] [US1] Crear `src/docker/app/Caddyfile` con el sitio `:8080` (404 en `/metrics`) y `:9180` (solo `/metrics`) y `src/docker/app/start-prod.sh` (`config:cache route:cache view:cache event:cache`, `migrate --force`, `frankenphp run`) (research R3)
- [ ] T020 [P] [US1] Crear `src/.dockerignore` con las exclusiones de research R11 (`.env*` salvo `.env.example`, `vendor/`, `node_modules/`, `public/build/`, `tests/`, informes, `compose*.yaml`)
- [ ] T021 [US1] Crear `src/compose.prod.yaml` con las filas del PR 1 de `contracts/alertas.md` §Modo producción: `app` (`APP_IMAGE`, healthcheck sobre `/estado`, `:9180` solo `expose`), `mongodb`, `prometheus` (publicado solo en `127.0.0.1:${PROMETHEUS_PORT:-9090}`), `grafana` (con `GF_RENDERING_SERVER_URL`, `GF_RENDERING_CALLBACK_URL` y `GF_RENDERING_RENDERER_TOKEN`), `cadvisor`, `renderer` (perfil `captura`, `AUTH_TOKEN` igual al de Grafana) y `k6` (perfil `carga`, montajes `./monitoring/k6:/scripts:ro` y `./informe:/out`). El token de métricas llega a Prometheus como secret de Compose (`secrets: metrics_token: environment: METRICS_TOKEN`, en `/run/secrets/metrics_token`). Crear `src/monitoring/prometheus/prometheus.yml` (raspado de 5 s a `app:9180` con `authorization.credentials_file: /run/secrets/metrics_token` y a `cadvisor:8080`), donde la memoria es `data-model.md` MemoriaDelContenedor.name filtrada por MemoriaDelContenedor.container_label_com_docker_compose_service
- [ ] T022 [P] [US1] Escribir el guion `src/monitoring/k6/pr.js` según `contracts/monitoreo-json.md` §Guion de carga (login con CSRF, `setup()` con identificadores de proyecto, escenarios `calentamiento` y `carga`, sin thresholds)
- [ ] T023 [US1] Verificar en local que la imagen `prod` arranca con `compose.prod.yaml`, que `/metrics` da 404 en `:8080` y que k6 `pr.js` produce series en Prometheus (quickstart §2 y §5)
- [ ] T024 [US1] Añadir el job `monitoreo` a `.github/workflows/calidad.yml`: en paralelo, `timeout-minutes: 7`; genera un `.env.ci` efímero con valores aleatorios (`openssl rand`) para todas las variables de `compose.prod.yaml` (no hay `.env.prod` ni secretos en el runner, también en PR desde forks) y lo pasa con `--env-file`; buildx `target: prod` con caché gha `scope=app-prod`; `pull` en paralelo; `up --wait`; `php artisan db:seed --force` (las migraciones las hace `start-prod.sh`); k6; `monitoreo.cjs` en el runner contra `http://127.0.0.1:9090`; captura con autenticación básica del admin de `.env.ci` y reintentos; artefacto `informe-monitoreo` con `archive: false`; salida `panel-url`; logs y `down -v` con `if: always()`. Pasar `informe` a `needs: [verificaciones, monitoreo]` con `monitoring`, `monitoringResult` y `panelUrl`, y añadir a `verificaciones` los tests de scripts con `docker compose run --rm --no-deps app node --test "/var/www/ci-scripts/*.test.cjs"` (research R6 a R10)
- [ ] T025 [US1] Abrir el PR 1 y validar quickstart §3 (comentario, actualización en un segundo commit, tiempo del job menor de 6 minutos también sin caché, dos ejecuciones con p95 a menos de un 30 %)

**Punto de control**: el MVP de la spec está completo.

---

## Fase 4: Historia 2, panel de monitoreo en local (P2)

**Objetivo**: levantar el mismo panel y la misma carga en local con un comando, de forma opcional.

**Prueba independiente**: quickstart §2.

- [ ] T026 [US2] Añadir a `src/compose.yaml` los servicios `prometheus` (`127.0.0.1:9090`), `grafana` (`3000`) y `cadvisor` con el perfil `monitoreo` y `k6` con el perfil `carga`, montando `src/monitoring/` igual que `compose.prod.yaml`; crear `src/monitoring/prometheus/prometheus.dev.yml` (raspado de `app:8000` **sin** autenticación, porque en desarrollo `METRICS_TOKEN` está vacío); añadir `GF_ADMIN_USER` y `GF_ADMIN_PASSWORD` de desarrollo a `src/.env.example`; y documentar el comando local que imprime las cuatro métricas: `docker compose run --rm --no-deps -e PROMETHEUS_URL=http://prometheus:9090 app node /var/www/ci-scripts/monitoreo.cjs` (FR-016)
- [ ] T027 [US2] Verificar quickstart §2 en Docker Desktop con WSL2, cronometrando que una persona llega al panel con datos en menos de 5 minutos (SC-004) (panel cargado sin configurar, actualización en menos de 30 s, sin perfil no se levanta nada, objetivo `cadvisor` en `UP` con la etiqueta de Compose); si cAdvisor no da la etiqueta, aplicar el plan B de research R4 y documentarlo
- [ ] T028 [P] [US2] Documentar en `AGENTS.md` §3 y en `README.md` los comandos de monitoreo local y de la prueba de carga (FR-015, FR-016, FR-026)

---

## Fase 5: Historia 3, publicación y modo producción (P3)

**Objetivo**: cada fusión en `main` publica la imagen, y la máquina de demostración la levanta con panel y acceso con inicio de sesión.

**Prueba independiente**: quickstart §4 y §5.

- [ ] T029 [US3] Crear `.github/workflows/publicar.yml` (`push` a `main` y `workflow_dispatch`, permisos `packages: write`, build `target: prod` con `load: true` y prueba de humo, push a `data-model.md` VersiónPublicada.Repositorio con VersiónPublicada.Etiquetas, VersiónPublicada.Plataforma y VersiónPublicada.Etiqueta OCI, caché gha `scope=app-prod` con `mode=max` para que los PR la reutilicen, `timeout-minutes: 15`)
- [ ] T030 [P] [US3] Crear `src/.env.prod.example` con `APP_KEY`, `APP_URL`, `METRICS_TOKEN`, `GF_ADMIN_USER`, `GF_ADMIN_PASSWORD`, `GF_VIEWER_USER`, `GF_VIEWER_PASSWORD`, `GF_SERVER_ROOT_URL`, `DISCORD_WEBHOOK_URL` y `DIAGNOSTICO_TOKEN` (sin valores reales) y añadir `!.env.prod.example` a `.gitignore`
- [ ] T031 [US3] Endurecer `src/compose.prod.yaml` para producción: variables obligatorias con `${VAR:?mensaje}`, `APP_ENV=production`, `APP_DEBUG=false`, Grafana sin acceso anónimo ni registro, retención de 15 días y volúmenes persistentes (FR-018 a FR-020); añadir las variables nuevas al `.env.ci` que genera el job `monitoreo` para que el PR siga en verde
- [ ] T032 [P] [US3] Crear `src/monitoring/grafana/init-viewer.sh` y el servicio `grafana-init` en `src/compose.prod.yaml` (crea o actualiza el usuario de solo lectura con rol `Viewer`, idempotente) (research R14)
- [ ] T033 [US3] Verificar quickstart §5 en local con `APP_IMAGE=pmbok-app:ci` (falla sin variables obligatorias, 404 en `/metrics`, usuario de solo lectura sin edición, persistencia tras `down`/`up`) y que el check `monitoreo` del PR sigue en verde

---

## Fase 6: Historia 4, alertas de producción (P4)

**Objetivo**: alertas de errores y latencia que se notifican en el chat del equipo y se resuelven solas.

**Prueba independiente**: quickstart §6.

### Tests (deben fallar primero)

- [ ] T034 [P] [US4] Test Feature de diagnóstico en `src/tests/Feature/Metrics/DiagnosticsTest.php`: sin `DIAGNOSTICO_TOKEN` las rutas no existen (404); con token incorrecto 403; con token correcto 500 en `/error`; en `/lento`, `ms` fuera de 0 a 3000 o no entero da 422 y un valor válido espera ese tiempo (`contracts/alertas.md` §Rutas de diagnóstico)
- [ ] T035 [P] [US4] Test `node:test` en `.github/scripts/alertas.test.cjs` que lee `src/monitoring/grafana/provisioning/alerting/rules.yaml` y comprueba `data-model.md` ReglaDeAlerta.uid, ReglaDeAlerta.expr (usa `pmbok_http_request_duration_seconds` con `[1m]`), ReglaDeAlerta.threshold, ReglaDeAlerta.for y ReglaDeAlerta.noDataState / execErrState (sin dependencias nuevas: Node no trae parser de YAML, así que el test busca los campos en el texto de cada regla)

### Implementación

- [ ] T036 [US4] Implementar `src/app/Http/Requests/SlowDiagnosticRequest.php` (`ms` entero de 0 a 3000, por defecto 1500; constitución XII), `src/app/Http/Controllers/DiagnosticsController.php` y las rutas condicionales en `src/routes/web.php`, registradas solo si `config('metrics.diagnostics_token')` no está vacío (no `env()`, por `config:cache`) y con throttle de 600/min, hasta que T034 pase
- [ ] T037 [US4] Crear `src/monitoring/grafana/provisioning/alerting/rules.yaml` con las dos reglas de `contracts/alertas.md` (`data-model.md` ReglaDeAlerta.uid, ReglaDeAlerta.expr, ReglaDeAlerta.threshold, ReglaDeAlerta.for, ReglaDeAlerta.noDataState / execErrState) hasta que T035 pase
- [ ] T038 [P] [US4] Crear `src/monitoring/grafana/provisioning/alerting-discord/contact-point.yaml` y `policies.yaml`, y `src/monitoring/grafana/entrypoint.sh`: el repositorio se monta de solo lectura en `/etc/grafana/provisioning-src`; el script copia su contenido a `/etc/grafana/provisioning` (ruta interna del contenedor) y añade `alerting-discord/` solo si `DISCORD_WEBHOOK_URL` no está vacía, sin escribir nunca en la copia de trabajo; usarlo como entrypoint de `grafana` en `compose.prod.yaml` y en `compose.yaml` (FR-023a)
- [ ] T039 [P] [US4] Escribir `src/monitoring/k6/alertas.js` (tasa fija de 10 peticiones/s: 1 a `/_diagnostico/error` y 9 a `/estado`, durante 6 minutos, por debajo del throttle de 600/min; el token llega a k6 como variable `DIAGNOSTICO_TOKEN` del servicio)
- [ ] T040 [US4] Verificar quickstart §6 (disparo en menos de 7 minutos, notificación con valor, umbral y enlace, resolución automática y su aviso, rutas a 404 al quitar el token)
- [ ] T041 [P] [US4] Documentar en `AGENTS.md` y `README.md` el modo producción, las variables de `.env.prod`, las acciones manuales del plan y cómo probar las alertas (FR-025, FR-026)

---

## Fase 7: Cierre

- [ ] T042 Medir la sobrecarga del registro (quickstart §7) y anotar el resultado de SC-007 en `specs/011-observabilidad/plan.md`
- [ ] T043 [P] Añadir una entrada en `docs/lecciones-aprendidas.md` y actualizar la fila de la 011 en `docs/equipo/responsables.md`; actualizar el estado de `AGENTS.md` §1 y del README
- [ ] T044 Pasar ADR-008 a "Aceptada" cuando se integre el PR 2
- [ ] T045 Ejecutar `composer lint`, `composer analyse`, `composer test:coverage` y `docker compose exec app node --test "/var/www/ci-scripts/*.test.cjs"`, y `python scripts/spec.py pre-pr` antes de cada PR

---

## Dependencias

- Fase 1 → Fase 2 → historias.
- **US1** depende de la Fase 2. **US2** depende de la Fase 2 (reutiliza el panel y k6 de US1 si ya existen, pero se puede probar sola con su propio Compose).
- **US3** depende de T018 a T021 (imagen `prod` y `compose.prod.yaml`).
- **US4** depende de US3 (producción en marcha).
- PR 1 = Fases 1 a 4; PR 2 = Fases 5 a 7.

## Ejecución en paralelo

- Fase 2: T005, T006, T007 (tests) a la vez; después T011, T012 y T013 junto a T008 a T010.
- US1: T014 y T015 a la vez; T019, T020 y T022 en paralelo mientras se hace T018.
- US4: T034 y T035 a la vez; T038 y T039 en paralelo.

## Estrategia

1. **MVP:** Fases 1, 2 y 3. Con eso, cada PR ya tiene métricas y captura (lo que pide el enunciado §7.4 y §7.5).
2. Añadir US2 y abrir el PR 1.
3. US3 y US4 en el PR 2, con las acciones manuales del plan.
