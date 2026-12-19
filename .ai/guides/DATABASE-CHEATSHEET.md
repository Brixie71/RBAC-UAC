# Laravel Database Cheat Sheet

**Purpose:** Practical reference for creating, changing, reviewing, and
removing database structures in this Laravel application.
**Project baseline:** Laravel 13, PHP 8.5, PostgreSQL target, SQLite used
for local development and tests.

## 1. Non-negotiable workflow

For every schema task, show the exact command before asking the developer
to run it.

1. Clarify the intended schema change and its purpose.
2. Inspect current migration status and relevant existing migrations.
3. Show the Artisan command to generate the migration.
4. Identify the exact migration file Laravel created.
5. Explain the table name, column names, types, constraints, defaults,
   indexes, and relationships.
6. Show the exact `up()` and `down()` code for the requested change, or
   guide the developer to write it manually if they are practicing.
7. Review the developer's actual migration before applying it.
8. Show `php artisan migrate`.
9. Show `php artisan migrate:status` and verify the new migration is
   `Ran`.
10. Run the narrowest relevant tests or schema checks when applicable.
11. Summarize what changed and what should happen next.

Do not skip status checks. Do not claim a migration succeeded until the
user provides output or the tool verifies it.

## 2. Inspect before changing

```powershell
php artisan migrate:status
```

Inspect migration files:

```powershell
Get-ChildItem database/migrations
Get-Content database/migrations/<migration_file>.php
```

Inspect model files when relationships are involved:

```powershell
Get-Content app/Models/<Model>.php
```

Never ask the user to paste passwords, connection secrets, or `.env`
contents containing credentials.

## 3. Create a table

### Command

```powershell
php artisan make:migration create_<table_name>_table
```

For a table and model together:

```powershell
php artisan make:model <ModelName> -m
```

### Example: a simple owned resource table

**Name:** `items`
**Description:** Stores items managed in the application.

| Column | Exact Laravel definition | Purpose |
|---|---|---|
| Primary key | `$table->id();` | Auto-incrementing primary key |
| Owner | `$table->foreignId('owner_id')->constrained('users')->restrictOnDelete();` | References the owning user |
| Name | `$table->string('name');` | Human-readable item name |
| Code | `$table->string('code', 50)->unique();` | Stable unique identifier |
| Description | `$table->text('description')->nullable();` | Optional details |
| Timestamps | `$table->timestamps();` | `created_at` and `updated_at` |

**`up()` table definition:**

```php
Schema::create('items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
    $table->string('name');
    $table->string('code', 50)->unique();
    $table->text('description')->nullable();
    $table->timestamps();
});
```

**`down()` definition:**

```php
Schema::dropIfExists('items');
```

### Apply and verify

```powershell
php artisan migrate
php artisan migrate:status
```

Expected result: the new migration appears with a batch number and
`Ran`.

## 4. Add a table or column to an existing table

Do not edit a migration that has already run in a shared or persistent
database. Generate a new migration.

### Add a column

```powershell
php artisan make:migration add_<column>_to_<table>_table
```

Example:

```php
Schema::table('users', function (Blueprint $table) {
    $table->string('nickname', 100)->nullable();
});
```

Rollback:

```php
Schema::table('users', function (Blueprint $table) {
    $table->dropColumn('nickname');
});
```

Then:

```powershell
php artisan migrate
php artisan migrate:status
```

## 5. Foreign keys and deletion behavior

| Definition | Meaning | Use carefully |
|---|---|---|
| `->constrained()` | Convention-based foreign key reference | Ensure referenced table and key match |
| `->constrained('users')` | Explicitly references `users.id` | Use when the column name is not conventional |
| `->cascadeOnDelete()` | Deletes dependent rows when parent is deleted | Suitable for disposable pivot/assignment rows |
| `->nullOnDelete()` | Sets the foreign key to `NULL` when parent is deleted | Column must be nullable |
| `->restrictOnDelete()` | Prevents parent deletion while references exist | Useful for ownership or protected records |
| `->default('active')` | Sets a default value | Choose a valid domain default |
| `->nullable()` | Allows SQL `NULL` | Do not use as a substitute for clear business rules |
| `->unique()` | Enforces uniqueness | Consider scope and case-sensitivity requirements |
| `->index()` | Adds an index | Add for demonstrated query patterns, not automatically |

Foreign-key columns must use compatible types with the referenced
primary key.

## 6. Create a pivot / junction table

A pivot table connects records in a many-to-many relationship. It may
also hold attributes describing the relationship.

