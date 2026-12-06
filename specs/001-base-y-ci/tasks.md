---
description: "Lista de tareas de la spec 001: base técnica y pipeline de calidad"
---

# Tareas: Base técnica y pipeline de calidad

**Entrada**: documentos de diseño en `specs/001-base-y-ci/`

**Prerrequisitos**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/), [quickstart.md](quickstart.md)

**Tests**: obligatorios y antes de la implementación (constitución, principio IV). Cada test debe fallar antes de escribir el código que lo hace pasar.

**Organización**: por historia de usuario. Todos los comandos PHP se ejecutan dentro del contenedor (`docker compose exec app ...`); nadie necesita PHP en su equipo.

**Datos externos**: SonarQube Cloud, organización `nicolay404-talenttrack`, proyecto `Nicolay404_pmbok-gestor-proyectos`, secreto `SONAR_TOKEN` ya creado en GitHub.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin dependencias pendientes).
- **[USn]**: historia de `spec.md` a la que pertenece.

---

## Fase 1: Preparación (esqueleto y contenedores)

**Objetivo**: un proyecto Laravel 13 que arranca dentro de Docker.

- [x] T001 Crear `docker/app/Dockerfile` basado en `php:8.4-cli` con extensiones `mongodb` (PECL) y `pcov`, Composer y Node.js 22; directorio de trabajo `/var/www/html`; comando por defecto `php artisan serve --host=0.0.0.0 --port=8000` (research R2)
- [x] T002 Crear `compose.yaml` con los servicios `app` (construye T001, monta el repositorio, puerto `${APP_PORT:-8000}:8000`, depende de `mongodb` sano), `mongodb` (`mongo:8.0`, volumen `mongodb-data`, `healthcheck` con `mongosh --eval "db.adminCommand('ping')"`) y `sonarqube` (Community, puerto 9000, perfil `calidad`) (research R3)
- [x] T003 Generar el esqueleto Laravel 13.x con `composer create-project` en una carpeta temporal fuera del repositorio (la raíz no está vacía) y copiar a la raíz solo los archivos de Laravel, sin reemplazar `README.md`, `docs/`, `context/`, `specs/`, `scripts/`, `.github/` ni `.gitignore` (este se fusiona en T004) (research R1)
- [x] T004 Fusionar `.gitignore` de Laravel con el existente y añadir `junit.xml`, `coverage.xml`, `public/build/` y `.phpunit.cache/` en `.gitignore`
- [x] T005 Crear `.env.example` en español de comentarios, con `APP_NAME="Gestor PMBOK"`, `APP_LOCALE=es`, `APP_PORT=8000`, `DB_CONNECTION=mongodb`, `DB_URI=mongodb://mongodb:27017`, `DB_DATABASE=pmbok`, sin secretos reales (FR-012)
- [x] T006 [P] Crear `VERSION` con el contenido `0.1.0`

**Punto de control**: `docker compose up -d` levanta `app` y `mongodb`, y la página de bienvenida de Laravel responde en http://localhost:8000.

---

## Fase 2: Fundamentos (bloquean todas las historias)

- [x] T007 Instalar `mongodb/laravel-mongodb` ^5.7 y configurar la conexión `mongodb` como predeterminada en `config/database.php` (data-model.md, sección MongoDB)
- [x] T008 Instalar Pest con su plugin de Laravel como dependencia de desarrollo, configurar `phpunit.xml` para PCOV con `source` en `app/` y eliminar los tests de ejemplo de Laravel en `tests/`
- [x] T009 [P] Instalar Larastan y crear `phpstan.neon` con nivel 6 y ruta `app/` (los tests de Pest se excluyen: PHPStan no resuelve su `$this` sin extensiones extra) (research R5)
- [x] T010 [P] Crear `pint.json` con el preset `laravel` (research R5)
- [x] T011 Añadir a `composer.json` los scripts `lint` (`pint --test`), `analyse` (`phpstan analyse --memory-limit=1G`), `test` (`pest`) y `test:coverage` (`pest --coverage --log-junit junit.xml --coverage-clover coverage.xml`)
- [x] T012 [P] Configurar Tailwind CSS 4 con Vite en `resources/css/app.css` declarando en `@theme` los tokens de base y de salud de `context/design/design-guidelines.md` §4 (research R10)
- [x] T013 [P] Crear el layout `resources/views/layouts/base.blade.php` con `lang="es"`, foco visible de 3 px en `--color-primario`, tipografía de la guía y enlace "Saltar al contenido"
- [x] T014 Escribir un test de humo `tests/Feature/SmokeTest.php` que compruebe que la aplicación arranca y responde, y ejecutarlo con `composer test` (FR-013)

