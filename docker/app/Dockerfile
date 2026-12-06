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

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

EXPOSE 8000

CMD ["sh", "-c", "php artisan serve --host=0.0.0.0 --port=8000"]
