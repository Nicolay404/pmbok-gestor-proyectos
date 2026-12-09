#!/bin/sh
# Arranque de la imagen de producción (spec 011, research R11).
# Las cachés se generan aquí porque dependen del entorno real que inyecta Compose.
set -e

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Crea colecciones e índices (idempotente).
php artisan migrate --force

exec frankenphp run --config /etc/frankenphp/Caddyfile
