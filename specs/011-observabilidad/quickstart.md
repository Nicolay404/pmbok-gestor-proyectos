# Guía de validación: Observabilidad en CI/CD

**Spec**: [spec.md](spec.md) | **Contratos**: [contracts/](contracts/)

Todo se ejecuta desde `src/` y solo necesita Docker. Las contraseñas y tokens se toman de `.env` o `.env.prod`; no se escriben en esta guía.

## 1. Métricas de la aplicación (historia 2, FR-001 a FR-004)

```bash
cd src
docker compose up -d
docker compose exec app composer test -- --filter=Metrics
curl -s http://localhost:8000/metrics | grep pmbok_http_request_duration_seconds_count
```

**Esperado:** los tests pasan; tras navegar por la app aparecen series con `route` en forma de plantilla (`proyectos/{project}`), nunca con identificadores. En desarrollo `METRICS_TOKEN` está vacío y no hace falta cabecera; si se define en `.env`, sin la cabecera la respuesta es 403.

## 2. Monitoreo local (historia 2, FR-013 a FR-016)

```bash
docker compose --profile monitoreo up -d
# Abrir http://localhost:3000 (usuario y contraseña de GF_ADMIN_* en .env) → panel "PMBOK · Aplicación"
docker compose --profile carga run --rm k6 run /scripts/pr.js
docker compose run --rm --no-deps -e PROMETHEUS_URL=http://prometheus:9090 app node /var/www/ci-scripts/monitoreo.cjs
```

**Esperado:**
- El panel ya está cargado sin importar nada (escenario 2.1) y se actualiza en menos de 30 s al navegar (2.2).
- `docker compose up -d` sin el perfil no levanta Prometheus ni Grafana (2.3).
- k6 termina, el panel muestra la carga y el último comando imprime las cuatro métricas igual que en el PR (2.4).
- En Docker Desktop con WSL2: en `http://localhost:9090/targets` el objetivo `cadvisor` está `UP` y `container_memory_working_set_bytes{container_label_com_docker_compose_service="app"}` devuelve datos.

## 3. Pull Request (historia 1, FR-005 a FR-012)

1. Subir la rama y abrir el PR.
2. En la pestaña Checks: los jobs `verificaciones` y `monitoreo` corren en paralelo; `monitoreo` tarda menos de 6 minutos (SC-002).
3. El comentario único del PR muestra la sección "Monitoreo" con p95 (ms), errores (%), peticiones por segundo y memoria (MB), y el enlace a `panel.png` (escenarios 1.1 y 1.2).
4. Subir otro commit: el mismo comentario se actualiza (1.3).
5. Prueba negativa (en una rama local, sin subir a `main`): romper el arranque de la app (por ejemplo, un `APP_KEY` vacío en el job) y comprobar que la sección dice "No se ejecutó: <motivo>" y que el check queda en rojo (1.4). Revertir.
6. Repetir la ejecución del job dos veces sobre el mismo commit: el p95 difiere menos de un 30 % (SC-003).

**Acción manual única (dueño del repositorio):** en Settings → Branches, añadir `monitoreo` a los checks obligatorios de `main`.

## 4. Publicación de la imagen (historia 3, FR-017)

1. Fusionar un PR en `main`.
2. En Actions, el workflow `publicar` termina en menos de 15 minutos (SC-005).
3. En Packages aparece `pmbok-gestor-proyectos` con las etiquetas `sha-<commit>` y `latest`.
4. **Solo la primera vez:** Package settings → Change visibility → Public.
5. Verificar sin login: `docker logout ghcr.io && docker pull ghcr.io/nicolay404/pmbok-gestor-proyectos:latest`.

## 5. Modo producción (historia 3, FR-018 a FR-020)

```bash
cp .env.prod.example .env.prod   # completar APP_KEY, GF_ADMIN_*, GF_VIEWER_*, METRICS_TOKEN y, si se quiere, DISCORD_WEBHOOK_URL
docker compose -f compose.prod.yaml --env-file .env.prod up -d
docker compose -f compose.prod.yaml --env-file .env.prod exec app php artisan db:seed --force   # solo en la máquina de demostración
```

**Esperado:**
- Sin una variable obligatoria, Compose se detiene con el mensaje de esa variable (FR-020).
- `http://localhost:8080` muestra la app sin modo depuración; `http://localhost:8080/metrics` da 404 (FR-003).
- `http://localhost:3000` pide iniciar sesión; con el usuario de solo lectura se ve el panel y las alertas, pero no se pueden editar (FR-020).
- Tras `docker compose ... down` y `up -d`, el panel y las reglas siguen ahí sin configurar nada.

## 6. Alertas (historia 4, FR-021 a FR-025)

```bash
# En .env.prod de la máquina de demostración: DIAGNOSTICO_TOKEN=<valor>
docker compose -f compose.prod.yaml --env-file .env.prod up -d app
docker compose -f compose.prod.yaml --env-file .env.prod --profile carga run --rm k6 run /scripts/alertas.js
```

**Esperado:**
- En Grafana → Alerting, "Tasa de errores 5xx alta" pasa a Pendiente y luego a Disparada en menos de 7 minutos (SC-006).
- Si hay `DISCORD_WEBHOOK_URL`, llega un mensaje con el valor, el umbral y el enlace al panel; al terminar el guion, la alerta se resuelve en menos de 7 minutos y llega el aviso de resolución (FR-023, FR-023a).
- Al acabar: quitar `DIAGNOSTICO_TOKEN` de `.env.prod` y recrear la app; `/_diagnostico/error` vuelve a dar 404.
- Alternativa sin código: `docker compose -f compose.prod.yaml pause mongodb` durante 6 minutos y `unpause` después.

## 7. Sobrecarga del registro (SC-007)

Ejecutar dos veces la prueba de carga local, una con el middleware y otra con `METRICS_ENABLED=false`; la diferencia de p95 debe ser menor de 5 ms.
