---
description: Review authorization logic for a feature - middleware, permission bits, roles, level boundaries, escalation paths (read-only)
---

Review the authorization logic of: $ARGUMENTS

Arguments: a feature, controller, model, route group, or omitted meaning
"current uncommitted changes". Read-only.

1. Map the authorization-relevant code with targeted searches:

   ```powershell
   Get-ChildItem ".\app\Http\Middleware", ".\app\Services\Authorization", ".\app\Http\Controllers" -Recurse -File -Filter "*.php" |
       Select-String -Pattern "permission|Allow::|PermissionResolver|EffectivePermission|AccessService" -List
   Get-Content ".\routes\web.php"
   ```

   Read `PermissionMiddleware`, `PermissionResolver`, `EffectivePermission`,
   `Allow`, `AccessService`, the controllers in scope, and the seeders defining
   systems/levels/permissions.
2. Verify the UAC authorization model is respected:
   - Permission keys are `{system_code}{table}` (default system code `UAC`),
     looked up only through `PermissionResolver`; `systems.level_permissions`
     is a legacy dead column and must not be read.
   - Effective permission is `(allow & ~deny) & 2047`; deny bit `2048` from
     any assigned level overrides grants from all levels. Level `-1`
     Administrator is the global bypass; `-2` Default is always retained.
   - Assignments are normalized-only through `user_level_assignments` and
     `user_role_levels`; do not introduce a `users.user_levels` cache or rely
     on one.
   - Presentation code must not hardcode level IDs; screens are gated by
     permission bits for their table key.
   - `AccessService` owns writes (`saveUserAccess`, `saveRoleAccess`,
     `applyRolePreset`, `sortLevelIds`) and force-logs-out only when effective
     levels change; audit rows commit in the same transaction.
3. For every reviewed action, confirm the chain: route middleware and
   `action.table` route name, correct action-to-bit mapping, controller domain
   guards where required (self-delete and last administrator protection), and
   correct 401/403/redirect responses.
4. Hunt for elevation paths:
   - Client-supplied values treated as authority (level IDs, role IDs, user
     IDs, permission arrays in requests).
   - Missing middleware on new `action.table` routes; personal notification
     routes rely on `auth` only, so ownership must be enforced server-side.
   - Direct writes to assignment tables bypassing `AccessService`.
   - Permission checks that exist but wrap nothing (no enforcement point).
   - Role updates that do not propagate levels to assigned users or skip
     force-logout/audit behavior.
5. Check existing authorization tests cover positive and negative cases for
   the reviewed actions (see `tests/Feature/Services/Authorization/`,
   `tests/Feature/Http/PermissionMiddlewareTest.php`, and related HTTP tests).
6. Report findings by severity with exact file/line evidence: missing checks
   above naming/wiring issues; flag, never silently expand, any role or
   permission set. Suggest minimal corrections and tests to add.
