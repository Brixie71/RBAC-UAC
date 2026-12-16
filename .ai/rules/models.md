---
paths:
  - 'app/Models/*.php'
---

# Models

## Approved UAC domain model scope

The approved UAC domain includes these models only:

- System (`systems`, PK `system_id`)
- UserLevelModule (`user_level_module`, PK `module_id`)
- UserLevel (`user_levels`, PK `user_level_id`, non-incrementing integer; constants `DEFAULT_ID = -2`, `ADMIN_ID = -1`)
- UserLevelPermission (`user_level_permissions`, PK `permission_id`)
- UserLevelAssignment (`user_level_assignments`, PK `assignment_id`)
- UserRole (`user_roles`, PK `role_id`)
- UserRoleAssignment (`user_role_assignments`, PK `user_id`, non-incrementing)
- UserTwoFactorAuthentication (`user_two_factor_authentications`, PK `user_id`, non-incrementing)
- AuditLog (`audit_logs`)
- Stock `App\Models\User` (Laravel's `users` table, unchanged columns)

Do not introduce additional authorization models, tables, relationships, or authorization layers unless explicitly approved in a separate review. `systems.level_permissions` is a legacy column and is not read by application code.

## Reserved levels and normalized assignments
- `-2` Default is always retained on users and roles by `AccessService`; it carries the seeded `{UAC}Home.php` grant 1407 (`ALL & ~PUSH & ~IMPORT`).
- `-1` Administrator is a global bypass in `PermissionResolver`.
- User grants are normalized-only through `user_level_assignments`; there is no `users.user_levels` CSV cache column and no trigger to keep one in sync. Do not add either.

## User model
- `User` uses Laravel 13 attribute configuration (`#[Fillable(['name', 'email', 'password'])]`, `#[Hidden(['password', 'remember_token'])]`) plus `casts()`, stock from the Laravel skeleton. Do not add UAC-specific columns to `users`; add relationships to UAC tables instead (`levelAssignments()`, `levels()`, `roleAssignment()`, `twoFactorAuthentication()`).
- `User` must keep `HasFactory` and `Notifiable`.
- `UserTwoFactorAuthentication` sets `$table = 'user_two_factor_authentications'`, non-incrementing key `user_id`, hides `secret` and `recovery_codes`, casts `secret` as `encrypted`, `recovery_codes` as `encrypted:array`, `confirmed_at` as datetime, and belongs to `User`. Do not expose or log decrypted secrets or plaintext recovery codes.

## Mass assignment and relationship conventions
- UAC models declare `$table`, `$primaryKey`, `$fillable`, and `casts()` explicitly; keep attributes out of `$fillable` unless application writes intentionally assign them. Never use `Model::unguard()` or global mass-assignment disabling.
- Declare explicit return types on every relationship method and import the relation classes.
- `UserLevel::roles()` and `UserRole::levels()` use the `user_role_levels` pivot; `UserRole::users()` uses `user_role_assignments` with timestamps; `UserLevel::system()`/`module()` and `UserLevelModule::system()`/`levels()` use the UAC custom keys.
