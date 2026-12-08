# Decisions

Log of architecture decisions. Format: `## NNN - Title` / date / decision and why.

## 001 - Base commit
2026-12-08. This repository starts from commit `2ed4091f7c8a82eb99e0e6db5c65046ecb127ff1`. It stands alone: no other remote is kept.

## 002 - JSON error format
Every exception renders as `{"error": {"code", "message", "details"?}}` via `App\Exceptions\JsonErrorRenderer`. 5xx messages are hidden unless `APP_DEBUG`.

## 003 - API-only Laravel
Routes live in `routes/api.php` under `/api/v1`. Scramble serves docs at `/docs/api` (local only).

## 004 - Sign-in: Authorization Code + PKCE (Passport 13)
The admin SPA is a public first-party client with a fixed id (`OAUTH_ADMIN_CLIENT_ID`, seeded by `OauthClientSeeder`). Password grant is off. Access token 1h,
refresh token 30d. The admin origin proxies `/api/*` and `/oauth/token`, so it needs no CORS. Tokens live only in memory; a reload signs in again silently through the API session.

## 005 - Authorization
Spatie roles and permissions on guard `api`. Routes use `can:<permission>`; `Gate::before` lets `superadmin` through. Menus are data.

## 006 - PostgreSQL 18 only, no Redis
Cache, sessions and queue use the database drivers. Tests refresh `<POSTGRES_DB>_testing`, never the dev database; `tests/bootstrap.php` forces the test environment.

## 007 - Uploads on a volume
Disk root `UPLOADS_CONTAINER_PATH`, random server-side names, extension from the detected mime, WebP variants by a queued job. nginx serves `/uploads/` as static files only.

## 008 - phpseclib 4.0.3 overrides Passport's 4.0.1 pin
`laravel/passport` 13.11.0 requires `phpseclib/phpseclib` exactly 4.0.1, which has advisory PKSA-h7cz-q7zq-mdkt. `api/composer.json` requires
`"phpseclib/phpseclib": "4.0.3 as 4.0.1"`. Drop the alias when Passport allows 4.0.3 or later.

## 009 - One pnpm workspace, source-only packages
`web/*` and `packages/*` share one lock file. Packages export TypeScript and CSS source. `@orvyx-crm/api-types` is generated from
`packages/api-types/openapi.json` (`pnpm generate:types`, committed). Re-export the spec with `php artisan scramble:export` after migrating.

## 010 - English only, no Makefile
The admin is English only. Everything runs through `docker compose` and `sh scripts/*.sh`; the final check is `sh scripts/check.sh`.

## 011 - Names, images and ports
Compose project `orvyx-crm`; built images `orvyx-crm-api:local` (dev), `orvyx-crm-api:prod` and `orvyx-crm-web:prod`. Host ports use the 32xxx block so
other local stacks can run at the same time.
