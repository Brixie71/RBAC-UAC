# Graph Report - database  (2026-12-21)

## Corpus Check
- 53 files · ~3,769 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 2 file(s) not represented in the graph (top: (none) 2)

## Summary
- 272 nodes · 439 edges · 28 communities (6 shown, 22 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `20c7dcaa`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_17_160018_add_sender_to_user_notifications_table.php
- Illuminate\Database\Schema\Blueprint
- NotificationDeliveryRetryFactory.php
- UserFactory.php
- 2026_12_17_162613_add_notification_popup_width_to_user_notification_preferences_table.php
- 2026_12_19_002155_create_email_verification_requests_table.php
- 2026_12_16_110044_create_systems_table.php
- 2026_12_16_110046_create_user_level_module_table.php
- Illuminate\Database\Migrations\Migration
- 2026_12_16_110051_create_user_role_levels_table.php
- 2026_12_16_110053_create_user_level_assignments_table.php
- 2026_12_19_002132_create_oauth_auth_codes_table.php
- Illuminate\Support\Facades\Schema
- 2026_12_17_144336_create_notification_delivery_retries_table.php
- 2026_12_19_002135_create_oauth_clients_table.php
- 2026_12_16_110054_create_user_role_assignments_table.php
- 2026_12_19_002159_create_service_client_permissions_table.php
- 2026_12_16_113658_create_user_two_factor_authentications_table.php
- 2026_12_16_110047_create_user_levels_table.php
- 2026_12_17_144335_create_notification_deliveries_table.php
- 2026_12_19_002152_create_user_email_addresses_table.php
- 2026_12_19_002153_create_user_invitations_table.php
- 2026_12_19_002154_create_invitation_link_requests_table.php
- 2026_12_19_002156_create_email_verification_attempt_counters_table.php
- 2026_12_21_000002_create_app_settings_table.php
- 2026_12_21_000003_create_role_theme_policies_table.php

## God Nodes (most connected - your core abstractions)
1. `UserLevelFactory` - 5 edges
2. `NotificationDeliveryFactory` - 5 edges
3. `NotificationDeliveryRetryFactory` - 5 edges
4. `UserNotificationFactory` - 5 edges
5. `UserFactory` - 5 edges
6. `UserLevelPermissionFactory` - 4 edges
7. `DatabaseSeeder` - 4 edges
8. `UacFoundationSeeder` - 3 edges
9. `SystemFactory` - 3 edges
10. `UserLevelModuleFactory` - 3 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_21_000001_create_user_preferences_table.php →   _Bridges community 13 → community 2_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_21_000002_create_app_settings_table.php →   _Bridges community 26 → community 2_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_21_000003_create_role_theme_policies_table.php →   _Bridges community 27 → community 2_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_16_110044_create_systems_table.php →   _Bridges community 2 → community 7_
- `{closure#1}()` --references--> `Illuminate\Database\Schema\Blueprint`  [EXTRACTED]
  database/migrations/2026_12_16_110046_create_user_level_module_table.php →   _Bridges community 2 → community 8_

## Import Cycles
- None detected.

## Communities (28 total, 22 thin omitted)

### Community 0 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.07
Nodes (7): SystemFactory, UserLevelFactory, UserLevelModuleFactory, UserLevelPermissionFactory, UserRoleFactory, DatabaseSeeder, UacFoundationSeeder

### Community 2 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.06
Nodes (20): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+12 more)

### Community 4 - "UserFactory.php"
Cohesion: 0.12
Nodes (3): {closure#1}(), UserFactory, UserNotificationFactory

### Community 6 - "2026_12_19_002155_create_email_verification_requests_table.php"
Cohesion: 0.14
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 9 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (5): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 13 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.09
Nodes (5): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

## Knowledge Gaps
- **22 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `NotificationDeliveryFactory` connect `NotificationDeliveryRetryFactory.php` to `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.008) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Factories\Factory` be split into smaller, more focused modules?**
  _Cohesion score 0.07179487179487179 - nodes in this community are weakly interconnected._
- **Why does `NotificationDeliveryRetryFactory` connect `NotificationDeliveryRetryFactory.php` to `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.008) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Schema\Blueprint` be split into smaller, more focused modules?**
  _Cohesion score 0.06464646464646465 - nodes in this community are weakly interconnected._
- **Should `NotificationDeliveryRetryFactory.php` be split into smaller, more focused modules?**
  _Cohesion score 0.12418300653594772 - nodes in this community are weakly interconnected._
- **Should `UserFactory.php` be split into smaller, more focused modules?**
  _Cohesion score 0.12105263157894737 - nodes in this community are weakly interconnected._
- **Should `2026_12_19_002155_create_email_verification_requests_table.php` be split into smaller, more focused modules?**
  _Cohesion score 0.14285714285714285 - nodes in this community are weakly interconnected._