# Graph Report - resources  (2027-01-01)

## Corpus Check
- 78 files · ~39,367 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 2 file(s) not represented in the graph (top: (none) 2)

## Summary
- 149 nodes · 102 edges · 72 communities (9 shown, 63 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 2 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `95368201`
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
- roles/create.blade.php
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
- menu-order.js
- portal.blade.php

## God Nodes (most connected - your core abstractions)
1. `wireItem()` - 7 edges
2. `showNext()` - 6 edges
3. `itemsOf()` - 5 edges
4. `resetTimer()` - 4 edges
5. `updateCountdown()` - 4 edges
6. `labelOf()` - 4 edges
7. `positionMessage()` - 4 edges
8. `enqueueToast()` - 3 edges
9. `hideWarning()` - 3 edges
10. `sendHeartbeat()` - 3 edges

## Surprising Connections (you probably didn't know these)
- None detected - all connections are within the same source files.

## Import Cycles
- None detected.

## Communities (72 total, 63 thin omitted)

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

### Community 65 - "menu-order.js"
Cohesion: 0.53
Nodes (8): announce(), dragAfterElement(), handleOf(), itemsOf(), labelOf(), positionMessage(), syncOrder(), wireItem()

### Community 70 - "portal.blade.php"
Cohesion: 0.40
Nodes (4): partials.flash-toasts, partials.site-announcements, partials.theme-bootstrap, partials.theme-html-attributes

## Knowledge Gaps
- **42 isolated node(s):** `partials.theme-html-attributes`, `partials.theme-bootstrap`, `partials.site-announcements`, `partials.flash-toasts`, `notifications._inbox-actions` (+37 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 111 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **63 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **What connects `partials.theme-html-attributes`, `partials.theme-bootstrap`, `partials.site-announcements` to the rest of the system?**
  _42 weakly-connected nodes found - possible missing edges._