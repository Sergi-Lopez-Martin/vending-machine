#!/usr/bin/env sh
set -e

# The bind mount shadows anything baked into the image, so dependencies must
# be materialized on first boot (same pattern as backend/docker/entrypoint.sh).
if [ -f package.json ] && [ ! -d node_modules ]; then
    npm install
fi

exec "$@"