A pivot table does not automatically require an `id` column. Use a
unique pair or other key design that matches the relationship. Add a
surrogate primary key only when there is a concrete reason, such as
independently addressing membership records.

## 7. Modify an existing table

Generate a new migration for each logical change.

### Rename a column

```powershell
php artisan make:migration rename_<old_column>_to_<new_column>_in_<table>_table
```

Before renaming, search application code, API resources, factories,
seeders, tests, and queries for references to the old column. Confirm
database-driver support and review Laravel documentation if behavior is
version-specific.

### Change a column definition

```powershell
php artisan make:migration change_<column>_on_<table>_table
```

Rollback must explicitly restore the previous definition. Record the old
type, length, nullability, default, and other relevant attributes before
changing it. Do not guess the prior definition.

## 8. Delete a column or table

Destructive changes require explicit user approval and a data-impact
explanation.

### Drop a column

```powershell
php artisan make:migration drop_<column>_from_<table>_table
```

A safe rollback requires recreating the column with its original
definition. However, the deleted data cannot be restored by the
rollback. Explain this limitation before approval.

### Drop a table

```powershell
php artisan make:migration drop_<table_name>_table
```

Do not provide an empty or misleading rollback for destructive changes.
If the original schema cannot be reconstructed, state that limitation.

## 9. Rollback and reset commands

These commands can affect real data. Explain their scope and ask for
explicit confirmation before recommending execution against a persistent
database.

```powershell
php artisan migrate:rollback
php artisan migrate:rollback --step=1
php artisan migrate:reset
php artisan migrate:refresh
php artisan migrate:fresh
```

- `migrate:rollback`: rolls back the latest migration batch.
- `migrate:rollback --step=1`: rolls back one migration.
- `migrate:reset`: rolls back all migrations.
- `migrate:refresh`: rolls back all migrations and runs them again.
- `migrate:fresh`: drops all tables and runs migrations again.

**Never casually recommend `migrate:fresh`, `migrate:refresh`, or
`migrate:reset`.** They can destroy application data. Prefer additive
migrations.

## 10. Database creation versus table creation

- **Create the database:** provision the PostgreSQL database itself.
- **Create tables:** run Laravel migrations inside that database.

Never commit `.env` or expose credentials. If the database already
exists, do not create it again. Inspect the configured connection and
migration status first.

## 11. UAC schema reference

This section records the current UAC design.

