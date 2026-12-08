# Customize

## Brand and theme
Design tokens live in `packages/tokens` (`base.css`, `admin.css`), shared as `@orvyx-crm/tokens`. Use token utilities, never raw hex.
`web/admin/public/theme.js` applies the saved light or dark theme before first paint. Icons are inline SVG in `web/admin/src/components/Icon.tsx`.
Logo, favicon, name and currency are set in the admin under Settings.

## Add a module
`php artisan make:module <Name>`, then follow [PATTERNS.md](PATTERNS.md). Add one entry to `web/admin/src/modules.tsx` for the screen, re-export the
OpenAPI spec and run `pnpm generate:types`. In production run the new module seeder once ([UPGRADE.md](UPGRADE.md)).
