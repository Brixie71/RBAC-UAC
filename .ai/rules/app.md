---
paths:
  - 'app/**/*.php'
---

# App

## Workflow discipline: rules index, narrowest tests
Before creating or editing files, read `.ai/rules/index.md` when this directory exists. Run the narrowest test set covering each change (`php artisan test --compact` with a file path or `--filter`) and rerun after every change. Create documentation files only when explicitly requested.

## Permission model (UAC foundation)
- `App\Services\Authorization\Allow` is the integer bit enum: ADD=1, DELETE=2, EDIT=4, LIST=8, ADMIN=16, VIEW=32, SEARCH=64, IMPORT=128, LOOKUP=256, PUSH=512, EXPORT=1024, ALL=2047, DENY=2048. `Allow::getPrivilege()` resolves a privilege name (case-insensitive), enum case, or integer to its bit value and returns 0 for unknown names.
- `App\Services\Authorization\EffectivePermission` evaluates `(allow & ~deny) & ALL`; deny bits from any assigned level override allow bits from every level. `canAdd()` … `canExport()` and `allows(Allow::…)` test the effective mask. `EffectivePermission::admin()` grants ALL bits for the level `-1` bypass.
- `App\Services\Authorization\PermissionResolver` is the only permission lookup path. Table keys are prefixed with `{system_code}` from `config('uac.system_code')` (e.g. `{UAC}users`); already-prefixed keys pass through unchanged. Level `-1` (`UserLevel::ADMIN_ID`) is a global bypass; the ADMIN bit on a table grants admin on that table only and can itself be denied by a DENY bit. Users without assignments have no permissions.
- Permissions are normalized-only: grants live in `user_level_permissions`, assignments in `user_level_assignments`. There is no `users.user_levels` CSV cache and no sync trigger. `systems.level_permissions` is a legacy column and is not read.
- Do not hardcode level IDs in presentation code. Gate screens through permission checks against table keys, not level lists.

## Access writes and enforcement
- `App\Services\Authorization\AccessService` owns access writes:
  - `saveUserAccess($actor, $target, $levelIds)` normalizes IDs with `sortLevelIds` (level `-1` first, then descending), always keeps `-2` (`UserLevel::DEFAULT_ID`), rejects unknown levels with `ValidationException`, replaces `user_level_assignments`, detaches any `user_role_assignments` row, audits `access.user_levels` with old/new level IDs and names, and force-logs-out only when the effective level set changed.
  - `saveRoleAccess($actor, $role, $levelIds)` replaces the role's levels (`user_role_levels`) and propagates the normalized set to every user assigned to the role in the same transaction, auditing `access.role_levels` and `access.role_applied_to_users`, then force-logs-out each user whose effective levels changed.
  - `applyRolePreset($actor, $target, $role)` replaces the target's levels with the role's levels, records the role assignment, audits `access.role_applied`, returns whether the effective level set changed, and force-logs-out only when it changed.
- `App\Services\Authorization\ForceLogout` rotates `remember_token`, writes a cache revocation stamp (`uac:force-logout:{id}`), and deletes the user's database sessions. `App\Http\Middleware\EnsureSessionNotRevoked` compares the session's `auth_established_at` stamp against the revocation stamp and logs out revoked sessions on the next request with an error flash. Login sets `auth_established_at` after session regeneration.
- `App\Http\Middleware\PermissionMiddleware` (alias `permission`) requires route names in `action.table` form, maps the action to a bit (`view`, `edit`, `update`, `apply`→EDIT; `add`, `create`, `store`→ADD; `delete`, `destroy`→DELETE; `search`, `query`→SEARCH; `list`, `report`→LIST; `import`→IMPORT; `export`→EXPORT; `lookup`→LOOKUP; `push`→PUSH; `admin`, `permission`→ADMIN), and redirects denied requests with an error flash: to `list.{table}` when the user may list and that route exists, otherwise to `view.Home.php` when the user may view Home, otherwise to `login`.
- Audit writes go through `AuditLog` rows created inside the service transaction. Successful sign-ins (`auth.login`, description `Signed in`) and sign-outs (`auth.logout`, description `Signed out`) are audited with the user as actor and subject; login events complete through `PendingTwoFactorLogin::complete()` are audited only after the second factor succeeds. Do not swallow validation or database errors; messages must state the next action.

## Authentication and two-factor authentication
- `App\Http\Controllers\Auth\LoginController` handles login/logout. When `config('uac.two_factor.enabled')` is false (default via `UAC_TWO_FACTOR_ENABLED`), login behaves as single-factor.
- When 2FA is enabled, `TwoFactorService` checks for a confirmed record in `user_two_factor_authentications`. A user with a confirmed record gets a pending login session (`PendingTwoFactorLogin`, session key `two_factor_login`) and is redirected to `two-factor.challenge`; no authenticated session is established until the TOTP or single-use recovery code passes. A user without a confirmed record is sent to `two-factor.setup` when `config('uac.two_factor.forced', true)` is on, otherwise login completes directly.
- `App\Services\Auth\TwoFactorAuthenticator` implements RFC 6238 SHA-1 TOTP (6 digits, 30-second period, ±1 step window), Base32 secrets, `otpauth://` provisioning URIs, and 8-character backup code generation. `TwoFactorService::verifyChallenge` rejects replayed TOTP timesteps via `last_used_timestep`, consumes hashed backup codes once, and normalizes backup codes case-insensitively.
- `TwoFactorChallengeController` and `TwoFactorSetupController` require the pending session, surface validation errors on `code`, and complete login only through `PendingTwoFactorLogin::complete()` (which logs in, regenerates the session, clears pending state including setup codes, and sets `auth_established_at`). Do not add a bypass for enabled 2FA.
- Two-factor secrets and recovery-code hashes are stored encrypted in `user_two_factor_authentications` via Eloquent casts, separate from the stock `users` table; the model hides both attributes.
- `TwoFactorService` verifies TOTP/recovery codes and manages `UserTwoFactorAuthentication` records. Do not log or expose 2FA secrets or recovery codes.
- Guard deactivation or account status fields beyond what stock `users` provides; the stock `users` table is not reshaped with UAC-specific profile columns.
- Do not add a config-level break-glass account. Administrator access is the `-1` level or the ADMIN bit only.

## Surfaces
- `HomeController` (`view.Home.php`), `UserController` (users list/add/create/edit/update/delete), `UserAccessController` (matrix edit/update/apply role), `RoleAccessController` (role CRUD and role access matrix), and `AuditLogController` (read-only audit logs list) are behind `auth` + `permission`. `App\View\Composers\LayoutComposer` gates navigation using table permissions for `users`, `UserAccess.php`, `RoleAccess.php`, and `AuditLogs.php`.
- `HomeController` and user controllers paginate with `paginate(20)` and eager-load `levels` and `roleAssignment.role`. `UserController` forbids deleting yourself and the last holder of level `-1`.
- `App\Services\Authorization\AccessMatrix` builds systems → modules → levels rows with selection flags for the access matrix views (`access/_matrix.blade.php` shared by user and role access).
- `Database\Seeders\UacFoundationSeeder` seeds the UAC system, reserved levels `-2` Default and `-1` Administrator, and the `{UAC}Home.php` permission `ALL & ~PUSH & ~IMPORT` = 1407 for Default. `DatabaseSeeder` adds a local admin account assigned `-1` and `-2`; `database/seeders/TestUserSeeder.php` does not exist here.
