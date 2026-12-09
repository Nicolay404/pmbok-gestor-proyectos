# Etapa de desarrollo (artisan serve). compose.yaml la construye con build.target: dev.
FROM php:8.4-cli AS dev

# Dependencias del sistema y extensiones de PHP (research R2). apcu guarda las métricas (spec 011, research R1)
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip curl ca-certificates libzip-dev libicu-dev libssl-dev pkg-config \
    && docker-php-ext-install zip bcmath intl pcntl \
    && pecl install mongodb pcov apcu-5.1.28 \
    && docker-php-ext-enable mongodb pcov apcu \
    && curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

# OPcache también para la CLI: `artisan serve` usa la CLI de PHP y, sin caché, recompila todo el
# framework en cada petición (unos 3 s por página con la carpeta montada desde Windows o macOS).
# revalidate_freq=0 vuelve a leer cada archivo modificado, así los cambios de código se ven al instante.
RUN docker-php-ext-enable opcache \
    && printf 'opcache.enable_cli=1\nopcache.validate_timestamps=1\nopcache.revalidate_freq=0\n' > /usr/local/etc/php/conf.d/zz-opcache-dev.ini

COPY docker/app/php/apcu.ini /usr/local/etc/php/conf.d/zz-apcu.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

EXPOSE 8000

CMD ["sh", "docker/app/start.sh"]

# ---------------------------------------------------------------------------
# Imagen de producción (spec 011, research R11, ADR-008): FrankenPHP en modo clásico.
# La usan el entorno efímero del PR y el modo producción (compose.prod.yaml).
# ---------------------------------------------------------------------------
FROM dunglas/frankenphp:1.14.1-php8.4 AS prod-base

RUN install-php-extensions mongodb bcmath intl zip pcntl opcache apcu-5.1.28 \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'opcache.enable=1\nopcache.validate_timestamps=0\nopcache.memory_consumption=192\nopcache.max_accelerated_files=20000\nexpose_php=0\n' > "$PHP_INI_DIR/conf.d/zz-opcache-prod.ini" \
    && printf 'apc.enable=1\napc.shm_size=32M\n' > "$PHP_INI_DIR/conf.d/zz-apcu.ini"

WORKDIR /app

# Dependencias de PHP sin las de desarrollo.
FROM prod-base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --no-interaction

# Activos de Vite. Tailwind escanea vistas de paquetes de vendor/.
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY --from=vendor /app /app
RUN npm run build

FROM prod-base AS prod
ARG USER=app
COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY docker/app/Caddyfile /etc/frankenphp/Caddyfile
# Escuchamos en 8080 y 9180, así que el binario no necesita cap_net_bind_service. Sin quitarla,
# las plataformas que arrancan sin capacidades (Render, ADR-009) rechazan el exec de frankenphp.
RUN setcap -r /usr/local/bin/frankenphp \
    && useradd --uid 1000 --create-home ${USER} \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/private bootstrap/cache \
    && chown -R ${USER}:${USER} storage bootstrap/cache /data/caddy /config/caddy
USER ${USER}
ENV SERVER_NAME=:8080
EXPOSE 8080 9180
CMD ["sh", "docker/app/start-prod.sh"]
