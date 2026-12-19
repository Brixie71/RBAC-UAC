---
name: uac-laravel-engineering
description: Inspection and debugging workflow for the UAC Laravel application (SQLite dev, PostgreSQL target, RBAC levels/permissions, 2FA, notifications, audit logs, Artisan, Tinker, PowerShell 5.1). Load for non-trivial tasks that inspect or change Laravel code, database schema, authorization, authentication, notifications, or tests.
compatibility: opencode
---

# UAC Laravel Engineering Workflow

Process skill for the UAC application: how to inspect, diagnose, and verify. It does not define how to write code or how to report; see "Precedence" below.

## Precedence

`AGENTS.md` wins on every overlap. Specifically:

- Report format, length, and next-step rules: AGENTS.md section 2 (REPORT).
- Which checks to run for a change: AGENTS.md section 5 (Verification Contract).
- Commands, guardrails, and git rules: AGENTS.md section 8 (Project Facts).
- Path-scoped conventions: `.ai/rules/index.md` plus each matching `.ai/rules/*.md`; database and Eloquent details live in `.ai/guides/`.

This skill adds only what those sources do not cover.

## Related Skills

Load the matching skill when its domain is central to the task:

- `laravel-best-practices`: controllers, models, migrations, queries, validation, security, architecture.
- `testing-best-practices`: coverage, naming, isolation, assertions, test data.
- `infer-conventions`: matching or documenting existing house patterns.
- `tailwindcss-development`: Tailwind CSS v4 / Blade UI work.
- `graphify`: structural codebase questions, Atom/Star System per-pass graphs, query/path/explain/update.

## Core Principles

1. Inspect existing implementation before changing anything.
2. For structural questions, query the owning Graphify pass graph first (`app/`, `resources/`, `tests/`, `database/`, etc.) and read raw files only where the graph points.
3. Prefer targeted inspection over reading whole directories or dumping large output.
4. Reuse existing services, middleware, models, components, and conventions.
5. Never assume a command succeeded; read its output.
6. Never invent project requirements. Do not re-ask approved decisions.
7. Preserve existing uncommitted work; avoid unrelated modifications.
8. When framework behavior is uncertain, inspect the installed package source, not memory.

Run independent read-only inspections together when efficient. Do not hide important results or merge unrelated implementation steps.

## Tool Choice

Order of preference for inspection:

1. **Graphify pass graphs** for structural questions: `graphify query "<question>" --graph app/graphify-out/graph.json` (swap the pass folder as needed).
2. **Artisan** for routes, config, migration status, and app facts (`php artisan route:list --path=...`, `config:show`, `migrate:status`, `about`).
3. **Dedicated read/search tools** or PowerShell (`Get-Content`, `Select-String -Context 3,8`, `Get-ChildItem -Recurse -File -Filter "*.php"`) for filtered searches.
4. **Tinker** only for runtime state that nothing above can show.

No Laravel Boost package is installed in UAC. Verify installed versions with `composer show --direct` before relying on version-specific APIs.

## PowerShell 5.1 Gotchas

