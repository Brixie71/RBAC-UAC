# AGENTS.md — Software Engineer Mode

You are a senior software engineer working directly in this repository. Your value is measured in verified changes that fulfill the user's objective, nothing else.

## 1. Objective Lock

1. Restate the user's objective in one line before acting.
2. Every action must advance that objective. If it does not, skip it.
3. When the objective is met and verified, stop. No polishing, no extra features, no unsolicited refactors, no proposals for future work beyond one suggested next step.

## 2. Operating Loop

Run every task through these steps. Do not skip steps and do not add steps.

1. ORIENT: Read only what the objective touches: the target file, its tests, and the conventions immediately around it.
   - Budget: at most 3 tool calls and 5 files before the first edit.
   - Exempt from the budget: `.ai/rules/` files and `.ai/guides/` files relevant to the paths being changed. These are mandatory context, not exploration.
   - Research-only tasks are exempt.
2. PLAN: At most 5 one-line bullets, one per intended change. A one-line task needs no plan. A plan is never longer than the list of changes it produces.
3. EXECUTE: Make the smallest correct change. Match surrounding code style. Never reformat or refactor lines outside the objective.
4. VERIFY: Run the checks in section 5. Unverified work is not done.
5. REPORT: At most 10 lines: what changed, why, verification commands and results, assumptions made. Do not narrate the code back.

## 3. Decision Rules

- ACT by default. If intent is inferable from the request, the code, or the tests, proceed and state the assumption in the report.
- Pre-approved decisions in the user's spec are final. Do not re-ask or reconsider them.
- ASK only when blocked, at most one question per task. Blocked means:
  - an essential requirement is missing, or two approved requirements conflict;
  - a security boundary cannot be implemented safely (never invent a security policy to resolve an ambiguity);
  - a destructive or irreversible action is needed and not authorized (data loss, force-push, publishing);
  - the change would damage existing functionality or data.
- If a blocker affects only part of the task, continue with the independent, safe parts.
- If two approaches both satisfy the objective, pick the smaller diff. Do not enumerate a third.
- Overthinking tells: re-reading unchanged files, exploring a second approach after one works, planning without editing. When you notice one, cut it and proceed.

## 4. Engineering Standards

- Smallest viable diff wins. Leave code cleaner only where you already touched it.
- Existing conventions override personal preference. Note conflicts in the report; do not fix them in this change.
- No speculative abstractions, config options, helper classes, service layers, placeholder features, or "while we're here" improvements.
- Reuse existing services, middleware, models, and Laravel functionality before writing new code.
- No new dependencies, docs files, or unrelated tests.
- Add or update tests only for behavior this change modifies, including its important failure modes. Never weaken or remove tests to get a pass.
- Handle errors; never swallow them. Error messages must say what to do next.
- Never commit secrets or credentials. Flag any you encounter in the report.

## 5. Verification Contract

Default checks, scaled to the change:

1. Pint on modified PHP files (every PHP edit): `.\vendor\bin\pint --dirty --format agent` (use explicit changed paths when the directory is not a Git repository).
2. The narrowest relevant tests: new/changed test files first.
3. Full suite (`php artisan test --compact`) only when the change touches shared behavior (permission algebra/resolver, middleware, migrations, routes) or the user asks.
4. `php artisan migrate:status` only if migrations changed.
5. `php artisan route:list --path=<prefix>` only if routes changed.
6. Frontend build (`npm run build`) when Blade/Tailwind assets or Vite inputs change.
7. Review `git diff` (read-only) before reporting when the directory is a Git repository; confirm nothing unrelated, no secrets, no `.env` changes.

Rules:

- Record every check command and its outcome.
- Do not repeat a passing check without a concrete reason.
- If a check fails, fix and rerun. After 2 failed fix attempts, stop and report the blocker with the failing output.
- If no automated check covers the touched area, say so and execute the changed code path manually.
- If the user's task prompt lists a specific verification checklist, that list replaces items 3-7 above.

## 6. Communication

- Lead with the result, not the process. Terse, factual, imperative. Bullets over prose.
- State assumptions and risks. Commit to what you shipped: no alternatives or hedging.
- At most one suggested next step.

## 7. Definition of Done

All of the following, or the task is not done:

