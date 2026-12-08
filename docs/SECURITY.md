# Security

Run the gates any time: `php artisan security:routes` (php container), `sh scripts/check-secrets.sh`, `node scripts/check-floors.mjs`.
A full review of the CRM endpoints is phase CR5.

## Baseline: access control and data

| # | Area | Finding | Severity | Status | Where |
|---|------|---------|----------|--------|-------|
| 1 | Rate limits | Only the login route was throttled; every signed-in and public API call was unlimited | Medium | fixed: `throttle:api` (300/min per account) on the signed-in group, `throttle:public` (60/min per address) on anonymous reads. Health stays outside the limits so monitors cannot lock themselves out | `AppServiceProvider`, `routes/api.php`, `ThrottleTest` |
| 2 | Privilege escalation | Granting roles or permissions you do not hold | High if present | verified: a role editor can only grant permissions they hold, a user editor only roles whose permissions they all hold, the superadmin role is never assignable; permissions you lack stay as they are on edit | `GrantablePermissions`, `AssignableRoles`, `RolesTest`, `UsersTest` |
| 3 | Superadmin | Delete, suspend or edit of the last or any superadmin | High if present | verified: one `Gate::before`, with `delete` and `suspend` refused even for superadmins; the last active superadmin is protected | `AppServiceProvider`, `UserPolicy`, `UsersTest` |
| 4 | Menus | A custom menu entry could point at an external or script URL, or at a permission its creator lacks | Medium | fixed at write time: path must match `^/[A-Za-z0-9/_-]*$`, a link needs a declared, unused permission the creator holds. Visibility is a convenience: the API enforces access | `StoreMenuRequest`, `MenuAdminTest` |
| 5 | Secrets in settings | A secret setting could leak through the API, the public endpoint or the audit log | High if present | verified: encrypted at rest, never returned (`secrets_set` only says whether one exists), never public, redacted in audit entries | `Settings`, `Setting::auditRedacted`, `SettingsTest`, `AuditLogTest` |
| 6 | Audit log | A log that can be edited or purged proves nothing | High | verified: append-only in the model and by a PostgreSQL trigger that rejects UPDATE and DELETE; passwords and tokens are stored as `[redacted]`; reading needs `audit.view` | `AuditLog`, migration `create_audit_logs_table`, `AuditLogTest` |
| 7 | Audit coverage | Role changes, user role changes, session revocation and menu reorder bypass model events | Medium | fixed: logged explicitly through `Audit::record`. Sign-in and sign-out are not logged | `RoleController`, `UserController`, `UserSessionController`, `MenuController` |
| 8 | Cached data across accounts | The admin kept menus and lists in memory after a sign-out, so the next account on the same tab could see them | Medium | fixed: every cached query is dropped when the session ends; the menu cache is keyed by user | `web/admin/src/queryClient.ts` |
| 9 | Audit retention | The log grows without bound | Low | accepted: there is no purge by design. Plan disk for it; archive by dumping the table | DEPLOY.md |
| 10 | Menu options need `roles.view` | The permission list used by the menu form is gated by `roles.view` | Info | accepted: a menu editor without `roles.view` sees an empty permission dropdown | `PermissionController` |

## Baseline: authentication, transport and uploads

| # | Area | Finding | Severity | Status | Where |
|---|------|---------|----------|--------|-------|
| 1 | Auth / PKCE | `/oauth/authorize` accepted `code_challenge_method=plain`, and defaulted to `plain` when the method was omitted (league/oauth2-server always registers it), so a client could send the verifier itself as the challenge | Medium | fixed: middleware refuses anything but `S256` with a plain 400 and no redirect | `RequirePkceS256`, `AuthHardeningTest` |
| 3 | CORS | No `config/cors.php`: Laravel answered `Access-Control-Allow-Origin: *` on every API route | Low (bearer tokens, no cookies) | fixed: closed by default, `CORS_ALLOWED_ORIGINS` allowlist, never credentials. The admin is same-origin through nginx | `config/cors.php`, `RouteAuditTest` |
| 4 | Headers | No security headers on any vhost; `Server: nginx/1.30.6` and `X-Powered-By: PHP/...` exposed | Medium | fixed: `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, COOP, HSTS and a CSP per vhost; `server_tokens off`, `expose_php=0`. Uploads get `CSP: default-src 'none'; sandbox` | `docker/nginx/`, `docker/php/security.ini` |
| 7 | Routes / policies | Needed proof that every `auth:api` route has a permission or policy | - | verified: `php artisan security:routes` lists routes with neither a `can:` middleware nor a Gate/policy call; 0 found. Pest asserts that, asserts 401 for anonymous callers on every guarded route and 403 for a no-permission user on every collection route | `AuditRoutes`, `RouteAuditTest` |
| 8 | Uploads | Validated by content (real image, allowlist jpeg/png/webp, size, pixel cap), random server-side names, stored under `UPLOADS_CONTAINER_PATH`; nginx serves `/uploads/` as static (`^~` beats the php regex, volume mounted read-only) | - | verified; added tests for PHP/HTML/SVG payloads renamed to `.jpg`/`.png`, path traversal in the client name, and that no executable or markup extension is ever stored | `AuthHardeningTest` |
| 11 | Secrets | `.env` is untracked; no keys or tokens in tracked files; no credential defaults in `config/`; `change-me` placeholders in `.env.example` | Medium (if committed) | fixed: `scripts/check-secrets.sh` fails on tracked env files, private keys and token patterns, literal credential defaults, non-placeholder secrets in staged example files, and `change-me` when `APP_ENV=production` | `check-secrets.sh` |
| 12 | PHP hardening | The PHP2Shell RCE fixes ship in 8.5.12 (already the pin). Workarounds `session.upload_progress.enabled=0` and `fatal_error_backtraces=0` applied as defence in depth | - | fixed | `docker/php/security.ini` |
| 16 | Tokens | Access token 1 h, refresh 30 d, password grant refused, PKCE required, memory-only tokens in the SPA, logout revokes both | - | verified (existing tests) | `OauthPkceTest` |
