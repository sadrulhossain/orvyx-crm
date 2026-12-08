# Trim

Removed in phase CR0. Nothing has shipped, so inherited migrations were edited in place.

| Removed | Why |
|---------|-----|
| `web/admin/src/showcase.tsx` and the public `/showcase` route | placeholder theme preview, no product use |
| `web/admin/zz-e2e/`, `web/admin/zz-prod.config.ts` | leftover one-off smoke test for pages this product does not have |
| Migration `create_settings_table` (wide singleton row) | replaced by `create_setting_values_table`, the key/value table the app reads |
| Migrations `add_logo_favicon_to_settings`, `add_currency_to_settings`, `convert_settings_to_key_value` | only changed or converted the dropped table |
| Migration `add_active_and_custom_to_menus` | columns folded into `create_menus_table` |
| Migration `add_suspended_at_to_users` | column folded into `create_users_table` |
| Old changelog, phase history and business-website documents | described other work; rewritten for this product |
