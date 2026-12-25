# Account Lifecycle, Settings, and Passport Operations

Operational reference for the UAC account-creation/email-verification suite and Laravel Passport OAuth/settings API. Actual code, migrations, and tests remain authoritative.

## 1. Enablement

- Master kill switch: `config('uac.email_verification.enabled')` via `UAC_EMAIL_VERIFICATION_ENABLED` (default `false` in `.env.example`).
- Runtime toggle: `system_settings` key `accounts.email_verification_enabled` (default `false`), edited at Sidebar → Settings → **Email Verification** (`list.EmailVerification.php` / `update.EmailVerification.php`, requires `EmailVerification.php` LIST/EDIT).
- Effective enablement: `EmailVerificationGate::isEnabled()` = config switch AND runtime toggle. Config off ignores the runtime toggle and the page shows the locked/disabled state.
- When effectively enabled: Add User issues an invitation (`invitation_link` or `direct_account_setup`); edit uses lifecycle actions; profile/guest flows work; login requires active status, no forced reset, and verified email.
- When effectively disabled: legacy create/edit behavior applies (direct password/email, new users active + verified); outstanding invitation/verification/reset links remain consumable; resend/new issuance and profile are unavailable; active-status and forced-reset login gates still apply.
- Passport/OAuth and `/api/v1` settings endpoints stay available regardless of the email-verification toggle.

## 2. Settings keys and limits

| Key | Default | Range |
| --- | --- | --- |
| `accounts.email_verification_enabled` | `false` | boolean |
| `accounts.invitation_link_expiration_minutes` | `15` | 1–60 |
| `accounts.recovery_code_expiration_minutes` | `15` | 1–30 |
| `accounts.email_verification_expiration_minutes` | `5` | 1–60 |
| `accounts.email_verification_ip_hourly_limit` | `10` | 1–100 |

- Services: `AccountLinkExpirationSettings`, `EmailVerificationLimitSettings`, `EmailVerificationGate`. Updates audit `settings.changed` only when the value changes.
- Fixed limits: invitation rate limiter 60s cooldown, 5/invitation/hour, 10/IP/hour; recovery 5 failed attempts → 30-minute lockout; email verification max 5 token failures / 10 request failures → 30-minute lockout, 60s resend cooldown, 5/account/hour; password reset 60-minute expiry, 60s cooldown, max 5 issued/hour, max 5 failed attempts.
- Password policy (`PasswordPolicy`): defaults to min 12 characters with uppercase, lowercase, number, and symbol, applied to invitation acceptance, direct setup, admin password set, forced reset completion, and self-service change. Runtime values come from `OperationalSettings` (Operations tab: min 8–64, mixed case/number/symbol toggles) and are summarized on password setup, reset, and profile screens, not on login.

## 3. Login gate order and session safety

`LoginController::store` runs in this order:

1. Validate credentials (`email`, `password`).
2. Require `account_status === 'active'`; invited/non-active accounts get the generic invalid-credentials response.
3. If `password_reset_required` is true, reject sign-in with the reset-link notice (no pending 2FA session); enforced even when the module is off.
4. If `EmailVerificationGate::isEnabled()` and `email_verified_at` is null, reject with the verification/resend notice.
5. Hand off to existing 2FA (`PendingTwoFactorLogin::start` → challenge or forced setup) when `UAC_TWO_FACTOR_ENABLED` is on; otherwise complete login, regenerate session, set `auth_established_at`, stamp the current `auth_session_epoch`, audit `auth.login`.

`EnsureActiveAccount` is appended to the `web` middleware group; non-active authenticated sessions are logged out and invalidated. `EnsureSessionNotRevoked` reads revocation state from `user_session_revocations` through `ForceLogout`; `ForceLogout` is the single driver-agnostic revocation API (epoch increment, latest reason, optional exempt current session id, remember-token rotation). Sessions lacking a stamp are allowed only while no revocation row exists; recaller-restored sessions are stamped with the current epoch. Login and 2FA completion stamp the current epoch after session regeneration.

