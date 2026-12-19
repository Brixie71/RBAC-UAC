---
description: Plan the next UAC RBAC schema step without silently expanding
  scope
---

Use the approved UAC RBAC requirements and current repository state to plan
the next single database step.

Read `@.ai/rules/index.md`, `@.ai/rules/migrations.md`,
`@.ai/rules/models.md`, `@.ai/guides/DATABASE-CHEATSHEET.md`, and
`@.ai/guides/DATABASE-WORKFLOW.md`.

UAC RBAC invariants:
- `systems` (`system_id`, unique `system_code`) is the system registry;
  `user_level_module` optionally groups levels by system.
- `user_levels` uses hand-allocated integer `user_level_id` keys with reserved
  `-2` Default and `-1` Administrator levels.
- `user_level_permissions` maps `user_level_id` + `table_name`
  (`{system_code}table`, default `{UAC}...`) to an integer `permission`
  bitmask; deny bit `2048` is reserved and effective permission is
  `(allow & ~deny) & 2047`, deny wins across levels. `systems.level_permissions`
  is a legacy dead column and is not read.
- `user_level_assignments` stores normalized per-user level grants (unique
  `(user_id, user_level_id)`); there is no `users.user_levels` CSV cache.
- `user_roles` holds role presets, `user_role_levels` maps roles to levels,
  and `user_role_assignments` stores at most one role per user (`user_id`
  primary key).
- The stock `users` table stays unchanged; do not add UAC profile columns to
  it. Writes go through `AccessService` inside transactions with audit rows,
  and only effective level changes trigger `ForceLogout`.

Process: 1. Inspect current migrations and run `php artisan migrate:status`.
2. Identify what already exists. Do not recreate or duplicate existing
tables. 3. State the next single step's **Name** and **Description**. 4.
Provide the exact migration-generation command. 5. Provide a column
specification table with every full Laravel definition. 6. Explain foreign
keys, unique constraints, nullability, defaults, and deletion behavior. 7.
Show the exact `up()` and `down()` code, or let the developer implement it
manually. 8. Do not invent new roles, permissions, tables, or authorization
requirements. 9. Do not migrate until reviewed and explicitly approved. 10.
After approval, show `php artisan migrate` and `php artisan migrate:status`.
11. Stop after this one step and wait for the developer.
