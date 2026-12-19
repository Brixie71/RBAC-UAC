# Graphify — SKILL.md addendum: multi-pass scanning & corpus hygiene (UAC)

UAC uses the **Atom/Star System**: one graph per top-level folder, plus a small
root graph for strays, so `vendor/`, `node_modules/`, and framework classes never
share a pass with application code. The runbook is `graphify-out/passes.md`.

## Where this slots in

These rules sit between the initial scan (which produces `total_files`,
`total_words`, `skipped_sensitive`, and video-file detection) and the existing
Step 2.5 / Step 3. If your SKILL.md numbers its steps differently, keep the
**order**, not the numbers:

```
[initial scan] -> [§1 guards] -> [§2 multi-pass, only if oversized] -> [Step 2.5 | Step 3]
```

## 1. Act on the scan report before graphing

1. **Empty scan** — if `total_files` is 0, stop with exactly:
   `No supported files found in [path].`
2. **Sensitive-file skips** — if `skipped_sensitive` is non-empty, report the
   count **and** list the skipped file names, so a wrongly-flagged source or
   doc is visible and can be renamed or moved (#2106).
3. **Oversized corpus** — if `total_words > 2,000,000` OR `total_files > 200`,
   show the warning and the top 5 subdirectories by file count, then cover the
   tree with multiple passes (§2) instead of one giant graph. (The installed
   Graphify SKILL.md currently warns at 500 files; UAC treats 200 as the
   stricter project trigger.)
4. **Otherwise** — proceed directly to Step 2.5 if video files were detected,
   or Step 3 if not.

## 2. Multi-pass mode (one graph per top-level folder)

- Run **one pass per top-level folder** in this order:
  `app/`, `resources/`, `tests/`, `routes/`, `config/`, `database/`, optional
  `bootstrap/`.
- Each pass produces its own `<folder>/graphify-out/` containing `graph.json`,
  `graph.html`, `GRAPH_REPORT.md`. This CLI version's `extract` stops at
  `graph.json` plus analysis; run `graphify cluster-only <folder>` afterward to
  generate `GRAPH_REPORT.md` and `graph.html` and name communities (hub labels
  work with no API key; a configured backend overrides them).
- Then a final **root pass** for strays: root `*.md` (`AGENTS.md`, `README.md`),
  `.ai/`, `.agents/`, `.opencode/`, `.github/`, and root config files
  (`composer.json`, `package.json`, `phpunit.xml`, `vite.config.js`, `artisan`).
  Already-graphed and generated folders are excluded through `--exclude`
  patterns persisted in `graphify-out/.graphify_build.json`; the same list is
  mirrored for humans in `graphify-out/graphify_build.json`:

  ```json
  {
    "excludes": [
      "app/", "bootstrap/", "config/", "database/", "graphify-out/",
      "node_modules/", "public/", "resources/", "routes/", "storage/",
      "tests/", "vendor/"
    ]
  }
  ```

  The root pass's output directory is `graphify-out/` at the repo root.
- Never scan the repo root without these excludes: `vendor/` and
  `node_modules/` dwarf the application corpus and scatter framework classes
  through the graph.

## 3. Write a `.graphifyignore` before each pass

Before each non-root pass, keep a `.graphifyignore` at **that scan root**
(`app/.graphifyignore`, `resources/.graphifyignore`, etc.) dropping data and
artifacts, not source. UAC patterns:

| Category | Patterns |
|---|---|
| Local database | `*.sqlite*`, `*.db` (`database/`) |
| Generated framework cache | `cache/` (`bootstrap/`) |
| Vendored libs | `vendor/`, `node_modules/` |
| Graph output | `graphify-out/` |
| Media | `*.png`, `*.jpg`, `*.jpeg`, `*.gif`, `*.webp`, `*.svg`, `*.ico` |
| Doc binaries / media | `*.pdf`, `*.mp4`, `*.mov`, `*.webm`, `*.mp3`, `*.wav` |

These are data or artifacts, not corpus. Code is free via AST, so the
exclusions mostly save wasted vector extractions and keep local state out of the
graph.

## 4. Scope rules (read before trusting an ignore file)

- Patterns match at **any depth**: a `web/` line in a root `.graphifyignore`
  also kills `web_app/lib/platforms/web/`.
- So **never keep a root `.graphifyignore` while scanning subfolders** — for
  the root pass, `--exclude` (persisted in `graphify-out/.graphify_build.json`)
  substitutes for it, because its `excludes` scope only that graph's out-dir.
  `graphify-out/graphify_build.json` is the human-readable mirror; the CLI reads
  the leading-dot `.graphify_build.json` in the output directory.
- A subfolder `.graphifyignore` applies only when that folder is the scan root.
- Keep the `.graphifyignore` files on disk — `--update` honors the same
  exclusions.
