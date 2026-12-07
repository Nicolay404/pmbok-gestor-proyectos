FROM php:8.4-cli

# Dependencias del sistema y extensiones de PHP (research R2)
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip curl ca-certificates libzip-dev libicu-dev libssl-dev pkg-config \
    && docker-php-ext-install zip bcmath intl pcntl \
    && pecl install mongodb pcov \
    && docker-php-ext-enable mongodb pcov \
    && curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

# OPcache también para la CLI: `artisan serve` usa la CLI de PHP y, sin caché, recompila todo el
# framework en cada petición (unos 3 s por página con la carpeta montada desde Windows o macOS).
# revalidate_freq=0 vuelve a leer cada archivo modificado, así los cambios de código se ven al instante.
RUN docker-php-ext-enable opcache \
    && printf 'opcache.enable_cli=1\nopcache.validate_timestamps=1\nopcache.revalidate_freq=0\n' > /usr/local/etc/php/conf.d/zz-opcache-dev.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

EXPOSE 8000

CMD ["sh", "docker/app/start.sh"]
