# Graph Report - tests  (2026-12-19)

## Corpus Check
- 48 files · ~25,854 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 888 nodes · 1972 edges · 49 communities (6 shown, 43 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `35754e3a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- App\Models\User
- NotificationDeliveryRecorderTest
- AnnouncementControllerTest.php
- TwoFactorAuthenticatorTest
- NotificationInboxTest
- TwoFactorLoginTest
- NotificationDeliveryHistoryTest
- UserControllerTest
- NotificationDeliveryRetryServiceTest.php
- AnnouncementControllerTest
- PermissionResolverTest
- AccessServiceTest
- AuditLogControllerTest
- SecurityNotificationTest
- NotificationModelsTest
- PermissionMiddlewareTest
- AuthenticationTest
- AccessControllerTest
- TwoFactorServiceTest
- InvitationActionsTest.php
- EmailVerificationServiceTest
- InvitationDeliveryServiceTest
- InvitationDeliveryServiceTest.php
- PasswordActionsTest
- AuthPrimitivesTest
- PasswordResetServiceTest
- AccountLoginGatingTest
- EmailVerificationFlowTest
- AccountLifecycleSchemaTest
- EmailVerificationSettingsTest
- ForcedPasswordResetTest
- InvitationRecoveryTest
- ProfilePasswordTest
- InvitationAcceptanceTest
- AdminInvitationTest
- ProfileTest
- EmailChangeFlowTest
- SystemSettingsTest
- ProfileTest.php
- UserLifecycleAuthorizerTest.php
- AnnouncementControllerTest.php
- AdminUserLifecycleTest
- PasswordActionsTest.php
- SecurityNotificationTest.php
- SystemSettingApiTest
- PassportConfigurationTest
- NotificationPreferenceEnforcementTest
- App\Models\User
- AdminAccountActivityNotificationTest

## God Nodes (most connected - your core abstractions)
1. `TestCase` - 40 edges
2. `NotificationInboxTest` - 32 edges
3. `InvitationActionsTest` - 27 edges
4. `AdminInvitationTest` - 27 edges
5. `SystemSettingApiTest` - 26 edges
6. `ProfileTest` - 23 edges
7. `TwoFactorLoginTest` - 23 edges
8. `InvitationDeliveryServiceTest` - 22 edges
9. `NotificationDeliveryHistoryTest` - 22 edges
10. `UserControllerTest` - 21 edges

## Surprising Connections (you probably didn't know these)
- `AuthenticationTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Auth/AuthenticationTest.php → tests/TestCase.php
- `TwoFactorLoginTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Auth/TwoFactorLoginTest.php → tests/TestCase.php
- `AccessControllerTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/AccessControllerTest.php → tests/TestCase.php
- `AnnouncementControllerTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/AnnouncementControllerTest.php → tests/TestCase.php
- `AuditLogControllerTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/AuditLogControllerTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (49 total, 43 thin omitted)

### Community 3 - "TwoFactorAuthenticatorTest"
Cohesion: 0.08
Nodes (4): ExampleTest, TwoFactorAuthenticatorTest, AllowTest, EffectivePermissionTest

### Community 19 - "InvitationActionsTest.php"
Cohesion: 0.05
Nodes (13): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+5 more)

### Community 22 - "InvitationDeliveryServiceTest.php"
Cohesion: 0.14
Nodes (12): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}() (+4 more)

### Community 38 - "ProfileTest.php"
Cohesion: 0.11
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#7}()

### Community 40 - "AnnouncementControllerTest.php"
Cohesion: 0.14
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 43 - "SecurityNotificationTest.php"
Cohesion: 0.22
Nodes (9): {closure#7}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+1 more)

## Knowledge Gaps
- **43 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `TestCase` connect `App\Models\User` to `NotificationDeliveryRecorderTest`, `AnnouncementControllerTest.php`, `NotificationInboxTest`, `TwoFactorLoginTest`, `NotificationDeliveryHistoryTest`, `UserControllerTest`, `NotificationDeliveryRetryServiceTest.php`, `AnnouncementControllerTest`, `PermissionResolverTest`, `AccessServiceTest`, `AuditLogControllerTest`, `SecurityNotificationTest`, `NotificationModelsTest`, `PermissionMiddlewareTest`, `AuthenticationTest`, `AccessControllerTest`, `TwoFactorServiceTest`, `AnnouncementControllerTest.php`, `SecurityNotificationTest.php`, `NotificationPreferenceEnforcementTest`, `App\Models\User`?**
  _High betweenness centrality (0.061) - this node is a cross-community bridge._
- **Should `AnnouncementControllerTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.1111111111111111 - nodes in this community are weakly interconnected._
- **Why does `InvitationActionsTest` connect `InvitationActionsTest.php` to `App\Models\User`, `ProfileTest.php`?**
  _High betweenness centrality (0.056) - this node is a cross-community bridge._
- **Should `TwoFactorAuthenticatorTest` be split into smaller, more focused modules?**
  _Cohesion score 0.07586206896551724 - nodes in this community are weakly interconnected._
- **Why does `InvitationDeliveryServiceTest` connect `InvitationDeliveryServiceTest` to `App\Models\User`, `ProfileTest.php`, `InvitationDeliveryServiceTest.php`?**
  _High betweenness centrality (0.051) - this node is a cross-community bridge._
- **Should `NotificationInboxTest` be split into smaller, more focused modules?**
  _Cohesion score 0.13333333333333333 - nodes in this community are weakly interconnected._
- **Should `NotificationDeliveryHistoryTest` be split into smaller, more focused modules?**
  _Cohesion score 0.12380952380952381 - nodes in this community are weakly interconnected._