# Eloquent Relationship Layer: Finalization and Completion Checklist

**Project:** UAC
**Document Type:** AI Workflow Reference and Implementation Gate
**Applies To:** Laravel Eloquent Models, Relationships, Pivot Tables, Model Attributes, Factories, and Relationship Tests
**Status:** Finalization Guide for the UAC Authorization Foundation
**Technical Baseline:** Laravel 13, PHP 8.5, PostgreSQL Target, SQLite-Compatible Testing, PHPUnit 12

---

## 1. Purpose

This document defines the final checks required before considering the UAC Eloquent relationship layer complete and moving to the next development area. It supplements existing project rules and reference guides. It does not replace them.

The scope covers the approved UAC authorization foundation:

- User-level grants through `user_level_assignments` (normalized-only, no CSV cache).
- Permission definitions through `user_level_permissions` keyed by `{CODE}table`.
- Reserved levels `-2` Default and `-1` Administrator.
- Role presets through `user_roles`, `user_role_levels`, and `user_role_assignments`.
- Systems and optional modules through `systems` and `user_level_module`.
- Audit trail rows in `audit_logs` and the `users` relations (including account-lifecycle relations).
- Account lifecycle and OAuth models: `SystemSetting`, `UserEmailAddress`, `UserInvitation`, `InvitationLinkRequest`, `EmailVerificationRequest`, `EmailVerificationAttemptCounter`, `PasswordResetRequest`, and `ServiceClientPermission`.

## 2. Definition of Completion

The Eloquent relationship layer may be considered complete when:

1. Actual database migrations support every declared relationship.
2. Each relationship uses the correct foreign key or pivot table.
3. Hand-ticked levels and role presets remain distinct.
4. Required pivot metadata (including `system_id` and `assigned_by` on `user_level_assignments`) is explicitly exposed.
5. Relationship methods use appropriate Eloquent return types.
6. Mass-assignment and serialization configurations are intentional.
7. Focused relationship and authorization tests cover the required directions and pivot information.
8. Modified PHP files pass Laravel Pint.
9. Focused tests and the full suite pass after formatting.
10. Known limitations and deferred decisions are documented.

**Important:** Do not declare the entire authorization system complete merely because its Eloquent relationships pass. Permission middleware, force-logout behavior, and UI surfaces are separate implementation concerns verified by their own tests.

## 3. Mandatory AI Preflight

Before planning or editing related files, AI assistants must:

1. Read `.ai/rules/index.md`.
2. Identify applicable rule files based on the target file paths.
3. Read the applicable rule files before editing.
4. Read `.ai/guides/ELOQUENT-RELATIONSHIPS-AND-MODEL-EXCEPTIONS.md`.
5. Read `.ai/guides/DATABASE-CHEATSHEET.md` and `.ai/guides/DATABASE-WORKFLOW.md` when database structure or migrations are involved.
6. Inspect the actual model and migration files.
7. Check `php artisan migrate:status` before proposing schema changes.
8. Explain the proposed change before asking the developer to implement it.

Never infer the current database schema from an old conversation, proposed design, or this document alone. When the developer is learning, work incrementally; do not generate or modify the entire relationship layer in one pass unless explicitly requested.

## 4. Approved Relationship Map

The actual repository migrations remain authoritative.

