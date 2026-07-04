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

# Migrations are idempotent: running them on every boot keeps the database up
# to date with newly added tables. depends_on only orders the *first* start;
# `docker compose restart` restarts containers in place, so retry briefly
# instead of assuming postgres is already accepting connections.
if [ -f artisan ]; then
    tries=0
    until php artisan migrate --force --no-interaction; do
        tries=$((tries + 1))
        if [ "$tries" -ge 15 ]; then
            echo "Database is not reachable after ${tries} attempts, giving up." >&2
            exit 1
        fi
        echo "Database not ready, retrying migration (${tries})..."
        sleep 2
    done
fi

exec "$@"
