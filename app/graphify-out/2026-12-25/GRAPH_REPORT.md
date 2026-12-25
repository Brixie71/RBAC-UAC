# Graph Report - app  (2026-12-24)

## Corpus Check
- 139 files · ~38,390 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1125 nodes · 3250 edges · 59 communities (30 shown, 29 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 307 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `20c7dcaa`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- UserNotification
- AppServiceProvider.php
- NotificationDeliveryHistoryController.php
- Allow
- SystemAnnouncementMailable
- NotificationDeliveryRecorder
- AccountLinkExpirationSettings
- Illuminate\View\View
- EmailVerificationService
- Illuminate\Database\Eloquent\Builder
- UserLevel
- RuntimeException
- InvitationLinkRequest
- Controller
- EmailVerificationLimitSettings
- Controller
- UserLevelPermission
- InvitationDeliveryService
- Illuminate\Database\Eloquent\Relations\BelongsTo
- CredentialHasher
- NotificationDeliveryRetryService.php
- AuditLogger
- ThemePolicyService
- PermissionResolver
- NotificationInboxController
- Illuminate\Database\Eloquent\Relations\HasMany
- OperationalSettings
- EmailVerificationAttemptCounter
- UserInvitation
- App\Models\User
- AnnouncementController.php
- AccessService.php
- UserNotificationPreference
- User
- UserController.php
- Closure
- Announcement
- {closure#1}
- App\Services\Audit\AuditLogger
- EnsureEmailLinkExpirationAccess
- AuditLogController.php
- ColorService
- .update
- .hash
- .log
- App\Services\Authorization\PermissionResolver
- UserEmailAddress
- AppSettings.php
- ForceLogout
- UserLevelModule.php
- ServiceClientPermission
- Illuminate\Database\Eloquent\Model
- AuditLog
- RoleAccessController
- RoleThemePolicy
- UserTwoFactorAuthentication

## God Nodes (most connected - your core abstractions)
1. `User` - 153 edges
2. `AuditLogger` - 36 edges
3. `ThemePolicyService` - 36 edges
4. `Allow` - 35 edges
5. `NotificationDelivery` - 32 edges
6. `AccountLinkExpirationSettings` - 31 edges
7. `EmailVerificationService` - 31 edges
8. `OperationalSettings` - 26 edges
9. `UserInvitation` - 25 edges
10. `Controller` - 24 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references--> `UserRole`  [EXTRACTED]
  app/Http/Controllers/UserController.php → app/Models/UserRole.php
- `{closure#1}()` --calls--> `UserEmailAddress`  [INFERRED]
  app/Actions/CompleteAccountActivationAction.php → app/Models/UserEmailAddress.php
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Http/Controllers/AuditLogController.php → app/Models/User.php
- `NotificationDeliveryHistoryController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/NotificationDeliveryHistoryController.php → app/Http/Controllers/Controller.php
- `NotificationInboxController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/NotificationInboxController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (59 total, 29 thin omitted)

### Community 0 - "UserNotification"
Cohesion: 0.11
Nodes (3): {closure#14}(), {closure#1}(), UserNotification

### Community 1 - "AppServiceProvider.php"
Cohesion: 0.13
Nodes (4): AppServiceProvider, OAuthScopes, {closure#1}(), ScopeRepository

### Community 2 - "NotificationDeliveryHistoryController.php"
Cohesion: 0.16
Nodes (7): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), NotificationDeliveryHistoryController

### Community 3 - "Allow"
Cohesion: 0.10
Nodes (14): Allow, ADD, ADMIN, ALL, DELETE, DENY, EDIT, EXPORT (+6 more)

### Community 4 - "SystemAnnouncementMailable"
Cohesion: 0.06
Nodes (11): AccessChangedMailable, DirectAccountSetupMailable, EmailChangeCancelledMailable, EmailChangeVerificationMailable, EmailVerificationMailable, InvitationLinkMailable, PasswordChangedMailable, PasswordResetMailable (+3 more)

### Community 5 - "NotificationDeliveryRecorder"
Cohesion: 0.13
Nodes (10): NotificationDelivery, AccountSecurityNotificationService, {closure#1}(), {closure#2}(), {closure#3}(), NotificationDeliveryRecorder, NotificationPreferenceChecker, {closure#1}() (+2 more)

### Community 6 - "AccountLinkExpirationSettings"
Cohesion: 0.23
Nodes (4): AcceptInvitationAction, {closure#1}(), InvitationAcceptanceController, AccountLinkExpirationSettings

### Community 8 - "EmailVerificationService"
Cohesion: 0.16
Nodes (5): {closure#1}(), CompleteAccountActivationAction, {closure#1}(), EmailVerificationController, EmailVerificationService

### Community 9 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.26
Nodes (13): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+5 more)

### Community 10 - "UserLevel"
Cohesion: 0.12
Nodes (4): UserLevel, {closure#4}(), {closure#5}(), {closure#6}()

### Community 12 - "InvitationLinkRequest"
Cohesion: 0.19
Nodes (4): {closure#1}(), InvitationLinkRequest, InvitationRateLimiter, InvitationRateLimitException

### Community 13 - "Controller"
Cohesion: 0.30
Nodes (4): TwoFactorChallengeController, TwoFactorSetupController, Controller, PendingTwoFactorLogin

### Community 14 - "EmailVerificationLimitSettings"
Cohesion: 0.11
Nodes (6): LoginController, EmailVerificationSettingsController, SystemSettingEmailVerificationLimitController, SystemSettingEmailVerificationLimitResource, EmailVerificationGate, EmailVerificationLimitSettings

### Community 15 - "Controller"
Cohesion: 0.22
Nodes (3): TwoFactorAuthenticator, {closure#2}(), TwoFactorService

### Community 17 - "InvitationDeliveryService"
Cohesion: 0.26
Nodes (4): RecoverUserInvitationAction, ResendAccountActivationAction, InvitationRecoveryController, InvitationDeliveryService

### Community 19 - "CredentialHasher"
Cohesion: 0.33
Nodes (4): ResendUserInvitationAction, CredentialHasher, InvitationCredentialGenerator, InvitationLinkRequestIssuer

### Community 20 - "NotificationDeliveryRetryService.php"
Cohesion: 0.18
Nodes (5): NotificationDeliveryRetry, {closure#1}(), {closure#2}(), NotificationDeliveryRetryService, NotificationRetryException

### Community 21 - "AuditLogger"
Cohesion: 0.06
Nodes (16): CancelUserInvitationAction, ChangeOwnPasswordAction, {closure#2}(), {closure#2}(), CompleteForcedPasswordResetAction, {closure#1}(), ForceUserPasswordResetAction, SetUserPasswordAction (+8 more)

### Community 22 - "ThemePolicyService"
Cohesion: 0.05
Nodes (11): PreferencesController, ApplyThemeContext, AppSettings, {closure#3}(), PreferenceRules, {closure#2}(), PreferenceService, BrandingService (+3 more)

### Community 23 - "PermissionResolver"
Cohesion: 0.15
Nodes (5): UserAccessController, PermissionMiddleware, {closure#1}(), AccessMatrix, PermissionResolver

### Community 24 - "NotificationInboxController"
Cohesion: 0.21
Nodes (3): AnnouncementDismissalController, NotificationInboxController, SessionHeartbeatController

### Community 29 - "App\Models\User"
Cohesion: 0.08
Nodes (5): {closure#2}(), AppearanceSettingsController, HomeController, UserEmailChangeController, LayoutService

### Community 31 - "AccessService.php"
Cohesion: 0.19
Nodes (5): UserRole, AccessService, {closure#1}(), {closure#2}(), {closure#3}()

### Community 33 - "User"
Cohesion: 0.10
Nodes (4): {closure#10}(), {closure#12}(), User, AdminAccountActivityNotificationService

### Community 34 - "UserController.php"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#13}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 39 - "App\Services\Audit\AuditLogger"
Cohesion: 0.08
Nodes (10): CancelEmailChangeAction, {closure#2}(), CompleteEmailChangeAction, IssueUserInvitationAction, {closure#2}(), RequestEmailChangeAction, EmailChangeVerificationController, ProfileController (+2 more)

### Community 41 - "AuditLogController.php"
Cohesion: 0.20
Nodes (8): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 45 - ".log"
Cohesion: 0.14
Nodes (7): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), EmailVerificationRequest, EmailVerificationException, {closure#1}()

### Community 49 - "AppSettings.php"
Cohesion: 0.33
Nodes (3): AppSetting, {closure#1}(), {closure#2}()

### Community 56 - "RoleAccessController"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#2}(), RoleAccessController

## Knowledge Gaps
- **12 isolated node(s):** `ADD`, `ADMIN`, `ALL`, `DELETE`, `DENY` (+7 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 142 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **29 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `UserNotification`, `Allow`, `SystemAnnouncementMailable`, `NotificationDeliveryRecorder`, `AccountLinkExpirationSettings`, `Illuminate\View\View`, `EmailVerificationService`, `UserLevel`, `RuntimeException`, `InvitationLinkRequest`, `Controller`, `EmailVerificationLimitSettings`, `Controller`, `InvitationDeliveryService`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `CredentialHasher`, `NotificationDeliveryRetryService.php`, `AuditLogger`, `ThemePolicyService`, `PermissionResolver`, `Illuminate\Database\Eloquent\Relations\HasMany`, `OperationalSettings`, `UserInvitation`, `App\Models\User`, `AnnouncementController.php`, `AccessService.php`, `UserNotificationPreference`, `UserController.php`, `Illuminate\Http\Request`, `Closure`, `App\Services\Audit\AuditLogger`, `AuditLogController.php`, `.hash`, `.log`, `App\Services\Authorization\PermissionResolver`, `Illuminate\Support\Str`, `AppSettings.php`, `ForceLogout`?**
  _High betweenness centrality (0.355) - this node is a cross-community bridge._
- **What connects `ADD`, `ADMIN`, `ALL` to the rest of the system?**
  _12 weakly-connected nodes found - possible missing edges._
- **Should `UserNotification` be split into smaller, more focused modules?**
  _Cohesion score 0.11428571428571428 - nodes in this community are weakly interconnected._
- **Why does `Allow` connect `Allow` to `NotificationDeliveryRetryService.php`, `Illuminate\View\View`, `App\Models\User`, `PermissionResolver`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.12631578947368421 - nodes in this community are weakly interconnected._
- **Why does `BrandingService` connect `ThemePolicyService` to `ColorService`, `Closure`, `App\Models\User`?**
  _High betweenness centrality (0.032) - this node is a cross-community bridge._
- **Should `Allow` be split into smaller, more focused modules?**
  _Cohesion score 0.09815078236130868 - nodes in this community are weakly interconnected._