# Graph Report - database  (2026-12-19)

## Corpus Check
- 48 files · ~3,442 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 2 file(s) not represented in the graph (top: (none) 2)

## Summary
- 250 nodes · 399 edges · 26 communities (5 shown, 21 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `35754e3a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Database\Eloquent\Factories\Factory
- Illuminate\Support\Facades\Schema
- Illuminate\Database\Schema\Blueprint
- NotificationDeliveryRetryFactory.php
- UserFactory.php
- 2026_12_16_110050_create_user_roles_table.php
- 2026_12_19_002155_create_email_verification_requests_table.php
- 2026_12_17_164943_add_starred_to_user_notifications_table.php
- 0001_01_01_000001_create_cache_table.php
- Illuminate\Database\Migrations\Migration
- 2026_12_17_144337_create_user_notification_preferences_table.php
- 2026_12_17_144338_create_user_notifications_table.php
- 2026_12_19_002132_create_oauth_auth_codes_table.php
- 2026_12_19_002133_create_oauth_access_tokens_table.php
- 2026_12_19_002134_create_oauth_refresh_tokens_table.php
- 2026_12_19_002135_create_oauth_clients_table.php
- 2026_12_19_002136_create_oauth_device_codes_table.php
- 2026_12_19_002159_create_service_client_permissions_table.php
- 2026_12_16_110046_create_user_level_module_table.php
- 2026_12_16_110047_create_user_levels_table.php
- 2026_12_16_110051_create_user_role_levels_table.php
- 2026_12_17_144335_create_notification_deliveries_table.php
- 2026_12_19_002153_create_user_invitations_table.php
- 2026_12_19_002154_create_invitation_link_requests_table.php
- 2026_12_19_002156_create_email_verification_attempt_counters_table.php

## God Nodes (most connected - your core abstractions)
1. `UserFactory` - 5 edges
2. `UserLevelFactory` - 5 edges
3. `NotificationDeliveryFactory` - 5 edges
4. `NotificationDeliveryRetryFactory` - 5 edges
5. `UserNotificationFactory` - 5 edges
6. `UserLevelPermissionFactory` - 4 edges
7. `DatabaseSeeder` - 4 edges
8. `SystemFactory` - 3 edges
9. `UserLevelModuleFactory` - 3 edges
10. `UserRoleFactory` - 3 edges

## Surprising Connections (you probably didn't know these)
- `UserFactory` --inherits--> `Illuminate\Database\Eloquent\Factories\Factory`  [EXTRACTED]
  database/factories/UserFactory.php →   _Bridges community 4 → community 0_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_19_002132_create_oauth_auth_codes_table.php →   _Bridges community 12 → community 2_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_19_002133_create_oauth_access_tokens_table.php →   _Bridges community 13 → community 2_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_19_002134_create_oauth_refresh_tokens_table.php →   _Bridges community 14 → community 2_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_19_002135_create_oauth_clients_table.php →   _Bridges community 15 → community 2_

## Import Cycles
- None detected.

## Communities (26 total, 21 thin omitted)

### Community 0 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.07
Nodes (7): SystemFactory, UserLevelFactory, UserLevelModuleFactory, UserLevelPermissionFactory, UserRoleFactory, DatabaseSeeder, UacFoundationSeeder

### Community 1 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.10
Nodes (5): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 2 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (18): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}() (+10 more)

### Community 4 - "UserFactory.php"
Cohesion: 0.12
Nodes (3): {closure#1}(), UserFactory, UserNotificationFactory

### Community 9 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.10
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

## Knowledge Gaps
- **21 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `NotificationDeliveryFactory` connect `NotificationDeliveryRetryFactory.php` to `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.010) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Factories\Factory` be split into smaller, more focused modules?**
  _Cohesion score 0.07179487179487179 - nodes in this community are weakly interconnected._
- **Why does `NotificationDeliveryRetryFactory` connect `NotificationDeliveryRetryFactory.php` to `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.010) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.09523809523809523 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Database\Schema\Blueprint` be split into smaller, more focused modules?**
  _Cohesion score 0.07307692307692308 - nodes in this community are weakly interconnected._
- **Should `NotificationDeliveryRetryFactory.php` be split into smaller, more focused modules?**
  _Cohesion score 0.12418300653594772 - nodes in this community are weakly interconnected._
- **Should `UserFactory.php` be split into smaller, more focused modules?**
  _Cohesion score 0.12105263157894737 - nodes in this community are weakly interconnected._