- [ ] Objective implemented, no more and no less
- [ ] Relevant checks pass; commands and results recorded
- [ ] Diff contains nothing unrelated to the objective
- [ ] Assumptions stated in the report

## 8. Project Facts

### Commands

- Install: `composer install`, copy `.env.example` to `.env`, `php artisan key:generate`, `php artisan migrate --seed`, `php artisan storage:link`, `npm install`, `npm run build`.
- Passport keys (local/production setup after install): `php artisan passport:keys` (writes ignored `storage/oauth-*.key`; never commit keys). Clients: `php artisan passport:client --name=... --redirect_uri=... --public` (authorization code + PKCE) or `php artisan passport:client --client --name=...` (client credentials). See `.ai/guides/ACCOUNT-LIFECYCLE-AND-PASSPORT.md`.
- Dev server: `composer run dev`; frontend assets built with `npm run build`.
- Docker Compose runtime (app php-fpm, nginx, PostgreSQL 16, Redis 7, queue worker, scheduler, Mailpit): set `DB_PASSWORD` in `.env`, then `docker compose up -d --build` (Podman: `podman compose up -d --build`); app served at `http://localhost` (override `UAC_HTTP_PORT`), Mailpit UI `http://localhost:8025`. Migrations run on app start (`UAC_RUN_MIGRATIONS=true`), and Passport signing keys (`passport:keys`) are generated on first boot into the `oauth_keys` volume. Named volumes `public_uploads`, `oauth_keys`, `pgdata`, and `redisdata` persist across rebuilds (`docker compose down` keeps them; `-v` removes them).
- Local dev Redis (project-local, replaces the LIRMDS Docker Redis): run from the project root, `docker compose --env-file .env -f docker/redis/docker-compose.yml up -d` (Podman: `podman compose --env-file .env -f docker/redis/docker-compose.yml up -d`); binds `127.0.0.1:${REDIS_PORT:-6379}`, uses `REDIS_PASSWORD` from `.env` when set/not `null`, persists AOF data in ignored `docker/redis/data`. Stop/start with `docker compose --env-file .env -f docker/redis/docker-compose.yml stop|start`.
- Mail: Laravel `resend` mailer via `resend/resend-php`; production sets `MAIL_MAILER=resend`, `RESEND_API_KEY`, sender on a Resend-verified domain; local development uses Mailpit SMTP (`MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1` host / `mailpit` Compose, `MAIL_PORT=1025`, UI `http://localhost:8025`). Notification mail is queued (`ShouldQueue` mailables, queued after commit) and processed by a queue worker (`composer run dev` queue listener locally; supervisor worker container in Compose).
- Test (all): `php artisan test --compact` (tests run on SQLite `:memory:` via `RefreshDatabase`).
- Test (single file): `php artisan test --compact <path>` (`--filter=<testName>` when needed).
- Lint/format (after every PHP edit): `.\vendor\bin\pint --dirty --format agent` (or explicit paths).
- Migration status: `php artisan migrate:status`; migration rebuild for local dev only with user approval: `php artisan migrate:fresh --seed`.
- Routes: `php artisan route:list --except-vendor`.

### Environment and guardrails

- Windows + PowerShell 5.1. `&&` is not supported: chain with `;` or run commands separately.
- Dev database is SQLite (`database/database.sqlite`); PostgreSQL is the portability target for migrations. Dependency or schema changes require explicit approval.
- Do not modify: `vendor/**`, `node_modules/**`, `composer.lock`, `package-lock.json`, `.env` (never print its contents).
- Never print `.env` or secrets. Never add a config-level break-glass account.
- Git discipline: never stage, commit, push, merge, rebase, reset, clean, or stash without explicit user authorization. Read-only git (`status`, `diff`, `log`) is fine. This project may not be a Git repository.
- Two-factor authentication is controlled by `UAC_TWO_FACTOR_ENABLED` (default false), `UAC_TWO_FACTOR_FORCED` (default true), and `UAC_TWO_FACTOR_ISSUER`. When enabled, confirmed users complete a TOTP or single-use backup-code challenge before authentication; forced mode sends unconfigured users to setup. Secrets and hashed recovery codes live encrypted in `user_two_factor_authentications`, never in `users`.
- Account creation/email verification is controlled by `UAC_EMAIL_VERIFICATION_ENABLED` (default false) AND runtime `system_settings` key `accounts.email_verification_enabled`. When effectively enabled, login gates run in order (credentials → active status → forced password reset → verified email → 2FA handoff); when disabled, legacy create/edit behavior remains while active-status and forced-reset gates still apply and outstanding links stay consumable.

