# Investigación (fase 0): Base técnica y pipeline de calidad

Cada decisión sigue el formato Decisión, Justificación y Alternativas. Las versiones vienen fijadas por la constitución (principio IX) y el ADR-002 D6.

## R1. Ubicación y forma de la aplicación

> **Actualizado después de integrar la spec:** el código se movió a `src/` por decisión del equipo ([ADR-003](../../docs/decisions/ADR-003-codigo-en-src.md)). Lo siguiente describe la decisión original.

- **Decisión:** aplicación Laravel 13 única en la raíz del repositorio (esqueleto estándar `app/`, `routes/`, `resources/`, `tests/`), junto a las carpetas de documentación existentes.
- **Justificación:** monolito MVC simple (principio VII); las herramientas de Laravel, Sonar y CI esperan esta estructura y no hay que configurar rutas extra.
- **Alternativas:** carpeta `app-web/` o `src/` (obliga a ajustar rutas en Docker, Sonar y CI sin beneficio); separar frontend y backend (contradice el principio VII).

## R2. Imagen de contenedor para desarrollo y CI

- **Decisión:** un `Dockerfile` propio basado en `php:8.4-cli` con las extensiones `mongodb` (PECL) y `pcov`, Composer y Node.js 22 para compilar Tailwind. En desarrollo la app se sirve con `php artisan serve` en el puerto 8000.
- **Justificación:** una sola imagen para desarrollo, tests y CI garantiza el mismo resultado en local y en el pipeline (SC-005). PCOV es el controlador de cobertura más rápido y solo se usa para medir.
- **Alternativas:** Laravel Sail (no incluye MongoDB ni PCOV listos y añade capa propia); `php-fpm` con Nginx (dos contenedores más; la spec 011 decide el perfil de producción); Xdebug para cobertura (más lento).

## R3. Orquestación local

- **Decisión:** `compose.yaml` con los servicios `app` y `mongodb` (imagen oficial `mongo:8.0`, volumen con nombre y `healthcheck`), y `sonarqube` (imagen Community) en el perfil opcional `calidad`. Comando único: `docker compose up -d`; el servicio `app` ejecuta `docker/app/start.sh`, que en un clon nuevo instala dependencias, genera la clave y compila activos antes de servir (detectado al probar el quickstart en un clon limpio).
- **Justificación:** cumple FR-007 y el principio XIII; el perfil evita que SonarQube (pesado en memoria) arranque siempre.
- **Alternativas:** scripts `make` (no hay `make` en Windows por defecto); varios archivos compose (más difícil de explicar).

## R4. Framework de tests y cobertura

- **Decisión:** Pest (versión compatible con Laravel 13) sobre PHPUnit, con informes JUnit (`junit.xml`) y Clover (`coverage.xml`).
- **Justificación:** sintaxis legible para todo el equipo; JUnit alimenta el resumen del comentario (FR-004) y Clover alimenta SonarCloud.
- **Alternativas:** PHPUnit directo (válido, pero más verboso; Pest lo usa por debajo y se puede mezclar).

## R5. Análisis estático y formato

- **Decisión:** Laravel Pint en modo `--test` y Larastan en nivel 6, con `phpstan.neon` versionado.
- **Justificación:** son las herramientas que nombra AGENTS.md §3. Nivel 6 detecta tipos incorrectos sin exigir genéricos completos desde el primer día; se puede subir con un ADR.
- **Alternativas:** nivel máximo (demasiado ruido para un equipo que empieza); PHP CS Fixer (Pint ya lo envuelve).

## R6. Análisis de calidad y umbral

- **Decisión:** SonarQube Cloud con la acción oficial de escaneo y la espera del Quality Gate (`sonar.qualitygate.wait=true`, tiempo máximo de 300 s). Quality Gate "Sonar way" ajustado a cobertura de código nuevo ≥ 80 % y duplicación < 3 % (ADR-002 D4). El token va en el secreto `SONAR_TOKEN`.
- **Justificación:** gratis para el repositorio público, enlace público al detalle y el paso falla si el umbral no se cumple, lo que bloquea el PR (FR-002, FR-003).
- **Alternativas:** SonarQube autoalojado en el runner (sin enlace persistente para el comentario); solo cobertura con umbral local (no mide duplicación ni olores).

## R7. Comportamiento ante fallos y tiempos

- **Decisión:** `timeout-minutes: 8` en el job de verificaciones y `2` en el del informe (FR-015: 10 minutos en total); `concurrency` por número de PR con `cancel-in-progress` para que solo el commit más reciente publique el informe. Cualquier paso que falle, o el escaneo sin `SONAR_TOKEN` (PR desde fork), marca el check como fallido. No hay `continue-on-error` en pasos que deciden el umbral.
- **Justificación:** aplica las clarificaciones 1 y 3: el PR no se integra hasta que la verificación pase, sin excepción manual (la protección de `main` lo exige).
- **Alternativas:** permitir fallos del servicio externo (rechazado en la clarificación 1).

## R8. Comentario único en el PR

- **Decisión:** un job final `informe` que se ejecuta siempre (`if: always()`), lee `junit.xml`, `coverage.xml` y el estado del Quality Gate, y crea o actualiza un comentario identificado con el marcador HTML `<!-- informe-calidad -->` mediante `actions/github-script` (oficial de GitHub, sin dependencias nuevas). Permiso `pull-requests: write`.
- **Justificación:** cumple FR-004 y FR-005 (un solo comentario que se actualiza) y la clarificación 4 (hasta 10 nombres de tests fallidos).
- **Alternativas:** acciones de terceros de "sticky comment" (dependencia externa no necesaria); el decorador de PR de SonarCloud (no incluye resultados de tests).

## R9. Página de estado

- **Decisión:** ruta pública `GET /estado` que devuelve HTML, o JSON si la petición pide `Accept: application/json`. Un Service `SystemStatusService` comprueba la base de datos con el comando `ping` de MongoDB y un tiempo máximo de 2 s. Responde 200 si todo está operativo y 503 si algún componente falla. La versión sale de un archivo `VERSION` en la raíz.
- **Justificación:** cumple FR-008 y la clarificación 2 (solo estado general, por componente y versión). El 503 permite usar la página como chequeo de salud del contenedor.
- **Alternativas:** el endpoint `/up` integrado de Laravel (no comprueba MongoDB ni muestra versión); mostrar el error crudo (rechazado en la clarificación 2).

## R10. Activos de interfaz

- **Decisión:** Tailwind CSS 4 compilado con Vite, con los tokens de `context/design/design-guidelines.md` en `@theme`. La página de estado usa solo los tokens de base y del semáforo. La librería de gráficos del CMI se elige en la spec 005.
- **Justificación:** principio X y stack aprobado; la página de estado es la primera vista y fija la base visual.
- **Alternativas:** CSS sin Tailwind (contradice el stack).

## R11. Comandos del proyecto

- **Decisión:** documentar en `AGENTS.md` §3 los comandos (`docker compose up -d`, `docker compose exec app composer test`, `composer lint`, `composer analyse`, `composer test:coverage`) y fijar `TESTS_POR_DEFECTO` en `scripts/spec.py`.
- **Justificación:** FR-010 y el pendiente explícito de `AGENTS.md` para quien implemente la 001.
