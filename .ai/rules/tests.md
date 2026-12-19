---
paths:
  - 'tests/**/*.php'
---

# Tests

## Test naming, layout, and defaults per testing-best-practices
Test layout mirrors source: `app/Services/Authorization/AccessService.php` maps to `tests/Feature/Services/Authorization/AccessServiceTest.php`; authorization value objects are unit tests under `tests/Unit/Services/Authorization/`; HTTP/controller/middleware tests land in `tests/Feature/Http/` and `tests/Feature/Auth/`. Name `test_` methods as specifications stating result and condition, e.g. `test_deny_bit_from_any_level_removes_bits_granted_by_another_level()`, `test_last_administrator_cannot_be_deleted()`. Feature tests extend the project `Tests\TestCase` and use `RefreshDatabase` when the database is involved; true unit tests extend `PHPUnit\Framework\TestCase` and do not boot the app. Do not mock the database — use factories plus a migrated database. Use the `#[Group]` attribute only for run selection/skip, never for file structure.

## UAC-specific expectations
- Unit tests cover `Allow` bit values and `getPrivilege()`, and `EffectivePermission` allow/deny precedence plus admin bypass.
- Feature tests seed `UacFoundationSeeder` when testing the reserved levels, the UAC system, or the Home grant, and cover allowed and denied access paths (middleware redirects and flashes) rather than only happy paths.
- Tests that exercise session revocation must establish a real login session (`POST /login`) or set `auth_established_at` before asserting force-logout behavior; `actingAs` alone does not simulate the session timestamp.
- Two-factor tests cover RFC 6238 vectors, replay rejection, single-use backup codes, forced setup, the enabled/disabled seam, and pending-session guards via `TwoFactorAuthenticatorTest`, `TwoFactorServiceTest`, `TwoFactorLoginTest`, and `AuthenticationTest`.
- Notification tests mirror source under `tests/Feature/Http/`, `tests/Feature/Services/Notifications/`, and `tests/Feature/Models/`: cover inbox recipient isolation/read behavior, preference default/update/suppression, immutable delivery/retry models, recorder sanitization/failure rollback behavior, retry limits/cooldown/concurrency/authorization/audit, mandatory security notifications and mail-failure recording, and announcement audience/suppression/audit. Feature HTTP tests for notification screens seed `UacFoundationSeeder` and grant `Notifications.php` permissions when testing admin access.
- Account lifecycle tests live under `tests/Feature/Auth/`, `tests/Feature/Actions/`, `tests/Feature/Http/`, `tests/Feature/Services/Auth/`, `tests/Feature/Services/Settings/`, `tests/Feature/Services/Users/`, and `tests/Feature/Database/`: cover schema/backfill safety (existing users active/verified/current with untouched credentials/levels/2FA/sessions), enablement matrix, settings page/API validation/audit/authorization, invitation issue/accept/activate/recover/resend/cancel, two-step GET/POST verification, password policy/reset/set/change, email change/cancel, login gate order with 2FA, admin lifecycle protections, and non-retryability of transactional emails. Passport/API tests (`PassportConfigurationTest`, `SystemSettingApiTest`) generate temporary RSA keys through PHP's bundled `openssl.cnf` because bare `openssl_pkey_new()` fails on this Windows PHP install; keep that pattern when testing Passport locally.
- Run the narrowest relevant test file after each change, then the full suite before declaring done, and run Pint on modified PHP files.
