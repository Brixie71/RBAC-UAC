---
description: Continue approved implementation work - inspect state, pick the next logical task, and implement without repeating settled decisions
---

Continue the current UAC implementation from observed state.

1. Inspect project instructions and conventions: `AGENTS.md`, `.ai/rules/index.md`
   plus matching rule/guide files, and the `uac-laravel-engineering` skill.
2. Inspect current implementation state:

   ```powershell
   git status --short
   git diff --stat
   php artisan migrate:status
   ```

3. Identify the next logical task according to already approved requirements.
   Sources of approved requirements: the user's stated task, existing test
   expectations, committed specs/documentation, and established UAC decisions
   in `AGENTS.md` section 8 (permission bit model and deny bit 2048, normalized
   assignments, 2FA completion gate, notification immutability/retry limits and
   audit rules). Do not reopen settled decisions and do not repeat completed
   work.
4. Implement the next task following `uac-laravel-engineering`: inspect first,
   query the owning Graphify pass graph when present, reuse existing
   architecture, add meaningful tests, run focused tests, then
   `.\vendor\bin\pint --dirty --format agent` for modified PHP files.
5. Verify with the narrowest relevant checks from `AGENTS.md` section 5,
   expanding to the full suite only when shared behavior is affected. Report
   following `AGENTS.md`: what changed, why, verification commands and observed
   results, assumptions made.
6. Continue through independent implementation and verification steps without
   asking for approval on already approved decisions. Stop when an essential
   approved requirement is missing - explain the blocker precisely instead of
   inventing a requirement or policy.

Never weaken tests to make a suite pass, never run destructive database
operations, never commit or push automatically.
