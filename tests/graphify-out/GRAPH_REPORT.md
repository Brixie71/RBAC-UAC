# Graph Report - tests  (2026-12-25)

## Corpus Check
- 59 files · ~31,806 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1033 nodes · 2297 edges · 68 communities (8 shown, 60 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `35d5cf82`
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
- Illuminate\Foundation\Testing\RefreshDatabase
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
- TestCase

## God Nodes (most connected - your core abstractions)
1. `NotificationInboxTest` - 34 edges
2. `TestCase` - 28 edges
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
- `AccessServiceTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Services/Authorization/AccessServiceTest.php → tests/TestCase.php
- `AuditLogControllerTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Http/AuditLogControllerTest.php → tests/TestCase.php
- `SecurityNotificationTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/Services/Notifications/SecurityNotificationTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (68 total, 60 thin omitted)

### Community 3 - "TwoFactorAuthenticatorTest"
Cohesion: 0.08
Nodes (4): ExampleTest, TwoFactorAuthenticatorTest, AllowTest, EffectivePermissionTest

### Community 9 - "AnnouncementControllerTest"
Cohesion: 0.12
Nodes (7): AnnouncementControllerTest, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 11 - "InvitationActionsTest.php"
Cohesion: 0.12
Nodes (6): {closure#10}(), {closure#11}(), {closure#12}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 13 - "SecurityNotificationTest.php"
Cohesion: 0.08
Nodes (11): {closure#7}(), {closure#1}(), {closure#2}(), {closure#1}(), AccessServiceTest, {closure#1}(), {closure#2}(), {closure#3}() (+3 more)

### Community 22 - "Tests\TestCase"
Cohesion: 0.12
Nodes (12): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}() (+4 more)

### Community 42 - "PasswordActionsTest.php"
Cohesion: 0.14
Nodes (3): {closure#1}(), {closure#1}(), {closure#6}()

### Community 49 - "InvitationActionsTest"
Cohesion: 0.16
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), InvitationActionsTest

### Community 54 - "App\Models\AuditLog"
Cohesion: 0.13
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#2}(), {closure#3}(), {closure#2}() (+4 more)

## Knowledge Gaps
- **60 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `NotificationInboxTest` connect `NotificationInboxTest` to `App\Models\User`, `Illuminate\Foundation\Testing\RefreshDatabase`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Should `AnnouncementControllerTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.1111111111111111 - nodes in this community are weakly interconnected._
- **Why does `InvitationDeliveryServiceTest` connect `InvitationDeliveryServiceTest` to `Illuminate\Foundation\Testing\RefreshDatabase`, `Tests\TestCase`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Should `TwoFactorAuthenticatorTest` be split into smaller, more focused modules?**
  _Cohesion score 0.07586206896551724 - nodes in this community are weakly interconnected._
- **Why does `SystemSettingApiTest` connect `SystemSettingApiTest` to `App\Models\User`, `Illuminate\Foundation\Testing\RefreshDatabase`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Should `NotificationInboxTest` be split into smaller, more focused modules?**
  _Cohesion score 0.12701612903225806 - nodes in this community are weakly interconnected._
- **Should `NotificationDeliveryHistoryTest` be split into smaller, more focused modules?**
  _Cohesion score 0.11688311688311688 - nodes in this community are weakly interconnected._