| Model | Relationship | Eloquent Method | Database Source |
|---|---|---|---|
| System | Has modules | `modules(): HasMany` | `user_level_module.system_id` |
| System | Has levels | `levels(): HasMany` | `user_levels.system_id` |
| System | Has assignments | `assignments(): HasMany` | `user_level_assignments.system_id` |
| UserLevelModule | Belongs to system | `system(): BelongsTo` | `user_level_module.system_id` |
| UserLevelModule | Has levels | `levels(): HasMany` | `user_levels.module_id` |
| UserLevel | Belongs to system | `system(): BelongsTo` | `user_levels.system_id` |
| UserLevel | Belongs to module | `module(): BelongsTo` | `user_levels.module_id` |
| UserLevel | Has permissions | `permissions(): HasMany` | `user_level_permissions.user_level_id` |
| UserLevel | Has assignments | `assignments(): HasMany` | `user_level_assignments.user_level_id` |
| UserLevel | Belongs to many roles | `roles(): BelongsToMany` | `user_role_levels` |
| UserLevelPermission | Belongs to level | `level(): BelongsTo` | `user_level_permissions.user_level_id` |
| UserLevelAssignment | Belongs to system/user/assigner/level | `system()/user()/assigner()/level(): BelongsTo` | `user_level_assignments.*` |
| UserRole | Belongs to many levels | `levels(): BelongsToMany` | `user_role_levels` |
| UserRole | Has assignments | `assignments(): HasMany` | `user_role_assignments.role_id` |
| UserRole | Belongs to many users | `users(): BelongsToMany` | `user_role_assignments` |
| UserRoleAssignment | Belongs to user/role | `user()/role(): BelongsTo` | `user_role_assignments.*` |
| AuditLog | Belongs to actor | `actor(): BelongsTo` | `audit_logs.user_id` |
| User | Has level assignments | `levelAssignments(): HasMany` | `user_level_assignments.user_id` |
| User | Belongs to many levels | `levels(): BelongsToMany` | `user_level_assignments` |
| User | Has one role assignment | `roleAssignment(): HasOne` | `user_role_assignments.user_id` |
| User | Has one 2FA record | `twoFactorAuthentication(): HasOne` | `user_two_factor_authentications.user_id` |
| UserTwoFactorAuthentication | Belongs to user | `user(): BelongsTo` | `user_two_factor_authentications.user_id` |
| User | Has notifications | `userNotifications(): HasMany` | `user_notifications.user_id` |
| User | Has delivery history | `notificationDeliveries(): HasMany` | `notification_deliveries.user_id` |
| User | Has notification preference | `notificationPreference(): HasOne` | `user_notification_preferences.user_id` |
| User | Has invitations | `invitations(): HasMany` | `user_invitations.user_id` |
| User | Has email addresses | `emailAddresses(): HasMany` | `user_email_addresses.user_id` |
| User | Has verification requests | `emailVerificationRequests(): HasMany` | `email_verification_requests.user_id` |
| User | Has password reset requests | `passwordResetRequests(): HasMany` | `password_reset_requests.user_id` |
| UserInvitation | Belongs to user/creator/canceller | `user()/createdBy()/cancelledBy(): BelongsTo` | `user_invitations.*` |
| UserInvitation | Has link requests | `linkRequests(): HasMany` | `invitation_link_requests.user_invitation_id` |
| InvitationLinkRequest | Belongs to invitation/user/delivery | `invitation()/requestedBy()/delivery(): BelongsTo` | `invitation_link_requests.*` |
| UserEmailAddress / EmailVerificationRequest / EmailVerificationAttemptCounter / PasswordResetRequest | Belongs to user | `user(): BelongsTo` | `*.user_id` |
| ServiceClientPermission | Belongs to OAuth client | `oauthClient(): BelongsTo` | `service_client_permissions.oauth_client_id` |

### 4.1 Relationship Semantics

- `User::levelAssignments()` and `User::levels()` read hand-ticked grants through `user_level_assignments`; the `levels()` relation exposes `system_id`, `assigned_by`, and timestamps as pivot data.
- `User::roleAssignment()` reads the role preset attached through `user_role_assignments`; it is a `HasOne` because `user_id` is the primary key of that table.
- `User::twoFactorAuthentication()` reads the user's optional 2FA record in `user_two_factor_authentications` (also keyed by `user_id`). It is not part of authorization levels; `secret` and `recovery_codes` are encrypted and hidden.
- `UserRole::users()` and `UserRoleAssignment` represent role-assigned users; they do not replace `user_level_assignments`. Deleting a role removes the role assignment rows but leaves each user's levels intact.
- `UserLevel::roles()` and `UserRole::levels()` read the role-level pivot `user_role_levels`, which has no timestamps.
- `UserLevel::system()` and `module()` describe presentation grouping; `UserLevelAssignment::system()` records which system the grant belongs to.
- `AuditLog::actor()` is nullable and nulls on actor deletion so the audit row survives.

Do not merge or rename these relationships in ways that obscure their different responsibilities.

## 5. Pivot Table Verification

### 5.1 user_role_levels

- `role_id` references `user_roles.role_id`, cascade delete.
- `user_level_id` references `user_levels.user_level_id`, cascade delete.
- Composite primary key `(role_id, user_level_id)`.
- No timestamps: do not call `withTimestamps()`.

### 5.2 user_level_assignments

- `assignment_id` auto-incrementing primary key.
- `system_id` references `systems.system_id`, cascade delete.
- `user_id` references `users.id`, cascade delete.
- `user_level_id` references `user_levels.user_level_id`, cascade delete.
- `assigned_by` nullable user reference, null on delete.
- Unique `(user_id, user_level_id)`.
- Timestamps present.

### 5.3 user_role_assignments

- `user_id` is primary key and references `users.id`, cascade delete.
- `role_id` references `user_roles.role_id`, cascade delete.
- Timestamps present; `UserRole::users()` exposes them with `withTimestamps()`.

### 5.4 user_two_factor_authentications

- `user_id` is the non-incrementing primary key and references `users.id`, cascade delete.
- `secret` is encrypted (cast `encrypted`) and `recovery_codes` stores encrypted hashed codes (cast `encrypted:array`); both are hidden from serialization.
- `confirmed_at` and `last_used_timestep` are nullable; there is no factory—use `TwoFactorService::beginSetup()` or an explicit query-builder row in tests.

