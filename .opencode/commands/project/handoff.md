---
description: Generate a transferable handoff report - context, decisions, completed work, files, verification, and exact next step (read-only)
---

Generate a handoff report that another AI assistant or developer could use to
continue UAC work without repeating investigations. Read-only; do not modify
files.

Gather evidence first:

```powershell
git status --short
git diff --stat
git log --oneline -15
php artisan migrate:status
```

Inspect relevant files referenced by the changes to describe them accurately.

Produce the report with exactly these sections:

1. **Project Context** - UAC as a Laravel 13/PHP Laravel project on Windows
   (PowerShell 5.1), SQLite local dev with PostgreSQL portability target,
   Blade + Tailwind CSS 4, PHPUnit 12; key instruction sources: `AGENTS.md`,
   `.ai/rules/`, `.ai/guides/`, the `uac-laravel-engineering` skill plus
   related domain skills, and per-folder Graphify passes under
   `graphify-out/`.
2. **Current Objective** - the task being worked on.
3. **Approved Decisions** - established UAC policies that must not be
   reopened: permission bit model (deny bit 2048, effective permission
   `(allow & ~deny) & 2047`), normalized-only assignments, unchanged stock
   `users` table, reserved levels `-2`/`-1`, 2FA completion only through
   `PendingTwoFactorLogin::complete()`, immutable delivery/retry rows, and
   audit requirements.
4. **Completed Work** - what is implemented and verified, with evidence.
5. **Modified Files** - exact paths, grouped by area, with one-line purpose for
   each.
6. **Tests and Results** - tests that were run and their actual observed
   results; state clearly if anything has not been run.
7. **Outstanding Issues** - failures, risks, unresolved decisions.
8. **Exact Next Step** - the next logical task keyed to approved requirements.

Rules: only report results that have actual observable backing; never expose
secrets, `.env` contents, 2FA secrets, recovery codes, or credential values; do
not run migrations or tests as part of this command.
