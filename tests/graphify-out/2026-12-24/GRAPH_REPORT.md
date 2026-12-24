# Graph Report - tests  (2026-12-24)

## Corpus Check
- 58 files · ~30,741 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1000 nodes · 2233 edges · 63 communities (8 shown, 55 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `20c7dcaa`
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
- SecurityNotificationTest.php
- NotificationModelsTest
- PermissionMiddlewareTest
- AuthenticationTest
- AccessControllerTest
- TwoFactorServiceTest
- HomeDashboardTest
- EmailVerificationServiceTest
- InvitationDeliveryServiceTest
- Tests\TestCase
- PasswordActionsTest
- ColorServiceTest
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
- AuthPrimitivesTest
- PasswordActionsTest.php
- SecurityNotificationTest
- SystemSettingApiTest
- PassportConfigurationTest
- NotificationPreferenceEnforcementTest
- ExampleTest
- AdminAccountActivityNotificationTest
- InvitationActionsTest.php
- AdminUserLifecycleTest
- .issueAction
- AuthPrimitivesTest.php
- InvitationActionsTest
- App\Models\AuditLog
- AppearanceSettingsControllerTest
- .cancelAction
- PreferencesControllerTest
- ThemePolicyServiceTest
- BrandingServiceTest
- OperationalSettingsMiddlewareTest
- SiteAnnouncementBannerTest
- PreferenceServiceTest

## God Nodes (most connected - your core abstractions)
1. `TestCase` - 38 edges
2. `NotificationInboxTest` - 33 edges
3. `AdminInvitationTest` - 27 edges
4. `InvitationActionsTest` - 27 edges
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
- `ExampleTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/ExampleTest.php → tests/TestCase.php
- `AccessControllerTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/AccessControllerTest.php → tests/TestCase.php
- `AnnouncementControllerTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/AnnouncementControllerTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (63 total, 55 thin omitted)

### Community 3 - "TwoFactorAuthenticatorTest"
Cohesion: 0.08
Nodes (4): ExampleTest, TwoFactorAuthenticatorTest, AllowTest, EffectivePermissionTest

### Community 9 - "AnnouncementControllerTest"
Cohesion: 0.12
Nodes (7): AnnouncementControllerTest, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 13 - "SecurityNotificationTest.php"
Cohesion: 0.22
Nodes (9): {closure#7}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+1 more)

### Community 22 - "Tests\TestCase"
Cohesion: 0.12
Nodes (13): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}() (+5 more)

### Community 38 - "ProfileTest.php"
Cohesion: 0.09
Nodes (4): LegacyAccountBackfillTest, {closure#1}(), {closure#1}(), {closure#1}()

### Community 49 - "InvitationActionsTest.php"
Cohesion: 0.12
Nodes (6): {closure#10}(), {closure#11}(), {closure#12}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 51 - ".issueAction"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 54 - "App\Models\AuditLog"
Cohesion: 0.13
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#2}(), {closure#3}(), {closure#2}() (+4 more)

## Knowledge Gaps
- **55 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `InvitationActionsTest` connect `InvitationActionsTest` to `App\Models\User`, `ProfileTest.php`, `InvitationActionsTest.php`, `.issueAction`, `.cancelAction`?**
  _High betweenness centrality (0.050) - this node is a cross-community bridge._
- **Should `AnnouncementControllerTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.1111111111111111 - nodes in this community are weakly interconnected._
- **Why does `InvitationDeliveryServiceTest` connect `InvitationDeliveryServiceTest` to `App\Models\User`, `ProfileTest.php`, `Tests\TestCase`?**
  _High betweenness centrality (0.046) - this node is a cross-community bridge._
- **Should `TwoFactorAuthenticatorTest` be split into smaller, more focused modules?**
  _Cohesion score 0.07586206896551724 - nodes in this community are weakly interconnected._
- **Why does `NotificationInboxTest` connect `NotificationInboxTest` to `App\Models\User`, `ProfileTest.php`?**
  _High betweenness centrality (0.043) - this node is a cross-community bridge._
- **Should `NotificationInboxTest` be split into smaller, more focused modules?**
  _Cohesion score 0.12903225806451613 - nodes in this community are weakly interconnected._
- **Should `NotificationDeliveryHistoryTest` be split into smaller, more focused modules?**
  _Cohesion score 0.12380952380952381 - nodes in this community are weakly interconnected._