# Eloquent Relationships and Model Exceptions

## Purpose

This guide documents Eloquent relationship conventions, database prerequisites, and common Laravel exceptions encountered in UAC development.

AI coding assistants must consult this guide when creating or modifying:

- Eloquent models
- Model relationships
- Database migrations
- Model factories
- Pivot tables
- Relationship tests
- Mass-assignment configurations

The objective is to identify relationship requirements and common implementation problems before they become runtime exceptions.

---

## 1. Relationship Implementation Workflow

Before implementing an Eloquent relationship, follow this workflow:

1. Read `.ai/rules/index.md`.
2. Identify and read the applicable project rules.
3. Inspect the actual model files.
4. Inspect the relevant database migrations.
5. Identify the correct relationship type.
6. Verify foreign keys and pivot table structures.
7. Check nullability, uniqueness, and deletion behavior.
8. Explain the proposed implementation before editing.
9. Implement one relationship at a time when working interactively.
10. Create focused database-backed tests.
11. Run the narrowest relevant test suite.
12. Run Laravel Pint on changed PHP files.

**Important:** Never assume that a relationship exists simply because two models are related conceptually. The actual database schema must support the relationship. Do not create unnecessary migrations just to make an Eloquent relationship work.

---

## 2. Eloquent Relationship Types

### 2.1 Belongs To

Use `belongsTo()` when the current model contains the foreign key.

Example: `user_level_assignments.user_level_id` references `user_levels.user_level_id`.

```php
use Illuminate\Database\Eloquent\Relations\BelongsTo;

public function level(): BelongsTo
{
    return $this->belongsTo(UserLevel::class, 'user_level_id', 'user_level_id');
}
```

Relationship direction: UserLevelAssignment → UserLevel.

### 2.2 Has Many

Use `hasMany()` when another table contains the foreign key referencing the current model.

Example: `user_level_permissions.user_level_id` references `user_levels.user_level_id`.

```php
use Illuminate\Database\Eloquent\Relations\HasMany;

public function permissions(): HasMany
{
    return $this->hasMany(UserLevelPermission::class, 'user_level_id', 'user_level_id');
}
```

Relationship direction: UserLevel → UserLevelPermissions.

### 2.3 Has One

Use `hasOne()` when one model owns exactly one related record through a foreign key.

```php
use Illuminate\Database\Eloquent\Relations\HasOne;

public function roleAssignment(): HasOne
{
    return $this->hasOne(UserRoleAssignment::class, 'user_id');
}
```

Only use this relationship when the database structure supports the intended one-to-one constraint. `user_role_assignments.user_id` is the primary key, so each user has at most one role assignment.

### 2.4 Belongs To Many

Use `belongsToMany()` when two models are connected through a pivot table.

UAC examples:

- UserLevels and UserRoles are connected through `user_role_levels` (no timestamps; explicit keys).
- Users and UserLevels are connected through `user_level_assignments` (extra pivot columns `system_id`, `assigned_by`, timestamps).
- UserRoles and Users are connected through `user_role_assignments` (timestamps; one row per user).

```php
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

public function levels(): BelongsToMany
{
    return $this->belongsToMany(UserLevel::class, 'user_role_levels', 'role_id', 'user_level_id');
}
```

The `withPivot()` method exposes additional pivot columns. The `withTimestamps()` method tells Laravel to maintain pivot timestamps. Only use these methods when the actual pivot table contains the corresponding columns.

### 2.5 Relationship Naming

Follow Laravel naming conventions:

| Relationship | Method naming |
|---|---|
| Belongs To | Singular |
| Has One | Singular |
| Has Many | Plural |
| Belongs To Many | Plural |

Always provide the correct return type: `BelongsTo`, `HasOne`, `HasMany`, `BelongsToMany`, or `HasManyThrough`.

---

## 3. Pivot Table Requirements

Before implementing a many-to-many relationship, verify:

- The pivot table exists.
- Both foreign keys exist and reference the correct tables.
- Required additional pivot columns exist.
- Pivot timestamps exist if `withTimestamps()` is used.
- Unique constraints or composite primary keys match the intended business rules.
- Foreign-key deletion behavior is intentional.

### UAC pivot structures