**Punto de control**: `composer lint`, `composer analyse` y `composer test` pasan dentro del contenedor.

---

## Fase 3: Historia 3, levantar el sistema y página de estado (P2, va primero porque da código y tests que el pipeline necesita medir)

**Objetivo**: comando único de arranque y página de estado pública (FR-007, FR-008, FR-009).

**Prueba independiente**: [quickstart.md](quickstart.md) §1.

### Tests (escribir primero y verlos fallar)

- [x] T015 [P] [US3] Test unitario en `tests/Unit/SystemStatusServiceTest.php`: con la base de datos disponible devuelve `overall=operational` y ambos componentes `up`; con el `ping` fallando o superando 2 s devuelve `overall=degraded` y `database=down`; `version` es el contenido de `VERSION`; `checked_at` es ISO 8601 (data-model.md: `SystemStatus.overall`, `SystemStatus.components`, `SystemStatus.version`, `SystemStatus.checked_at`)
- [x] T016 [P] [US3] Test de característica en `tests/Feature/StatusPageTest.php`: `GET /estado` sin sesión responde 200 con "Operativo", "Aplicación", "Base de datos", "Responde" y la versión; con la base de datos caída responde 503 con "Con fallas" y "No responde"; con `Accept: application/json` devuelve exactamente las claves de [contracts/estado.md](contracts/estado.md); la respuesta nunca contiene la URI de conexión, nombres de servidor ni texto de excepciones

### Implementación

- [x] T017 [US3] Implementar `app/Services/SystemStatusService.php` con `check(): array` que ejecuta `ping` en MongoDB con tiempo máximo de 2 s y arma el estado según data-model.md (`SystemStatus.overall`, `SystemStatus.components`, `SystemStatus.version`, `SystemStatus.checked_at`), capturando cualquier excepción sin propagar su mensaje
- [x] T018 [US3] Implementar `app/Http/Controllers/StatusController.php` (método `__invoke`, delgado) que devuelve la vista o JSON según `Accept` y el código 200 o 503, y registrar `GET /estado` con nombre `estado` en `routes/web.php`
- [x] T019 [US3] Crear `resources/views/estado.blade.php` según [contracts/estado.md](contracts/estado.md): estado general con texto, icono y colores del semáforo de la guía; lista de componentes con nombre y estado en texto; versión
- [x] T020 [US3] Añadir `healthcheck` del servicio `app` en `compose.yaml` que consulta `/estado` y espera 200

**Punto de control**: T015 y T016 pasan; [quickstart.md](quickstart.md) §1 funciona, incluida la prueba con `mongodb` detenido.

---

## Fase 4: Historia 1, retroalimentación automática en cada PR (P1)

**Objetivo**: en cada PR se ejecutan las verificaciones y aparece un único comentario con el resumen (FR-001, FR-004, FR-005, FR-015).

**Prueba independiente**: [quickstart.md](quickstart.md) §3, paso 1.

### Tests (escribir primero y verlos fallar)

