#!/bin/sh
# Arranque del servicio app: prepara lo que falte en un clon recién bajado y sirve la aplicación.
# Solo se usa como comando del servicio (compose.yaml); `docker compose run app ...` lo reemplaza.
set -e

[ -f .env ] || cp .env.example .env
[ -f vendor/autoload.php ] || composer install --no-interaction --prefer-dist
grep -q '^APP_KEY=.\+' .env || php artisan key:generate --ansi
[ -d node_modules ] || npm ci --no-audit --no-fund
[ -f public/build/manifest.json ] || npm run build

exec php artisan serve --host=0.0.0.0 --port=8000
