---
description: Security review of a feature or implementation - authn, authz, injection, sensitive data, 2FA and session handling (read-only)
---

Perform a security review of: $ARGUMENTS

Arguments: a feature, file path, route, or omitted meaning "current uncommitted
changes". Read-only; do not modify files.

Prioritize exploitable issues backed by concrete evidence over theoretical
lists.

1. Establish scope and read the implementation:

   ```powershell
   git status --short
   git diff
   ```

   or targeted searches for the named area. Use the
   `uac-laravel-engineering` skill discipline and `laravel-best-practices`
   security rules.
2. Review each surface:
   - **Authentication** - guards in `config/auth.php`, route protection,
     login/logout flow, session regeneration, and the pending-session gate
     around 2FA.
   - **Authorization** - `permission` middleware and `action.table` route
     names, `PermissionResolver`/`EffectivePermission` checks, deny-bit
     precedence, reserved level bypass, and ownership checks on personal
     notification routes.
   - **Privilege escalation** - horizontal and vertical; self-deletion and
     last-administrator guards; client-supplied level IDs, role IDs, or user
     IDs treated as authority; direct writes bypassing `AccessService`.
   - **Input validation** - FormRequests/rules, mass-assignment
     (`$fillable`/`$guarded`), integer/string coercion on ids and enums.
   - **Injection risks** - raw SQL, string-built queries, unescaped Blade
     output (`{!! !!}`), unsafe shell passing.
   - **Sensitive data exposure** - `.env` contents, `APP_KEY`, encrypted
     2FA secrets, recovery codes, hashed tokens, passwords, mail transport
     credentials, or raw exception text in delivery diagnostics.
   - **Session and token handling** - `ForceLogout` remember-token rotation,
     cache revocation stamp, session purge, `EnsureSessionNotRevoked`
     timestamp comparison, and session invalidation after access changes.
   - **Database integrity** - destructive requests, unchecked deletes,
     transaction discipline around multi-step writes and audit rows.
   - **Auditability** - whether security-relevant writes leave an
     `audit_logs` row (login/logout, access level/role changes, notification
     retry, announcement sent) without logging secrets or message bodies.
   - **Secure error handling** - internal details leaking to clients via flash
     messages or `user_message`; sanitized delivery failure diagnostics;
     failures not rolling back account writes.
3. Trace attacker-reachable paths: how would an unauthenticated user, an
   authenticated user without the required table permission, or another
   signed-in user (for personal notifications) attempt to abuse this code?
4. Report findings ranked by exploitability: **Critical** (exploitable as
   described), **High** (exploitable with additional access), **Medium**,
   **Informational**. Every finding must cite exact files/lines and the attack
   path in one or two sentences; provide minimal containment for each; note
   which findings deserve automated regression tests.
5. Verify the report claim against observed code - do not include a finding you
   cannot evidence.
