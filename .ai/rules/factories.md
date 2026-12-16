---
paths:
  - 'database/factories/*.php'
---

# Factories

## Factories and seeders when useful, never automatic
Start new models with `php artisan make:model` and add `--factory` / `--seed` only when useful for development or testing, not automatically for every model. Whatever factories exist must define useful custom states (e.g. `UserLevelFactory::defaultLevel()`, `UserLevelFactory::administrator()`, `UserLevelPermissionFactory::forTable()`) and tests must prefer those states over manually setting attributes when they fit. Factories must respect unique constraints (use `fake()->unique()` for unique columns like `system_code`, `level_name`, `role_name`) and must not create fixed reserved level IDs unless using the reserved-level states.

## Current factories
- `SystemFactory`, `UserLevelModuleFactory`, `UserLevelFactory`, `UserLevelPermissionFactory`, `UserRoleFactory`, stock `UserFactory`.
- `UserLevelAssignment`, `UserRoleAssignment`, and `AuditLog` have no factories; create them through `UserLevelAssignment::query()->create()`, `UserRoleAssignment::query()->create()`, or the `AccessService` methods in tests.
