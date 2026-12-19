# UAC Account Creation, Email Verification, and OAuth Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Port TestOps' full account-creation/email-verification suite into UAC behind a config + runtime enable switch, and add Laravel Passport OAuth/settings APIs, without locking out or altering the current administrator.

**Architecture:** Add UAC-native account-lifecycle tables, models, actions, services, controllers, mailables, and Blade views adapted from `C:\Users\Jhon_Brix\Projects\TestOps`, using UAC's `PermissionResolver`/`Allow`, `AccessService`, immutable notification delivery recorder, audit logs, `ForceLogout`, and 2FA pending-login flow. Schema migration backfills existing users as active/verified/current; behavior stays legacy while the feature is off. Passport is wired independently for OAuth/settings API access.

**Tech Stack:** Laravel 13, PHP ^8.3, Blade + Tailwind CSS 4, PHPUnit 12, Laravel Passport (Laravel 13 compatible, TestOps baseline `^13.10`), SQLite tests + PostgreSQL-portable schema.

**Spec:** `docs/superpowers/specs/2026-12-18-uac-account-verification-design.md`

## Global Constraints

- Keep stack versions from `composer.json`; add only `laravel/passport` (approved). Composer may update `composer.lock` as required; never hand-edit `composer.lock`, `package-lock.json`, `.env`, `vendor/`, or `node_modules/`.
- Never print `.env` or secrets. Add only `UAC_EMAIL_VERIFICATION_ENABLED=false` to `.env.example` for this feature. Generate Passport keys locally only; never commit private keys.
- Never run `git add`, `git commit`, `git push`, or other git mutations unless the user explicitly authorizes them. Replace every "checkpoint" below with a verification checkpoint only.
- Permissions: use `PermissionResolver`/`Allow` bits only; no hardcoded level IDs in routes/views/controllers. `-1` Administrator bypass and deny bit `2048` remain intact. New table keys: `EmailVerification.php` (LIST view/read settings, EDIT update settings), `UserInvitations.php` (ADD resend/reissue, DELETE cancel), `UserPasswords.php` (EDIT set/force password), `UserEmailChange.php` (EDIT cancel pending change).
- Feature effective enablement = `config('uac.email_verification.enabled') === true && SystemSetting accounts.email_verification_enabled === true`; default off. When off, legacy create/edit behavior returns; already-issued invitation, activation/email-change verification, and forced-reset links stay consumable; forced-reset and active-status login gates stay enforced.
- Never store raw invitation/verification/reset tokens or recovery codes in DB, logs, audit, or delivery context. Only HMAC-SHA256 hashes (`CredentialHasher`) are persisted.
- Transactional account emails send after commit via `NotificationDeliveryRecorder`; mail failures never roll back account state. Do not add account emails to generic retry (`NotificationDeliveryHistoryController::RETRYABLE_TYPES` remains security types only).
- Login ordering: credential validation → active account → `password_reset_required` → email verified (only when effectively enabled) → existing 2FA pending/challenge/setup or login. No auth or pending 2FA session before gates pass.
- Database transactions use row locks (`lockForUpdate()`) and partial unique indexes; migrations must work on SQLite tests and PostgreSQL. `users.account_status` DB default `invited`; existing rows backfilled `active`; existing `email_verified_at` null filled; current email registry rows inserted; passwords/levels/roles/2FA/sessions untouched.
- Token GET pages never consume tokens; CSRF POST consumes. Guest routes throttle: acceptance GET 20/min; recovery, acceptance POST, verification, forced reset, email-change confirm, and activation resend 10/min.
- Keep existing UAC tests passing; update only tests whose behavior this change intentionally changes (e.g. `UserControllerTest` when enabled).
- Windows PowerShell 5.1: chain commands with `;`, not `&&`. Run Pint on changed PHP: `.\vendor\bin\pint --dirty --format agent`.
- After every task: run its narrow tests, then checkpoint. Final task updates `.ai/rules/*`, `.ai/guides/*`, `AGENTS.md`, and graphify outputs if present.

### Resolved builder-check decisions (plan calls)

1. **Accepted-but-unactivated resend:** add guest `GET/POST /email-verification/resend` (`email-verification.resend.show/store`) calling `ResendAccountActivationAction`; neutral response for all emails, only eligible accepted-unactivated accounts receive a new `account_activation` link; uses existing verification cooldown/hourly/IP limits. Login verification-required error points users to this page.
2. **Legacy module-off sync:** legacy `create.users` sets `account_status=active`, `email_verified_at=now()`, creates current verified `user_email_addresses` row; legacy `update.users` changing email updates `users.email`/`email_verified_at=now()` and registry current row; changing password clears `password_reset_required=false` and keeps existing `password_changed` notice; leaving password blank leaves flag intact.
3. **Protected targets:** admin set-password, force-reset, cancel-email-change, and admin profile edit actions reject self-targeting (use Profile instead) and reject targeting any `-1` Administrator unless the actor also holds Administrator (`PermissionResolver` admin-level check). This preserves the last Administrator because a sole admin can only self-manage and self-targeting through admin endpoints is blocked.
4. **`review_then_password`:** accept/store both TestOps flow values for schema/domain parity, default `password_setup_only`; both render the shared acceptance page. Add User UI always submits default flow; no reviewer workflow/state is built.
5. **`password_changed` notice:** emitted by `ChangeOwnPasswordAction` and existing legacy `UserController::update` password edit only. Forced-reset completion and admin password set audit only (TestOps parity), no inbox/delivery row.
6. **OAuth consent screen:** use Passport's default authorization/consent screen; no custom Blade consent UI or extra authorization rule beyond authenticated active web user and PKCE. Only publish config/migrations (and view only if required by Passport; don't redesign it).
7. **API key split:** `/api/v1/system-settings/account-link-expirations` owns invitation-link, recovery-code, and email-verification expiration minutes. `/api/v1/system-settings/email-verification-limits` owns IP hourly limit plus runtime `email_verification_enabled` toggle; response includes read-only `effective_enabled`. PUT accepts values only for those keys; human write requires `EmailVerification.php` EDIT, machine writes always 403.

## Review Focus

1. Mail scanners/prefetchers hitting GET verification, email-change, invitation, or password-reset links must not burn the single-use token; consume only on CSRF POST.
2. Turning the runtime toggle off mid-lifecycle must not strand accepted-unactivated, invited, or forced-reset users; outstanding links remain usable and activation resend still works.
3. Concurrent/repeated accept, recovery, resend, reset, or verification submissions must not bypass single-use, cooldown, hourly-limit, or lockout rules; transactions/row locks/partial unique indexes enforce it.
4. Mail transport failures must leave account/invitation/password/email state committed and must never leak raw tokens/codes into delivery context, audit, logs, or views.
5. Existing admin and 2FA users must survive migration and login gating: backfill keeps credentials/levels/2FA/sessions; 2FA challenge/setup starts only after status, forced-reset, and verification gates pass.

---

### Task 1: Passport dependency, schema, backfill, config, and models

