#!/bin/sh
# Seed the demo data (about 80 companies, 250 contacts, 120 leads, 90 deals, 1,500 activities over 9 months).
# Idempotent: nothing happens when the demo admin already exists. Needs DEMO_PASSWORD (12+ characters) in api/.env.
#   sh scripts/demo.sh                        # dev stack
#   COMPOSE="docker compose -f docker-compose.prod.yml --env-file .env.prod" sh scripts/demo.sh
set -eu
cd "$(dirname "$0")/.."
COMPOSE="${COMPOSE:-docker compose}"
$COMPOSE exec -T php php artisan db:seed --class=DemoSeeder --force