## 4. Credential and lifecycle invariants

- Raw invitation/verification/reset tokens, recovery codes, and passwords are never stored, logged, audited, or placed in notification delivery context. Database columns store HMAC-SHA256 hashes (`token_hash`, `recovery_code_hash`) and models hide them.
- Invitations create the user with `account_status = invited` and null `email_verified_at`; acceptance sets the password and issues an `account_activation` verification request; the account stays `invited` until activation completes (`CompleteAccountActivationAction` sets active/verified/current email).
- Recovery codes are delivered only in `invitation_link` emails, single-use, and never for `direct_account_setup`; recovery failures use one neutral message and lock after 5 failures for 30 minutes.
- Email verification/change and forced password reset guest pages use two-step GET (render without consuming) / POST (consume). GET requests never consume tokens (mail-scanner prefetch protection).
- `ForceUserPasswordResetAction` sets `password_reset_required`, revokes all target sessions through `ForceLogout` inside the transaction, and sends the reset email after commit. `SetUserPasswordAction` requires the actor's current password and revokes all target sessions transactionally. `ChangeOwnPasswordAction` keeps the current session by exempting its id, revokes all other sessions transactionally, and triggers the mandatory `password_changed` notification. Revocation is driver-agnostic and survives session storage changes; session rows are never deleted directly.
- Mail is queued through the Laravel queue (Redis in the Compose stack) after the database transaction commits; queued mailables record immutable `notification_deliveries` success/failure rows from the worker paths and never roll back account/invitation/password/email transactions. Transactional email types (`invitation_link`, `direct_account_setup`, `account_activation`, `email_change_verification`, `email_change_cancelled`, `forced_password_reset`) are not generically retryable; only `password_changed` and `access_changed` are retryable through `NotificationDeliveryRetryService` (max 3 retries, 5-minute cooldown, `Notifications.php` ADMIN, audited `notification.retry`). Manual retry sends immediately with `sendNow()`. Use admin resend/recovery flows for new credentials.
- `users.added_by` records the administrator who added the user (nullable self-FK, `nullOnDelete`; backfilled from the latest invitation `created_by`). `AdminAccountActivityNotificationService` writes in-app-only notifications (`admin_user_added`, `admin_user_password_set`, `admin_user_verified`) to that recorded recipient only, after the lifecycle transaction commits; no email delivery rows, no broadcast fallback, and reissuing a cancelled invitation does not emit a second `admin_user_added` notice. The existing bell/popup stack renders them automatically.
- Mail transport: Laravel's `resend` mailer is available via `resend/resend-php`; production sets `MAIL_MAILER=resend`, `RESEND_API_KEY`, and a `MAIL_FROM_ADDRESS` on a Resend-verified domain. Local development uses Mailpit SMTP (`MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1` on the host or `mailpit` in Compose, `MAIL_PORT=1025`, web UI `http://localhost:8025`). `config/services.php` exposes `services.resend.key` from `RESEND_API_KEY`.

## 5. Admin lifecycle permissions and protections

- `UserInvitations.php` ADD: resend/reissue invitation (`add.UserInvitations.php`); DELETE: cancel (`delete.UserInvitations.php`).
- `UserPasswords.php` EDIT: set password or force reset (`update.UserPasswords.php`).
- `UserEmailChange.php` EDIT: cancel pending email change with reason (`update.UserEmailChange.php`).
- `users` EDIT: admin profile edit (`update.users` when enabled).
- `UserLifecycleAuthorizer` rejects self-targeting on administrative password/email-change/profile endpoints (use Profile) and protects any target holding level `-1` from actors who do not hold `-1`. Existing self-delete and last-Administrator delete guards remain. `-1` bypass and deny bit `2048` semantics are unchanged.

## 6. Passport provisioning and settings API

Keys:

```powershell
php artisan passport:keys
```

