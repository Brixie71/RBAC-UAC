---
paths:
  - 'app/Models/*.php'
---

# Models

## Approved UAC domain model scope

The approved UAC domain includes these models:

- System (`systems`, PK `system_id`)
- UserLevelModule (`user_level_module`, PK `module_id`)
- UserLevel (`user_levels`, PK `user_level_id`, non-incrementing integer; constants `DEFAULT_ID = -2`, `ADMIN_ID = -1`)
- UserLevelPermission (`user_level_permissions`, PK `permission_id`)
- UserLevelAssignment (`user_level_assignments`, PK `assignment_id`)
- UserRole (`user_roles`, PK `role_id`)
- UserRoleAssignment (`user_role_assignments`, PK `user_id`, non-incrementing)
- UserTwoFactorAuthentication (`user_two_factor_authentications`, PK `user_id`, non-incrementing)
- UserSessionRevocation (`user_session_revocations`, PK `user_id`, non-incrementing)
- NotificationDelivery (`notification_deliveries`)
- NotificationDeliveryRetry (`notification_delivery_retries`)
- UserNotificationPreference (`user_notification_preferences`)
- UserNotification (`user_notifications`)
- AuditLog (`audit_logs`)
- `App\Models\User` (`users`, including approved account-lifecycle columns `account_status`, `password_reset_required`, nullable `name`, and nullable `added_by` self-FK)
- Account lifecycle: `SystemSetting` (`system_settings`), `UserEmailAddress` (`user_email_addresses`), `UserInvitation` (`user_invitations`), `InvitationLinkRequest` (`invitation_link_requests`), `EmailVerificationRequest` (`email_verification_requests`), `EmailVerificationAttemptCounter` (`email_verification_attempt_counters`), `PasswordResetRequest` (`password_reset_requests`)
- OAuth/service access: `ServiceClientPermission` (`service_client_permissions`, connection follows `config('passport.connection')`)
- Appearance/settings: `UserPreference` (`user_preferences`), `AppSetting` (`app_settings`), `RoleThemePolicy` (`role_theme_policies`), `Announcement` (`announcements`, with `announcement_dismissals` pivot)

Do not introduce additional authorization, notification, or account-lifecycle models, tables, relationships, or layers unless explicitly approved in a separate review. `systems.level_permissions` is a legacy column and is not read by application code.

## Account lifecycle models
- `SystemSetting` stores `setting_key` (unique) and nullable `setting_value`; `SystemSetting::boolean($key, $default)` parses booleans with a fallback. Settings services own typed reads/writes, ranges, and `settings.changed` auditing.
- `UserEmailAddress` has unique `email` and statuses `reserved`, `current`, `pending`, `previous` (`STATUS_*` constants); `verified_at` is nullable. The current row mirrors the user's active email; pending rows reserve an address during email change.
- `UserInvitation` hides `token_hash` and `recovery_code_hash`; methods/flow constants cover `invitation_link`/`direct_account_setup` and `password_setup_only`/`review_then_password`; derived state helpers `isCancelled()`, `isAccepted()`, `isExpired()`, and `state()` return pending/expired/cancelled/accepted from timestamps. Do not add a mutable status column.
- `InvitationLinkRequest` hides `token_hash` and exposes `invitation()`, `requestedBy()`, `delivery()` relationships plus `isConsumed()`/`isExpired()`.
- `EmailVerificationRequest` hides `token_hash`; states `issued`/`consumed`/`expired`/`invalidated` and purposes `account_activation`/`email_change` are constants. `PasswordResetRequest` hides `token_hash` and uses the same state constants. `EmailVerificationAttemptCounter` tracks per-user/purpose failed attempts and `locked_until` (`isLocked()`).
- `ServiceClientPermission` maps a Passport OAuth client UUID to an application permission string; `granted($oauthClientId, $permission)` checks assignment and `oauthClient()` belongs to `Laravel\Passport\Client`.
- Raw invitation/verification/reset tokens, recovery codes, and passwords are never persisted in plaintext or logged; only HMAC-SHA256 hashes are stored in the `*_hash` columns, and those attributes are hidden from serialization.

## Appearance, theme, and operations models
- `UserPreference` stores one JSON `data` document per user (unique `user_id`, cascade delete); `defaults()` reads `config('theme.preferences.defaults')`. Allowed keys/shapes live in `PreferenceRules` and `config/theme.php`.
- `AppSetting` stores `key` (unique), JSON `value`, and nullable `updated_by` user FK (`nullOnDelete`). Reads/writes go through `AppSettings` (cached under `uac.app_settings.all`, cleared on write, per-key `settings.changed` audit); only keys listed in `config('theme.settings')` are accepted.
- `RoleThemePolicy` links one policy to a role preset via unique `role_id` FK to `user_roles.role_id` (`cascadeOnDelete`): nullable `allow_customization`, `forced_theme`, JSON `allowed_accents`, `font_size_min`/`font_size_max`, `default_theme`, JSON `menu_items`, and `dashboard_widgets`. `UserRole::themePolicy()` and `User::preference()` expose the relations.
- `Announcement` stores `subject`, `body`, `style` (`info|success|warning|critical`), `position` (`top|inline`), boolean `dismissible`, and nullable `created_by` user FK; `dismissedBy()` is the `announcement_dismissals` (`announcement_id`, `user_id`, unique, `dismissed_at`) many-to-many with `User`.