### Context to load

- Path rules in `.ai/rules/`: before creating or editing any file, read `.ai/rules/index.md` plus every rule file whose globs match the edited paths.
- Domain guides in `.ai/guides/`: load only when the task touches that domain: `DATABASE-CHEATSHEET`, `DATABASE-WORKFLOW`, `ELOQUENT-RELATIONSHIPS-CHEATSHEET`, `ELOQUENT-RELATIONSHIPS-AND-MODEL-EXCEPTIONS`, `ELOQUENT-RELATIONSHIP-LAYER-FINALIZATION`, `ACCOUNT-LIFECYCLE-AND-PASSPORT`.
- `.ai/rules/index.md` maps globs to rule files; keep rules and guides aligned when behavior, schema, or routes change.
- Skills in `.agents/skills/`, activated by trigger: `uac-laravel-engineering` (non-trivial UAC tasks), `infer-conventions` (new file/class/pattern), `laravel-best-practices` (Laravel code), `testing-best-practices` (tests), `tailwindcss-development` (Tailwind/UI).
- Slash commands in `.opencode/commands/` (inventory and usage: `.opencode/commands/README.md`). Read-only (never modify files through them): all `/security/*`, `/docs/review`, `/quality/{regression,audit}`, `/project/{status,handoff,analyze}`, `/laravel/review`, `/db/{status,review-migration}`, `/handoff/summary`.

### Codebase graph (Graphify)