- Keys are written to `storage/oauth-private.key` and `storage/oauth-public.key` (ignored by `/storage/*.key` in `.gitignore`). Never commit keys or print secrets. Alternatively set `PASSPORT_PRIVATE_KEY` / `PASSPORT_PUBLIC_KEY` (and optional `PASSPORT_CONNECTION`) in the environment.
- `passport:keys --force` overwrites existing keys and invalidates previously issued tokens; use only with explicit approval.

Clients (no client-management UI in this release):

```powershell
# Authorization-code + PKCE client (public SPA/mobile or confidential web client)
php artisan passport:client --name="UAC Settings Client" --redirect_uri="https://client.example/callback" --public

# Machine client (client credentials)
php artisan passport:client --client --name="UAC Settings Service"
```

- Passport client secrets are shown once at creation; store them securely outside the repository.
- Authorization-code clients must send PKCE `code_challenge` with `code_challenge_method=S256`; `EnforceAuthorizationCodePkce` rejects requests without them. Password, implicit, and device grants are disabled in `AppServiceProvider`.
- Token lifetimes: access tokens 15 minutes, refresh tokens 7 days, client-credentials tokens 15 minutes.
- Registered scopes (`OAuthScopes`): `system-settings:read` and `system-settings:write`. `ScopeRepository` filters client-credentials tokens to `system-settings:read` only, so machine clients can never obtain write scope.

Machine client application permission:

- A machine client also needs a row in `service_client_permissions` for `permission = 'system-settings.read'` with its `oauth_client_id` (the Passport client UUID). Provision through trusted application code/Tinker; never let clients grant it themselves. Do not add a `system-settings.write` row — machine writes are always 403.
- Example (Tinker, using the client ID printed by `passport:client`):

```php
\App\Models\ServiceClientPermission::query()->firstOrCreate([
    'oauth_client_id' => '<client-uuid>',
    'permission' => 'system-settings.read',
]);
```

API endpoints (`routes/api.php`, `/api/v1`):

- `GET/PUT /api/v1/system-settings/account-link-expirations` — fields `invitation_link_expiration_minutes`, `recovery_code_expiration_minutes`, `email_verification_expiration_minutes`.
- `GET/PUT /api/v1/system-settings/email-verification-limits` — fields `email_verification_ip_hourly_limit`, `email_verification_enabled`, and read-only `effective_enabled`.

Authorization (`EnsureEmailLinkExpirationAccess`):

- Human user token (authorization code): read requires `EmailVerification.php` LIST; write requires `EmailVerification.php` EDIT. No OAuth scope is required for human tokens; Administrator `-1` bypass works through `PermissionResolver`.
- Machine client-credentials token: requires active non-revoked client, client-credentials grant, machine token identity, `system-settings:read` scope, and a `service_client_permissions` row for `system-settings.read`. Read succeeds; writes always return 403 `Machine clients cannot update system settings.` Missing scope/permission returns 403; absent/invalid/revoked/expired tokens return 401.
- API writes validate input, ignore unknown keys, audit `settings.changed` only on change, and return safe resource fields only.

## 7. Appearance, theme, layout, and operational settings