**Files:**
- Modify: `composer.json` (add `laravel/passport`), `.env.example` (add `UAC_EMAIL_VERIFICATION_ENABLED=false`), `config/uac.php`, `config/auth.php` (api guard), `app/Models/User.php`, `database/factories/UserFactory.php`
- Create migrations under `database/migrations/` in order: add `users` columns (`account_status`, `password_reset_required`, nullable `name` via `change()`); `system_settings`; `user_email_addresses`; `user_invitations`; `invitation_link_requests`; `email_verification_requests`; `email_verification_attempt_counters`; `password_reset_requests`; `service_client_permissions`; backfill existing users; Passport standard tables (publish migrations after install; include auth codes, access tokens, refresh tokens, clients, device codes)
- Create models: `app/Models/SystemSetting.php`, `UserEmailAddress.php`, `UserInvitation.php`, `InvitationLinkRequest.php`, `EmailVerificationRequest.php`, `EmailVerificationAttemptCounter.php`, `PasswordResetRequest.php`, `ServiceClientPermission.php`
- Create: `app/Services/Auth/LegacyAccountBackfill.php`
- Test: `tests/Feature/Database/AccountLifecycleSchemaTest.php`, `tests/Feature/Database/LegacyAccountBackfillTest.php`

**Interfaces:**
- Consumes: existing `User`, `UserLevelAssignment`, `UserTwoFactorAuthentication`, `NotificationDelivery`.
- Produces:
  - `SystemSetting` (`setting_key` unique string 100, `setting_value` text nullable, timestamps).
  - `UserEmailAddress` constants `STATUS_RESERVED='reserved'`, `STATUS_CURRENT='current'`, `STATUS_PENDING='pending'`, `STATUS_PREVIOUS='previous'`; `belongsTo(User)`.
  - `UserInvitation` constants `METHOD_INVITATION_LINK`, `METHOD_DIRECT_ACCOUNT_SETUP`, `ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY`, `ACCEPTANCE_FLOW_REVIEW_THEN_PASSWORD`; relations `user()`, `createdBy()`, `cancelledBy()`, `linkRequests()`; methods `isCancelled(): bool`, `isAccepted(): bool`, `isExpired(): bool`, `state(): string` (mirror TestOps `app/Models/UserInvitation.php`).
  - `InvitationLinkRequest` relations `invitation()`, `requestedBy()`, `delivery()`; casts `expires_at`, `consumed_at`.
  - `EmailVerificationRequest` constants states; `belongsTo(User)`.
  - `PasswordResetRequest` constants states; `belongsTo(User)`.
  - `ServiceClientPermission::granted(string $clientId, string $permission): bool`; connection from `config('passport.connection')`.
  - `User`: uses `Laravel\Passport\HasApiTokens`; casts `password_reset_required` boolean; relations `invitations()`, `emailAddresses()`, `emailVerificationRequests()`, `passwordResetRequests()`; explicit writes of `account_status`/`password_reset_required` (not request mass assignment).
  - `UserFactory`: default `account_status='active'`, `password_reset_required=false`, and `afterCreating` creates a `current` verified `user_email_addresses` row for active factory users (unless already present).
  - `LegacyAccountBackfill::run(): void` sets existing rows active/verified and inserts current verified registry rows without touching passwords/levels/2FA/sessions.
  - `config('uac.email_verification.enabled')` bool from `UAC_EMAIL_VERIFICATION_ENABLED` default false; `config/auth.php` `api` guard `driver=passport`, provider users.

- [ ] **Step 1:** Write failing schema/backfill tests in `tests/Feature/Database/AccountLifecycleSchemaTest.php` and `LegacyAccountBackfillTest.php`: assert tables/columns/partial unique indexes exist; create user + level assignment + 2FA row + remember token with `account_status='invited'`, `email_verified_at=null`, run `LegacyAccountBackfill::run()`, assert active, non-null verified timestamp, current verified email registry row, unchanged password hash/levels/2FA/remember token; assert `UserFactory` defaults active/verified/current.
- [ ] **Step 2:** Run `php artisan test --compact tests/Feature/Database` and confirm failure (missing tables/models/class).
- [ ] **Step 3:** Implement migrations, backfill service, models, config, factory, User changes; add exact TestOps column/index definitions from design §7.3; `user_invitations.revoked_at` name per TestOps schema (`cancelled_at` not used); scheduler column `expired_notified_at` retained unused. Do not add any default credential or new level grants. Publish Passport migrations using its documented publish command/tag and add `service_client_permissions` migration.
- [ ] **Step 4:** Run `php artisan test --compact tests/Feature/Database`, `php artisan migrate:status`, `.\vendor\bin\pint --dirty --format agent`; expect PASS.
- [ ] **Step 5:** Verification checkpoint (no git mutation unless authorized).

---

### Task 2: System settings services and Sidebar → Email Verification page

**Files:**
- Create: `app/Services/Audit/AuditLogger.php`, `app/Services/Settings/AccountLinkExpirationSettings.php`, `app/Services/Settings/EmailVerificationLimitSettings.php`, `app/Services/Settings/EmailVerificationGate.php`, `app/Http/Controllers/EmailVerificationSettingsController.php`, `resources/views/settings/email-verification.blade.php`
- Modify: `routes/web.php`, `app/View/Composers/LayoutComposer.php`, `resources/views/components/sidebar.blade.php`
- Test: `tests/Feature/Services/Settings/SystemSettingsTest.php`, `tests/Feature/Http/EmailVerificationSettingsTest.php`

**Interfaces:**
- `AuditLogger::log(?User $actor, Model $subject, string $action, array $oldValues = [], array $newValues = [], ?string $description = null): AuditLog` — writes `audit_logs` row, strips sensitive keys (`password`, `token`, `recovery_code`, `secret`, `remember_token`) recursively.
- `AccountLinkExpirationSettings` constants `KEY_INVITATION_LINK='accounts.invitation_link_expiration_minutes'`, `KEY_RECOVERY_CODE='accounts.recovery_code_expiration_minutes'`, `KEY_EMAIL_VERIFICATION='accounts.email_verification_expiration_minutes'`; `getMinutes(string $key): int`; `all(): array<string,int>`; `update(string $key, int $minutes, ?User $actor): int` (ranges 1–60, 1–30, 1–60 respectively; `ValidationException` on invalid; audit `settings.changed` only on value change).
- `EmailVerificationLimitSettings` constants `KEY_IP_HOURLY_LIMIT='accounts.email_verification_ip_hourly_limit'` (default 10, range 1–100), `KEY_ENABLED='accounts.email_verification_enabled'` (default false); `getIpHourlyLimit(): int`; `updateIpHourlyLimit(int $limit, ?User $actor): int`; `isRuntimeEnabled(): bool`; `setRuntimeEnabled(bool $enabled, ?User $actor): bool`; audit `settings.changed` only on change.
- `EmailVerificationGate::isEnabled(): bool` (config bool && runtime bool); `isConfigEnabled(): bool`.
- Routes inside `auth`+`permission`: `GET /settings/email-verification` → `list.EmailVerification.php` (`EmailVerificationSettingsController@index`); `PUT /settings/email-verification` → `update.EmailVerification.php` (`@update`).
- `LayoutComposer` adds `nav['email_verification_settings'] = $user && permissions->allows($user, 'EmailVerification.php', Allow::LIST)`; sidebar Settings accordion active if `request()->routeIs('notifications.settings', 'list.EmailVerification.php')` and adds link.

- [ ] **Step 1:** Write failing tests: settings defaults/ranges/audit-on-change; page requires LIST (redirects unauthorized with flash), update requires EDIT, saves keys, validation ranges, locked notice when config switch false; sidebar link visible with LIST and hidden without; `EmailVerificationGate` truth table.
- [ ] **Step 2:** Run narrow tests and confirm failure.
- [ ] **Step 3:** Implement AuditLogger, settings services/gate, controller, Blade page (Tailwind consistent with existing settings/auth cards: show env kill-switch state, runtime toggle, three duration fields, IP limit, save), routes, LayoutComposer, sidebar. Do not seed permission grants.
- [ ] **Step 4:** Run narrow tests, Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 3: Auth primitives (hasher, credential generator, password policy, rate limiter)

