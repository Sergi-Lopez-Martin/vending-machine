#!/usr/bin/env sh
set -e

# The bind mount shadows anything baked into the image, so dependencies and
# the environment file must be materialized on first boot.
if [ -f composer.json ] && [ ! -d vendor ]; then
    composer install --no-interaction --prefer-dist
fi

if [ -f composer.json ] && [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
    php artisan key:generate --no-interaction
fi

# The default .env uses sqlite for sessions and cache; a fresh clone has no
# database file yet, so create it before migrating.
if [ -f artisan ] && [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
fi

# Migrations are idempotent: running them on every boot keeps existing
# database files up to date with newly added tables.
if [ -f artisan ]; then
    php artisan migrate --force --no-interaction
fi

exec "$@"