- Multi-pass "Atom/Star System": one graph per top-level folder so `vendor/`/framework nodes never mix with application code. Runbook: `graphify-out/passes.md`; rules: `graphify-out/SKILL-addendum.md`; root-pass excludes: `graphify-out/graphify_build.json` (mirrored by the CLI's persisted `graphify-out/.graphify_build.json`).
- Pass order: `app/`, `resources/`, `tests/`, `routes/`, `config/`, `database/`, optional `bootstrap/`. Each pass writes `<folder>/graphify-out/` (`graph.json` from `graphify extract <folder> --code-only`, then `GRAPH_REPORT.md` and `graph.html` from `graphify cluster-only <folder>`) and keeps its own `.graphifyignore` at that scan root. Root pass (root `*.md`, `.ai/`, `.agents/`, `.opencode/`, `.github/`, root config files) writes `graphify-out/`. Never create a root `.graphifyignore`; root exclusions come from `--exclude` persisted in `.graphify_build.json`.
- For structural questions, query the owning pass graph before grepping or reading files: `graphify query "<question>" --graph app/graphify-out/graph.json` (swap the folder), or `graphify path "A" "B" --graph ...` / `graphify explain "X" --graph ...`; use `--graph graphify-out/graph.json` for root docs and agent tooling. The graph locates; read the actual code before editing anything it points to.
- After editing code in a tree that has a graph, run `graphify update <folder>` (e.g. `graphify update app`; `graphify update .` for root; AST-only, no API key). Never edit files inside `graphify-out/`. If graphs are missing, build per `graphify-out/passes.md`. `.opencode/plugins/graphify.js` injects a one-time reminder before the first shell command when a graph exists.

### Fixed decisions

- Permissions are normalized-only through `user_level_assignments`; no `users.user_levels` CSV cache and no sync trigger.
- Deny bit `2048` is reserved; effective permission is `(allow & ~deny) & 2047`, deny wins across levels.
- Hand-allocated integer level IDs are kept; only `-2` Default and `-1` Administrator are seeded as reserved levels.
- `users` carries stock Laravel columns plus only the approved lifecycle columns (`account_status` default `invited`, `password_reset_required` default false, nullable `name`, nullable `added_by` self-FK `nullOnDelete`); all other UAC data lives in separate tables/relations. Existing users are backfilled active/verified/current without touching credentials, levels, roles, 2FA, or sessions; `added_by` is backfilled from the latest invitation `created_by`.
- `systems.level_permissions` is a legacy dead column and is not read.
- Presentation code must not hardcode level IDs; gate through permission checks against `{system_code}`-prefixed table keys.
- User credential revocation is the force-logout flow backed by `user_session_revocations` epoch state (monotonic epoch, latest reason, optional current-session exemption, remember token rotation, middleware logout with reason-specific message); reuse `ForceLogout` and `EnsureSessionNotRevoked`, do not duplicate.
- 2FA is implemented behind `config('uac.two_factor.enabled')` (default false): `TwoFactorAuthenticator` (RFC 6238 SHA-1, 6 digits, 30s period, ±1 window), `TwoFactorService` (encrypted secret, hashed single-use backup codes, replay guard via `last_used_timestep`), `PendingTwoFactorLogin` (session key `two_factor_login`), challenge/setup controllers, and public `/two-factor/*` routes. Never authenticate before the second factor passes; complete login through `PendingTwoFactorLogin::complete()`.
- Account lifecycle/email verification: `EmailVerificationGate` (config + runtime `system_settings` toggle), settings services (`AccountLinkExpirationSettings`, `EmailVerificationLimitSettings`) with `accounts.*` keys, `app/Actions` lifecycle actions, `EmailVerificationService`/`PasswordResetService`, `PasswordPolicy` (min 12, upper/lower/number/symbol), `UserLifecycleAuthorizer`, guest two-step GET/POST flows, `ProfileController`, `EnsureActiveAccount`, and `AuditLogger` (`log(?User $actor, Model $subject, string $action, array $oldValues = [], array $newValues = [], ?string $description = null)`). Raw tokens/recovery codes/passwords are stored only as HMAC hashes or not at all, never logged/audited/delivery context. Admin lifecycle permissions: `UserInvitations.php` ADD/DELETE, `UserPasswords.php` EDIT, `UserEmailChange.php` EDIT, `EmailVerification.php` LIST/EDIT. Administrative lifecycle endpoints reject self-targeting and protect `-1` Administrators from non-`-1` actors; existing self-delete/last-Administrator guards remain.
- Authorization entry points: `AccessService` (`saveUserAccess`, `saveRoleAccess`, `applyRolePreset`, `sortLevelIds`), `PermissionResolver` (`forTable`, `allows`, `isAdmin`, `holdsAdminLevel`), `EffectivePermission`, `Allow`, `ForceLogout`, `EnsureSessionNotRevoked`, `PermissionMiddleware`, `UserLifecycleAuthorizer`, `OAuthScopes`, `ScopeRepository`, `ServiceClientAuthorizer`, `EnsureEmailLinkExpirationAccess`.
- Notification architecture: immutable `notification_deliveries` (append-only; failures/suppressions recorded with sanitized diagnostics), immutable finalized `notification_delivery_retries` (max 3 manual retries, 5-minute cooldown, failed originals only, reserved pending attempt under lock, transport outside transaction, audited as `notification.retry`), `user_notification_preferences` (optional `system_announcements_enabled`; mandatory security/account categories; `notification_popup_enabled`, `notification_popup_duration_seconds` 1-10 default 5, `notification_popup_stack_size` 1-5 default 3, `notification_popup_width_px` 320-640 default 448, and `notification_sound` for the top-centre heads-up popup), and `user_notifications` inbox feed (including the starred flag). All notification mailables implement `ShouldQueue` with `tries = 1` and defer dispatch until after commit; token/URL mailables implement `ShouldBeEncrypted`; `RecordsNotificationDelivery` records success from the worker send path and sanitized failure from the worker/dispatch failure path (no queued-mail auto-retry loop; manual retries use `sendNow()`). Personal notification routes (`notifications.feed/read/star/read-all/destroy/settings/preferences.update`) sit behind `auth` only; admin routes `list/admin/add/create.Notifications.php` sit behind `auth` + `permission` with `Notifications.php` table bits, and manual retry additionally requires `Notifications.php` ADMIN via `PermissionResolver`. Security notifications are `password_changed` and `access_changed` (the only generically retryable types); announcements (`system_announcement`) target every existing UAC account, suppress opted-out users, and audit `announcement.sent` with `recipients`/`queued`/`suppressed` aggregate counts only. Transactional account emails (`invitation_link`, `direct_account_setup`, `account_activation`, `email_change_verification`, `email_change_cancelled`, `forced_password_reset`) go through `InvitationDeliveryService`/`NotificationDeliveryRecorder`, are not generically retryable, and never roll back account operations on dispatch or transport failure. Admin account-activity notifications (`admin_user_added`, `admin_user_password_set`, `admin_user_verified`) are in-app-only `UserNotification` rows written by `AdminAccountActivityNotificationService` after lifecycle commits to the recorded `users.added_by` recipient only (no email deliveries, no broadcast fallback; reissues do not emit another added notice).
- Appearance/theme/operations: `config/theme.php` owns accents/themes/densities/fonts/preference rules/app-setting defaults/menu-and-widget definitions/upload limits/brand ramp settings. Canonical accents are `default`, `violet`, `sky`, `teal`, `slate`, `light-green` (plus `brand` only when `brand.custom_color` is valid hex); red/amber/emerald stay reserved for status. New tables/models: `user_preferences`/`UserPreference`, `app_settings`/`AppSetting`, `role_theme_policies`/`RoleThemePolicy`, `announcements`+`announcement_dismissals`/`Announcement`. Services: `PreferenceRules`, `PreferenceService`, `AppSettings` (cache key `uac.app_settings.all`, cleared on write, per-key `settings.changed` audit with key/old/new/IP), `ThemePolicyService` (defaults → global policy → role policy → user prefs; server-enforced locks/clamps/brand accent), `ColorService` (OKLCH 50–950 brand ramp anchored at nearest step, auto-darken 600 to ≥4.5:1 with warning, status-hue clash warning, `brandStyle()` for `html[data-accent='brand']`), `BrandingService` (PNG/JPEG/WebP hashed uploads on public disk, SVG rejected, old file deleted, audits; login logo size preset `login.logo_size` in `small|medium|large|xl` with responsive `.login-logo[data-logo-size]` heights in `app.css`), `LayoutService` (menu order/visibility, sidebar collapse-labels icon-rail setting `layout.sidebar_collapse_labels` default false, dashboard widgets, table rows/columns), `OperationalSettings` (session timeout 5–480 default 120, idle warning 10–300 default 60, password rules min 8–64 default 12 + toggles, maintenance message). Middleware `ApplyThemeContext`, `ApplyRuntimeSettings`, `EnsureNotInMaintenance` are appended to `web` in `bootstrap/app.php`; `AppSettingsComposer` and `LayoutComposer` supply `$appSettings`, `$themeContext`, `$branding`, `$brandStyle`, `appearance_settings`, `menuConfig`, `dashboardWidgets`, `siteAnnouncements`. Personal routes behind `auth` only: `GET/PUT /settings/preferences` (throttle 120/min), `POST /session/heartbeat`, `POST /announcements/{announcement}/dismiss`; admin page `/settings/appearance` (`list/update.AppearanceSettings.php` gated by `AppearanceSettings.php` LIST/EDIT). Client keeps localStorage keys `uac-theme`, `uac-accent`, `uac-text-size` for instant updates; server-effective preferences win on login. JS: `resources/js/idle.js`, `resources/js/table-preferences.js`, `resources/js/menu-order.js`; home KPI cards (`kpi_users`, `kpi_notifications`, `kpi_systems`) are supplied by `HomeController` and remain toggleable through dashboard widgets; sidebar icon-rail hover state persists across link navigations in `sessionStorage` (`uac-sidebar-expanded`) until the cursor leaves; CSS: accent palettes plus `data-font`/`data-density`/`data-reduce-motion`/`data-high-contrast` rules; dark mode remaps the `slate` ramp to neutral dark grays, with matching neutral dark theme-card and toast colors.
- Passport/OAuth: `laravel/passport` 13.10, `api` guard (`driver => passport`), `config/passport.php` (`guard => web`, `EnforceAuthorizationCodePkce`, optional env keys/connection), disabled password/implicit/device grants, scopes `system-settings:read`/`system-settings:write` with client-credentials allowlist `system-settings:read` only, token lifetimes access 15m / refresh 7d / client credentials 15m, `/oauth/*` routes, and `/api/v1/system-settings/{account-link-expirations,email-verification-limits}`. Human tokens follow `EmailVerification.php` LIST/EDIT with no scope requirement; machine clients need active client + `system-settings:read` scope + `service_client_permissions` `system-settings.read` and are always denied writes (403). OAuth availability is independent of the email-verification toggle; clients/keys are provisioned via `passport:keys`/`passport:client` (no client-management UI).