**Files:**
- Create: `app/Services/Auth/CredentialHasher.php`, `InvitationCredentialGenerator.php`, `PasswordPolicy.php`, `InvitationRateLimiter.php`, `InvitationRateLimitException.php`, `InvitationLinkException.php`
- Test: `tests/Feature/Services/Auth/AuthPrimitivesTest.php`

**Interfaces:**
- `CredentialHasher::hash(string $credential): string` (HMAC-SHA256 hex keyed by `config('app.key')`), `matches(string $credential, string $storedHash): bool` (`hash_equals`).
- `InvitationCredentialGenerator` constants `RECOVERY_FORMAT_NUMERIC_6`, `RECOVERY_FORMAT_ALPHANUMERIC_9`; `generateToken(): string` (64 lowercase hex), `generateRecoveryCode(string $format = self::RECOVERY_FORMAT_NUMERIC_6): string`.
- `PasswordPolicy implements Illuminate\Contracts\Validation\ValidationRule`: min 12 chars, at least one uppercase, lowercase, number, symbol; message names missing requirement.
- `InvitationRateLimiter` constants `COOLDOWN_SECONDS=60`, `MAX_REQUESTS_PER_INVITATION=5`, `MAX_REQUESTS_PER_IP=10`, `WINDOW_MINUTES=60`; `assertRequestAllowed(UserInvitation $invitation, ?string $ipAddress = null, ?CarbonInterface $now = null): void`; `assertNewInvitationAllowed(?string $ipAddress = null, ?CarbonInterface $now = null): void`; throws `InvitationRateLimitException` with message and optional `retryAfterSeconds: ?int`.
- `InvitationLinkException` static constructors: `notFound()`, `consumed()`, `expired()`, `cancelled()`, `alreadyAccepted()`, `invalidated()` (include safe messages).

- [ ] **Step 1:** Write failing tests: deterministic hashing/constant-time match; token/code formats; PasswordPolicy accepts/rejects each missing class; rate limiter cooldown/per-invitation/per-IP windows using `Carbon::setTestNow`.
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement classes matching signatures/TestOps behavior.
- [ ] **Step 4:** Run tests and Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 4: Transactional mailables and delivery service

**Files:**
- Create: `app/Mail/InvitationLinkMailable.php`, `DirectAccountSetupMailable.php`, `EmailVerificationMailable.php`, `EmailChangeVerificationMailable.php`, `EmailChangeCancelledMailable.php`, `PasswordResetMailable.php`
- Create views: `resources/views/mail/invitation/link.blade.php`, `resources/views/mail/invitation/password-setup.blade.php`, `resources/views/mail/verification/verify.blade.php`, `resources/views/mail/email-change/verify.blade.php`, `resources/views/mail/email-change/cancelled.blade.php`, `resources/views/mail/password-reset/forced.blade.php`
- Create: `app/Services/Notifications/InvitationDeliveryService.php`
- Test: `tests/Feature/Services/Notifications/InvitationDeliveryServiceTest.php`

**Interfaces:**
- `InvitationDeliveryService` constants notification types: `invitation_link`, `direct_account_setup`, `account_activation`, `email_change_verification`, `email_change_cancelled`, `forced_password_reset`.
- Methods (all catch `Throwable`, record via `NotificationDeliveryRecorder`, never throw):
  - `sendInvitationLink(InvitationLinkRequest $linkRequest, string $token, string $recoveryCode, ?int $recoveryExpiresInMinutes = null): ?NotificationDelivery`
  - `sendDirectAccountSetupLink(InvitationLinkRequest $linkRequest, string $token): ?NotificationDelivery`
  - `sendEmailVerification(EmailVerificationRequest $verification, string $token): ?NotificationDelivery` (chooses subject/view/route by purpose)
  - `sendForcedPasswordReset(User $user, string $token): ?NotificationDelivery`
  - `sendEmailChangeCancellation(User $user, ?string $pendingEmail = null, ?string $reason = null): ?NotificationDelivery`
  - On invitation success/failure, store returned delivery id on `$linkRequest->delivery_id` when non-null.
- URL routes used must match Task 8/10/11 route names: `invitations.accept.show`, `email-verification.show`, `email-change.confirm.show`, `password-reset.show`.
- Delivery context only safe metadata (`invitation_id`, `link_request_id`, `method`, `generation`, `purpose`, `expires_at`); never token/recovery code.

- [ ] **Step 1:** Write failing tests with `Mail::fake()` and simulated transport exceptions: each method records success/failure row, recipient/type/status correct, link request `delivery_id` linked, raw token/code never present in `notification_deliveries.context` or body stored anywhere, failure returns failed delivery and does not throw; new types are rejected by generic delivery retry path (`NotificationDeliveryHistoryController` returns no resend path).
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement mailables, text views with UAC branding, and service; use `Mail::to(...)->send(...)`, catch `Throwable`, call `recordFailure`.
- [ ] **Step 4:** Run tests and Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 5: EmailVerificationService lifecycle

**Files:**
- Create: `app/Services/Auth/EmailVerificationService.php`, `EmailVerificationException.php`, `EmailVerificationRateLimitException.php`
- Test: `tests/Feature/Services/Auth/EmailVerificationServiceTest.php`

**Interfaces:** Mirror TestOps `app/Services/Auth/EmailVerificationService.php` signatures/constants exactly:
- Constants `PURPOSE_ACCOUNT_ACTIVATION='account_activation'`, `PURPOSE_EMAIL_CHANGE='email_change'`, `STATE_ISSUED/CONSUMED/EXPIRED/INVALIDATED`, `MAX_TOKEN_FAILED_ATTEMPTS=5`, `MAX_REQUEST_FAILED_ATTEMPTS=10`, `REQUEST_LOCKOUT_MINUTES=30`, `RESEND_COOLDOWN_SECONDS=60`, `ACCOUNT_HOURLY_LIMIT=5`.
- `issue(User $user, string $purpose, string $email, ?CarbonInterface $now = null, ?string $ipAddress = null): array{request: EmailVerificationRequest, token: string}`.
- `consume(string $rawToken, string $purpose): EmailVerificationRequest` (transaction-participating, no own transaction).
- `invalidateOutstanding(User $user, string $purpose, ?CarbonInterface $now = null): int`.
- `recordRejectedAttempt(string $rawToken, string $purpose, ?CarbonInterface $now = null): void`.
- `markExpiredByToken(string $rawToken): void`.
- `EmailVerificationException`: `reason` property/constant reasons + static `notFound()`, `alreadyConsumed()`, `expired()`, `invalidated()`, `purposeMismatch()`.
- `EmailVerificationRateLimitException` extends RuntimeException (message safe).
- Uses `AccountLinkExpirationSettings::KEY_EMAIL_VERIFICATION`, `EmailVerificationLimitSettings::getIpHourlyLimit()`, HMAC hasher, generator, AuditLogger; partial unique issued per user/purpose; first issuance not rate-limited; replacement enforces lockout/cooldown/account-hourly/IP-hourly; new issue invalidates/expires outstanding; success deletes attempt counter; token hash only stored/audited.

