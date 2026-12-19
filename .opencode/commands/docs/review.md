---
description: Identify outdated, conflicting, duplicated, or inaccurate project documentation (read-only)
---

Identify outdated, conflicting, duplicated, or inaccurate documentation in the
UAC project. Read-only; do not modify files unless explicitly requested.

1. Inventory the documentation surface:

   ```powershell
   Get-ChildItem ".\.ai", ".\.agents\skills", ".\.opencode\commands", ".\graphify-out" -Recurse -File -Filter "*.md" |
       Select-Object FullName
   Get-Content ".\README.md"
   Get-Content ".\AGENTS.md"
   ```

2. Verify instructions against observable project state - the core of this
   review:
   - Rules, guides, skills, and commands referencing files, commands, tables,
     routes, or middleware that no longer exist (or newly exist but are
     undefined in docs).
   - Migration or schema claims inconsistent with
     `php artisan migrate:status` and actual migration files (stock `users`
     unchanged; normalized access tables; notification tables).
   - Version assumptions contradicted by `composer show --direct` (Laravel 13,
     PHPUnit 12, Tailwind CSS 4).
   - Feature claims contradicted by real configuration: 2FA enabled/forced
     defaults in `config/uac.php`, permission keys/levels from
     `UacFoundationSeeder`, route protection in `routes/web.php`.
   - Graphify runbook claims (`graphify-out/passes.md`,
     `graphify-out/SKILL-addendum.md`) diverging from actual pass folders,
     `.graphifyignore` files, or `graphify-out/graphify_build.json`.
3. Cross-check consistency across instruction sources: `AGENTS.md` vs
   `.ai/rules/` vs `.ai/guides/` vs `.agents/skills/` vs `.opencode/commands/`
   - flag rules stated differently in two places, and duplicated guidance
     that could drift.
4. Confirm approved policy statements are consistent everywhere they appear
   (permission bit/deny-bit semantics, normalized assignments, reserved
   levels, 2FA completion gate, notification immutability/retry rules,
   ownership of personal notification routes) - divergence between copies of
   approved policy is a critical finding.
5. Distinguish severity: **Critical** (would make an agent implement the wrong
   thing), **Important** (materially stale), **Minor** (cosmetic/typo).
6. Report a findings list with exact file paths, the conflicting passages
   quoted briefly, the observed reality that contradicts them, and a suggested
   correction for each - without applying any change.
