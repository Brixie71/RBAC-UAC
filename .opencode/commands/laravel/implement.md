---
description: Implement a feature using existing UAC architecture and conventions, with tests and Pint verification
---

Implement the requested feature: $ARGUMENTS

Follow the `uac-laravel-engineering` skill workflow and the matching domain
skill for the area (e.g. `laravel-best-practices`, `testing-best-practices`,
`tailwindcss-development`). Project rules live in `AGENTS.md`, `.ai/rules/`,
and `.ai/guides/`.

1. Inspect before changing: read `.ai/rules/index.md` plus every matching rule
   file, then the relevant existing controllers, services, models, middleware,
   migrations, routes, Blade views, and tests. Check matching Graphify pass
   graphs when present (`app/graphify-out/graph.json`, etc.) before grepping.
2. Reuse existing architecture and patterns (services, middleware, models,
   Blade components). Avoid unnecessary abstractions. Check siblings for
   correct structure, naming, and style before creating a file; prefer
   `php artisan make:` commands for new classes.
3. Implement only within the requested scope. Preserve approved decisions in
   `AGENTS.md` section 8 - never weaken permission checks, 2FA gates, or
   notification immutability rules. Stop and report if essential detail is
   missing.
4. Preserve existing user changes; avoid unrelated modifications.
5. Add or update automated tests for behavior and logic changes, using test
   factories and existing states.
6. Run focused tests:

   ```powershell
   php artisan test --compact tests/Path/To/RelevantTest.php
   php artisan test --compact --filter=RelevantTestName
   ```

   Fix real defects, not assertions. Rerun after each change until green.
7. Format modified PHP files:

   ```powershell
   .\vendor\bin\pint --dirty --format agent
   ```

8. Run the wider affected test set when the change touches shared
   infrastructure (permissions, middleware, migrations, routes), and inspect
   `git diff --stat` to confirm the change is scoped.
9. Report following `AGENTS.md`: what changed, why, verification commands and
   observed results, assumptions made. Report only tests actually run.

Never commit or push, never run destructive database operations, and never
expose secrets in output.