## Notification models
- `NotificationDelivery` is append-only: `booted()` throws `LogicException` on update or delete. It records delivered, failed, or suppressed outcomes with `failure_code`, sanitized `failure_message`, safe `user_message`, JSON `context`, and `delivered_at`; `effectiveStatus()` derives the latest retry outcome without mutating the original row. `user_id` nulls on user deletion.
- `NotificationDeliveryRetry` has one row per `(notification_delivery_id, attempt_number)`; only a `pending` row may be finalized once (pending to delivered/failed), and finalized rows cannot be updated or deleted (also `LogicException` in `booted()`).
- `UserNotificationPreference` stores per-user optional category switches (`system_announcements_enabled`, default true, unique `user_id`) plus pop-up display settings: `notification_popup_enabled` (boolean, default true), `notification_popup_duration_seconds` (integer, default `5`, allowed `1..10`), `notification_popup_stack_size` (integer, default `3`, allowed `1..5`), `notification_popup_width_px` (integer, default `448`, allowed `320..640`), and `notification_sound` (default `chime`, values `chime|bell|ping|pop|none`). Security/account notifications are mandatory and have no stored preference.
- `UserNotification` is the recipient inbox feed row (`type`, `title`, `body`, `url`, JSON `data`, nullable `read_at`, boolean `is_starred` default false); `markAsRead()` preserves the first read timestamp, `toggleStar()` flips the starred flag, scopes `unread()`/`read()`/`starred()` exist, and `user_id` cascades on user deletion.
- `User` adds `userNotifications()`, `notificationDeliveries()`, and `notificationPreference()` relationships.

## Reserved levels and normalized assignments
- `-2` Default is always retained on users and roles by `AccessService`; it carries the seeded `{UAC}Home.php` grant 1407 (`ALL & ~PUSH & ~IMPORT`).
- `-1` Administrator is a global bypass in `PermissionResolver`.
- User grants are normalized-only through `user_level_assignments`; there is no `users.user_levels` CSV cache column and no trigger to keep one in sync. Do not add either.

## User model
- `User` uses Laravel 13 attribute configuration (`#[Fillable(['name', 'email', 'password'])]`, `#[Hidden(['password', 'remember_token'])]`) plus `casts()`; it uses `HasApiTokens` (Passport), `HasFactory`, and `Notifiable`.
- `users` carries the approved lifecycle columns: nullable `name`, `account_status` (default `invited`; existing rows backfilled to `active`), `password_reset_required` (boolean, default false), nullable `added_by` self-FK (`nullOnDelete`, backfilled from the latest invitation `created_by`), plus `email_verified_at`. Lifecycle columns are written through actions/services (`forceFill`/explicit writes), never from arbitrary request input. Do not add a `user_levels` CSV column, role column, 2FA columns, or other unapproved profile columns.
- `User` relationships: `addedBy()`, `levelAssignments()`, `levels()`, `roleAssignment()`, `twoFactorAuthentication()`, `userNotifications()`, `notificationDeliveries()`, `notificationPreference()`, `invitations()`, `emailAddresses()`, `emailVerificationRequests()`, `passwordResetRequests()`, and `preference()`.
- `UserTwoFactorAuthentication` sets `$table = 'user_two_factor_authentications'`, non-incrementing key `user_id`, hides `secret` and `recovery_codes`, casts `secret` as `encrypted`, `recovery_codes` as `encrypted:array`, `confirmed_at` as datetime, and belongs to `User`. Do not expose or log decrypted secrets or plaintext recovery codes.
- `UserSessionRevocation` sets `$table = 'user_session_revocations'`, non-incrementing key `user_id`, fillable `user_id`/`epoch`/`exempt_session_id`/`reason`, casts `epoch` as integer, and belongs to `User`. Revocation writes go only through `ForceLogout`; missing rows mean epoch 0.

## Mass assignment and relationship conventions
- UAC models declare `$table`, `$primaryKey`, `$fillable`, and `casts()` explicitly; keep attributes out of `$fillable` unless application writes intentionally assign them. Never use `Model::unguard()` or global mass-assignment disabling.
- Declare explicit return types on every relationship method and import the relation classes.
- `UserLevel::roles()` and `UserRole::levels()` use the `user_role_levels` pivot; `UserRole::users()` uses `user_role_assignments` with timestamps; `UserLevel::system()`/`module()` and `UserLevelModule::system()`/`levels()` use the UAC custom keys.