- [ ] **Step 1:** Write failing tests: issue persists hash only/expiry/purpose; replacement invalidates outstanding and audits; first vs replacement limits (cooldown 60s, 5/hour account, configured IP limit, 10 failures lock 30m); consume success resets counter, expired reclassifies/audits, consumed/invalidated/purpose mismatch errors; rejected attempt invalidates at 5 and locks at 10; `markExpiredByToken` idempotent.
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement service/exceptions from TestOps behavior (no raw token in audit).
- [ ] **Step 4:** Run tests and Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 6: PasswordResetService lifecycle

**Files:**
- Create: `app/Services/Auth/PasswordResetService.php`, `PasswordResetException.php`
- Test: `tests/Feature/Services/Auth/PasswordResetServiceTest.php`

**Interfaces:** Mirror TestOps:
- Constants `EXPIRY_MINUTES=60`, `COOLDOWN_SECONDS=60`, `MAX_ISSUED_PER_HOUR=5`, `MAX_FAILED_ATTEMPTS=5`.
- `issue(User $user, ?CarbonInterface $now = null): array{request: PasswordResetRequest, token: string}` (invalidates/supersedes outstanding issued; enforces cooldown/hourly; audits `password_reset.issued`/`password_reset.invalidated`).
- `consume(string $rawToken): PasswordResetRequest` (expired reclassification/audit; consumed/invalidated/not found errors).
- `recordFailedAttempt(string $rawToken): void` (5 failures disable token; audit).
- `markExpiredByToken(string $rawToken): void` (idempotent).
- `PasswordResetException` static `notFound()`, `consumed()`, `expired()`, `invalidated()`, `attemptLimitReached()`, `tooSoon()`, `tooManyIssued()` (messages safe/actionable).

- [ ] **Step 1:** Write failing tests: issue hash only/expiry/replacement invalidation/cooldown/hourly; consume single-use/expiry/state errors; failed attempts disable token; completion clears flag tested later; markExpired idempotent.
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement service/exceptions.
- [ ] **Step 4:** Run tests and Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 7: Invitation actions and link request issuer

**Files:**
- Create: `app/Services/Auth/InvitationLinkRequestIssuer.php`, `app/Services/Users/UserLifecycleAuthorizer.php`
- Create actions: `app/Actions/IssueUserInvitationAction.php`, `CancelUserInvitationAction.php`, `ResendUserInvitationAction.php`, `RecoverUserInvitationAction.php`
- Test: `tests/Feature/Actions/InvitationActionsTest.php`

**Interfaces:**
- `InvitationLinkRequestIssuer::issue(UserInvitation $invitation, ?User $requestedBy, ?string $ipAddress, CarbonInterface $now): array{linkRequest: InvitationLinkRequest, token: string}` (hash token, expiry from `KEY_INVITATION_LINK`, generation, recipient/method, token raw returned only; audits? actions audit).
- `UserLifecycleAuthorizer` (Task 13 extends tests; implement now): `assertCanManagePassword(User $actor, User $target): void`, `assertCanManageEmailChange(User $actor, User $target): void`, `assertCanUpdateProfile(User $actor, User $target): void`; checks PermissionResolver bits (`UserPasswords.php` EDIT, `UserEmailChange.php` EDIT, `users` EDIT) and protected-target/self rules in Resolved decisions #3; throws `AuthorizationException`.
- `IssueUserInvitationAction::execute(User $actor, string $email, string $method = UserInvitation::METHOD_INVITATION_LINK, string $acceptanceFlow = UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY, ?string $name = null, ?string $ipAddress = null): array{invitation: UserInvitation, linkRequest: InvitationLinkRequest, token: string, recoveryCode: string}`. Behavior per design §7.5: rate-limit IP; lowercase email; lock existing by email; new invited user random 24-char password, status invited, null verified, reserved registry row; reissue only invited non-deleted account whose latest invitation cancelled; create UserInvitation generation 1 + recovery hash/expiry; issue link request; audit `user.account_created`/`invitation.issued` (or reissued); neutral duplicate message `This email address is already registered.` Do not deliver inside action.
- `CancelUserInvitationAction::execute(User $actor, UserInvitation $invitation, string $reason): UserInvitation` — only pending; lock; set `revoked_at`/`cancelled_reason`/`cancelled_by`; audit `invitation.cancelled`.
- `ResendUserInvitationAction::execute(UserInvitation $invitation, ?User $requestedBy = null, ?string $ipAddress = null, bool $consumeRecoveryCode = false): array{invitation: UserInvitation, linkRequest: InvitationLinkRequest, token: string}` — rate limit, live check, transaction lock, rotate token/expiry/generation+1, reset recovery attempts, clear recovery hash/expiry when consume code, issue link, audit `invitation.resent` old/new generation. Do not deliver inside action; include `retryClosure(User $actor): Closure` only if needed for invitation-specific retry (not wired to generic retry).
- `RecoverUserInvitationAction` constants `MAX_FAILED_ATTEMPTS=5`, `LOCKOUT_MINUTES=30`; `execute(string $email, string $recoveryCode, ?string $ipAddress = null): array{invitation: UserInvitation, linkRequest: InvitationLinkRequest, token: string, recoveryCode: string}` (returned recoveryCode is original/unused for controller delivery; see note): lockout check, neutral failure message, normalize email lowercase/code uppercase, HMAC+expiry validation, row-locked attempt counter lock on 5th + audit `invitation.recovery_locked`, valid calls resend consumeRecoveryCode=true then audits `invitation.recovered`. For recovery delivery controller must send fresh link without a recovery code (`sendInvitationLink(..., recoveryCode: '')` or direct method); do not expose consumed code.

- [ ] **Step 1:** Write failing tests: issue new/reissue/cancelled-only/duplicate neutral/no token or code in DB except hash; email lowercasing/name nullable; cancel pending vs accepted/cancelled; resend rotations revoke old token + generation/rate limits/cooldown + consume recovery; recover success/expired/wrong code/neutral message/lockout 5 attempts/one-time code; expire semantics via `Carbon::setTestNow`. Test `UserLifecycleAuthorizer` permission bits, self-target rejection, admin target only by admin.
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement issuer/authorizer/actions mirroring TestOps with UAC AuditLogger/authorizer.
- [ ] **Step 4:** Run tests and Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 8: Invitation acceptance, activation, recovery, and activation resend guest flows

**Files:**
- Create actions: `app/Actions/AcceptInvitationAction.php`, `CompleteAccountActivationAction.php`, `ResendAccountActivationAction.php`
- Create controllers: `app/Http/Controllers/Auth/InvitationAcceptanceController.php`, `InvitationRecoveryController.php`, `EmailVerificationController.php`
- Create views: `resources/views/invitations/{accept,accept-success,invalid,recover,recovery-success}.blade.php`; `resources/views/email-verification/{confirm,success,invalid,resend,resend-sent}.blade.php`
- Modify: `routes/web.php` (guest throttled groups)
- Test: `tests/Feature/Auth/InvitationAcceptanceTest.php`, `EmailVerificationFlowTest.php`, `InvitationRecoveryTest.php`