| Table / field | Name | Description / exact definition |
|---|---|---|
| `systems.system_id` | Primary key | `$table->id('system_id');` |
| `systems.system_name` | Display name | `$table->string('system_name', 50);` |
| `systems.system_code` | Prefix code | `$table->string('system_code', 10)->unique();` |
| `systems.description` | Description | `$table->text('description')->nullable();` |
| `systems.level_permissions` | Legacy column | `$table->json('level_permissions')->nullable();` — not read |
| `user_level_module.module_id` | Primary key | `$table->id('module_id');` |
| `user_level_module.module_name` | Module name | `$table->string('module_name', 100);` |
| `user_level_module.system_id` | System reference | `$table->unsignedBigInteger('system_id');` FK to `systems.system_id`, cascade delete |
| `user_level_module.display_order` | Sort order | `$table->integer('display_order')->default(0);` |
| `user_levels.user_level_id` | Primary key | `$table->integer('user_level_id')->primary();` reserved `-2` Default, `-1` Administrator |
| `user_levels.level_name` | Display name | `$table->string('level_name', 50);` |
| `user_levels.description` | Description | `$table->text('description')->nullable();` |
| `user_levels.system_id` | System reference | `$table->unsignedBigInteger('system_id')->nullable();` FK cascade delete |
| `user_levels.module_id` | Module reference | `$table->unsignedBigInteger('module_id')->nullable();` FK null on delete |
| `user_level_permissions.permission_id` | Primary key | `$table->id('permission_id');` |
| `user_level_permissions.user_level_id` | Level reference | `$table->integer('user_level_id');` FK cascade delete |
| `user_level_permissions.table_name` | Permission table key | `$table->string('table_name', 191)->nullable();` e.g. `{UAC}users` |
| `user_level_permissions.permission` | Bitmask | `$table->integer('permission')->default(0);` |
| `user_level_permissions pair` | Unique mapping | `$table->unique(['user_level_id', 'table_name']);` |
| `user_roles.role_id` | Primary key | `$table->id('role_id');` |
| `user_roles.role_name` | Role name | `$table->string('role_name', 100);` |
| `user_roles.role_description` | Description | `$table->text('role_description')->nullable();` |
| `user_role_levels` | Pivot | `$table->unsignedBigInteger('role_id');` + `$table->integer('user_level_id');` primary key on both; cascade deletes |
| `user_level_assignments.assignment_id` | Primary key | `$table->id('assignment_id');` |
| `user_level_assignments.system_id` | System reference | `$table->unsignedBigInteger('system_id');` FK cascade delete |
| `user_level_assignments.user_id` | User reference | `$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();` |
| `user_level_assignments.user_level_id` | Level reference | `$table->integer('user_level_id');` FK cascade delete |
| `user_level_assignments.assigned_by` | Actor reference | `$table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();` |
| `user_level_assignments pair` | One assignment per level | `$table->unique(['user_id', 'user_level_id']);` |
| `user_role_assignments.user_id` | Primary key / user reference | `$table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();` |
| `user_role_assignments.role_id` | Role reference | `$table->unsignedBigInteger('role_id');` FK cascade delete |
| `user_two_factor_authentications.user_id` | Primary key / user reference | `$table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();` |
| `user_two_factor_authentications.secret` | Encrypted TOTP secret | `$table->text('secret');` — cast `encrypted` |
| `user_two_factor_authentications.recovery_codes` | Encrypted hashed recovery codes | `$table->text('recovery_codes');` — cast `encrypted:array` |
| `user_two_factor_authentications.confirmed_at` | Setup confirmation time | `$table->timestamp('confirmed_at')->nullable();` |
| `user_two_factor_authentications.last_used_timestep` | TOTP replay guard | `$table->unsignedBigInteger('last_used_timestep')->nullable();` |
| `audit_logs` | Audit trail | actor `user_id` nullable null on delete, `action`, `subject_type`, `subject_id`, `description`, JSON `old_values`/`new_values`, timestamps, indexes on `action` and subject pair |
| `users.account_status` | Account lifecycle status | `$table->string('account_status', 20)->default('invited');` — existing rows backfilled to `active`; invited accounts become active on activation |
| `users.password_reset_required` | Forced reset flag | `$table->boolean('password_reset_required')->default(false);` — blocks login until the emailed reset completes |
| `users.name` | Display name | `$table->string('name')->nullable()->change();` — invited accounts may have no name |
| `system_settings` | Runtime settings | `id`, unique `setting_key` string(100), nullable `setting_value` text, timestamps |
| `user_email_addresses` | Email registry | `id`, `user_id` FK cascade, unique `email` string(255), `status` string(20) (`reserved`/`current`/`pending`/`previous`), nullable `verified_at`, timestamps, index `(user_id, status)` |
| `user_invitations` | Invitation records | `id`, nullable `user_id` FK `nullOnDelete`, nullable `invited_email`, nullable unique `token_hash` char(64), `expires_at`, nullable `accepted_at`/`revoked_at`, nullable `created_by` FK `nullOnDelete`, `method` default `invitation_link`, `acceptance_flow` default `password_setup_only`, `credential_generation` default 1, nullable `recovery_code_hash`/`recovery_code_expires_at`, `recovery_attempts` default 0, nullable `recovery_locked_until`, `sent_count` default 0, nullable `last_sent_at`, nullable `cancelled_reason`, nullable `cancelled_by` FK `nullOnDelete`, nullable `expired_notified_at`, timestamps, index `(invited_email, cancelled_reason)` |
| `invitation_link_requests` | Emailed invitation links | `id`, `user_invitation_id` FK cascade, `recipient_email`, `credential_generation`, `method`, unique `token_hash` char(64), `expires_at`, nullable `consumed_at`, nullable `requested_by` FK `nullOnDelete`, nullable `ip_address` string(45), nullable `delivery_id` FK `notification_deliveries` `nullOnDelete`, timestamps |
| `email_verification_requests` | Activation/email-change tokens | `id`, `user_id` FK cascade, `purpose` string(30), `email`, unique `token_hash` char(64), `state` string(20) default `issued`, `expires_at`, nullable `issued_at`, nullable `requested_ip` string(45), `failed_attempts` default 0, nullable `consumed_at`/`expired_at`/`invalidated_at`, timestamps, indexes `(user_id, issued_at)`, `(requested_ip, issued_at)`, partial unique `(user_id, purpose) WHERE state = 'issued'` |
| `email_verification_attempt_counters` | Verification lockout | `id`, `user_id` FK cascade, `purpose` string(30), `failed_attempts` default 0, nullable `locked_until`, timestamps, unique `(user_id, purpose)` |
| `password_reset_requests` | Forced reset tokens | `id`, `user_id` FK cascade, unique `token_hash` char(64), `state` string(20) default `issued`, `failed_attempts` unsigned int default 0, `expires_at`, nullable `consumed_at`/`expired_at`/`invalidated_at`, timestamps, partial unique `(user_id) WHERE state = 'issued'` |
| `oauth_auth_codes` / `oauth_access_tokens` / `oauth_refresh_tokens` / `oauth_clients` / `oauth_device_codes` | Passport tables | Published Passport migrations; connection follows `config('passport.connection')`; device/password/implicit grants disabled |
| `service_client_permissions` | Machine client permissions | `id`, `oauth_client_id` UUID FK to `oauth_clients.id` cascade, `permission` string, timestamps, unique `(oauth_client_id, permission)`; connection follows `config('passport.connection')` |