- [x] T021 [P] [US1] Tests con el ejecutor integrado de Node (`node --test`, sin dependencias nuevas) en `.github/scripts/informe-pr.test.cjs` para la función que arma el comentario: cuenta pasados, fallidos y omitidos desde un `junit.xml` de ejemplo; lista como máximo 10 nombres de tests fallidos y añade "y N más"; muestra la cobertura desde un `coverage.xml` de ejemplo o "No disponible"; marca ❌ con la causa cada verificación no ejecutada; el estado general es ✅ solo si todas las filas son ✅; la primera línea es `<!-- informe-calidad -->` ([contracts/comentario-pr.md](contracts/comentario-pr.md))
- [x] T022 [P] [US1] Crear los archivos de ejemplo `.github/scripts/fixtures/junit-ok.xml`, `junit-fallos.xml` (12 fallidos) y `coverage.xml` usados por T021

### Implementación

- [x] T023 [US1] Implementar `.github/scripts/informe-pr.cjs` exportando `buildReport(inputs)` (puro, probado por T021) y `publish({github, context, body})`, que busca un comentario existente con el marcador `<!-- informe-calidad -->` y lo edita, o crea uno nuevo
- [x] T024 [US1] Crear `sonar-project.properties` con `sonar.organization=nicolay404-talenttrack`, `sonar.projectKey=Nicolay404_pmbok-gestor-proyectos`, `sonar.sources=app,resources/views,routes`, `sonar.tests=tests`, `sonar.php.coverage.reportPaths=coverage.xml`, `sonar.php.tests.reportPath=junit.xml` y exclusiones del esqueleto (`bootstrap/**`, `config/**`, `public/index.php`) (research R6)
- [x] T025 [US1] Crear `.github/workflows/calidad.yml` con `name: Calidad`, disparado en `pull_request` a `main`, con `concurrency` (`group: calidad-${{ github.event.pull_request.number }}`, `cancel-in-progress: true`), permisos `contents: read` y `pull-requests: write`, y el job `verificaciones` (`timeout-minutes: 8`): construir la imagen con caché, levantar `compose.yaml`, ejecutar `composer lint`, `composer analyse` y `composer test:coverage` (cada paso con `id` para conocer su resultado), copiar `junit.xml` y `coverage.xml` al runner, ejecutar el escaneo de SonarQube Cloud con `SONAR_TOKEN` y `sonar.qualitygate.wait=true` (máximo 300 s) y subir los informes como artefacto (FR-001, FR-002, FR-015)
- [x] T026 [US1] Añadir al workflow el job `informe` (`needs: verificaciones`, `if: always()`, `timeout-minutes: 2`) que descarga el artefacto y ejecuta `informe-pr.cjs` con `actions/github-script`, pasando el resultado de cada paso, el estado del Quality Gate, el enlace al panel de SonarCloud y el enlace a la ejecución (FR-004, FR-005)

**Punto de control**: T021 pasa con `node --test ".github/scripts/*.test.cjs"`; un PR de prueba recibe el comentario y un segundo commit lo actualiza en lugar de crear otro.

---

## Fase 5: Historia 2, el umbral bloquea la integración (P1)

**Objetivo**: ningún PR que falle una verificación o el Quality Gate puede integrarse (FR-002, FR-003, FR-006, FR-014).

**Prueba independiente**: [quickstart.md](quickstart.md) §3, pasos 2 y 3.

- [x] T027 [US2] Revisar `.github/workflows/calidad.yml`: ningún paso de verificación usa `continue-on-error`; si falta `SONAR_TOKEN` (PR desde fork) el paso falla con el mensaje "No se ejecutó: falta acceso al análisis de calidad"; el job `verificaciones` termina en rojo si cualquier paso falla (FR-006)
- [ ] T028 [US2] Validar con un PR de prueba (sin fusionar) que: código sin tests deja el Quality Gate ❌; un test fallido aparece por nombre en el comentario; en ambos casos el botón de integrar queda bloqueado. Guardar capturas en `specs/001-base-y-ci/evidencia/` (SC-003, SC-006)
- [ ] T029 [US2] Tras la primera ejecución del workflow, añadir el check `verificaciones` del workflow "Calidad" (GitHub lo muestra como "Calidad / verificaciones", pero el contexto que se registra es solo `verificaciones`) a los checks obligatorios de la protección de `main` con `gh api`, manteniendo los dos existentes y `strict: true` (FR-014)