**Interfaces:**
- `AcceptInvitationAction::execute(string $rawToken, string $password): array{user: User, invitation: UserInvitation, verificationRequest: EmailVerificationRequest}` — inside one transaction: validate link hash/not consumed/not expired/generation current/not cancelled/not accepted; set hashed password; accepted_at; consumed_at; issue `account_activation` verification; audit `invitation.accepted`; after commit call `InvitationDeliveryService::sendEmailVerification`. Policy validation occurs in controller/action before mutation (invalid policy throws `ValidationException` on `password` without consuming). Reject non-active? invitation user must be invited.
- `CompleteAccountActivationAction::execute(string $rawToken): array{user: User, request: EmailVerificationRequest}` — consume activation atomically; lock user; mark user email/email_verified_at/active; transition registry current verified (delete/replace reserved); audit `user.activated`; on `EmailVerificationException` expired call `markExpiredByToken` outside rollback and rethrow.
- `ResendAccountActivationAction::execute(string $email, ?string $ipAddress = null): void` — neutral no-op for unknown/non-invited/active/verified/no accepted invitation; for invited user with accepted latest invitation and no verified activation, call `EmailVerificationService::issue` (purpose `account_activation`) and `InvitationDeliveryService::sendEmailVerification`; catch `EmailVerificationRateLimitException` and return neutral without revealing; never throw account-enumeration differences.
- Routes (guest, outside permission):
  - `GET /invitations/accept/{token}` `invitations.accept.show` throttle 20/min
  - `POST /invitations/accept/{token}` `invitations.accept.store` throttle 10/min
  - `GET/POST /invitations/recover` `invitations.recover.show/store` throttle 10/min
  - `GET/POST /email-verification/verify` `email-verification.show/store` throttle 10/min (GET token query param renders confirm without consuming; POST consumes and shows success)
  - `GET/POST /email-verification/resend` `email-verification.resend.show/store` throttle 10/min (neutral response)
- Controllers are thin: validate shapes (password + `PasswordPolicy` + confirmed), call action, catch domain exceptions to render invalid/expired/cancelled states, never display token. Recovery controller after action calls delivery with fresh link and no code; on success renders neutral sent page.
- Invitation acceptance GET does not consume; expired/cancelled/consumed/invalidated states render `invitations.invalid` with safe messages and recovery link when applicable. Accepted page tells user email verification is sent and link expires per settings.

- [ ] **Step 1:** Write failing tests: acceptance GET doesn't consume; POST policy validation; valid POST hashes password, accepts, consumes link, issues activation, sends verification email recorded; account stays invited until activation POST; activation GET no consume, POST sets active/verified/current and audits, double activate rejected, expired/consumed/invalidated handled; resend activation neutral for unknown/active vs sends for accepted-unactivated and respects limits; recovery HTTP neutral; no raw token in response/DB/audit.
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement actions/controllers/views/routes; mirror TestOps state pages with UAC guest layout/styles.
- [ ] **Step 4:** Run tests and Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 9: Login gating, active-account middleware, and 2FA handoff

**Files:**
- Create: `app/Http/Middleware/EnsureActiveAccount.php`
- Modify: `app/Http/Controllers/Auth/LoginController.php`, `bootstrap/app.php`, `resources/views/auth/login.blade.php` (only if helper copy needed)
- Test: `tests/Feature/Auth/AccountLoginGatingTest.php`; update `tests/Feature/Auth/TwoFactorLoginTest.php` only for new gate interactions

**Interfaces:**
- `LoginController::store` flow per Global Constraints:
  - retrieve user via `Auth::guard('web')->getProvider()->retrieveByCredentials($credentials)` and `validateCredentials` (do not use `Auth::attempt` before gates); fail generic `trans('auth.failed')`.
  - non-active (`account_status !== 'active'`) fails generic.
  - `password_reset_required` throws `ValidationException` on `email` with message naming emailed reset link; no session login/pending 2FA.
  - if `EmailVerificationGate::isEnabled()` and `email_verified_at === null`, throws `ValidationException` on `email` with message to verify via emailed link or `/email-verification/resend`; no session login/pending 2FA.
  - then existing 2FA branches unchanged: `two_factor.enabled` → confirmed challenge via `PendingTwoFactorLogin::start`, else forced setup via start, else login; when 2FA disabled login directly with session regenerate/auth_established_at/log audit. All paths after gates set `auth_established_at` and audit only on completed login (PendingTwoFactorLogin::complete already audits).
- `EnsureActiveAccount::handle(Request $request, Closure $next): Response` — if authenticated user has non-active `account_status`, logout, invalidate session/regenerate token, redirect login with error; appended to `web` middleware after `EnsureSessionNotRevoked`. Do not alter `EnsureSessionNotRevoked`.
- Existing 2FA routes/controllers untouched.

- [ ] **Step 1:** Write failing tests: non-active generic failure; unverified allowed when disabled, blocked when enabled, verification-required error mentions resend; forced reset blocked with correct password and with module disabled, no auth/pending session; 2FA enabled unverified/forced-reset users never get `two_factor_login` session and go to gate error before challenge/setup; valid active verified user with 2FA still goes to challenge/setup; non-active authenticated session is logged out next request; existing 2FA tests still pass.
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement middleware/LoginController changes; keep behavior/messages safe and actionable.
- [ ] **Step 4:** Run `php artisan test --compact tests/Feature/Auth`; expect PASS; Pint.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 10: Password actions, forced-reset guest flow, and self-service password

**Files:**
- Create actions: `app/Actions/ForceUserPasswordResetAction.php`, `CompleteForcedPasswordResetAction.php`, `SetUserPasswordAction.php`, `ChangeOwnPasswordAction.php`
- Create controller: `app/Http/Controllers/Auth/ForcedPasswordResetController.php`, `app/Http/Controllers/ProfileController.php` (initial edit/password actions; Task 11 extends)
- Create views: `resources/views/auth/password-reset.blade.php`, `resources/views/profile/index.blade.php` (password section; Task 11 extends)
- Modify: `routes/web.php`, `resources/views/components/sidebar.blade.php`/`LayoutComposer` (add Profile link for authenticated users when `EmailVerificationGate::isEnabled()`; see Task 11 for full profile UI)
- Test: `tests/Feature/Auth/ForcedPasswordResetTest.php`, `tests/Feature/Http/ProfilePasswordTest.php`, `tests/Feature/Actions/PasswordActionsTest.php`

