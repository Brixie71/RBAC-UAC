# Graph Report - tests  (2026-12-26)

## Corpus Check
- 61 files · ~32,665 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1069 nodes · 2368 edges · 77 communities (8 shown, 69 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `58a0542e`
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
- InvitationActionsTest.php
- AuditLogControllerTest
- QueuedNotificationMailTest.php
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
- Tests\TestCase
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
- TestCase
- AuthPrimitivesTest
- PasswordActionsTest.php
- ColorServiceTest
- SystemSettingApiTest
- PassportConfigurationTest
- NotificationPreferenceEnforcementTest
- AdminAccountActivityNotificationTest
- InvitationActionsTest
- AdminUserLifecycleTest
- ForceLogoutTest
- App\Models\AuditLog
- AppearanceSettingsControllerTest
- PreferencesControllerTest
- ThemePolicyServiceTest
- BrandingServiceTest
- OperationalSettingsMiddlewareTest
- SiteAnnouncementBannerTest
- PreferenceServiceTest
- UserLifecycleAuthorizerTest
- .cancelAction
- AccessServiceTest
- PortalTest
- QueuedNotificationMailTest

## God Nodes (most connected - your core abstractions)
1. `TestCase` - 64 edges
2. `NotificationInboxTest` - 34 edges
3. `AdminInvitationTest` - 27 edges
4. `InvitationActionsTest` - 27 edges
5. `SystemSettingApiTest` - 26 edges
6. `TwoFactorLoginTest` - 25 edges
7. `ProfileTest` - 23 edges
8. `NotificationDeliveryHistoryTest` - 23 edges
9. `InvitationDeliveryServiceTest` - 22 edges
10. `AdminUserLifecycleTest` - 21 edges

## Surprising Connections (you probably didn't know these)
- `NotificationDeliveryRecorderTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Services/Notifications/NotificationDeliveryRecorderTest.php → tests/TestCase.php
- `PermissionResolverTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Services/Authorization/PermissionResolverTest.php → tests/TestCase.php
- `AuditLogControllerTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/AuditLogControllerTest.php → tests/TestCase.php
- `NotificationModelsTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Models/NotificationModelsTest.php → tests/TestCase.php
- `PermissionMiddlewareTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/PermissionMiddlewareTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (77 total, 69 thin omitted)

### Community 3 - "TwoFactorAuthenticatorTest"
Cohesion: 0.08
Nodes (4): ExampleTest, TwoFactorAuthenticatorTest, AllowTest, EffectivePermissionTest

### Community 11 - "InvitationActionsTest.php"
Cohesion: 0.12
Nodes (6): {closure#10}(), {closure#11}(), {closure#12}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 13 - "QueuedNotificationMailTest.php"
Cohesion: 0.20
Nodes (8): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 22 - "Tests\TestCase"
Cohesion: 0.14
Nodes (12): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}() (+4 more)

### Community 40 - "TestCase"
Cohesion: 0.13
Nodes (8): ExampleTest, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), TestCase

### Community 42 - "PasswordActionsTest.php"
Cohesion: 0.13
Nodes (4): {closure#1}(), {closure#7}(), {closure#1}(), {closure#6}()

### Community 49 - "InvitationActionsTest"
Cohesion: 0.13
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), InvitationActionsTest

### Community 54 - "App\Models\AuditLog"
Cohesion: 0.13
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#2}(), {closure#3}(), {closure#2}() (+4 more)

## Knowledge Gaps
- **69 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `TestCase` connect `TestCase` to `App\Models\User`, `NotificationDeliveryRecorderTest`, `AnnouncementControllerTest.php`, `TwoFactorLoginTest`, `NotificationDeliveryHistoryTest`, `UserControllerTest`, `NotificationDeliveryRetryServiceTest.php`, `AnnouncementControllerTest`, `PermissionResolverTest`, `AuditLogControllerTest`, `QueuedNotificationMailTest.php`, `NotificationModelsTest`, `PermissionMiddlewareTest`, `AuthenticationTest`, `TwoFactorServiceTest`, `InvitationDeliveryServiceTest`, `Tests\TestCase`, `PasswordActionsTest`, `AccountLoginGatingTest`, `EmailVerificationFlowTest`, `ForcedPasswordResetTest`, `InvitationRecoveryTest`, `ProfilePasswordTest`, `InvitationAcceptanceTest`, `AdminInvitationTest`, `ProfileTest`, `EmailChangeFlowTest`, `ProfileTest.php`, `PasswordActionsTest.php`, `NotificationPreferenceEnforcementTest`, `AdminAccountActivityNotificationTest`, `AdminUserLifecycleTest`, `TestCase.php`, `AccessServiceTest`, `QueuedNotificationMailTest`?**
  _High betweenness centrality (0.114) - this node is a cross-community bridge._
- **Should `AnnouncementControllerTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.1111111111111111 - nodes in this community are weakly interconnected._
- **Why does `InvitationActionsTest` connect `InvitationActionsTest` to `.cancelAction`, `App\Models\User`, `InvitationActionsTest.php`, `Tests\TestCase`?**
  _High betweenness centrality (0.061) - this node is a cross-community bridge._
- **Should `TwoFactorAuthenticatorTest` be split into smaller, more focused modules?**
  _Cohesion score 0.07586206896551724 - nodes in this community are weakly interconnected._
- **Why does `SystemSettingApiTest` connect `SystemSettingApiTest` to `App\Models\User`, `Tests\TestCase`?**
  _High betweenness centrality (0.058) - this node is a cross-community bridge._
- **Should `NotificationInboxTest` be split into smaller, more focused modules?**
  _Cohesion score 0.12701612903225806 - nodes in this community are weakly interconnected._
- **Should `NotificationDeliveryHistoryTest` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._