### 5.5 Foreign-Key Deletion Behavior

Do not change deletion behavior casually. Any future schema correction must use a new migration; never modify an already-applied migration to rewrite database history.

## 6. Model-by-Model Final Review

### 6.1 System and UserLevelModule
- `System` uses `system_id` primary key and exposes modules, levels, and assignments.
- `UserLevelModule` uses `module_id` primary key, belongs to `System`, and has many `UserLevel` rows.

### 6.2 UserLevel and UserLevelPermission
- `UserLevel` uses non-incrementing integer key `user_level_id` with constants `DEFAULT_ID = -2` and `ADMIN_ID = -1`.
- `UserLevelPermission` casts `permission` to integer and uses `permission_id` primary key.

### 6.3 UserLevelAssignment and UserRoleAssignment
- `UserLevelAssignment` uses `assignment_id` primary key, explicit `$table`, and belongsTo relations for system, user, assigner, level.
- `UserRoleAssignment` uses non-incrementing `user_id` primary key and belongsTo relations for user and role.

### 6.4 UserRole
- `UserRole` uses `role_id` primary key.
- `levels()` uses `user_role_levels` with explicit keys and no timestamps.
- `users()` uses `user_role_assignments` with timestamps.
- `assignments()` is the `hasMany` side of `user_role_assignments.role_id`.

### 6.5 AuditLog
- `AuditLog` casts `old_values` and `new_values` to arrays and exposes nullable `actor()`.

### 6.6 User
- `User` uses `HasApiTokens`, `HasFactory`, and `Notifiable`; `users` carries stock Laravel columns plus approved lifecycle columns (`account_status`, `password_reset_required`, nullable `name`). Lifecycle columns are written through actions/services, not request mass assignment.
- UAC relationships on `User`: `levelAssignments()`, `levels()`, `roleAssignment()`, `twoFactorAuthentication()`, `userNotifications()`, `notificationDeliveries()`, `notificationPreference()`, `invitations()`, `emailAddresses()`, `emailVerificationRequests()`, and `passwordResetRequests()`.
- Do not add a `user_levels` CSV column, role column, 2FA columns, or unapproved UAC profile columns to `users`.

### 6.7 UserTwoFactorAuthentication
- `UserTwoFactorAuthentication` uses non-incrementing `user_id` primary key and belongs to `User`.
- Secret and recovery-code attributes are encrypted and hidden; access writes go through `TwoFactorService` / the setup flow, not user profile forms.

## 7. Mass Assignment and Model Attribute Safety

- Users must not assign their own levels or roles through profile updates; access changes happen only through authorized `AccessService` or controller flows behind permission middleware.
- UAC models use `$fillable` lists limited to intentionally writable columns; stock `User` uses `#[Fillable]`/`#[Hidden]` attributes.
- Do not blindly add every column to a fillable list and never call `Model::unguard()`.

## 8. Relationship Test Coverage

Current tests mirroring source live under:

- `tests/Unit/Services/Authorization/AllowTest.php`
- `tests/Unit/Services/Authorization/EffectivePermissionTest.php`
- `tests/Feature/Services/Authorization/PermissionResolverTest.php`
- `tests/Feature/Services/Authorization/AccessServiceTest.php`
- `tests/Feature/Auth/AuthenticationTest.php`
- `tests/Feature/Http/PermissionMiddlewareTest.php`
- `tests/Feature/Http/UserControllerTest.php`
- `tests/Feature/Http/AccessControllerTest.php`
- `tests/Unit/Services/Auth/TwoFactorAuthenticatorTest.php`
- `tests/Feature/Services/Auth/TwoFactorServiceTest.php`
- `tests/Feature/Auth/TwoFactorLoginTest.php`
- `tests/Feature/Auth/AuthenticationTest.php`

Relationship assertions should verify the related model, correct foreign key or pivot table, required pivot metadata, reverse relationships, and role/level separation. Run the narrowest test file after each change and the full suite before declaring done.

## 9. Formatting and Verification Workflow

After changing relationship code or relationship tests, run Laravel Pint against changed PHP files. Since UAC may not be a Git repository, use explicit file paths when `--dirty` is unavailable:

```powershell
.\vendor\bin\pint app/Models tests/Feature --format agent
```

Then run the focused test:

```powershell
php artisan test --compact tests/Feature/Services/Authorization
```

Before declaring the relationship layer complete, run the entire test suite:

```powershell
php artisan test --compact
```

Do not report tests as passing unless the command was executed and its output observed. If Pint changes files, rerun the focused tests after formatting.

