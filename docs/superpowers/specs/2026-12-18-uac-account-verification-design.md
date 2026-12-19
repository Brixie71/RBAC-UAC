# UAC Account Creation, Email Verification, and OAuth Design

- Date: 2026-12-18
- Status: Draft for approval
- Scope: Full TestOps account-creation and email-verification suite, adapted into UAC's native Laravel stack, plus Laravel Passport OAuth/settings support.
- Reference implementation: sibling TestOps repository (`C:\Users\Jhon_Brix\Projects\TestOps`), especially `app/Actions`, `app/Services/Auth`, `app/Services/Notifications`, `app/Http/Controllers`, `routes/web.php`, `routes/api.php`, `docs/oauth-service-authorization.md`, and `.ai/guides/ACCOUNT-CREATION-INVITATIONS-IMPLEMENTATION.md`.

## 1. Intent and Why

UAC currently has login, 2FA, RBAC/levels, audit logs, notifications, and basic admin user CRUD where an administrator types a new user's email and password directly. It has no verified-email lifecycle, no invitation or recovery path, no forced password reset, no email-change workflow, no self-service profile, no `system_settings` store, and no OAuth/API surface.

The client wants UAC to adopt TestOps' full account-creation and email-verification architecture while keeping UAC's own user/access model intact. Account creation must move from administrator-chosen passwords to emailed single-use credentials, account activation, and email verification. Administrators must be able to recover/rotate invitations, force password resets, and manage user lifecycle actions; users must be able to verify links, recover invitations, change email through verification, and change their own password. OAuth/settings API access is part of the same suite.

The feature is controlled by an enable/disable mechanism parallel to UAC 2FA, defaults to off, and must never override, lock out, or alter the current administrator account.

## 2. Goals

- Port the TestOps account lifecycle, behaviors, limits, audit events, mailables, and guest/admin surfaces into UAC:
  - Invitation issuance (`invitation_link` and `direct_account_setup`), acceptance/password setup, recovery codes, resend, cancel, and re-invitation after cancellation.
  - Two-step email verification for account activation and email change (GET confirms without consuming; CSRF POST consumes).
  - Forced password reset and self-service password change with session revocation and security notification.
  - Self-service profile: edit name, request/cancel email change with verification, change password; admin can cancel another user's pending email change with reason.
  - Admin user lifecycle actions: force password reset, admin-set password (with actor password confirmation), resend/cancel invitation, admin profile edit, while existing create/edit behavior adapts when the module is enabled.
- Reuse UAC's existing immutable notification delivery system, audit log table, `PermissionResolver`/`Allow` bits, `AccessService`, `ForceLogout`, and 2FA flow without duplicating them.
- Add a Sidebar → Settings → **Email Verification** page (runtime toggle + link expiration durations + rate limits) backed by `system_settings`, with config/env master switch mirroring 2FA.
- Add Laravel Passport with authorization-code PKCE and client-credentials grants, scoped machine settings read access, OAuth tables, and `/api/v1` settings endpoints.
- Preserve all existing users/current admin: migration backfills them as active and verified, registers their current email, and leaves credentials, levels, roles, 2FA data, and sessions untouched.

## 3. Non-Goals

- No deactivation/reactivation, soft deletes, permanent account deletion, bulk user actions, reviewer/profile-change approval workflows, PDS/HR profile fields, or reviewer assignment. Those TestOps areas are outside this account-creation/verification suite.
- No content-template CMS for email bodies; port the tested transactional text mailables/views with UAC branding.
- No scheduled invitation-expiry sweep or expiry-notification job. The `expired_notified_at` column may be carried for schema parity, but no scheduler is introduced.
- No self-service "forgot password" guest request flow; password reset is administrator-forced as in TestOps, plus self-service password change for signed-in users.
- No OAuth client-management UI, dynamic client registration, device grant, password grant, or implicit grant.
- No second notification delivery, inbox, preference, retry, audit, or authorization system.
- No rewrite/refactor of existing unrelated controllers, tests, rules, or UI.

## 4. Anti-Goals (What Would Make This a Failure)

- Locking out or overwriting the existing administrator (password, email, verified state, level assignments, 2FA, sessions).
- Storing raw invitation/verification/reset tokens or recovery codes in the database, logs, notification delivery context, or audit values.
- Enabling the module by default or changing legacy behavior while it is off.
- Bypassing UAC permission bits or hardcoding level IDs in routes, views, controllers, or OAuth authorizers.
- Making generic notification retry replay invitation, verification, or password-reset credentials.
- Rolling back account state because an email transport failed.
- Letting a user reach 2FA or an authenticated session before account status, forced-reset, and (when enabled) email-verification gates pass.

## 5. Constraints and Required Approvals

### 5.1 Hard constraints

- Stack remains Laravel 13, PHP ^8.3 per `composer.json`, Blade + Tailwind CSS 4, PHPUnit 12; SQLite for local/tests with PostgreSQL-portable migrations.
- Windows + PowerShell 5.1; no git mutations without explicit authorization.
- Never print `.env` or secrets. New env variables are documented in `.env.example`, never with real secrets.
- Existing UAC invariants stay:
  - Permissions are normalized through `user_level_assignments`; effective permission is `(allow & ~deny) & 2047`, deny bit `2048` wins across levels.
  - `-1` Administrator remains a global bypass in `PermissionResolver`; `-2` Default remains attached to users by `AccessService`.
  - No hardcoded level IDs in presentation code; gate routes/nav/actions via `PermissionResolver`/`Allow`.
  - 2FA remains behind `config('uac.two_factor.*')` and its existing pending-login flow/routes; do not duplicate or weaken it.
  - `NotificationDelivery` remains append-only/immutable; retries remain max 3, 5-minute cooldown, pending-attempt reservation, audited as `notification.retry`.
  - `ForceLogout` and `EnsureSessionNotRevoked` remain the force-logout mechanism; reuse them where appropriate.

