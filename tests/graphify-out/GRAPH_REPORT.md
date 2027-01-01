# Graph Report - tests  (2027-01-02)

## Corpus Check
- 62 files · ~33,780 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1103 nodes · 2425 edges · 79 communities (8 shown, 71 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `95368201`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- App\Models\User
- SiteAnnouncementPanelTest
- AnnouncementControllerTest.php
- TwoFactorAuthenticatorTest
- NotificationInboxTest
- TwoFactorLoginTest
- NotificationDeliveryHistoryTest
- UserControllerTest
- NotificationDeliveryRetryServiceTest.php
- AnnouncementControllerTest
- PermissionResolverTest
- InvitationActionsTest
- AuditLogControllerTest
- PasswordActionsTest.php
- NotificationModelsTest
- PermissionMiddlewareTest
- AuthenticationTest
- AccessControllerTest
- TwoFactorServiceTest
- HomeDashboardTest
- EmailVerificationServiceTest
- InvitationDeliveryServiceTest
- InvitationDeliveryServiceTest.php
- PasswordActionsTest
- InvitationActionsTest.php
- PasswordResetServiceTest
- AccountLoginGatingTest
- EmailVerificationFlowTest
- AccountLifecycleSchemaTest
- EmailVerificationSettingsTest
- ForcedPasswordResetTest
- InvitationRecoveryTest
- ProfilePasswordTest
- BloodClientTest
- AdminInvitationTest
- ProfileTest
- EmailChangeFlowTest
- SystemSettingsTest
- ProfileTest.php
- NotificationDeliveryRecorderTest
- TestCase
- AuthPrimitivesTest
- SystemSettingApiTest
- PassportConfigurationTest
- NotificationPreferenceEnforcementTest
- AdminAccountActivityNotificationTest
- AdminUserLifecycleTest
- NotificationDeliveryRecorderTest
- App\Models\AuditLog
- AppearanceSettingsControllerTest
- Tests\TestCase
- PreferencesControllerTest
- ThemePolicyServiceTest
- BrandingServiceTest
- OperationalSettingsMiddlewareTest
- ColorServiceTest
- PreferenceServiceTest
- PasswordActionsTest.php
- InvitationAcceptanceTest
- AccessServiceTest
- PortalTest
- .cancelAction
- UserLifecycleAuthorizerTest
- QueuedNotificationMailTest

## God Nodes (most connected - your core abstractions)
1. `TestCase` - 62 edges
2. `NotificationInboxTest` - 36 edges
3. `InvitationActionsTest` - 27 edges
4. `AdminInvitationTest` - 27 edges
5. `SystemSettingApiTest` - 26 edges
6. `TwoFactorLoginTest` - 25 edges
7. `ProfileTest` - 23 edges
8. `NotificationDeliveryHistoryTest` - 23 edges
9. `InvitationDeliveryServiceTest` - 22 edges
10. `AdminUserLifecycleTest` - 21 edges

## Surprising Connections (you probably didn't know these)
- `PermissionResolverTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Services/Authorization/PermissionResolverTest.php → tests/TestCase.php
- `AuditLogControllerTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/AuditLogControllerTest.php → tests/TestCase.php
- `NotificationModelsTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Models/NotificationModelsTest.php → tests/TestCase.php
- `PermissionMiddlewareTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/PermissionMiddlewareTest.php → tests/TestCase.php
- `AuthenticationTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Auth/AuthenticationTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (79 total, 71 thin omitted)

### Community 3 - "TwoFactorAuthenticatorTest"
Cohesion: 0.08
Nodes (4): ExampleTest, TwoFactorAuthenticatorTest, AllowTest, EffectivePermissionTest

### Community 11 - "InvitationActionsTest"
Cohesion: 0.13
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), InvitationActionsTest

### Community 13 - "PasswordActionsTest.php"
Cohesion: 0.15
Nodes (9): {closure#7}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+1 more)

### Community 22 - "InvitationDeliveryServiceTest.php"
Cohesion: 0.13
Nodes (12): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}() (+4 more)

### Community 24 - "InvitationActionsTest.php"
Cohesion: 0.12
Nodes (6): {closure#10}(), {closure#11}(), {closure#12}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 33 - "BloodClientTest"
Cohesion: 0.09
Nodes (16): {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+8 more)

### Community 38 - "ProfileTest.php"
Cohesion: 0.12
Nodes (3): {closure#1}(), {closure#1}(), {closure#7}()

### Community 54 - "App\Models\AuditLog"
Cohesion: 0.13
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#2}(), {closure#3}(), {closure#2}() (+4 more)

## Knowledge Gaps
- **71 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `TestCase` connect `TestCase` to `App\Models\User`, `AnnouncementControllerTest.php`, `TwoFactorLoginTest`, `NotificationDeliveryHistoryTest`, `UserControllerTest`, `NotificationDeliveryRetryServiceTest.php`, `PermissionResolverTest`, `AuditLogControllerTest`, `PasswordActionsTest.php`, `NotificationModelsTest`, `PermissionMiddlewareTest`, `AuthenticationTest`, `TwoFactorServiceTest`, `InvitationDeliveryServiceTest`, `InvitationDeliveryServiceTest.php`, `PasswordActionsTest`, `AccountLoginGatingTest`, `EmailVerificationFlowTest`, `ForcedPasswordResetTest`, `InvitationRecoveryTest`, `ProfilePasswordTest`, `AdminInvitationTest`, `ProfileTest`, `EmailChangeFlowTest`, `ProfileTest.php`, `NotificationModelsTest.php`, `NotificationDeliveryRecorderTest`, `NotificationPreferenceEnforcementTest`, `AdminAccountActivityNotificationTest`, `AdminUserLifecycleTest`, `PasswordActionsTest.php`, `TestCase.php`, `InvitationAcceptanceTest`, `AccessServiceTest`, `QueuedNotificationMailTest`?**
  _High betweenness centrality (0.122) - this node is a cross-community bridge._
- **Should `AnnouncementControllerTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.1111111111111111 - nodes in this community are weakly interconnected._
- **Why does `AdminInvitationTest` connect `AdminInvitationTest` to `App\Models\User`, `TestCase`, `InvitationDeliveryServiceTest.php`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Should `TwoFactorAuthenticatorTest` be split into smaller, more focused modules?**
  _Cohesion score 0.07586206896551724 - nodes in this community are weakly interconnected._
- **Why does `NotificationInboxTest` connect `NotificationInboxTest` to `App\Models\User`, `Tests\TestCase`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Should `NotificationInboxTest` be split into smaller, more focused modules?**
  _Cohesion score 0.11942959001782531 - nodes in this community are weakly interconnected._
- **Should `NotificationDeliveryHistoryTest` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._