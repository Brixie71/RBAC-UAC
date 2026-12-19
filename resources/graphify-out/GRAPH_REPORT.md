# Graph Report - resources  (2026-12-19)

## Corpus Check
- 63 files · ~28,953 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 94 nodes · 34 edges · 60 communities (2 shown, 58 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `35754e3a`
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
- partials.theme-bootstrap
- layouts.app
- email-verification.blade.php

## God Nodes (most connected - your core abstractions)
1. `layouts.app` - 2 edges
2. `bell` - 1 edges
3. `inboxModal` - 1 edges
4. `notifications._inbox-actions` - 1 edges
5. `layouts.app` - 1 edges
6. `notifications._center-header` - 1 edges
7. `partials.theme-bootstrap` - 1 edges
8. `partials.theme-bootstrap` - 1 edges
9. `layouts.app` - 1 edges
10. `partials.theme-bootstrap` - 1 edges

## Surprising Connections (you probably didn't know these)
- None detected - all connections are within the same source files.

## Import Cycles
- None detected.

## Communities (60 total, 58 thin omitted)

### Community 1 - "notifications/index.blade.php"
Cohesion: 0.50
Nodes (3): notifications._inbox-actions, layouts.app, notifications._center-header

### Community 2 - "access/users/edit.blade.php"
Cohesion: 0.50
Nodes (3): access._matrix, access.users._user-tree, layouts.app

## Knowledge Gaps
- **26 isolated node(s):** `notifications._inbox-actions`, `layouts.app`, `notifications._center-header`, `partials.theme-bootstrap`, `partials.theme-bootstrap` (+21 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 85 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **58 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **What connects `notifications._inbox-actions`, `layouts.app`, `notifications._center-header` to the rest of the system?**
  _26 weakly-connected nodes found - possible missing edges._