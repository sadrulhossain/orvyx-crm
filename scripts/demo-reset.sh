#!/bin/sh
# Wipe the database and seed again: the normal seeders, then the demo data. ALL DATA IS LOST.
# Refuses on a production stack unless DEMO_MODE is on there (a demo site), so a real database is never wiped by mistake.
#   sh scripts/demo-reset.sh
set -eu
cd "$(dirname "$0")/.."
COMPOSE="${COMPOSE:-docker compose}"
$COMPOSE exec -T php sh -c 'if [ "${APP_ENV:-}" = "production" ] && [ "${DEMO_MODE:-false}" != "true" ]; then echo "demo-reset: refused, this is a production stack and DEMO_MODE is off" >&2; exit 1; fi'
$COMPOSE exec -T php php artisan migrate:fresh --seed --force
$COMPOSE exec -T php php artisan db:seed --class=DemoSeeder --force