### 5.2 Explicit approvals required before implementation

The selected scope directly conflicts with current rules. Approval of this design authorizes amending these rules and implementing the changes:

1. **Dependency approval**: add `laravel/passport` (Laravel 13-compatible, TestOps baseline `^13.10`) to `composer.json`; no other new Composer/npm packages. This overrides `.ai/rules/composer-json.md` ("no OAuth package").
2. **Schema/model approval**: add new account-lifecycle and Passport tables/models and add `users.account_status`, `users.password_reset_required`, and nullable `users.name`. This overrides `.ai/rules/models.md` and `.ai/rules/migrations.md` statements that the stock `users` table stays unchanged and only listed models exist.
3. **Route/API approval**: add Passport OAuth endpoints, `/api/v1` settings endpoints, guest account routes, and authenticated profile/settings/user-lifecycle routes. This overrides `.ai/rules/routes.md` ("no API routes or OAuth/Passport scopes are part of UAC").
4. **Instruction-surface update after implementation**: update matching `.ai/rules/*.md`, `.ai/guides/*`, and `AGENTS.md` fixed decisions/project facts to match the shipped behavior, schema, routes, config, and commands before reporting done.

## 6. Approaches Considered

### A. Adapt TestOps patterns into UAC's stack (selected)

Port the account-lifecycle services, actions, schema, mailables, views, and Passport integration into UAC, rewriting authorization and notification calls against UAC's `PermissionResolver`, `Allow`, `AccessService`, `AuditLog`, and immutable delivery tables. Keep UAC's level-based model and deploy behind config + runtime toggle.

- Upside: full behavioral parity with TestOps, one native stack, reuses UAC's existing security/notification foundation, safe default-off rollout, migration can protect the current admin.
- Cost: largest change surface; requires rule, dependency, and schema approvals; requires adapting TestOps role-code checks to UAC permission bits.

### B. Run a separate account service / duplicate auth stack

Build an isolated account module with its own tables, notifications, and API, separate from UAC users.

- Rejected: duplicates UAC users, levels, access checks, notifications, and 2FA; creates two identity systems and a second delivery/audit stack, violating single-system constraints and increasing lockout/data-consistency risk.

### C. Thin wrapper around TestOps package/code directly

Extract TestOps classes into a shared package or copy controllers/services with minimal adaptation.

- Rejected: TestOps depends on role codes (`SUPER_ADMIN`, `SYSTEM_ADMIN`), lifecycle columns, and conventions UAC does not have; direct reuse would import unrelated user/deactivation/profile workflow assumptions and conflict with UAC's permission model.

**Chosen: A.** The user selected adapting TestOps into UAC; it gives the full suite while preserving UAC's native model and default-off safety.

## 7. Chosen Design

### 7.1 Configuration and Enablement

Add `config/uac.php` section:

```php
'email_verification' => [
    'enabled' => (bool) env('UAC_EMAIL_VERIFICATION_ENABLED', false),
],
```

Add matching `.env.example` entries (`UAC_EMAIL_VERIFICATION_ENABLED=false`). This environment config is the master/kill switch, parallel to `UAC_TWO_FACTOR_ENABLED`.

Runtime operational toggle is stored in `system_settings` under key `accounts.email_verification_enabled` (default `false`). The Sidebar → Settings → Email Verification page reads/writes this key along with the configurable link/limit settings.

**Effective enablement rule**: `config('uac.email_verification.enabled') === true && SystemSetting::boolean('accounts.email_verification_enabled') === true`.

Behavior:

- **Effectively enabled**:
  - Add User creates an account offer/invitation; no admin-entered password.
  - User edit uses lifecycle actions (no direct email/password fields in the general edit form).
  - Admin invitation/password/email-change actions, self-service profile, guest flows, and new email issuance are available.
  - Login requires active status, no outstanding forced reset, and verified email.
- **Effectively disabled** (default):
  - Legacy UAC create/edit behavior applies: Add User requires a password and sets the new user active + email-verified; edit allows direct email/password updates.
  - New invitation, direct setup, email verification, email change, forced-reset, and self-service profile flows are hidden/disabled. Password reset required flag and active status still gate login safely.
  - **Outstanding credentials stay consumable**: already-issued invitation links, activation/email-change verification links, and forced-reset links remain usable to avoid stranding invited/unverified/forced-reset users. Activation completion sets active/verified. No new links/tokens are issued except by an already-outstanding flow's allowed completion/resend rules? Resend is issuance and is disabled while off.
- **Passport/OAuth is independent of this toggle**: OAuth endpoints and `/api/v1` settings APIs remain available whenever Passport is configured, because service access is infrastructure, not the email-verification feature. The settings API can read the runtime toggle value; writes to the runtime toggle via API require the same `EmailVerification.php` EDIT permission as the page (machine clients remain read-only).
- Config kill switch off means the runtime setting is ignored and the settings page displays a locked/disabled state; toggling the runtime setting on cannot enable the module until the env/config switch is true.

