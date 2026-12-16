---
paths:
  - 'app/Http/Controllers/*.php'
---

# Controllers

## Resource-oriented thin controllers; Action classes are optional
Controllers use standard resource actions (index/create/store/edit/update/destroy) and stay thin: coordinate validation, authorization, the application operation, and the response only. Non-resource actions used by the access screens (`applyRole`, `saveAccess`) are named route actions with explicit names. Extract `{Verb}{Noun}Action` classes into `app/Actions/` only when business logic is sufficiently complex or genuinely reused; UAC access logic lives in `App\Services\Authorization\AccessService`. Use constructor/promoted property injection; never call `app()` or `resolve()` inside controllers. Interfaces only at real external boundaries, bound in a service provider — not for internal domain logic.

## Permission checks stay in middleware and services
- Route-level gating uses the `permission` middleware with `action.table` route names. Controllers must not duplicate bit checks to hide behavior; they may enforce domain guards (for example `UserController` refusing self-deletion and deletion of the last `-1` holder with a redirect error flash).
- Validation failures return `ValidationException` through `$request->validate()`; service validation errors (unknown level IDs) surface as `level_ids` errors. Redirects carry `status` (success) or `error` (failure) flash messages.
- Pending 2FA login behavior lives in `TwoFactorChallengeController` and `TwoFactorSetupController`; both resolve the pending user through `PendingTwoFactorLogin`, surface validation errors on `code`, and complete login only through `PendingTwoFactorLogin::complete()`. `LoginController` starts the pending session after the first factor when `uac.two_factor.enabled` is on.
