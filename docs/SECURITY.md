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

## CRM endpoints (phase CR5)

Reviewed: every route in `routes/api.php` and `routes/web.php`, the form requests, policies and the CSV, merge and report code. `security:routes` and the 401/403 route audit tests cover every signed-in route.

| # | Area | Finding | Severity | Status | Where |
|---|------|---------|----------|--------|-------|
| 1 | Ownership | Companies, contacts, leads, deals, activities and sent emails are limited to the owner without `<module>.view_all`: list, show, update, delete, activity and email targets, lead conversion, exports and every report | High if present | verified: `RestrictedToOwner` scope and policies; tests per module, `Company/OwnershipTest` | `Concerns/RestrictedToOwner`, `Support/Reports` |
| 2 | Ownership | Companies and contacts were a shared address book: any user with `.view` saw all of them | Medium | fixed in phase CR7: `companies.view_all` / `contacts.view_all`; lists, exports, duplicates, merge, deal and contact links and lead conversion use the same scope | `Concerns/RestrictedToOwner`, `CrmRules::visible` |
| 3 | Mass actions | Import, export and merge could be called in a loop to copy or damage data | Medium | fixed: `throttle:heavy` (10/min per account); merge needs `update` and `delete`; import needs `create`; an import is visible only to the user who began it | `AppServiceProvider`, `routes/api.php` |
| 4 | Uploads | A CSV import accepted any file named `.csv` | Medium | fixed: the content must be text (`mimetypes`), 2 MB maximum, UTF-8 only, 2,000 rows, all or nothing; the file is deleted after processing; stored outside the public disk | `CrmCsvController`, `Jobs/ProcessImport` |
| 5 | CSV injection | Exported cells starting with `=`, `+`, `-`, `@` run as formulas in a spreadsheet | Medium | verified: prefixed with an apostrophe | `Support/Csv` |
| 6 | Public form | A public form invites spam and lead flooding | Medium | added with protection: CSRF token, hidden honeypot, 3-second time check, 5 posts an hour per address, strict validation; a bot sees the thank-you page and nothing is stored | `Web/ContactFormController` |
| 7 | Mass assignment | Models list `#[Fillable]` fields; requests use `validated()` | Low | verified | models, requests |
| 8 | Secrets | Nothing secret in the repository; demo password is read from `DEMO_PASSWORD`, never committed | High if present | verified: `scripts/check-secrets.sh` | `config/demo.php` |
| 9 | Demo site | A demo shows its logins on the sign-in page | Info | accepted and contained: only with `DEMO_MODE=true`; the demo users are ordinary roles with invented data; `noindex` on every response; reset with `scripts/demo-reset.sh` (refused on production unless `DEMO_MODE` is on) | `config/demo.php` |
| 10 | Performance | List endpoints could fan out queries per row | Low | verified: a test counts queries with 2 and 12 rows on every list endpoint; indexes added for search (trigram), duplicates (lower email, phone) and reports | `ListQueriesTest`, migration `add_crm_indexes` |
