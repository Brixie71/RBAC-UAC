# Graph Report - database  (2026-12-19)

## Corpus Check
- 49 files · ~3,536 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 2 file(s) not represented in the graph (top: (none) 2)

## Summary
- 255 nodes · 409 edges · 23 communities (6 shown, 17 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `35754e3a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_16_110049_create_user_level_permissions_table.php
- Illuminate\Database\Schema\Blueprint
- Illuminate\Database\Eloquent\Factories\Factory
- UserFactory.php
- 2026_12_16_110050_create_user_roles_table.php
- 2026_12_19_002155_create_email_verification_requests_table.php
- 2026_12_17_164943_add_starred_to_user_notifications_table.php
- 0001_01_01_000001_create_cache_table.php
- Illuminate\Database\Migrations\Migration
- 2026_12_17_160019_add_popup_display_settings_to_user_notification_preferences_table.php
- 2026_12_16_110053_create_user_level_assignments_table.php
- 2026_12_19_002132_create_oauth_auth_codes_table.php
- 2026_12_19_002133_create_oauth_access_tokens_table.php
- 2026_12_17_144336_create_notification_delivery_retries_table.php
- Illuminate\Support\Facades\Schema
- 2026_12_19_002136_create_oauth_device_codes_table.php
- 2026_12_19_002159_create_service_client_permissions_table.php
- 2026_12_19_002151_create_system_settings_table.php
- 2026_12_16_110047_create_user_levels_table.php
- 2026_12_19_002153_create_user_invitations_table.php
- 2026_12_19_002154_create_invitation_link_requests_table.php

## God Nodes (most connected - your core abstractions)
1. `UserLevelFactory` - 5 edges
2. `NotificationDeliveryFactory` - 5 edges
3. `NotificationDeliveryRetryFactory` - 5 edges
4. `UserFactory` - 5 edges
5. `UserNotificationFactory` - 5 edges
6. `UserLevelPermissionFactory` - 4 edges
7. `DatabaseSeeder` - 4 edges
8. `SystemFactory` - 3 edges
9. `UserLevelModuleFactory` - 3 edges
10. `UserRoleFactory` - 3 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_19_021449_add_added_by_to_users_table.php →   _Bridges community 6 → community 2_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/0001_01_01_000001_create_cache_table.php →   _Bridges community 2 → community 8_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_16_110044_create_systems_table.php →   _Bridges community 2 → community 9_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_16_110046_create_user_level_module_table.php →   _Bridges community 2 → community 15_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_16_110047_create_user_levels_table.php →   _Bridges community 2 → community 19_

## Import Cycles
- None detected.

## Communities (23 total, 17 thin omitted)

### Community 0 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.09
Nodes (4): UserLevelFactory, UserLevelPermissionFactory, DatabaseSeeder, UacFoundationSeeder

### Community 2 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (17): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}() (+9 more)

### Community 3 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.06
Nodes (6): NotificationDeliveryFactory, NotificationDeliveryRetryFactory, SystemFactory, UserLevelModuleFactory, UserNotificationFactory, UserRoleFactory

### Community 6 - "2026_12_19_002155_create_email_verification_requests_table.php"
Cohesion: 0.14
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 9 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.07
Nodes (6): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 15 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.08
Nodes (6): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

## Knowledge Gaps
- **17 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `UserLevelFactory` connect `Illuminate\Database\Eloquent\Factories\Factory` to `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.009) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Factories\Factory` be split into smaller, more focused modules?**
  _Cohesion score 0.09401709401709402 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Database\Schema\Blueprint` be split into smaller, more focused modules?**
  _Cohesion score 0.07422402159244265 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Database\Eloquent\Factories\Factory` be split into smaller, more focused modules?**
  _Cohesion score 0.0641025641025641 - nodes in this community are weakly interconnected._
- **Should `2026_12_19_002155_create_email_verification_requests_table.php` be split into smaller, more focused modules?**
  _Cohesion score 0.14285714285714285 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.06666666666666667 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.07692307692307693 - nodes in this community are weakly interconnected._