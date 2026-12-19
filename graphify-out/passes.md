# UAC multi-pass runbook (Atom/Star System)

Repo: `C:\Users\Jhon_Brix\Projects\UAC`

## Why this repo must go multi-pass

A single scan from the repo root pulls `vendor/` (Laravel/Illuminate framework
classes), `node_modules/`, generated assets, and the PHPUnit suite into the same
layout as UAC application code. The framework and dependency trees dwarf UAC's
own classes, so application nodes become background noise. Scanning each
top-level folder as its own root keeps vendor/framework nodes out of the app
graph entirely, and the installed CLI's oversized-corpus guard warns on
oversized single-root scans anyway.

## Pass order (largest / most central first)

| # | Scan root | What it captures | Note |
|---|---|---|---|
| 1 | `app/` | Models, controllers, services, middleware, providers, mail, view composers | biggest pass |
| 2 | `resources/` | Blade views, JS, CSS | second biggest; Blade/CSS/JS are shallow (file/component references, low signal — observed 70 nodes, 31 edges, 22 files with no PHP symbols) |
| 3 | `tests/` | PHPUnit feature and unit suite | |
| 4 | `routes/` | Web and console route definitions | small |
| 5 | `config/` | Config files including `uac.php` | small |
| 6 | `database/` | Migrations, factories, seeders | `*.sqlite*` ignored |
| 7 | `bootstrap/` | Framework glue (`app.php`, `providers.php`) | optional — skip if noise > signal; `cache/` ignored |

## Root pass (strays)

Scan root stays the repo root, only for root `*.md` (`AGENTS.md`, `README.md`),
`.ai/`, `.agents/`, `.opencode/`, `.github/`, and root config files
(`composer.json`, `package.json`, `phpunit.xml`, `vite.config.js`, `artisan`).
Already-graphed and non-corpus folders are excluded:

```text
app/, bootstrap/, config/, database/, graphify-out/, node_modules/, public/,
resources/, routes/, storage/, tests/, vendor/
```

The canonical excludes live in `graphify-out/.graphify_build.json` (written by
the CLI from `--exclude`; pre-seeded here so `update` and later runs reuse
them). `graphify-out/graphify_build.json` is the readable mirror of the same
list for reviewers; the CLI does not read the non-dot filename. Per §4 of
`SKILL-addendum.md`, there is **no** root `.graphifyignore` — its patterns would
leak into every subfolder pass. The root output dir is `graphify-out/`.

## Exact pass commands (PowerShell 5.1; use `;`, not `&&`)

Run from the repo root. `--code-only` uses local AST extraction with no API key
and skips markdown/docs; use it for the code passes. Each extract writes
`<folder>/graphify-out/graph.json` plus analysis; then `cluster-only` on the
same folder generates `GRAPH_REPORT.md` and `graph.html` and names communities
(hub labels work with no API key; a configured backend gives richer names).
Without an API key, `cluster-only` prints a "no LLM backend configured; keeping
Community N placeholders" warning, but the deterministic hub labels are still
written to `.graphify_labels.json` and used in `GRAPH_REPORT.md` / `graph.html`.

```powershell
graphify extract app --code-only
graphify extract resources --code-only
graphify extract tests --code-only
graphify extract routes --code-only
graphify extract config --code-only
graphify extract database --code-only
graphify extract bootstrap --code-only

graphify cluster-only app
graphify cluster-only resources
graphify cluster-only tests
graphify cluster-only routes
graphify cluster-only config
graphify cluster-only database
graphify cluster-only bootstrap
```

Root pass (uses the pre-seeded excludes in `graphify-out/.graphify_build.json`):

```powershell
graphify extract . --out . --code-only
graphify cluster-only .
```

To explicitly restate the root excludes (replaces the persisted list):

```powershell
graphify extract . --out . --code-only `
  --exclude app/ --exclude bootstrap/ --exclude config/ --exclude database/ `
  --exclude graphify-out/ --exclude node_modules/ --exclude public/ `
  --exclude resources/ --exclude routes/ --exclude storage/ --exclude tests/ `
  --exclude vendor/
```

Root markdown/agent docs are only semantically indexed if the root pass runs
without `--code-only` with a configured semantic backend; keep code passes
`--code-only` unless document extraction is wanted.

## Per-pass checklist

1. Before a non-root pass, confirm `.graphifyignore` exists at that folder's
   root and there is no `.graphifyignore` at the repo root.
2. Run the pass (`graphify extract <folder> --code-only`), then run
   `graphify cluster-only <folder>`; it produces `<folder>/graphify-out/`
   (`graph.json`, `GRAPH_REPORT.md`, `graph.html`). The CLI reports
   `.graphifyignore` as an unclassified file — that is expected and harmless.
3. Report per pass: `total_files`, `total_words`, `skipped_sensitive` (count +
   names, #2106). If a pass alone still trips `total_words > 2,000,000` OR
   `total_files > 200`, let the guard speak and split that folder's pass further
   before overriding anything.

## Keeping graphs current

After editing code, update only the owning pass (AST-only, no API key, honors
the persisted build config):

```powershell
graphify update app
graphify update resources
graphify update tests
graphify update database
graphify update .
```

## Querying

Pick the pass that owns the folder the question is about; fall back to the root
graph only for root docs and agent tooling. Never edit files inside
`graphify-out/`.

```powershell
graphify query "<question>" --graph app/graphify-out/graph.json
graphify path "AnnouncementController" "SystemAnnouncementNotificationService" --graph app/graphify-out/graph.json
graphify explain "PermissionResolver" --graph app/graphify-out/graph.json
graphify query "<question>" --graph graphify-out/graph.json
```

## Expected outcome

Focused graphs where the largest (`app/`) is on its own terms, plus a small
root graph of docs/config, instead of one galaxy where vendor classes outshine
UAC application code.