### UAC invariants

- Permissions are normalized-only through `user_level_assignments`; no `users.user_levels` CSV cache and no trigger.
- A user always retains level `-2`; saving hand-ticked levels keeps `-2` and detaches any role assignment.
- Level `-1` bypasses permission checks globally; the ADMIN bit on a table grants admin only on that table.
- Deny bits override allow bits across all assigned levels: `(allow & ~deny) & 2047`.
- Two-factor secrets and hashed recovery codes live in `user_two_factor_authentications`, never on `users`; TOTP uses RFC 6238 SHA-1 (6 digits, 30s, ±1 window), replay is rejected with `last_used_timestep`, and backup codes are single-use.
- Roles are presets: `user_role_levels` defines the preset; assigned users receive the same levels, and changed users are force-logged-out on their next request.
- `users` carries only stock Laravel columns plus the approved lifecycle columns `account_status`, `password_reset_required`, and nullable `name`; UAC authorization, 2FA, notification, and account-token data live in separate tables. The legacy-account backfill marks existing users active/verified and registers their current email without touching credentials, levels, roles, 2FA, sessions, or remember tokens.
- Account lifecycle tokens and recovery codes are stored only as HMAC-SHA256 hashes (`*_hash`); raw values exist only in the emailed link/code and must never be persisted, logged, audited, or placed in delivery context. One outstanding email-verification request per `(user_id, purpose)` and one outstanding password-reset request per `user_id` are enforced by partial unique indexes.
- `system_settings` holds runtime account settings under the `accounts.*` keys (expiration minutes, IP hourly limit, runtime enabled toggle); effective enablement requires both `config('uac.email_verification.enabled')` and the runtime toggle.
- Passport/OAuth tables and `service_client_permissions` are independent of the email-verification toggle; machine clients are read-only (`system-settings:read` scope plus `system-settings.read` permission).
- Do not invent requirements or silently add tables, columns, permissions, or levels.

## 12. AI response format for every schema task

Always present the work in this order:

### A. Name and description

State the migration/table name and why it exists.

### B. Current state

Show `php artisan migrate:status` and inspect relevant migrations and existing schema before proposing a change.

### C. Generate command

Show the exact `php artisan make:migration ...` or `php artisan make:model ... -m` command.

### D. Table definition

List every column with its name, exact Laravel definition, purpose, nullability/default, foreign-key target and deletion behavior, and unique/index constraints.

### E. Migration code

Show the exact `up()` and `down()` method bodies. If the user is practicing, provide the specification and let them write it, then review their code.

### F. Review

Check table naming, foreign keys, types, nullability, indexes, data safety, rollback behavior, and project rules.

### G. Apply

Show `php artisan migrate`.

### H. Verify

Show `php artisan migrate:status`. Confirm only what the output proves.

### I. Next step

Recommend one logical next step. Do not silently generate or apply multiple migrations.

## 13. Project-specific safety rules

- Read `.ai/rules/index.md` before planning or editing project files.
- Read the matching migration/model rule file before editing files in those paths.
- Do not modify migrations that have already run; create a new migration.
- Keep migrations portable between PostgreSQL and SQLite where practical.
- Use conventional Laravel naming.
- Avoid UUIDs, JSONB, full-text indexes, and composite indexes unless a concrete requirement justifies them.
- Do not invent requirements or silently add tables, columns, permissions, or roles.
- Preserve the user's learning workflow: explain, show exact commands and code, then let the user implement and submit it for review.
- Use one implementation step at a time unless the user explicitly asks for a complete batch.