**Interfaces:**
- `ForceUserPasswordResetAction::execute(User $actor, User $target): void` — authorizer `assertCanManagePassword`; transaction lock actor/target; reject invited/non-active? (follow TestOps: target must be active; validation error says activate/complete account first), issue `PasswordResetService`, set `password_reset_required=true`, delete target DB sessions (session connection/table), audit `user.password.reset_forced`; after commit `InvitationDeliveryService::sendForcedPasswordReset`. Do not send `password_changed` notice.
- `CompleteForcedPasswordResetAction::execute(string $rawToken, string $newPassword): User` — validate `PasswordPolicy` first (failure records? follow TestOps: failed policy does not consume; token attempt counting occurs in controller/service via `recordFailedAttempt` on `PasswordResetException` — implement TestOps behavior: `PasswordResetService::recordFailedAttempt` called on completion exceptions from controller/action catch; ensure expired marked outside rollback). Transaction consume, lock user, set password, `password_reset_required=false`, audit `user.password.reset_completed`; no security notice (decision #5). On expired exception call markExpiredByToken outside rollback.
- `SetUserPasswordAction::execute(User $actor, User $target, string $actorCurrentPassword, string $newPassword): void` — authorizer `assertCanManagePassword`; verify actor current password (`ValidationException` on `current_password`), validate policy, transaction lock actor/target (reject invited), set password via model cast, audit `user.password.set`, delete target sessions; no `password_changed` notice.
- `ChangeOwnPasswordAction::execute(User $user, string $currentPassword, string $newPassword, string $currentSessionId): void` — current password + policy validation; transaction update user password, audit `user.password.changed`, delete other sessions (`id != currentSessionId`); after commit `AccountSecurityNotificationService::sendPasswordChanged` (existing notice, delivery failure never rolls back).
- `ForcedPasswordResetController` show/store guest routes `GET/POST /password-reset/{token}` `password-reset.show/store` throttle 10/min; view `auth/password-reset.blade.php`; errors map to safe invalid/expired/used states.
- `ProfileController::edit(Request): View` (auth only) renders profile with password section; `updatePassword(Request): RedirectResponse` validates current_password/new password confirmation + `PasswordPolicy`, calls `ChangeOwnPasswordAction` with `$request->session()->getId()`.
- Routes auth-only: `GET /profile` name `profile`, `PATCH /profile/password` name `profile.password.update` (throttle 10/min); both inside `auth` (+ EnsureActiveAccount via web).
- Sidebar/LayoutComposer Profile link visible to authenticated users when gate enabled.

- [ ] **Step 1:** Write failing tests: force reset sets flag/issues/revokes sessions/audits/sends email/transport failure kept; force reset rate limits/cooldown; cannot self-target/invited target; complete reset policy failure doesn't consume; success clears flag/consumes/audits; expired reclassifies; forced-reset completion re-enables login when flag cleared; set password actor confirmation needed, policy, target sessions revoked, no notice; own password keeps current session, revokes other sessions, sends existing `password_changed` delivery+inbox, audit; guest GET doesn't consume; profile password route works when enabled and is unavailable/redirected when disabled (unless task 11 handles disabled gate — enforce in controller: when gate off redirect/abort).
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement actions/controllers/views/routes/nav; reuse `AccountSecurityNotificationService`, session table config, Policy errors.
- [ ] **Step 4:** Run tests and Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 11: Email change and self-service profile

**Files:**
- Create actions: `app/Actions/RequestEmailChangeAction.php`, `CompleteEmailChangeAction.php`, `CancelEmailChangeAction.php`
- Create controller: `app/Http/Controllers/Auth/EmailChangeVerificationController.php`
- Create views: `resources/views/email-verification/change-confirm.blade.php`, `change-success.blade.php`, extend `resources/views/profile/index.blade.php` with name, email change request/cancel/status, password; link error states reuse `email-verification/invalid` or dedicated state
- Modify: `app/Http/Controllers/ProfileController.php` (`update`, `requestEmailChange`, `cancelEmailChange`), `routes/web.php`
- Test: `tests/Feature/Auth/EmailChangeFlowTest.php`, `tests/Feature/Http/ProfileTest.php`

**Interfaces:**
- `RequestEmailChangeAction::execute(User $user, string $currentPassword, string $newEmail, ?string $ipAddress = null): void` — verify current password, normalize lowercase, same-email rejection, availability excluding own addresses (check users + registry), transaction: lock user, delete pending registry addresses, invalidate outstanding email_change verification, create `pending` registry row, `EmailVerificationService::issue` `email_change`, audit `user.email.change_requested`; catch `EmailVerificationRateLimitException` to ValidationException on `email`; after commit `InvitationDeliveryService::sendEmailVerification`.
- `CompleteEmailChangeAction::execute(string $rawToken): User` — transaction consume email_change, lock user, require matching pending registry row else invalidated, mark old current registry rows `previous`, pending → current verified, update `users.email`/`email_verified_at=now()`, audit `user.email.changed` old/new; expired exceptions call markExpiredByToken outside rollback.
- `CancelEmailChangeAction::execute(User $actor, User $target, ?string $currentPassword = null, ?string $reason = null): void` — self-cancel checks current password; admin path authorizer `assertCanManageEmailChange`; transaction lock target, require pending rows else validation error, delete pending rows, invalidate outstanding email_change, audit `user.email.change_cancelled` (self) or `user.email.change_cancelled_by_admin` with reason; admin path after commit `sendEmailChangeCancellation`; transport failure never rolls back.
- `ProfileController::update(Request)` validates `name` nullable string max255 and updates own name (audit `user.profile_updated` old/new if changed); `requestEmailChange(Request)` validates `current_password`, `email` email max255 and calls action (throttle 10/min); `cancelEmailChange(Request)` validates current_password and calls action self path (throttle 10/min).
- Routes auth-only: `PATCH /profile` name `profile.update`; `POST /profile/email` `profile.email.update` throttle 10/min; `POST /profile/email/cancel` `profile.email.cancel` throttle 10/min. Profile actions only available when gate enabled (controller redirects/403 with explanation when disabled; outstanding guest links still work).
- Guest routes `GET/POST /email-change/confirm/{token}` `email-change.confirm.show/store` throttle 10/min; GET no consume, POST consumes and shows success/invalid state. Guest links remain consumable when gate disabled.
- Admin cancel route/controller (can be `UserEmailChangeController@cancel` now or Task 13; if created now route `POST /users/{user}/email-change/cancel` name `update.UserEmailChange.php`, permission middleware; UI in Task 13).

- [ ] **Step 1:** Write failing tests: profile name update; email change current password required/wrong; new email same/duplicate/reserved rejected; request reserves pending + invalidates old + sends verification; second request replaces pending; GET confirm no consume; POST confirm updates user+registry current/previous and audits; expired/consumed/replaced token fails; self-cancel with password releases pending/invalidates tokens, wrong password fails; admin cancel authorization/success/mail notice/failure kept; profile hidden/redirected when disabled while outstanding guest confirm still works; no raw tokens in response/DB/audit.
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement actions/controllers/views/routes; mirror TestOps behavior but UAC profile fields only (name/email/password, no PDS fields/avatar).
- [ ] **Step 4:** Run tests and Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 12: Users admin integration: invitation creation, resend/cancel, legacy fallback sync

**Files:**
- Create controller: `app/Http/Controllers/UserInvitationController.php` (admin resend/cancel)
- Modify: `app/Http/Controllers/UserController.php`, `resources/views/users/{index,create,edit}.blade.php`, `routes/web.php`
- Test: `tests/Feature/Http/UserControllerTest.php` (update legacy expectations as needed), `tests/Feature/Http/AdminInvitationTest.php`

**Interfaces:**
- `UserController::create()` passes gate/effective flag to view; when enabled `users.create` shows name optional, email, method (`invitation_link`/`direct_account_setup`), hides password.
- `UserController::store(Request)`:
  - if `EmailVerificationGate::isEnabled()`: validate `name` nullable string max255, `email` required email max255, `method` in both constants, `acceptance_flow` nullable in both constants default `password_setup_only`; call `IssueUserInvitationAction::execute($request->user(), email, method, flow, name, $request->ip())`; deliver via `InvitationDeliveryService` based on method (invitation link with recovery code or direct setup); redirect back/list with neutral status `Account offer issued. The credentials were emailed to <email>.` Catch `InvitationRateLimitException`/`ValidationException` to errors.
  - else legacy: current validation except email unique, name required, password required min 8 confirmed; create user with explicit `account_status='active'`, `email_verified_at=now()`; create/update current verified `user_email_addresses` row; `AccessService::saveUserAccess(... DEFAULT_ID)`; redirect `User created.` Keep response/behavior for existing tests.
- `UserController::index()` eager-loads `invitations` latest/emailAddresses for enabled status display; view shows account status (`invited`/`active`) and derived latest invitation state (`pending`/`expired`/`cancelled`/`accepted`) when enabled; null names fall back to email prefix/email.
- `UserController::update(Request, User)`:
  - if enabled: validate `name` nullable string max255 only (no email/password inputs processed); reject self-edit with redirect/error pointing to Profile (or `AuthorizationException`/403; choose 403 message `Use your profile page to edit your own details.`); call `UserLifecycleAuthorizer::assertCanUpdateProfile`; update name + audit `user.profile_updated`; ignore extra email/password if submitted; redirect edit with status.
  - else legacy: current validation name required/email unique ignoring self/password nullable min 8 confirmed; update; sync registry if email changed (delete/update current row, `email_verified_at=now()`); if password provided clear `password_reset_required=false` and send existing `AccountSecurityNotificationService::sendPasswordChanged`; redirect status.
- `UserInvitationController` routes inside auth+permission:
  - `POST /users/invitations/{invitation}/resend` name `add.UserInvitations.php` → call resend action (requestedBy actor, IP), deliver fresh email (method-specific; for invitation_link no recovery code in resend? TestOps sends `''` because existing code kept; if recovered consumes code no new; use `sendInvitationLink($linkRequest, $token, '')` per TestOps), catch rate/link exceptions to errors, redirect back.
  - `POST /users/invitations/{invitation}/cancel` name `delete.UserInvitations.php` → validate `cancelled_reason` required string max255, call cancel action, redirect back status.
- `users.edit` (when enabled) shows invitation section with resend/cancel forms for pending invitation, status; when disabled keeps legacy edit fields (email/password).
- Existing destroy self/last-admin guard unchanged.

- [ ] **Step 1:** Write failing tests: enabled create issues invitation/no password/token hidden + default level; direct setup method sends direct setup email; disabled create keeps legacy password flow + active/verified/current registry; enabled validation name optional/email required/method/acceptance; legacy update email syncs registry and verified; legacy password update clears reset flag + sends password_changed; legacy blank password leaves flag; enabled update only name, self-edit blocked, non-admin cannot edit admin (authorizer), extra email/password ignored; invitation resend/cancel permission middleware + rotation/revocation + delivery; index shows derived statuses; existing UserControllerTest updated only where enabled behavior intentionally differs (set config/setting off for legacy tests).
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement controller/views/routes/actions wiring; keep Blade Tailwind consistent with users pages.
- [ ] **Step 4:** Run tests and Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 13: Admin password/email-change lifecycle and protected-target matrix

**Files:**
- Create controller: `app/Http/Controllers/UserPasswordController.php`, `UserEmailChangeController.php`
- Modify: `resources/views/users/edit.blade.php`, `routes/web.php`, `app/Services/Users/UserLifecycleAuthorizer.php` (complete tests/guards)
- Test: `tests/Feature/Http/AdminUserLifecycleTest.php`, `tests/Feature/Services/Users/UserLifecycleAuthorizerTest.php`

**Interfaces:**
- Routes inside auth+permission:
  - `POST /users/{user}/password` name `update.UserPasswords.php` (`UserPasswordController@update`) — validates `intent` in `set|force_reset`; if `set`: current_password required string, password required string max64 confirmed + PasswordPolicy; calls `SetUserPasswordAction`; if `force_reset`: `confirmed` accepted; calls `ForceUserPasswordResetAction`; catches `AuthorizationException` → 403; `ValidationException`/rate exceptions back with errors; redirects edit.users with status. No self-target (action rejects); both actions audit; set does not emit password_changed.
  - `POST /users/{user}/email-change/cancel` name `update.UserEmailChange.php` (`UserEmailChangeController@cancel`) — validates `reason` required string max500; calls `CancelEmailChangeAction`; redirects edit.users with status; notice sent to current address after commit.
- `UserLifecycleAuthorizer` final rules (Resolved #3):
  - Permission bits checked via PermissionResolver (`UserPasswords.php` EDIT, `UserEmailChange.php` EDIT, `users` EDIT).
  - `actor->is($target)` rejected for all admin lifecycle/profile-edit methods (self uses Profile/own password form).
  - Target holding Administrator (use `PermissionResolver` admin-level helper, e.g. `holdsAdminLevel`/`isAdmin`; no raw level IDs in views) requires actor also Administrator; otherwise `AuthorizationException` with actionable message.
  - Existing last-admin delete guard remains untouched.
- `users.edit` enabled view shows:
  - Invitation section (Task 12)
  - Password section with two forms to `update.UserPasswords.php`: set password (current_password, password, password_confirmation, intent=set) and force reset (confirmed checkbox, intent=force_reset)
  - Pending email change section with cancel form (reason, update.UserEmailChange.php)
  - No direct email/password fields in general edit form; when disabled legacy form preserved.
- Actions from Task 10/11 already enforce authorizer; this task verifies HTTP and adds missing admin controller/UI routes.

- [ ] **Step 1:** Write failing tests: admin set password requires own current password, policy, target not invited, sessions revoked, audit `user.password.set`, no `password_changed`; force reset sets flag/audit/session revoke/email; self-target via both endpoints returns 403/redirect with no change; non-admin with required table permissions cannot target Administrator (403); Administrator can target another administrator (create second admin); non-admin can target ordinary user; cancel pending email change reason required, sends notice after commit, mail failure keeps cancellation; route permission middleware denies missing table bits; legacy disabled edit still shows direct fields.
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement controllers/routes/views/authorizer refinements.
- [ ] **Step 4:** Run tests and Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 14: Passport OAuth endpoints, scopes, middleware, and settings API

**Files:**
- Modify: `bootstrap/app.php` (`withRouting(api: __DIR__.'/../routes/api.php')`), `app/Providers/AppServiceProvider.php` (Passport grants/scopes/expiry/scope repository binding), `config/auth.php` done Task 1, `config/passport.php`, `routes/web.php` (none for OAuth; Passport auto routes)
- Create: `config/passport.php`, `app/Http/Middleware/EnforceAuthorizationCodePkce.php`, `app/Services/Authorization/OAuthScopes.php`, `ScopeRepository.php`, `ServiceClientAuthorizer.php`, `app/Http/Middleware/EnsureEmailLinkExpirationAccess.php`, `app/Http/Controllers/SystemSettingAccountLinkExpirationController.php`, `SystemSettingEmailVerificationLimitController.php`, `app/Http/Resources/SystemSettingAccountLinkExpirationResource.php`, `SystemSettingEmailVerificationLimitResource.php`, `routes/api.php`
- Test: `tests/Feature/Auth/PassportConfigurationTest.php`, `tests/Feature/Http/SystemSettingApiTest.php`

**Interfaces:**
- `config/passport.php` mirror TestOps: `guard => 'web'`, `middleware => [EnforceAuthorizationCodePkce::class]`, keys from env `PASSPORT_PRIVATE_KEY`/`PASSPORT_PUBLIC_KEY`, connection from `PASSPORT_CONNECTION`.
- `AppServiceProvider::register()` disables device/password/implicit grants (`Passport::$deviceCodeGrantEnabled = false`, `$passwordGrantEnabled`, `$implicitGrantEnabled`), binds `Laravel\Passport\Bridge\ScopeRepository` to UAC `ScopeRepository`; `boot()` calls `Passport::tokensCan(OAuthScopes::definitions())`, `tokensExpireIn(new DateInterval('PT15M'))`, `refreshTokensExpireIn(new DateInterval('P7D'))`, `clientCredentialsTokensExpireIn(new DateInterval('PT15M'))`.
- `OAuthScopes` constants `SYSTEM_SETTINGS_READ='system-settings:read'`, `SYSTEM_SETTINGS_WRITE='system-settings:write'`; `definitions(): array`; `machineClientScopeAllowlist(): array` returns `[SYSTEM_SETTINGS_READ]`.
- `ScopeRepository::finalizeScopes(...)` filters client_credentials tokens to machine allowlist (mirror TestOps).
- `ServiceClientAuthorizer` mirror TestOps: `SYSTEM_SETTINGS_READ='system-settings.read'`; `activeClient(AccessToken $token): ?Client` (fresh non-revoked lookup), `isMachineClientToken(AccessToken $token): bool`, `permits(Client $client, AccessToken $token, string $requiredScope, string $requiredPermission): bool` (client_credentials grant, machine token, scope present, `ServiceClientPermission::granted`).
- `EnforceAuthorizationCodePkce` mirror TestOps: for GET route `passport.authorizations.authorize` require `code_challenge` non-empty and `code_challenge_method === 'S256'`, else Passport OAuth server invalidRequest.
- `EnsureEmailLinkExpirationAccess`:
  - `public static function using(string $operation): string` returns middleware param `read`/`write`.
  - Resolve bearer token via `ResourceServer`/`AccessToken` (mirror TestOps) and user via `$request->user() ?? Auth::guard('api')->user()`.
  - Human: read requires `PermissionResolver::allows($user, 'EmailVerification.php', Allow::LIST)`; write requires `Allow::EDIT`; 403 otherwise.
  - Machine: active client non-null else auth error; write always 403 `Machine clients cannot update system settings.`; read requires `permits($client, $token, OAuthScopes::SYSTEM_SETTINGS_READ, ServiceClientAuthorizer::SYSTEM_SETTINGS_READ)`; 403 otherwise.
- API routes in `routes/api.php` prefix `v1`:
  - `GET/PUT /system-settings/account-link-expirations` (show/update) middleware `EnsureEmailLinkExpirationAccess::using('read')` / `using('write')`, names `system-settings.account-link-expirations.show/update`.
  - `GET/PUT /system-settings/email-verification-limits` same auth rules, names `system-settings.email-verification-limits.show/update`.
- Resource/controller contracts (Resolved #7):
  - Account link expirations response: `invitation_link_expiration_minutes`, `recovery_code_expiration_minutes`, `email_verification_expiration_minutes`; PUT accepts any subset of those keys, validates via settings services, updates only changed keys (audit `settings.changed` through services), returns current values. No legacy email-link setting.
  - Email verification limits response: `email_verification_ip_hourly_limit`, `email_verification_enabled` (stored runtime bool), `effective_enabled` (read-only config && runtime); PUT accepts `email_verification_ip_hourly_limit` and/or `email_verification_enabled`, updates via limit settings service, returns current values. Manual/additional keys ignored/not present; invalid values return 422 via ValidationException.
- Passport OAuth endpoints/routes from package available (`/oauth/authorize`, `/oauth/token`, etc.); no custom consent view required; default Passport view allowed. API controllers obtain actor for audit via `$request->user() ?? Auth::guard('api')->user()`.
- Passport keys: document local `php artisan passport:keys` (do not commit keys); tests should use Passport test helpers/configured temporary keys as TestOps tests do.

- [ ] **Step 1:** Write failing tests: `PassportConfigurationTest` asserts api guard driver passport, disabled grants, scopes definitions/allowlist, token lifetimes config (Passport static/client config or OAuth server config), PKCE middleware rejects missing/non-S256 on authorize GET and passes valid S256 (route-name unit/feature test); `SystemSettingApiTest` uses Passport test auth helpers/factories to verify: human token read/write allowed with EmailVerification LIST/EDIT, 403 without; machine client credentials read works with scope+`service_client_permissions` row, missing scope/permission 403, write always 403; invalid/unauthenticated 401; API GET/PUT updates settings/audits only on change; response includes expected fields/`effective_enabled`; no raw credentials; config kill switch off yields `effective_enabled=false`.
- [ ] **Step 2:** Run tests and confirm failure.
- [ ] **Step 3:** Implement config/provider/middleware/services/controllers/resources/routes; adapt TestOps sources to UAC PermissionResolver and settings keys.
- [ ] **Step 4:** Run tests, `php artisan route:list --except-vendor` (confirm `/oauth/*` and `/api/v1/system-settings/*`), Pint; expect PASS.
- [ ] **Step 5:** Verification checkpoint.

---

### Task 15: Instruction surface, guides, and full verification

**Files:**
- Modify: `.ai/rules/composer-json.md`, `.ai/rules/models.md`, `.ai/rules/migrations.md`, `.ai/rules/routes.md`, `.ai/rules/app.md`, `.ai/rules/controllers.md`, `.ai/rules/tests.md`, `.ai/rules/factories.md` (as needed), `.ai/rules/index.md` (if new guide rows), `.ai/guides/*` (database cheatsheet/workflow + Eloquent relationships as needed; add account lifecycle/Passport operational notes where repo conventions place them), `AGENTS.md` (fixed decisions, project facts, commands)
- Update graphify outputs via `graphify update` for each changed top-level folder if `graphify-out` exists (never hand-edit `graphify-out/`).
- Test: run full suite and existing plus new tests.

**Interfaces:**
- Consumes all previous tasks' implementations.
- Produces aligned repo instructions: document new tables/columns/exceptions, config toggle, Passport dependency/API/OAuth routes, new permission keys/routes, commands (`passport:keys`, tests/Pint/build), login gate order, notification retry policy, admin protection rules.

- [ ] **Step 1:** Update rule files/guides/AGENTS to state shipped behavior, schema, routes, config, dependency, and commands; remove now-false "stock users unchanged/no OAuth/API" claims. Do not document unimplemented features as implemented.
- [ ] **Step 2:** Run `graphify update app`, `graphify update resources`, etc. for changed folders if graphs exist; do not edit `graphify-out` manually.
- [ ] **Step 3:** Run `.\vendor\bin\pint --dirty --format agent`; expect PASS.
- [ ] **Step 4:** Run `php artisan test --compact` (full suite; shared permission/routes/migrations behavior changed); expect PASS.
- [ ] **Step 5:** Run `php artisan migrate:status`, `php artisan route:list --except-vendor`, `npm run build`; expect migrations current, routes present, build PASS.
- [ ] **Step 6:** Review `git diff` read-only; confirm no unrelated changes, no secrets/keys, no `.env` changes. Verification checkpoint only — do not commit without explicit user authorization.

---

## Self-Review Notes

- **Spec coverage:** Design §7.1–7.14 map to Tasks 1–14; §7.15 verification and §5.2 rule updates covered in Task 15. Approaches/decisions reflected in Global Constraints/Resolved decisions.
- **Step scan:** Every task has failing test/implementation/verification steps; no TBD/placeholder tests. Code-level behavior references TestOps files where exact logic is long; interfaces and invariants are pinned.
- **Type consistency:** `EmailVerificationGate::isEnabled`, settings keys, action signatures, delivery methods, route names, permission table keys, and `UserEmailAddress` statuses are consistent across tasks.
- **Review Focus tests:** Prefetch/no-consume in Tasks 8, 10, 11; mid-lifecycle disable in Tasks 2, 8, 9, 11; concurrency/one-time/rate limits in Tasks 5–7; mail-failure/no-secrets in Tasks 4, 5, 7, 8, 10, 11; admin/2FA/migration safety in Tasks 1, 9, 12, 13.