## 10. Schema and Relationship Change Rules

- Inspect actual migrations before proposing relationships.
- Do not invent foreign keys or pivot fields.
- Do not create migrations solely to make an assumed relationship compile.
- Explain whether a proposed change is model-only, test-only, or schema-changing.
- Follow the database workflow guide for schema changes.
- Review migrations before applying them.
- Never edit an applied migration.
- Never use `migrate:fresh`, `migrate:refresh`, or destructive reset commands as routine troubleshooting.
- Do not delete data or change foreign-key deletion behavior without explicit review and approval.
- Use explicit relationship arguments when Laravel conventions do not match the actual schema.
- Add only relationships required by the approved scope.

## 11. Authorization Boundaries That Must Remain Intact

- Permissions are normalized-only through `user_level_assignments`; no CSV cache and no sync trigger.
- Level `-2` Default is always retained on users and roles.
- Level `-1` Administrator is the global bypass; the ADMIN bit is scoped to the table it was granted on and can be denied.
- Deny bits override allow bits across all assigned levels.
- Roles are presets: editing a role propagates its levels to assigned users; hand-saving user levels detaches the role.
- Effective level changes force logout on the next request; unchanged saves do not.
- Backend permission middleware must enforce permissions; hiding navigation is not a security mechanism.
- Do not add a config-level break-glass account or hardcode level IDs in presentation code.
- `users` carries only the approved lifecycle columns (`account_status`, `password_reset_required`, nullable `name`) plus stock Laravel columns; existing users are backfilled active/verified/current without touching credentials, levels, roles, 2FA, or sessions.

Do not add other domain models as part of relationship cleanup without separate approval.

## 12. Known Decisions and Deferred Work

| Item | Current State |
|---|---|
| Permission algebra | Implemented in `Allow` and `EffectivePermission` (DENY bit reserved and enforced) |
| Permission lookup | Implemented in `PermissionResolver`; table keys prefixed with `{system_code}` |
| Normalized assignments | Implemented through `user_level_assignments`; no CSV cache or trigger |
| Role presets and propagation | Implemented through `user_roles`/`user_role_levels`/`user_role_assignments` and `AccessService` |
| Audit logging | Implemented through `audit_logs` rows written inside service transactions |
| Force logout | Implemented through remember-token rotation, cache revocation stamp, and session purge |
| Two-factor authentication | Implemented TOTP (RFC 6238 SHA-1, 6 digits, 30s, ±1 window) with replay guard, encrypted secret storage, single-use hashed backup codes, forced setup, and pending-session challenge/setup controllers; disabled by default via `UAC_TWO_FACTOR_ENABLED` |
| API/SPA authentication | Laravel Passport OAuth (`api` guard, authorization-code PKCE + client credentials, `/oauth/*` routes) and `/api/v1/system-settings/*` endpoints are implemented; no client-management UI or SPA frontend |
| Account lifecycle | Invitations/activation/recovery, email verification/change, forced password reset, self-service profile, and settings are implemented behind `UAC_EMAIL_VERIFICATION_ENABLED` + runtime toggle; existing users backfilled active/verified |
| Org-chain / reporting hierarchy | Not part of UAC |

Do not silently resolve deferred decisions in code.

## 13. Final Completion Checklist

- [ ] Read `.ai/rules/index.md` and all applicable rule files.
- [ ] Read the Eloquent relationship and model-exception guide.
- [ ] Inspected actual model files and applied migrations.
- [ ] Verified System, UserLevelModule, UserLevel, UserLevelPermission, UserLevelAssignment, UserRole, UserRoleAssignment, UserTwoFactorAuthentication, account-lifecycle models, ServiceClientPermission, AuditLog, and User relationships.
- [ ] Verified required pivot fields and timestamps (no timestamps on `user_role_levels`).
- [ ] Reviewed mass-assignment safety.
- [ ] Reviewed relationship test coverage.
- [ ] Ran Pint against all changed PHP files.
- [ ] Ran focused tests after Pint.
- [ ] Ran the full test suite before final completion declaration.
- [ ] Recorded known limitations and deferred decisions.
- [ ] Confirmed no unapproved domain models or schema changes were introduced.

## 14. AI Assistant Completion Behavior

When the developer asks to finalize or audit the Eloquent relationship layer:

1. Report what is verified and what remains unverified.
2. Inspect the current repository instead of assuming this document describes the latest code.
3. Do not repeat completed work without a reason.
4. Do not make schema changes during a model-only audit.
5. Do not declare the entire authorization system complete when only relationships are complete.
6. Present one next action at a time when guiding the developer.
7. Explain the reason for each requested change.
8. Wait for the developer's output before proceeding to the next step.
9. Update this guide or project rules only when the workflow itself has materially changed.
