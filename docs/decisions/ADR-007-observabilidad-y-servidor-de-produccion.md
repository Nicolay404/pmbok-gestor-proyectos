# ADR-007: Observabilidad con APCu y servidor de producción con FrankenPHP

- **Estado:** Propuesta
- **Fecha:** 2026-12-08
- **Spec relacionada:** 011-observabilidad
- **Autor/a:** Nicolay

## Contexto y problema

La spec 011 pide métricas de la aplicación (latencia por ruta, errores, peticiones) para Prometheus, una prueba de carga en cada PR y una imagen publicable para producción (enunciado §7.4 y ADR-002 D3). Hoy la aplicación corre con `php artisan serve`: un único proceso que atiende las peticiones de una en una, sin Redis ni APCu. Eso plantea dos problemas:

1. Las métricas de PHP necesitan un almacenamiento que sobreviva entre peticiones.
2. Con un servidor de un solo proceso, la prueba de carga mide la cola y no la aplicación, y el manual de PHP desaconseja ese servidor en producción.

ADR-002 D3 hablaba de un "perfil `prod`" de Docker Compose; al diseñarlo se vio que un perfil dentro de `compose.yaml` choca con `compose.override.yaml`, que monta el código encima de la imagen.

## Opciones evaluadas

**Almacenamiento de métricas**

| Opción | Ventajas | Desventajas |
|---|---|---|
| A. `promphp/prometheus_client_php` + APCu (adaptador APCng) | Memoria compartida, microsegundos por observación, solo una extensión de PHP | Los contadores se reinician con el contenedor (Prometheus lo gestiona) |
| B. promphp + Redis | Estándar en despliegues con varios nodos | Servicio nuevo fuera del stack |
| C. promphp + SQLite o fichero | Sin servicios nuevos | Bloqueo por escritura; se serializa con concurrencia |
| D. `spatie/laravel-prometheus` | Integración con Laravel | No mide latencia por petición |
| E. Métricas del servidor web | Sin código | No conoce la plantilla de ruta de Laravel |

**Servidor de la imagen de producción (y del entorno del PR)**

| Opción | Ventajas | Desventajas |
|---|---|---|
| A. FrankenPHP 1.14 en modo clásico | Un contenedor, concurrencia por hilos, sirve los activos, APCu compartido | Tecnología nueva para el equipo |
| B. php-fpm + nginx | Muy conocido, APCu compartido en el pool | Dos contenedores; nginx necesita los activos (otra imagen o volumen) |
| C. `artisan serve` con `PHP_CLI_SERVER_WORKERS` | Sin cambios | No apto para producción; reparto de APCu sin documentar |

## Decisión

1. Métricas con `promphp/prometheus_client_php` ^2.15 y el adaptador APCng sobre la extensión `apcu`, registradas por un middleware propio con una sola familia: `pmbok_http_request_duration_seconds`.
2. La imagen publicable (target `prod` del Dockerfile) usa **FrankenPHP 1.14 en modo clásico**. La misma imagen corre en el entorno efímero del PR y en producción. El desarrollo local sigue con `artisan serve` (target `dev`).
3. El "perfil `prod`" de ADR-002 D3 se implementa como un archivo aparte, `src/compose.prod.yaml`, que también usa el job de monitoreo del PR.
4. Prometheus, Grafana (con alerting unificado y contact point de Discord), cAdvisor, k6 y el renderizador de imágenes de Grafana se añaden como servicios de Docker Compose, como prevé ADR-002 D3.

## Justificación

- APCu es una extensión, no un servicio; mantiene el coste por petición muy por debajo de los 5 ms de FR-004 y funciona tanto con `artisan serve` como con FrankenPHP.
- FrankenPHP en modo clásico ejecuta Laravel igual que php-fpm (cada petición arranca limpia), así que no hay estado compartido entre peticiones ni hace falta Octane. Es la opción con menos piezas que da concurrencia real, que es lo que hace significativa la prueba de carga.
- Que el PR y producción usen la misma imagen y el mismo Compose cumple FR-013 (un único panel y una única definición) y hace comparables las métricas.
- Principios VII (MVC simple: un middleware, sin capas nuevas), XIII (todo con `docker compose`) y IX (respeta ADR-002 D3).

## Consecuencias y riesgos

- **Se gana:** métricas por ruta sin servicios nuevos; una imagen lista para producción; el PR mide la misma imagen que se publica.
- **Se pierde:** el desarrollo local (`artisan serve`) y producción (FrankenPHP) usan servidores distintos. Las diferencias de comportamiento se cubren con la prueba de humo de `publicar.yml` y con el entorno del PR, que usa la imagen `prod`.
- **Vigilar:** la memoria de APCu (`apc.shm_size=32M` es de sobra para la cardinalidad prevista) y las etiquetas de cAdvisor en Docker Desktop.
- **Cómo revertir:** cambiar el target `prod` a `php:8.4-fpm` con nginx no afecta al código de la aplicación ni a las métricas (APCu también se comparte en un pool de php-fpm); solo cambian el Dockerfile, el Caddyfile por la configuración de nginx y `compose.prod.yaml`.