| Pivot | Columns | Keys / timestamps | Deletion behavior |
|---|---|---|---|
| `user_role_levels` | `role_id`, `user_level_id` | Primary key `(role_id, user_level_id)`; no timestamps | cascade from role and level |
| `user_level_assignments` | `assignment_id`, `system_id`, `user_id`, `user_level_id`, `assigned_by`, timestamps | Unique `(user_id, user_level_id)`; `assigned_by` nullable | cascade from user, system, level; `assigned_by` null on user delete |
| `user_role_assignments` | `user_id` (PK), `role_id`, timestamps | Primary key `user_id` | cascade from user and role |
| `user_two_factor_authentications` | `user_id` (PK), `secret`, `recovery_codes`, `confirmed_at`, `last_used_timestep`, timestamps | Primary key `user_id`; `secret` cast encrypted, `recovery_codes` cast encrypted:array and hidden | cascade from user |

Account-lifecycle tables (`user_invitations`, `invitation_link_requests`, `user_email_addresses`, `email_verification_requests`, `email_verification_attempt_counters`, `password_reset_requests`) are not pivots: they are child records of `users` (and `invitation_link_requests` of `user_invitations`) with explicit `BelongsTo`/`HasMany` relationships. `token_hash`/`recovery_code_hash` columns are hidden and store HMAC hashes only.

`user_level_assignments.system_id` must match the assigned level's `system_id`; `AccessService` enforces this through `resolveLevels()` and validates that the level is attached to a system before assigning it.

---

## 4. Model Factory Requirements

### 4.1 HasFactory Trait

Calling `System::factory()->create();` requires the model to use Laravel's `HasFactory` trait and the corresponding factory class to exist in `database/factories`. Always verify both.

### 4.2 Related Model Factories

When a model requires another model's foreign key, prefer using its factory in test setup, or explicit `::query()->create()` calls where the record is an assignment/audit row without a factory.

### 4.3 Factory Creation Policy

Do not automatically generate factories for every model. UAC has factories for `System`, `UserLevelModule`, `UserLevel`, `UserLevelPermission`, `UserRole`, and `User` (defaults to active/verified and creates the current `user_email_addresses` row; `unverified()` clears `email_verified_at`). `UserLevelAssignment`, `UserRoleAssignment`, `AuditLog`, `UserTwoFactorAuthentication`, and account-lifecycle models (`SystemSetting`, `UserEmailAddress`, `UserInvitation`, `InvitationLinkRequest`, `EmailVerificationRequest`, `EmailVerificationAttemptCounter`, `PasswordResetRequest`, `ServiceClientPermission`) have none; create them explicitly in tests or via `AccessService` / `TwoFactorService` / lifecycle actions. Follow `.ai/rules/factories.md`.

---

## 5. Mass Assignment Exception

A model operation may produce:

```text
Illuminate\Database\Eloquent\MassAssignmentException

Add [name] to fillable property to allow mass assignment on [App\Models\...].
```

### Cause

Laravel protects model attributes against unauthorized mass assignment. If the supplied attributes are not configured as mass assignable, Laravel rejects the operation.

### Convention in this project

- `App\Models\User` uses Laravel 13 attribute configuration: `#[Fillable(['name', 'email', 'password'])]` and `#[Hidden(['password', 'remember_token'])]`; approved lifecycle columns (`account_status`, `password_reset_required`, nullable `name`) exist on `users` and are written through lifecycle actions/services, not request mass assignment.
- UAC domain models declare `protected $fillable = [...]` with only attributes the application intentionally writes (e.g. `AccessService` and controllers create assignments and role-level rows with explicit fillable lists). Account-lifecycle models hide `token_hash`/`recovery_code_hash` and never expose raw credentials.
- `UserTwoFactorAuthentication` fills only `user_id`, `secret`, `recovery_codes`, `confirmed_at`, and `last_used_timestep`; it hides `secret` and `recovery_codes` and casts them as `encrypted` / `encrypted:array`. Only the 2FA setup/challenge flow and service may write those fields; never log or render decrypted secrets.

Only include attributes the application is intentionally allowed to mass assign. Do not include primary keys, creation timestamps, or update timestamps unless there is a specific, reviewed requirement (hand-allocated `user_level_id` is intentionally fillable because levels are created with explicit IDs).

### Avoid these workarounds

- Disabling mass-assignment protection globally.
- Adding every database column to the fillable configuration.
- Calling `Model::unguard()` globally.
- Using force-assignment methods simply to bypass the exception.

If mass assignment is inappropriate for a specific operation, assign attributes deliberately and save the model.

---

## 6. Relationship Testing Conventions

Database-backed relationship tests must:

- Extend `Tests\TestCase`.
- Use `RefreshDatabase`.
- Use factories where available and useful.
- Create valid related records for required foreign keys.
- Assert actual Eloquent relationships.
- Verify important pivot attributes.
- Avoid mocking the database.
- Use descriptive test names.

### Test naming

Use behavior-oriented names:

```php
test_user_belongs_to_assigned_levels_with_system_pivot()
test_role_levels_pivot_has_no_timestamps_requirement()
test_role_users_relation_reads_role_assignments()
```

Avoid vague names such as `test_example()`, `test_relationship()`, or `test_it_works()`.

---

## 7. UAC Relationship Map

The following relationships are implemented. The actual repository migrations remain authoritative.

| Model | Method | Related Model | Relationship | Database Source |
|---|---|---|---|---|
| System | modules() | UserLevelModule | Has Many | `user_level_module.system_id` |
| System | levels() | UserLevel | Has Many | `user_levels.system_id` |
| System | assignments() | UserLevelAssignment | Has Many | `user_level_assignments.system_id` |
| UserLevelModule | system() | System | Belongs To | `user_level_module.system_id` |
| UserLevelModule | levels() | UserLevel | Has Many | `user_levels.module_id` |
| UserLevel | system() | System | Belongs To | `user_levels.system_id` |
| UserLevel | module() | UserLevelModule | Belongs To | `user_levels.module_id` |
| UserLevel | permissions() | UserLevelPermission | Has Many | `user_level_permissions.user_level_id` |
| UserLevel | assignments() | UserLevelAssignment | Has Many | `user_level_assignments.user_level_id` |
| UserLevel | roles() | UserRole | Belongs To Many | `user_role_levels` |
| UserLevelPermission | level() | UserLevel | Belongs To | `user_level_permissions.user_level_id` |
| UserLevelAssignment | system() | System | Belongs To | `user_level_assignments.system_id` |
| UserLevelAssignment | user() | User | Belongs To | `user_level_assignments.user_id` |
| UserLevelAssignment | assigner() | User | Belongs To | `user_level_assignments.assigned_by` |
| UserLevelAssignment | level() | UserLevel | Belongs To | `user_level_assignments.user_level_id` |
| UserRole | levels() | UserLevel | Belongs To Many | `user_role_levels` |
| UserRole | assignments() | UserRoleAssignment | Has Many | `user_role_assignments.role_id` |
| UserRole | users() | User | Belongs To Many | `user_role_assignments` |
| UserRoleAssignment | user() | User | Belongs To | `user_role_assignments.user_id` |
| UserRoleAssignment | role() | UserRole | Belongs To | `user_role_assignments.role_id` |
| AuditLog | actor() | User | Belongs To | `audit_logs.user_id` |
| User | levelAssignments() | UserLevelAssignment | Has Many | `user_level_assignments.user_id` |
| User | levels() | UserLevel | Belongs To Many | `user_level_assignments` |
| User | roleAssignment() | UserRoleAssignment | Has One | `user_role_assignments.user_id` |
| User | twoFactorAuthentication() | UserTwoFactorAuthentication | Has One | `user_two_factor_authentications.user_id` |
| User | userNotifications() | UserNotification | Has Many | `user_notifications.user_id` |
| User | notificationDeliveries() | NotificationDelivery | Has Many | `notification_deliveries.user_id` |
| User | notificationPreference() | UserNotificationPreference | Has One | `user_notification_preferences.user_id` |
| User | invitations() | UserInvitation | Has Many | `user_invitations.user_id` |
| User | emailAddresses() | UserEmailAddress | Has Many | `user_email_addresses.user_id` |
| User | emailVerificationRequests() | EmailVerificationRequest | Has Many | `email_verification_requests.user_id` |
| User | passwordResetRequests() | PasswordResetRequest | Has Many | `password_reset_requests.user_id` |
| UserTwoFactorAuthentication | user() | User | Belongs To | `user_two_factor_authentications.user_id` |
| UserInvitation | user() / createdBy() / cancelledBy() | User | Belongs To | `user_invitations.user_id` / `created_by` / `cancelled_by` |
| UserInvitation | linkRequests() | InvitationLinkRequest | Has Many | `invitation_link_requests.user_invitation_id` |
| InvitationLinkRequest | invitation() | UserInvitation | Belongs To | `invitation_link_requests.user_invitation_id` |
| InvitationLinkRequest | requestedBy() / delivery() | User / NotificationDelivery | Belongs To | `invitation_link_requests.requested_by` / `delivery_id` |
| UserEmailAddress | user() | User | Belongs To | `user_email_addresses.user_id` |
| EmailVerificationRequest | user() | User | Belongs To | `email_verification_requests.user_id` |
| EmailVerificationAttemptCounter | user() | User | Belongs To | `email_verification_attempt_counters.user_id` |
| PasswordResetRequest | user() | User | Belongs To | `password_reset_requests.user_id` |
| ServiceClientPermission | oauthClient() | Laravel\Passport\Client | Belongs To | `service_client_permissions.oauth_client_id` |

