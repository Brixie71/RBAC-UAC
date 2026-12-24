# Graph Report - resources  (2026-12-20)

## Corpus Check
- 67 files · ~28,964 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 2 file(s) not represented in the graph (top: (none) 2)

## Summary
- 114 nodes · 59 edges · 64 communities (4 shown, 60 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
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

## God Nodes (most connected - your core abstractions)
1. `showNext()` - 6 edges
2. `enqueueToast()` - 4 edges
3. `applyLayout()` - 2 edges
4. `themeOptions()` - 2 edges
5. `closeCurrentToast()` - 2 edges
6. `dataElement` - 1 edges
7. `bell` - 1 edges
8. `inboxModal` - 1 edges
9. `queue` - 1 edges
10. `layouts.app` - 1 edges

## Surprising Connections (you probably didn't know these)
- None detected - all connections are within the same source files.

## Import Cycles
- None detected.

## Communities (64 total, 60 thin omitted)

### Community 0 - "notifications.js"
Cohesion: 0.25
Nodes (3): bell, inboxModal, closeCurrentToast()

### Community 1 - "notifications/index.blade.php"
Cohesion: 0.50
Nodes (3): notifications._inbox-actions, layouts.app, notifications._center-header

### Community 2 - "access/users/edit.blade.php"
Cohesion: 0.50
Nodes (3): access.users._user-tree, access._matrix, layouts.app

### Community 61 - "toast.js"
Cohesion: 0.33
Nodes (6): dataElement, applyLayout(), enqueueToast(), queue, showNext(), themeOptions()

## Knowledge Gaps
- **33 isolated node(s):** `layouts.app`, `access._matrix`, `layouts.app`, `access.users._user-tree`, `access._matrix` (+28 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 93 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **60 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `enqueueToast()` connect `toast.js` to `notifications.js`?**
  _High betweenness centrality (0.001) - this node is a cross-community bridge._
- **What connects `layouts.app`, `access._matrix`, `layouts.app` to the rest of the system?**
  _33 weakly-connected nodes found - possible missing edges._