### 7.2 System Settings and Sidebar Settings Page

`system_settings` table: `id`, unique `setting_key` (string 100), `setting_value` (text nullable), timestamps. Provide a small service (e.g. `AccountLinkExpirationSettings`, `EmailVerificationLimitSettings`, or one `SystemSettingService`) for typed reads/writes, ranges, and auditing `settings.changed` only when a value actually changes.

Keys and defaults/ranges (aligned with TestOps):

| Key | Default | Range |
| --- | --- | --- |
| `accounts.email_verification_enabled` | `false` | boolean |
| `accounts.invitation_link_expiration_minutes` | `15` | 1–60 |
| `accounts.recovery_code_expiration_minutes` | `15` | 1–30 |
| `accounts.email_verification_expiration_minutes` | `5` | 1–60 |
| `accounts.email_verification_ip_hourly_limit` | `10` | 1–100 |

Other service limits stay fixed constants as in TestOps: invitation rate limiter 60s cooldown, 5/invitation/hour, 10/IP/hour; recovery 5 failed attempts → 30-minute lockout; email verification max token attempts 5, request attempts 10, 30-minute lockout, 60s resend cooldown, account hourly limit 5; password reset 60-minute expiry, 60s cooldown, max 5/hour, max 5 failed attempts. (Do not port the legacy unused `email_link_expiration_minutes` key.)

UI:

- Sidebar **Settings** accordion keeps **Notification Settings** and adds **Email Verification**, visible to users with `PermissionResolver::allows($user, 'EmailVerification.php', Allow::LIST)`.
- `LayoutComposer` adds `nav.email_verification_settings`; sidebar highlights/open state accounts for the new route.
- Route names follow UAC `action.table`: `GET /settings/email-verification` → `list.EmailVerification.php`; `PUT/PATCH /settings/email-verification` → `update.EmailVerification.php` (requires `EmailVerification.php` LIST/EDIT). `PermissionMiddleware` handles redirects to `list.EmailVerification.php` / Home on denial.
- Page shows env kill-switch state (read-only), runtime enabled toggle, invitation link expiry, recovery code expiry, email verification expiry, and email verification IP hourly limit; save button; validation errors; audit `settings.changed` on update.

### 7.3 Data Model and Migration Safety

All new tables follow Laravel conventions and PostgreSQL-portable types. Exact column parity with TestOps where listed:

- `system_settings` as above.
- `user_email_addresses`: `id`, `user_id` FK cascade, `email` unique, `status` string(20) (`reserved`, `current`; values used by TestOps), nullable `verified_at`, timestamps, index `(user_id, status)`.
- `user_invitations`: `id`, `user_id` nullable FK `nullOnDelete`, nullable `invited_email`, nullable unique `token_hash` (64), `expires_at`, nullable `accepted_at`, `revoked_at` (or cancellation timestamp semantics matching TestOps columns), nullable `created_by` FK `nullOnDelete`, timestamps; extensions: `method` string(30) default `invitation_link`, `acceptance_flow` string(30) default `password_setup_only`, `credential_generation` unsigned int default 1, nullable `recovery_code_hash` (64), nullable `recovery_code_expires_at`, `recovery_attempts` smallint default 0, nullable `recovery_locked_until`, `sent_count` smallint default 0, nullable `last_sent_at`, nullable `cancelled_reason` string(255), nullable `cancelled_by` FK `nullOnDelete`, nullable `expired_notified_at`, index `(invited_email, cancelled_reason)`.
- `invitation_link_requests`: `id`, `user_invitation_id` FK cascade, `recipient_email`, `credential_generation` unsigned int, `method` string(30), unique `token_hash` (64), `expires_at`, nullable `consumed_at`, nullable `requested_by` FK `nullOnDelete`, nullable `ip_address` string(45), nullable `delivery_id` FK `notification_deliveries` `nullOnDelete`, timestamps.
- `email_verification_requests`: `id`, `user_id` FK cascade, `purpose` string(30) (`account_activation` | `email_change`), `email` string(255), unique `token_hash` (64), `state` string(20) default `issued` (`issued`, `consumed`, `expired`, `invalidated`), `expires_at`, nullable `consumed_at`/`expired_at`/`invalidated_at`, `issued_at`, nullable `requested_ip` string(45), `failed_attempts` smallint default 0, timestamps; indexes `(user_id, issued_at)`, `(requested_ip, issued_at)`, and partial unique `(user_id, purpose) WHERE state = 'issued'`.
- `email_verification_attempt_counters`: `id`, `user_id` FK cascade, `purpose` string(30), `failed_attempts` smallint default 0, nullable `locked_until`, timestamps, unique `(user_id, purpose)`.
- `password_reset_requests`: `id`, `user_id` FK cascade, unique `token_hash` (64), `state` string(20) default `issued`, `failed_attempts` unsigned int default 0, `expires_at`, nullable `consumed_at`/`expired_at`/`invalidated_at`, timestamps; partial unique `(user_id) WHERE state = 'issued'`.
- Passport standard tables: `oauth_auth_codes`, `oauth_access_tokens`, `oauth_refresh_tokens`, `oauth_clients`, `oauth_device_codes` (use Passport's published migrations; device grant disabled even if table exists).
- `service_client_permissions`: `id`, `oauth_client_id` UUID FK → `oauth_clients.id` cascade, `permission` string, timestamps, unique `(oauth_client_id, permission)`; connection follows `config('passport.connection')`.

Changes to `users` (explicitly approved by this design):

- `account_status` string(20) default `invited` after migration.
- `password_reset_required` boolean default false.
- `name` made nullable (invitation email-only accounts; email stays the unique identity; views fall back to email prefix when name is null).

Migration safety/backfill (same migration or ordered migrations, portable SQLite/PostgreSQL):

1. Add columns/tables.
2. Existing users: set `account_status = 'active'`; fill null `email_verified_at` with a non-null existing timestamp (e.g. `created_at` or migration time) so current users count as verified; insert/update a `user_email_addresses` row for each user with email, `status = 'current'`, `verified_at = COALESCE(email_verified_at, now)`.
3. Do **not** modify `password`, `remember_token`, `user_level_assignments`, `user_role_assignments`, `user_two_factor_authentications`, sessions, or notification preferences.
4. New `User` rows through the invitation action default to `account_status = 'invited'` and null `email_verified_at`; legacy direct creation explicitly sets active + verified; `UserFactory` defaults to active + verified for normal tests.
5. Passing migration down drops added tables/columns; data-loss risk is acknowledged for local rollback only.

Models to add: `SystemSetting`, `UserEmailAddress`, `UserInvitation`, `InvitationLinkRequest`, `EmailVerificationRequest`, `EmailVerificationAttemptCounter`, `PasswordResetRequest`, `ServiceClientPermission`. `User` gains relationships (`invitations`, `emailAddresses`, `emailVerificationRequests`, etc.), `HasApiTokens` for Passport, casts for new columns, and explicit writes via actions; add explicit relationships with return types per UAC conventions. Actions write new user status fields via explicit `forceFill`/model assignment, never from arbitrary request input.

### 7.4 Permissions and Access Rules

No hardcoded level IDs anywhere. All new auth checks go through `PermissionResolver`/`Allow` bits and `PermissionMiddleware` where route-level.

| Capability | Permission key and bit | Notes |
| --- | --- | --- |
| Users list/add/create/edit/delete (existing) | `{UAC}users` LIST/ADD/EDIT/DELETE | Existing routes unchanged; when enabled, `create.users` issues an account offer instead of storing a password. |
| Admin resend/reissue invitation | `{UAC}UserInvitations.php` ADD | Route must be named `add.UserInvitations.php` or another action.table name mapping ADD. |
| Admin cancel invitation | `{UAC}UserInvitations.php` DELETE | Route mapped through `PermissionMiddleware`. |
| Admin set password / force password reset | `{UAC}UserPasswords.php` EDIT | Separate actions; actor must confirm own password for direct set; protected self-action rules apply. Use an unambiguous endpoint/table naming that fits `action.table`. |
| Admin cancel pending email change | `{UAC}UserEmailChange.php` EDIT | Records reason, notifies current verified address after commit. |
| View Email Verification settings | `{UAC}EmailVerification.php` LIST | Sidebar visibility and `list.EmailVerification.php`. |
| Update Email Verification settings | `{UAC}EmailVerification.php` EDIT | `update.EmailVerification.php`; write audit `settings.changed` only on change. |
| Self-service profile/email/password | `auth` only, ownership enforced server-side | Same pattern as personal notification routes; never trust request-supplied user id. |

- `-1` Administrator bypass continues to grant all of the above automatically; do not seed credentials or extra level grants. New table keys are grantable to levels through existing `user_level_permissions` normalization without hardcoding IDs.
- Admin user update may edit profile/name per existing `update.users` permission; direct email/password fields are removed from edit UI when effectively enabled in favor of lifecycle actions.
- Domain guards live in actions/services as well as routes: cannot force-reset/set password or send email change for self through admin endpoints, cannot cancel an accepted/cancelled invitation, cannot manage password for an invited account before activation where TestOps forbids it, etc. Follow TestOps `UserLifecycleAuthorizer` semantics adapted to UAC permission checks; "protected target" rules must preserve the current administrator and prevent an admin from locking out the last Administrator.

### 7.5 Account Creation, Invitations, Acceptance, and Recovery

Port TestOps actions/services behaviors into UAC namespaces, with authorization rewritten to UAC permissions and notifications to UAC's recorder:

- **Issue** (`IssueUserInvitationAction`):
  - Validate method (`invitation_link` default | `direct_account_setup`) and acceptance flow (`password_setup_only` default | `review_then_password`); lowercase/trim email; optional nullable name.
  - Enforce invitation IP limits; inside a transaction lock existing user by email; create invited user with random 24-char password (never disclosed) or allow reissue only for an invited, non-deleted account whose latest invitation is cancelled; reserve `user_email_addresses` row (`reserved`); create `UserInvitation` with HMAC-SHA256 token hash, expiry from settings, recovery code hash + expiry, generation 1; create `InvitationLinkRequest`; audit `user.account_created` (new) and `invitation.issued` (with `reissued` only for reissue).
  - Neutral duplicate error: `This email address is already registered.` Do not reveal account existence.
  - Send invitation/direct-setup email after commit via delivery service; transport failure never rolls back account/invitation. Admin sees only neutral success, never tokens/codes/passwords.
- **Accept** (`AcceptInvitationAction`):
  - Guest GET shows confirmation/password setup page without consuming token; POST validates password policy, consumes link atomically, sets password (hashed), marks invitation accepted, consumes link request, issues `account_activation` email verification request in the same transaction; sends activation email after commit; audits `invitation.accepted`.
  - Account remains `invited` until activation verification is consumed.
  - For `direct_account_setup`, no recovery code is usable/delivered; `invitation_link` email includes recovery code.
- **Activate** (`CompleteAccountActivationAction`):
  - Consume verification token atomically; upsert `user_email_addresses` current+verified; set `users.email` (if needed), `users.email_verified_at`, `account_status = 'active'`; audit `user.activated`. On expiry, re-persist expired state outside rolled-back transaction (TestOps pattern).
- **Resend** (`ResendUserInvitationAction`):
  - Only live pending invitations; enforce rolling rate limits/cooldown; lock invitation; rotate token hash/expiry/generation+1, reset recovery attempts; clear recovery code when recovering; create new `InvitationLinkRequest`; audit `invitation.resent` with old/new generation; send new email after commit.
- **Recover** (`RecoverUserInvitationAction`):
  - Guest `/invitations/recover` form (email + recovery code); neutral responses for all failures; normalize email lowercase/code uppercase; reject missing/cancelled/accepted/no hash; enforce lockout; compare HMAC constant-time and check expiry; increment failed attempts under row lock, lock 5th attempt for 30 minutes and audit `invitation.recovery_locked`; valid recovery calls resend with `consumeRecoveryCode=true` (single-use code consumed in same rotation), then audits `invitation.recovered`; send fresh email after commit.
- **Cancel** (`CancelUserInvitationAction`):
  - Admin cancels only pending invitations; records `cancelled_by`, `cancelled_reason`, `revoked_at`; audit `invitation.cancelled`; leaves history immutable.
- **Credentials**: `InvitationCredentialGenerator` generates 64-hex link tokens and recovery code default `numeric_6` (supports `alphanumeric_9`); `CredentialHasher` stores HMAC-SHA256 keyed by `app.key`; raw values exist only in the email/link and never in DB/logs/audit/delivery context.
- TestOps schema uses `UserInvitation` accessors for pending/expired/cancelled/accepted states; derive state from timestamps/columns rather than adding mutable status fields.
- Guest routes mirror TestOps paths/names and throttles:
  - `GET/POST /invitations/accept/{token}` (`invitations.accept.show` throttle 20/min, `invitations.accept.store`)
  - `GET/POST /invitations/recover` (`invitations.recover.show/store`)
  - `GET/POST /email-verification/verify` (`email-verification.show/store`, token query/input)
  - `GET/POST /password-reset/{token}` (`password-reset.show/store`)
  - `GET/POST /email-change/confirm/{token}` (`email-change.confirm.show/store`)
  - Guest flows throttle 10/min except acceptance GET 20/min as in TestOps; controllers do two-step no-consume GET / consuming POST.

### 7.6 Email Verification Flow

- `EmailVerificationService` handles purposes `account_activation` and `email_change`; states `issued`, `consumed`, `expired`, `invalidated`.
- Issue a new request invalidates every outstanding issued request for same user+purpose; partial unique index enforces one issued row per user/purpose; transaction participation only (never opens its own transaction).
- Consumption validates token hash, expiry, state, and attempt counters atomically; mark expired rows `expired` when touched; reclassify expired state outside rollback when a transaction fails on expiry.
- Failed completion attempts increment `email_verification_attempt_counters` and lock at 5 per token/10 request attempts for 30 minutes; resend cooldown 60s and account hourly limit 5; IP hourly limit comes from `accounts.email_verification_ip_hourly_limit` (1–100).
- Raw token only in link; store hash; verification links expire per `accounts.email_verification_expiration_minutes` (default 5, range 1–60).
- `EmailVerificationController` GET shows confirm page without consuming (protects against mail-scanner prefetch); POST consumes and shows success/invalid/expired state. `EmailChangeVerificationController` uses same service with purpose `email_change`.

### 7.7 Forced Password Reset, Admin Password Set, Self-Service Password Change

- `PasswordResetService`: expiry 60m, cooldown 60s, max 5 issued/hour/account, max 5 failed completion attempts; states issued/consumed/expired/invalidated; partial unique issued per user; transaction-owned consumption; raw token only emailed; mark expired outside rollback.
- `ForceUserPasswordResetAction`: admin only, permission `UserPasswords.php` EDIT, cannot self-target (self-service handles own password); inside transaction locks target/actor, issues reset (superseding outstanding), sets `users.password_reset_required = true`, invalidates target's database sessions (reuse session deletion/ForceLogout semantics as appropriate), audits `user.password.reset_forced`; sends reset email after commit even if transport fails; blocks login until completed.
- `CompleteForcedPasswordResetAction`: guest reset page via single-use link; validates `PasswordPolicy` first (failed policy records attempt without consuming token), consumes token, updates hashed password, clears `password_reset_required` atomically; audit `user.password.reset_completed`; conversion errors surface clear user-facing messages.
- `SetUserPasswordAction`: admin direct set, permission `UserPasswords.php` EDIT, requires actor's current password confirmation, `PasswordPolicy`, hashes via model cast, invalidates target sessions, audits `user.password.set` with no password material; cannot target self through admin endpoint.
- `ChangeOwnPasswordAction`: signed-in self-service; requires current password + `PasswordPolicy`; keeps current session, invalidates other DB sessions for that user; audits `user.password.changed`; sends existing mandatory `password_changed` security notification after commit (delivery failure never rolls back).
- `PasswordPolicy` (min 12 chars, uppercase, lowercase, number, symbol) applies to every password newly set through module flows (activation, forced reset, admin set, self-service change); legacy direct-create when module disabled keeps existing validation behavior. Never alter existing hashed credentials during migration.

### 7.8 Email Change and Self-Service Profile

- Self-service profile page (auth only, ownership server-side): edit name; request email change (requires current password/validation; new email must be unique and not reserved/registered; issues `email_change` verification request to new address; current email stays active until verified); cancel pending request; change password.
- Email change confirmation: GET renders confirmation without consuming; POST consumes `email_change` token, verifies email registry/current email atomically, sets `users.email` and `email_verified_at`, updates `user_email_addresses` current/verified, audits `user.email.changed`; invalidates other outstanding email-change requests.
- `CancelEmailChangeAction`: user self-cancel or admin cancel (`UserEmailChange.php` EDIT, reason required); invalidates pending request, audits cancellation; admin cancellation sends advance notice `EmailChangeCancelledMailable` to the current verified address after commit; delivery failure never rolls back cancellation.
- Self-service profile route names are personal `auth` routes outside the permission middleware, analogous to personal notifications. They are available only when the module is effectively enabled; when disabled they redirect/not available except outstanding link consumption.
- Existing admin `UserController::destroy` self-delete and last-Administrator guards remain; lifecycle actions must not undermine them.

### 7.9 Login Gating and 2FA Handoff

Rewrite `LoginController::store` flow (carefully preserving existing 2FA):

1. Validate credentials (`email`, `password`). Verify user exists and password matches without establishing an authenticated session yet (or use `Auth::validate`/manual `Hash::check` as appropriate).
2. Apply gates in deterministic order:
   - Account must be `active`; invited/non-active accounts get the same generic invalid-credentials response (do not reveal state).
   - If `password_reset_required` is true: do not establish session/auth; redirect to a neutral notice instructing the user to complete the emailed reset link (and preserve no pending 2FA session). This gate remains enforced even when the module is toggled off.
   - When email verification is effectively enabled: require `email_verified_at` non-null; if null, do not authenticate; show/redirect a verification-required notice/resend page if provided, with neutral wording. When disabled, skip this gate (but keep `active` and forced-reset gates).
3. Only after all gates pass, hand off to existing 2FA:
   - If `uac.two_factor.enabled`: use `PendingTwoFactorLogin::start()` and redirect to challenge/setup exactly as today; do not authenticate before second factor passes.
   - Otherwise complete login via existing path (session regenerate, `auth_established_at`, audit `auth.login`).
4. Add `EnsureActiveAccount` middleware (or equivalent) for authenticated routes so any session belonging to a non-active account is terminated; do not weaken `EnsureSessionNotRevoked` or `ForceLogout`. Apply to profile/settings routes too.
5. Preserve existing public 2FA route names/paths and behavior; new guest account routes stay outside `permission` middleware and use their own throttles.

### 7.10 Notification Delivery, Retry, and Inbox Reuse

- Reuse UAC `NotificationDeliveryRecorder` (`recordSuccess`, `recordFailure`, `recordSuppressed`, `diagnose`) and immutable `notification_deliveries`; no new delivery table/system.
- New transactional mailables/views (text, UAC branding) under `app/Mail` and `resources/views/mail/...`:
  - Invitation link (`mail.invitation.link`) with recovery code.
  - Direct account setup (`mail.invitation.password-setup`).
  - Account activation/email verification (`mail.verification.verify`).
  - Email change verification (`mail.email-change.verify`).
  - Email change cancelled notice (`mail.email-change.cancelled`).
  - Forced password reset (`mail.password-reset.forced`).
- `InvitationDeliveryService` (or equivalent) sends synchronously wrapped in try/catch, records delivery outcome, links `invitation_link_requests.delivery_id`, and never throws out of account operations; raw tokens/recovery codes passed only to mailable arguments and never stored in delivery `context`, logs, or audit.
- Retry policy:
  - Keep generic `NotificationDeliveryHistoryController` retry limited to existing security notification types (`password_changed`, `access_changed` plus any explicitly safe finalized types); do not add invitation/direct-setup/verification/reset/email-change emails to generic retry.
  - Rationale: invitation/direct-setup resends rotate credentials (fresh generation, old link dies) and must use admin resend/recovery, not replay; verification/password-reset emails carry single-use tokens that are never stored, so replaying is impossible/safe-by-design. No raw token retrieval from delivery history.
  - Existing retry limits/cooldown/audit (`notification.retry`) stay unchanged; generic retry remains gated by `{UAC}Notifications.php` ADMIN.
- Inbox: existing `UserNotification` feed remains for existing notification types; password change triggers existing mandatory `password_changed` security notification (inbox + mail via `AccountSecurityNotificationService`). Do not create duplicate inbox rows for transactional account emails unless TestOps behavior requires an existing safe notification; keep delivery records as source of truth.
- Mail failures never roll back account/invitation/password/email transactions.
- Existing `NotificationDeliveryRecorderTest`, `NotificationDeliveryRetryServiceTest`, and security notification tests remain passing; add tests for new notification types and non-retryability.

### 7.11 Passport / OAuth and Settings API

Installation/config:

- Add `laravel/passport` (explicit approval); publish config/migrations/keys as needed. Standard Passport tables plus `service_client_permissions`.
- `User` uses `Laravel\Passport\HasApiTokens`.
- `config/auth.php`: add `api` guard `driver => 'passport'`, provider users.
- `config/passport.php`: `guard => 'web'`, middleware includes `EnforceAuthorizationCodePkce`, connection from env.
- `AppServiceProvider` (or dedicated OAuth service provider, keep simple):
  - Disable password, implicit, and device grants (`Passport::$passwordGrantEnabled = false`, `$implicitGrantEnabled = false`, `$deviceCodeGrantEnabled = false`).
  - Allow authorization code + PKCE and client credentials (and refresh tokens).
  - Bind `ScopeRepository` to restrict issued scopes to `system-settings:read` and `system-settings:write` (definitions mirrored from TestOps); machine-client allowlist read-only.
  - Token lifetimes: access 15 minutes, refresh 7 days, client credentials 15 minutes.
- `EnforceAuthorizationCodePkce` middleware enforces PKCE `S256` on authorization-code requests (GET authorization endpoint and token exchange as TestOps does).

Authorization for API:

- Add `routes/api.php` loaded via `bootstrap/app.php` `withRouting(api: ...)` (Laravel 13 configuration).
- Endpoints under `/api/v1` mirror TestOps:
  - `GET/PUT /api/v1/system-settings/account-link-expirations`
  - `GET/PUT /api/v1/system-settings/email-verification-limits`
  - (Optionally expose the runtime enabled flag in these resources; do not add endpoints beyond settings required by suite.)
- Middleware `EnsureEmailLinkExpirationAccess` (adapted to UAC's `PermissionResolver`) enforces:
  - Human authorization-code token: read requires `EmailVerification.php` LIST; write requires `EmailVerification.php` EDIT (Administrator `-1` bypass works via resolver).
  - Machine token via client credentials: requires active OAuth client, `client_credentials` grant, machine token type, `system-settings:read` scope, and a granted `service_client_permissions` row (`system-settings.read`); writes always 403 regardless of scope/permission.
  - Insufficient scope/client/permission returns 403; invalid/unauthenticated token returns 401 per Passport.
- `ScopeRepository` prevents authorization-code users/machine clients from obtaining scopes not permitted; clients provisioning remains documented CLI/Artisan/DB procedure (no client management UI in scope). Add a short guide/README update after implementation for provisioning service clients and keys; do not commit real secrets/keys.
- Settings API controllers read/write the same `system_settings` keys used by the Sidebar page, audit `settings.changed` only on change, and use API resources returning safe values only.

### 7.12 Audit Logging

- UAC has no `AuditLogger` helper; create a thin service (e.g. `App\Services\Audit\AuditLogger`) wrapping `AuditLog::query()->create([...])` for the new multi-step actions, or write direct audit rows matching existing fields. Do not refactor existing direct audit writes.
- Audit writes participate in the caller's transaction for account/invitation/password changes; audit only after committed rotation where PostgreSQL race matters (recovery/rotation pattern); never include raw tokens, recovery codes, passwords, or secret material in `old_values`/`new_values`/`description`.
- Required action names (from TestOps behavior; adapt only if UAC convention requires, keeping catalog documented):
  - `user.account_created`, `invitation.issued`, `invitation.resent`, `invitation.recovered`, `invitation.recovery_locked`, `invitation.cancelled`, `invitation.accepted`, `user.activated`, `email_verification.issued`/`consumed`/`expired`/`invalidated` (and email-change equivalents as TestOps uses), `user.email.changed`, `email_change.cancelled`, `user.password.reset_forced`, `user.password.reset_completed`, `user.password.set`, `user.password.changed`, `user.profile_updated`, `settings.changed`, `notification.retry` (existing), `password_reset.issued`/`consumed`/`expired`/`invalidated`.
- Audit viewer continues to show rows via existing `AuditLogController`; no new audit UI required.

### 7.13 UI Surfaces

- **Sidebar**: existing Settings accordion gains Email Verification item; existing Notification Settings remains; accordion open/aria state works when either settings page is active. Add Profile link for signed-in users when module enabled (user menu/sidebar, exact placement matching existing layout; owns profile routes).
- **Users**:
  - Index lists users with account status/current email and latest invitation state (pending/expired/cancelled/accepted) when module effectively enabled; legacy display remains when off. Status is read-only/derived, not a new mutable enum.
  - Add User (enabled): email, optional name, method (invitation link/direct setup), acceptance flow; submits to existing `create.users`; success flash neutral; no password/token shown.
  - Edit User (enabled): edit account fields via existing update; render security sections for invitations (resend/cancel pending), password (set password with actor confirmation; force reset), pending email change (cancel with reason), and status info. No direct email/password inputs in general edit form. Self-edit through admin endpoints blocked with clear message pointing to Profile.
  - Legacy (disabled): existing create/edit forms with direct password/email fields unchanged, plus new users active/verified.
- **Profile** (enabled): name, email change request/cancel status, password change form with current password confirmation; errors inline; no tokens in views.
- **Guest pages**: invitation accept (confirmation/password form, invalid/expired/cancelled/used states), recovery form/success neutral, email verification confirm/success/invalid/expired, email change confirm/success/invalid, forced password reset form/success/invalid/expired. Keep accessible labels and consistent Tailwind styling with existing auth pages.
- **Settings → Email Verification**: toggle/config durations/IP limit page as §7.2; gated and nav visible via permission.

### 7.14 Testing and Verification Plan

Add focused feature tests (SQLite `:memory:` + `RefreshDatabase`) covering modified behavior and failure modes:

- Migration backfill: existing user stays active/verified/current with unchanged password hash, levels, 2FA row, sessions/remember token; new invited user defaults correct; UserFactory active/verified.
- Enablement matrix: config off + setting on/off; config on + setting off/on; legacy create/edit when off; invitation issuance when on; outstanding links consumable when switched off; Passport unaffected by toggle.
- Settings page: permission LIST/EDIT enforcement, validation ranges, persisted keys, audit only on change; sidebar nav visibility; config kill switch locked state.
- Invitations: issue (new vs neutral duplicate, reissue only after cancelled), accept (password policy, transaction, activation email issued, stays invited), activation two-step (GET no consume, POST consumes, active/verified/current), recovery code success/failure/lockout/expiry/single-use, resend rotation/generation/rate limits/cooldown, cancel, direct setup method, no raw credentials in DB context/audit/delivery.
- Email verification: expiry, invalidated on replacement, attempt lockout, resend limits/IP hourly setting, expired reclassification; email change request/verify/cancel + admin cancel notification.
- Password: policy; force reset (blocking login, session invalidation, cooldown/hour limits, completion clears flag, expiry); admin set actor-password confirmation/session invalidation; self change keeps current session/revokes others/password_changed notification; mail failure doesn't rollback.
- Login gating: invited/non-active generic failure; unverified blocked when enabled/allowed when disabled; forced reset blocked even when disabled; ordering with 2FA enabled ensures no pending 2FA session created before gates, and 2FA challenge/setup works after gates; `EnsureSessionNotRevoked` unchanged.
- Permissions: new table keys via PermissionResolver/Allow; Administrator bypass works; unauthorized redirects/403s; no hardcoded level IDs.
- Notification delivery: new types recorded delivered/failed/suppressed with sanitized context; immutability; generic retry rejects new non-retryable types; existing retry tests unaffected.
- Passport/API: OAuth routes/clients available; PKCE S256 required; disabled grants unavailable; token lifetimes configured; machine client credentials read success with scope+permission, write 403, missing scope/grant 403; human auth-code read/write follows `EmailVerification.php` bits; API reads/writes settings and audits; no secrets exposed.

Verification commands after implementation: Pint on modified PHP, narrowest tests then full `php artisan test --compact` (shared behavior/permissions/routes/migrations changed), `php artisan migrate:status`, `php artisan route:list --except-vendor` (and API/OAuth route check), `npm run build` (Blade/Tailwind changes), and `git diff` review; update `.ai/rules/*`, `.ai/guides/*`, `AGENTS.md`, and graph if present (per repo rules).

## 8. Decisions Made in This Design (Call List)

- Effective enablement requires both env/config master switch and `system_settings` runtime toggle; default off; disabling leaves already-issued links consumable.
- Passport/OAuth availability is independent of the email-verification toggle.
- Keep UAC's permission model; add dedicated table keys `UserInvitations.php`, `UserPasswords.php`, `UserEmailChange.php`, `EmailVerification.php` for divergent actions, while reusing `users` bits for existing CRUD; no hardcoded level IDs and no seeded credentials.
- Reuse UAC's immutable delivery/retry/inbox stack; transactional account emails are not generically retryable because credentials are single-use/rotate or tokens are never stored.
- Existing security notification categories remain unchanged; account emails are transactional mail with delivery records, and password change triggers the existing `password_changed` notice.
- Port TestOps mailables as text emails with UAC branding; no content template CMS.
- Drop out-of-scope TestOps deactivation/soft-delete/PDS/reviewer features; preserve UAC's existing user deletion guards.
- Admin direct password set and forced password reset are separate admin actions (both gated); general edit form has no direct email/password fields when enabled, matching the chosen "verification/forced-reset flows" direction.
- Login gates run before 2FA pending session creation; forced-reset and active-status gates stay safe even when the module is toggled off.

## 9. What Is Left to the Builder

- Choose exact file/class layout and naming in `app/Actions`, `app/Services`, controllers, and views following UAC conventions; reuse existing UAC services where behavior overlaps.
- Design exact route table names/paths/controllers within `PermissionMiddleware`'s `action.table` constraint and UAC route file structure, and ensure all named routes resolve unambiguously.
- Choose migration file order/timestamps and chunking/backfill implementation details portable across SQLite and PostgreSQL; use published Passport migrations.
- Write concrete Tailwind/Blade markup for guest/profile/settings/users screens consistent with existing UAC layouts and accessibility.
- Implement exact Passport config/service-provider wiring on Laravel 13/Passport 13, including key generation/provisioning instructions and middleware internals, while matching the authorization/scopes/token lifetimes in §7.11.
- Write tests in UAC's PHPUnit style per §7.14 and update only tests whose behavior this change modifies.

## 10. Builder Check and Approval

- Builder check pending before handover.
- No implementation begins until the user approves this design and the required approvals in §5.2; after approval, invoke `writing-plans` for the implementation plan.