**Punto de control**: el PR de prueba con fallos no se puede integrar; con todo en verde sí (con una aprobación).

---

## Fase 6: Historia 4, verificaciones en local (P3)

**Objetivo**: los mismos comandos en local que en el pipeline, documentados en un solo lugar (FR-010, FR-011).

**Prueba independiente**: [quickstart.md](quickstart.md) §2.

- [x] T030 [US4] Actualizar `AGENTS.md` §3 ("Comandos del proyecto") con: arranque (`cp .env.example .env` y `docker compose up -d`), `composer lint`, `composer analyse`, `composer test`, `composer test:coverage` vía `docker compose exec app`, SonarQube local con `--profile calidad`, cómo cambiar el puerto con `APP_PORT` si el 8000 está ocupado y `node --test ".github/scripts/*.test.cjs"`; y la línea de estado de §1
- [x] T031 [US4] Fijar `TESTS_POR_DEFECTO = "docker compose exec -T app composer test"` en `scripts/spec.py`
- [x] T032 [P] [US4] Añadir a `README.md` una sección breve "Arranque rápido" que enlace a `AGENTS.md` §3 y a [quickstart.md](quickstart.md)

**Punto de control**: cada comando de `AGENTS.md` §3 da el mismo resultado que el pipeline (SC-005).

---

## Fase 7: Pulido y verificación final

- [x] T033 Ejecutar `composer lint`, `composer analyse` y `composer test:coverage` y comprobar cobertura ≥ 80 % en `app/Services/` (principio IV)
- [x] T034 [P] Revisar `resources/views/estado.blade.php` con teclado y comprobador de contraste (WCAG 2.2 AA, FR-009)
- [x] T035 Recorrer [quickstart.md](quickstart.md) completo en un clon limpio y cronometrar el arranque (SC-004)
- [x] T036 Añadir una entrada en `docs/lecciones-aprendidas.md` y actualizar la fila 001 en `docs/equipo/responsables.md`
- [ ] T037 Ejecutar `python scripts/spec.py pre-pr` y abrir el PR (tipo Implementación) sin revisor asignado

---

## Dependencias y orden

- **Fase 1 → Fase 2 → resto.** Las fases 1 y 2 bloquean todo.
- **US3 (fase 3)** va antes que US1 aunque sea P2: aporta el código y los tests que el pipeline mide, y sin ellos el Quality Gate no tendría cobertura que evaluar.
- **US1 (fase 4)** depende de las fases 2 y 3.
- **US2 (fase 5)** depende de US1 (necesita el workflow y su primera ejecución).
- **US4 (fase 6)** solo depende de la fase 2; se puede hacer en paralelo con las fases 3 a 5.
- **Fase 7** al final.

```mermaid
flowchart LR
  F1[Fase 1 Preparación] --> F2[Fase 2 Fundamentos]
  F2 --> US3[Fase 3 US3 Estado]
  US3 --> US1[Fase 4 US1 Informe PR]
  US1 --> US2[Fase 5 US2 Bloqueo]
  F2 --> US4[Fase 6 US4 Local]
  US2 --> F7[Fase 7 Pulido]
  US4 --> F7
```

## Ejemplos de trabajo en paralelo

- **Fase 2:** T009, T010, T012 y T013 tocan archivos distintos.
- **US3:** T015 y T016 (tests) en paralelo; luego T017 → T018 → T019.
- **US1:** T021 y T022 en paralelo; luego T023 → T024 → T025 → T026.
- **US4:** T032 en paralelo con T030 y T031.

## Estrategia de implementación

1. **MVP:** fases 1, 2, 3 y 4. Sistema levantable con página de estado y comentario automático en cada PR.
2. **Incremento 2:** fase 5. El bloqueo queda demostrado y obligatorio en `main`.
3. **Incremento 3:** fases 6 y 7. Documentación de comandos y verificación final.

Todo entra en un solo PR (principio VIII); los incrementos sirven para hacer commits pequeños y revisables.
