# Graph Report - resources  (2026-12-21)

## Corpus Check
- 74 files · ~35,292 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 2 file(s) not represented in the graph (top: (none) 2)

## Summary
- 134 nodes · 77 edges · 70 communities (7 shown, 63 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 2 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `20c7dcaa`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- notifications.js
- notifications/index.blade.php
- access/users/edit.blade.php
- roles/edit.blade.php
- access/users/index.blade.php
- deliveries.blade.php
- components.notification-item
- roles/index.blade.php
- audit-logs/index.blade.php
- login.blade.php
- two-factor-challenge.blade.php
- two-factor-setup.blade.php
- home.blade.php
- app.blade.php
- announcements.blade.php
- settings.blade.php
- create.blade.php
- views/users/index.blade.php
- layout-guest.blade.php
- layouts.app
- email-verification.blade.php
- toast.js
- profile/index.blade.php
- idle.js
- appearance.blade.php

## God Nodes (most connected - your core abstractions)
1. `showNext()` - 6 edges
2. `updateCountdown()` - 4 edges
3. `resetTimer()` - 4 edges
4. `sendHeartbeat()` - 3 edges
5. `hideWarning()` - 3 edges
6. `showWarning()` - 3 edges
7. `enqueueToast()` - 3 edges
8. `applyLayout()` - 2 edges
9. `themeOptions()` - 2 edges
10. `partials.theme-html-attributes` - 1 edges

## Surprising Connections (you probably didn't know these)
- None detected - all connections are within the same source files.

## Import Cycles
- None detected.

## Communities (70 total, 63 thin omitted)

### Community 1 - "notifications/index.blade.php"
Cohesion: 0.50
Nodes (3): notifications._inbox-actions, layouts.app, notifications._center-header

### Community 2 - "access/users/edit.blade.php"
Cohesion: 0.50
Nodes (3): access.users._user-tree, access._matrix, layouts.app

### Community 9 - "login.blade.php"
Cohesion: 0.40
Nodes (4): partials.flash-toasts, partials.site-announcements, partials.theme-bootstrap, partials.theme-html-attributes

### Community 13 - "app.blade.php"
Cohesion: 0.40
Nodes (4): partials.flash-toasts, partials.site-announcements, partials.theme-bootstrap, partials.theme-html-attributes

### Community 39 - "layout-guest.blade.php"
Cohesion: 0.40
Nodes (4): partials.flash-toasts, partials.site-announcements, partials.theme-bootstrap, partials.theme-html-attributes

### Community 61 - "toast.js"
Cohesion: 0.33
Nodes (6): dataElement, applyLayout(), enqueueToast(), queue, showNext(), themeOptions()

### Community 64 - "idle.js"
Cohesion: 0.73
Nodes (5): hideWarning(), resetTimer(), sendHeartbeat(), showWarning(), updateCountdown()

## Knowledge Gaps
- **40 isolated node(s):** `partials.theme-html-attributes`, `partials.theme-bootstrap`, `partials.site-announcements`, `partials.flash-toasts`, `partials.theme-html-attributes` (+35 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 107 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **63 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **What connects `partials.theme-html-attributes`, `partials.theme-bootstrap`, `partials.site-announcements` to the rest of the system?**
  _40 weakly-connected nodes found - possible missing edges._