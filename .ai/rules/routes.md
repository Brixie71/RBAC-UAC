---
paths:
  - 'routes/*.php'
---

# Routes

## Web surfaces under permission middleware; action.table route names
- Public routes: `GET /login` (`login`) and `POST /login` (`login.store`). `POST /logout` (`logout`) sits behind `auth`.
- Authenticated application routes use the `auth` + `permission` middleware group. Every route inside that group must be named `action.table` because `PermissionMiddleware` parses the route name into an action and a table key; the `action` must exist in its action→bit map and the `table` becomes the permission key `{system_code}table`.
- Current tables: `Home.php` (root `/`, `view.Home.php`), `users` (list/add/create/edit/update/delete routes), `UserAccess.php` (list/edit/update/apply), `RoleAccess.php` (list/add/edit/update/delete/apply), `AuditLogs.php` (list).
- Do not gate routes by hardcoded level IDs. Authorization for a screen is the permission bit on its table key; domain guards (self-delete, last administrator) live in the controller.
- No API routes or OAuth/Passport scopes are part of UAC. Add an API prefix and versioning only in an approved change.
- Public pre-authentication 2FA routes are outside the `permission` group and do not use `action.table` names: `GET/POST /two-factor/challenge` (`two-factor.challenge`, `two-factor.challenge.verify`), `GET/POST /two-factor/setup` (`two-factor.setup`, `two-factor.setup.confirm`), and `POST /two-factor/cancel` (`two-factor.cancel`). Their controllers enforce access through the pending login session and redirect authenticated users away.