- Global settings live in `app_settings` (JSON `value`, unique `key`, nullable `updated_by`) behind `AppSettings` with cache key `uac.app_settings.all`; allowed keys/defaults are defined in `config/theme.php` (`brand.*`, `login.*` including `login.logo_size`, `footer.*`, `support.url`, `policy.*`, `layout.*`, `operations.*`). Every changed key writes `settings.changed` with key, old, new, and request IP; file contents are never logged.
- Login screen logo size: Branding tab slider with fixed presets `small|medium|large|xl` (`config('theme.login_logo_sizes')`, setting `login.logo_size`, default `medium`); `auth/login.blade.php` renders `.login-logo` with `data-logo-size` and `resources/css/app.css` sets heights per breakpoint (mobile, >=640px, >=1024px).
- Per-user preferences live in `user_preferences.data` and are validated against `PreferenceRules`; endpoints: `GET/PUT /settings/preferences` behind `auth` + `throttle:120,1`, plus `POST /session/heartbeat` and `POST /announcements/{announcement}/dismiss`. The theme card writes localStorage instantly (`uac-theme`, `uac-accent`, `uac-text-size`) then debounce-PUTs; server-effective preferences win on login and render into `<html class/data-*>` and UI scale variables.
- Accents: `default`, `violet`, `sky`, `teal`, `slate`, `light-green`, plus `brand` only while `brand.custom_color` is a valid hex. Red/amber/emerald are reserved status hues; the brand ramp warns on hue clashes and auto-darkens step 600 until white text contrast ≥ 4.5:1 (`ColorService`, OKLCH 50–950 anchored at nearest step). Dark mode remaps the `slate` ramp on `html.dark` to neutral dark grays and uses matching neutral theme-card and toast colors; light mode and accent palettes are unchanged.
- Role policies (`role_theme_policies`, one per `user_roles.role_id`) and global `policy.*` settings merge as defaults → global policy → role policy → user preferences; locks/clamps are enforced server-side in `ThemePolicyService`. Disallowed accents are hidden, forced theme disables the toggle, font sliders clamp, and customization off hides the theme card.
- Branding uploads (logo light/dark, favicon, login background) accept PNG/JPEG/WebP only on the public disk with hashed names; SVG is rejected; replaced/removed files are deleted. Branding preview shows in the admin Branding tab before save.
- Layout: `layout.menu_items` + role `menu_items` control sidebar order/visibility (permission checks remain final gate); the Appearance Layout tab renders both menus as draggable lists (hidden `order` inputs synced to 10-step values, drag handle plus Arrow Up/Down keyboard support); `layouts.app` passes `$menuConfig` and `layout.sidebar_collapse_labels` into `<x-sidebar>` so the saved effective order/visibility applies to the signed-in user; `layout.sidebar_collapse_labels` (default false, Layout tab toggle "Hide sidebar labels until hover") switches desktop to an icon-only sticky rail that expands on hover/focus-within to show labels, compressing the main page while expanded and leaving mobile drawers full width; the hover-expanded state is persisted in `sessionStorage` (`uac-sidebar-expanded` with pointer coordinates) across link navigations until the cursor leaves the sidebar; `layout.dashboard_widgets` + role widgets + per-user `dashboard_widgets` control home dashboard widgets, including KPI cards `kpi_users` (total accounts), `kpi_notifications` (signed-in user's received notifications created today), and `kpi_systems` (distinct systems from the user's level assignments, with system codes); table rows-per-page (`20/40/60`, preference `table_per_page`) and visible columns (`table_columns[table]`) use the shared `<x-table-preferences>` component.
- Announcements: the admin announcement form also creates an in-app `announcements` banner with `style` (`info|success|warning|critical`), `position` (`top|inline`), and `dismissible`; dismissals are per-user via `announcement_dismissals`.
- Operations: `operations.session_timeout_minutes` (5–480, default 120), `operations.idle_warning_seconds` (10–300, default 60), password rules (min 8–64 default 12; mixed case/number/symbol default true), and `operations.maintenance_message`. `ApplyRuntimeSettings` applies session lifetime, idle expiry (JSON/API/poll → 401; web → logout + error redirect), and shared password hints; `resources/js/idle.js` shows the warning modal with "stay signed in" heartbeat. `EnsureNotInMaintenance` returns 503 with the custom message to non-administrators while login/logout/2FA and level `-1` / `AppearanceSettings.php` admins stay reachable.
- Admin UI: one Settings → Appearance & Settings page (`list.AppearanceSettings.php` / `update.AppearanceSettings.php`, permission table `AppearanceSettings.php` LIST/EDIT) with Branding, Policies, Layout, and Operations tabs.
