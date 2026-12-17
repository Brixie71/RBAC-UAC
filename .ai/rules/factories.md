---
paths:
  - 'database/factories/*.php'
---

# Factories

## Factories and seeders when useful, never automatic
Start new models with `php artisan make:model` and add `--factory` / `--seed` only when useful for development or testing, not automatically for every model. Whatever factories exist must define useful custom states (e.g. `UserLevelFactory::defaultLevel()`, `UserLevelFactory::administrator()`, `UserLevelPermissionFactory::forTable()`) and tests must prefer those states over manually setting attributes when they fit. Factories must respect unique constraints (use `fake()->unique()` for unique columns like `system_code`, `level_name`, `role_name`) and must not create fixed reserved level IDs unless using the reserved-level states.

## Current factories
- `SystemFactory`, `UserLevelModuleFactory`, `UserLevelFactory`, `UserLevelPermissionFactory`, `UserRoleFactory`, stock `UserFactory`.
- Notification factories: `NotificationDeliveryFactory` (default delivered; states `failed()`, `suppressed()`), `NotificationDeliveryRetryFactory` (default failed; states `pending()`, `delivered()`), `UserNotificationFactory` (default unread; state `read()`). Use these states in tests rather than hand-setting statuses.
- `UserLevelAssignment`, `UserRoleAssignment`, `AuditLog`, `UserNotificationPreference`, and `UserTwoFactorAuthentication` have no factories; create assignments/audit/preference rows through their query builder or services in tests, and create or manage 2FA records through `TwoFactorService` (or explicit query-builder rows with known test secrets).