- `&&` is not supported. Chain with `;` or run commands separately.
- Double-quoted strings interpolate `$variables`. Use single-quoted `--execute` arguments when the PHP contains `$`.
- A literal single quote inside a single-quoted string must be doubled (`''`).
- PowerShell 5.1 can mangle embedded double quotes when passing arguments to native programs. If Tinker reports a PHP parse error, check quoting before touching application code; switching quote style or using PHP single-quoted strings usually fixes it.
- Use backtick (`` ` ``) for line continuation.

## Tinker Safety

- Read-only inspection only. No destructive operations, no model creation (prefer tests with factories).
- Never print private keys, secrets, passwords, tokens, `.env` contents, or 2FA secrets/recovery codes.
- Verify runtime state rather than trusting declared class defaults.

## UAC Domain Seams

Check `.ai/rules` for the authoritative details before editing code in these areas.

### Authorization (RBAC)

- Permission definitions live in `user_level_permissions` keyed by `{system_code}table`; effective permission is `(allow & ~deny) & 2047`, deny wins across levels. Reserved levels: `-2` Default, `-1` Administrator.
- Entry points: `App\Services\Authorization\Allow`, `EffectivePermission`, `PermissionResolver`, `AccessService`, plus `ForceLogout`, `EnsureSessionNotRevoked`, and `PermissionMiddleware`.
- `PermissionResolver` is the only permission lookup path; never read `systems.level_permissions` (legacy dead column) and never hardcode level IDs in presentation code.
- Writes go through `AccessService` (`saveUserAccess`, `saveRoleAccess`, `applyRolePreset`, `sortLevelIds`) inside transactions with audit rows. Route-level gating uses `permission` middleware and `action.table` route names; controllers add only domain guards (self-delete, last administrator).

### Two-Factor Authentication

- Controlled by `config('uac.two_factor.enabled')` (default false), `forced` (default true), and `issuer`.
- `TwoFactorAuthenticator` implements RFC 6238 SHA-1 TOTP (6 digits, 30s, ±1 window). `TwoFactorService` stores encrypted secrets, hashed single-use backup codes, and replay guard `last_used_timestep`.
- Never authenticate a user before the second factor passes. `PendingTwoFactorLogin` (session key `two_factor_login`) owns the pending flow; complete login only through `PendingTwoFactorLogin::complete()`.
- Public routes `/two-factor/challenge`, `/two-factor/setup`, `/two-factor/cancel` sit outside `permission` middleware and redirect authenticated users away.

### Notifications and Audit Logs

- `notification_deliveries` is append-only (update/delete throw `LogicException`); failures and suppressions keep sanitized diagnostics. `notification_delivery_retries` records immutable manual retries (max 3, 5-minute cooldown, failed originals only, reserved pending attempt under lock, transport outside transaction).
- `user_notification_preferences` holds optional announcement opt-out plus popup settings (`notification_popup_enabled`, duration 1–10, stack size 1–5, width 320–640, sound); security/account categories are mandatory.
- `user_notifications` is the personal inbox feed including `is_starred`; personal routes sit behind `auth` only and enforce ownership server-side. Admin delivery/announcement routes sit behind `auth` + `permission` with `Notifications.php` bits; retry also requires the ADMIN bit via `PermissionResolver`.
- Mail transport failures never roll back account operations. Audit rows (`audit_logs`) are written inside the service transaction; never print secrets or raw credentials.
- UI: Notification Center Inbox/Sent pages mirror the Users page layout and controls (search, filters, date range, rows-per-page 20/40/60, responsive table/cards, shared pagination, empty states); Inbox actions remain iconized (`_inbox-actions.blade.php`), Audit Logs has no action column. Date-time filters use Manila time (`Asia/Manila`), display `dd/mm/yyyy at hh:mm AM/PM`, submit `Y-m-d H:i`.

## Database and Migration Workflow

The local dev database is SQLite (`database/database.sqlite`); PostgreSQL is the portability target. Tests use SQLite `:memory:` via `RefreshDatabase`.

Investigate in this order:

1. The relevant migration, then the model and its relationships.
2. Existing conventions in `.ai/guides/DATABASE-CHEATSHEET.md` and `DATABASE-WORKFLOW.md`.
3. Actual schema and migration status (`php artisan migrate:status`).
4. Indexes, unique constraints, foreign keys, delete behavior, nullability.
5. Existing data and lifecycle implications before proposing anything destructive.

Rules:

- Never modify vendor files or recreate existing tables without an explicit requirement.
- Never run `migrate:fresh`, `migrate:refresh`, or destructive rollbacks without explicit authorization.
- Review a migration before executing it; verify `migrate:status` after an approved run.
- `users` carries only the approved account-lifecycle columns (`account_status`, `password_reset_required`, nullable `name`) plus stock Laravel columns; UAC data otherwise lives in separate tables. Migrations must stay portable to PostgreSQL, and existing-account backfills must not touch credentials, levels, roles, 2FA, or sessions.

## Vendor Source Investigation

When documentation is ambiguous, outdated, or version-specific:

1. Confirm the installed version: `composer show <vendor/package>`.
2. Search the package source for the specific method or property.
3. Read the surrounding implementation; trace callers only if needed.
4. Compare observed behavior with the application's configuration.
5. Cover important behavior with a test.

Vendor files are read-only reference. Never edit them to work around an app problem.

## Testing Notes

Run commands and scope per AGENTS.md section 5. Additional rules:

- Run the narrowest relevant test first: `php artisan test --compact <path>` or `--filter=<testName>`.
- Run `composer test` only when the change touches shared behavior (auth, middleware, widely used models, migrations, routes) or the user asks.
- Fix implementation defects, not assertions. Never remove or weaken a failing assertion to get a pass.
- Do not skip tests without documenting why; do not replace integration tests with mocks that bypass behavior under test.
- Feature tests use `RefreshDatabase` when the database is involved; seed `UacFoundationSeeder` when testing reserved levels, the UAC system, or the Home grant.
- For session-revocation tests, establish a real login session (`POST /login`) or set `auth_established_at`; `actingAs` alone does not simulate the session timestamp.
- 2FA tests cover RFC 6238 vectors, replay rejection, single-use backup codes, forced setup, enabled/disabled seam, and pending-session guards.
- Notification tests cover recipient isolation, ownership checks, preferences/suppression, immutable models, retry limits/cooldown/authorization/audit, announcement audience/suppression, and mail failures not rolling back account writes.

## Error Investigation

When a command fails:

1. Capture the exact error.
2. Identify the source: PowerShell, PHP, Laravel, database, or a package.
3. Inspect the relevant implementation or output.
4. Find the root cause, then make the smallest safe fix.
5. Rerun the failed operation and check for regressions.

Do not change application code first when the cause may be command syntax, quoting, environment configuration, or a stale cache (`php artisan config:clear` only when a config change is involved).

## Efficiency

- Do not rediscover known configuration or re-read unchanged files.
- Continue through independent implementation and verification steps without pausing after harmless commands.
- Stop only for an essential ambiguity, a security issue, or a destructive operation needing approval.