### Important distinction: hand-ticked levels vs role preset

Hand-ticked levels live in `user_level_assignments`; a role assignment lives in `user_role_assignments` and records that the current levels were applied from a role preset. Saving hand-ticked levels detaches the role assignment while keeping the levels. Changing a role's levels propagates to every user assigned that role. Never confuse the role preset table (`user_role_levels`) with the user-level grants (`user_level_assignments`).

---

## 8. Exception Diagnostic Reference

| Exception or symptom | Likely cause | First inspection |
|---|---|---|
| `Call to undefined method Model::factory()` | Missing `HasFactory` trait or incomplete factory setup | Model and factory |
| `MassAssignmentException` | Attributes are not mass assignable | Model fillable configuration |
| Foreign-key constraint violation | Missing or invalid related record | Migration and test setup |
| Duplicate key violation | Duplicate pivot membership or duplicate permission row | Pivot unique constraint or `(user_level_id, table_name)` unique |
| Unknown column on pivot | Missing or incorrectly named pivot field | Pivot migration |
| Missing pivot timestamp column | `withTimestamps()` used without timestamp columns (e.g. on `user_role_levels`) | Pivot migration |
| `SQLSTATE ... ambiguous column name: user_level_id` | Ordering an explicit-key `belongsToMany` query without qualifying the table (`orderBy('user_levels.user_level_id')`) | Query and pivot relation |
| Relationship returns no records | Incorrect foreign key, pivot configuration, or missing attachment | Models and migrations |
| Role deletion removes assignments | Cascading foreign-key behavior (`user_role_assignments.role_id`) | Pivot migration; users keep their levels |
| `DecryptException` reading 2FA record | `APP_KEY` changed or record encrypted with another key | Confirm the environment uses the matching `APP_KEY`; never log decrypted values |

These are diagnostic starting points, not guaranteed explanations. Always inspect the stack trace and relevant source files before changing code.

---

## 9. AI Assistant Preflight Checklist

Before generating or modifying Eloquent code, verify:

### Project Rules
- [ ] Read `.ai/rules/index.md`.
- [ ] Read applicable model, migration, factory, and test rules.

### Relationships
- [ ] Inspected the actual model files and migrations.
- [ ] Identified the correct relationship type.
- [ ] Verified foreign-key names and types.
- [ ] Verified pivot table structure, additional columns, timestamps, and uniqueness.
- [ ] Reviewed foreign-key deletion behavior.

### Factories
- [ ] Verified `HasFactory` is present when `Model::factory()` is used.
- [ ] Verified the corresponding factory exists.
- [ ] Avoided unnecessary factories.

### Mass Assignment
- [ ] Checked the model's fillable configuration.
- [ ] Verified all attributes passed to `create()` or `update()` are permitted.
- [ ] Avoided globally disabling mass-assignment protection.

### Testing
- [ ] Used `RefreshDatabase` for database-backed tests.
- [ ] Used actual database records and factories where appropriate.
- [ ] Tested relationship retrieval and relevant pivot attributes.
- [ ] Used descriptive test names.
- [ ] Ran the narrowest relevant test suite and Pint on changed PHP files.

If any requirement is unknown, inspect the relevant file or ask the user before proceeding.

---

## 10. Required AI Assistant Behavior

When implementing Eloquent relationships:

1. Explain the relationship type.
2. Identify the required foreign key or pivot table.
3. Confirm that the database schema supports it.
4. Explain the relationship method.
5. Implement incrementally when guiding the user.
6. Verify the implementation with focused tests.

When an exception occurs:

1. Identify the exact exception.
2. Explain its likely cause.
3. Inspect the relevant source file.
4. Check applicable project rules.
5. Recommend the smallest correct fix.
6. Explain any security or data-integrity implications.
7. Make one change at a time during interactive guidance.
8. Re-run the focused test.

Never silently bypass exceptions. Never modify applied migrations without an approved migration strategy. Never invent database columns, foreign keys, relationships, or factory behavior.
