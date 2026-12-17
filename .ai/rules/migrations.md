---
paths:
  - 'database/migrations/*.php'
---

# Migrations

## PostgreSQL target with MVP-simple schema design
The target database is PostgreSQL (pgsql); SQLite stays a local/test convenience for now. Migrations must use portable / Postgres-compatible syntax. Follow conventional Laravel column patterns: plural snake_case tables, timestamps, casts, pivot tables named with their table conventions, explicit foreign keys with deliberate deletion behavior. Do not mandate UUIDs, JSONB, full-text/tsvector indexes, or composite indexes beyond needed unique keys; add any of these only when a concrete requirement exists and note the requirement in the migration review. Never edit a deployed migration; add a new one via `php artisan make:migration`.

## UAC schema conventions
- `systems` (`system_id` PK, unique `system_code`) is the system registry; `user_level_module` (`module_id` PK) optionally groups levels; `user_levels` uses hand-allocated integer `user_level_id` primary keys (no auto-increment) with reserved `-2` Default and `-1` Administrator.
- `user_level_permissions` maps `user_level_id` to `table_name` (string, `{CODE}table` convention) and an integer `permission` bitmask; unique `(user_level_id, table_name)`. The permission column is a signed integer because DENY uses bit 2048 and future bits must fit.
- `user_level_assignments` stores normalized grants with unique `(user_id, user_level_id)` and cascade deletes from `users`, `systems`, and `user_levels`; `assigned_by` nulls on user deletion.
- `user_roles` holds role presets; `user_role_levels` is the role-level pivot with primary key `(role_id, user_level_id)` and cascade deletes; `user_role_assignments` stores at most one role per user (`user_id` primary key, cascade on user and role deletion).
- `user_two_factor_authentications` stores one row per user (`user_id` primary key, non-incrementing, cascade delete from `users`): encrypted `secret` text, encrypted hashed `recovery_codes` text, nullable `confirmed_at` timestamp, nullable `last_used_timestep` unsigned big integer for TOTP replay prevention, and timestamps.
- `audit_logs` stores actor `user_id` (nullable, null on delete), action, polymorphic subject type/id, description, and JSON old/new values. No foreign key on `users` for subjects so audit history survives user deletion.
- `notification_deliveries` is append-only delivery history (`user_id` nullable `nullOnDelete`, `recipient_email`, `notification_type`, `status` delivered/failed/suppressed, nullable `suppression_reason`/`failure_code`/`failure_message`/`user_message`, JSON `context`, nullable `delivered_at`, `created_at` only); indexes on `(user_id, created_at)`, `(status, created_at)`, `(notification_type, created_at)`.
- `notification_delivery_retries` stores immutable manual retries (`notification_delivery_id` restrict on delete, `attempt_number`, `status` pending/delivered/failed, failure fields, `attempted_at`, nullable `completed_at`), unique `(notification_delivery_id, attempt_number)`.
- `user_notification_preferences` stores one row per user (unique `user_id`, cascade on user delete) with `system_announcements_enabled` boolean default true; security/account categories are mandatory and not stored.
- `user_notifications` stores the recipient inbox feed (`user_id` cascade on delete, `type`, `title`, nullable `body`/`url`/JSON `data`, nullable `read_at`, `created_at` only), indexed on `(user_id, read_at)` and `(user_id, id)`.
- The stock `users` table stays unchanged; do not add UAC profile columns (`username`, `is_active`, `is_deleted`, `backend_access`, `role_id`, `reports_to_user_id`) or 2FA secret/code columns to it.
