# Graph Report - tests  (2026-12-24)

## Corpus Check
- 58 files · ~31,075 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1007 nodes · 2241 edges · 61 communities (7 shown, 54 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `20c7dcaa`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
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
- UserLifecycleAuthorizerTest.php
- App\Models\NotificationDelivery
- AuthPrimitivesTest.php
- PasswordActionsTest.php
- SystemSettingApiTest.php
- SystemSettingApiTest
- PassportConfigurationTest
- NotificationPreferenceEnforcementTest
- AdminAccountActivityNotificationTest
- InvitationActionsTest.php
- AdminUserLifecycleTest
- App\Models\AuditLog
- AppearanceSettingsControllerTest
- PreferencesControllerTest
- ThemePolicyServiceTest
- BrandingServiceTest
- OperationalSettingsMiddlewareTest
- SiteAnnouncementBannerTest
- PreferenceServiceTest

## God Nodes (most connected - your core abstractions)
1. `NotificationInboxTest` - 34 edges
2. `TestCase` - 34 edges
3. `AdminInvitationTest` - 27 edges
4. `InvitationActionsTest` - 27 edges
5. `SystemSettingApiTest` - 26 edges
6. `NotificationDeliveryHistoryTest` - 23 edges
7. `ProfileTest` - 23 edges
8. `TwoFactorLoginTest` - 23 edges
9. `InvitationDeliveryServiceTest` - 22 edges
10. `UserControllerTest` - 21 edges

## Surprising Connections (you probably didn't know these)
- `AuthenticationTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Auth/AuthenticationTest.php → tests/TestCase.php
- `TwoFactorLoginTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Auth/TwoFactorLoginTest.php → tests/TestCase.php
- `AnnouncementControllerTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/AnnouncementControllerTest.php → tests/TestCase.php
- `AuditLogControllerTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/AuditLogControllerTest.php → tests/TestCase.php
- `NotificationSettingsTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/NotificationSettingsTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (61 total, 54 thin omitted)

### Community 3 - "TwoFactorAuthenticatorTest"
Cohesion: 0.08
Nodes (4): ExampleTest, TwoFactorAuthenticatorTest, AllowTest, EffectivePermissionTest

### Community 9 - "AnnouncementControllerTest"
Cohesion: 0.12
Nodes (7): AnnouncementControllerTest, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 13 - "SecurityNotificationTest.php"
Cohesion: 0.11
Nodes (10): {closure#7}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+2 more)

### Community 22 - "Tests\TestCase"
Cohesion: 0.14
Nodes (13): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}() (+5 more)

### Community 41 - "AuthPrimitivesTest.php"
Cohesion: 0.06
Nodes (3): AuthPrimitivesTest, PasswordPolicyTest, ColorServiceTest

### Community 49 - "InvitationActionsTest.php"
Cohesion: 0.07
Nodes (13): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+5 more)

### Community 54 - "App\Models\AuditLog"
Cohesion: 0.13
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#2}(), {closure#3}(), {closure#2}() (+4 more)

## Knowledge Gaps
- **54 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `InvitationDeliveryServiceTest` connect `InvitationDeliveryServiceTest` to `App\Models\User`, `Tests\TestCase`, `Tests\TestCase`?**
  _High betweenness centrality (0.056) - this node is a cross-community bridge._
- **Should `AnnouncementControllerTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.1111111111111111 - nodes in this community are weakly interconnected._
- **Why does `InvitationActionsTest` connect `InvitationActionsTest.php` to `App\Models\User`, `Tests\TestCase`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Should `TwoFactorAuthenticatorTest` be split into smaller, more focused modules?**
  _Cohesion score 0.07586206896551724 - nodes in this community are weakly interconnected._
- **Why does `NotificationDeliveryHistoryTest` connect `NotificationDeliveryHistoryTest` to `App\Models\User`, `Tests\TestCase`?**
  _High betweenness centrality (0.047) - this node is a cross-community bridge._
- **Should `NotificationInboxTest` be split into smaller, more focused modules?**
  _Cohesion score 0.12701612903225806 - nodes in this community are weakly interconnected._
- **Should `NotificationDeliveryHistoryTest` be split into smaller, more focused modules?**
  _Cohesion score 0.11688311688311688 - nodes in this community are weakly interconnected._