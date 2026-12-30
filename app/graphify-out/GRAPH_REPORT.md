# Graph Report - app  (2026-12-26)

## Corpus Check
- 143 files · ~39,590 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1172 nodes · 3405 edges · 53 communities (29 shown, 24 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 321 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `58a0542e`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- UserNotification
- AppServiceProvider.php
- NotificationDeliveryHistoryController.php
- Allow
- Illuminate\Mail\Mailable
- AccessService.php
- AccountLinkExpirationSettings
- Illuminate\View\View
- EmailVerificationService
- Illuminate\Database\Eloquent\Builder
- UserLevel
- RuntimeException
- App\Models\User
- Illuminate\Database\Eloquent\Model
- EmailVerificationLimitSettings
- App\Http\Controllers\Controller
- ColorService
- UserInvitation
- Illuminate\Database\Eloquent\Relations\BelongsTo
- AuditLogger
- .log
- CredentialHasher
- AppSettings
- NotificationDelivery
- ThemePolicyService
- Illuminate\Database\Eloquent\Factories\HasFactory
- LayoutService
- EmailVerificationAttemptCounter
- PreferenceService
- AppearanceSettingsController
- {closure#1}
- AccessService.php
- NotificationDelivery.php
- User
- UserController.php
- BrandingService
- Carbon\CarbonInterface
- EmailVerificationRequest
- IssueUserInvitationAction.php
- Illuminate\Http\Request
- UserNotificationPreference
- .validate
- UserSessionRevocation
- .consume
- NotificationInboxController
- UserEmailAddress
- AppSettings.php
- ThemePolicyService.php

## God Nodes (most connected - your core abstractions)
1. `User` - 128 edges
2. `ThemePolicyService` - 36 edges
3. `Allow` - 35 edges
4. `EmailVerificationService` - 31 edges
5. `ForceLogout` - 29 edges
6. `AccountLinkExpirationSettings` - 28 edges
7. `AuditLogger` - 27 edges
8. `OperationalSettings` - 26 edges
9. `UserInvitation` - 25 edges
10. `CredentialHasher` - 24 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references--> `UserRole`  [EXTRACTED]
  app/Http/Controllers/UserController.php → app/Models/UserRole.php
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Http/Controllers/AuditLogController.php → app/Models/User.php
- `AccessService` --references--> `AccountSecurityNotificationService`  [EXTRACTED]
  app/Services/Authorization/AccessService.php → app/Services/Notifications/AccountSecurityNotificationService.php
- `ResendAccountActivationAction` --references--> `InvitationDeliveryService`  [EXTRACTED]
  app/Actions/ResendAccountActivationAction.php → app/Services/Notifications/InvitationDeliveryService.php
- `InvitationRecoveryController` --references--> `InvitationDeliveryService`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationRecoveryController.php → app/Services/Notifications/InvitationDeliveryService.php

## Import Cycles
- None detected.

## Communities (53 total, 24 thin omitted)

### Community 1 - "AppServiceProvider.php"
Cohesion: 0.11
Nodes (4): AppServiceProvider, OAuthScopes, {closure#1}(), ScopeRepository

### Community 2 - "NotificationDeliveryHistoryController.php"
Cohesion: 0.18
Nodes (6): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), NotificationDeliveryHistoryController

### Community 3 - "Allow"
Cohesion: 0.08
Nodes (17): PermissionMiddleware, Allow, ADD, ADMIN, ALL, DELETE, DENY, EDIT (+9 more)

### Community 4 - "Illuminate\Mail\Mailable"
Cohesion: 0.05
Nodes (16): {closure#1}(), AccessChangedMailable, {closure#1}(), {closure#2}(), RecordsNotificationDelivery, DirectAccountSetupMailable, EmailChangeCancelledMailable, EmailChangeVerificationMailable (+8 more)

### Community 5 - "AccessService.php"
Cohesion: 0.15
Nodes (3): AccountSecurityNotificationService, {closure#1}(), UserNotificationRecorder

### Community 6 - "AccountLinkExpirationSettings"
Cohesion: 0.22
Nodes (3): InvitationAcceptanceController, PasswordPolicy, AccountLinkExpirationSettings

### Community 7 - "Illuminate\View\View"
Cohesion: 0.06
Nodes (12): AnnouncementController, AuditLogController, Controller, NotificationSettingsController, PortalController, {closure#1}(), {closure#2}(), RoleAccessController (+4 more)

### Community 8 - "EmailVerificationService"
Cohesion: 0.21
Nodes (4): CompleteAccountActivationAction, ResendAccountActivationAction, EmailVerificationController, EmailVerificationService

### Community 9 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.15
Nodes (21): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}() (+13 more)

### Community 10 - "UserLevel"
Cohesion: 0.11
Nodes (6): System, UserLevel, {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 12 - "App\Models\User"
Cohesion: 0.05
Nodes (20): AcceptInvitationAction, CancelEmailChangeAction, ChangeOwnPasswordAction, {closure#2}(), {closure#2}(), CompleteEmailChangeAction, {closure#1}(), ForceUserPasswordResetAction (+12 more)

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.11
Nodes (5): Announcement, AuditLog, RoleThemePolicy, ServiceClientPermission, UserTwoFactorAuthentication

### Community 14 - "EmailVerificationLimitSettings"
Cohesion: 0.13
Nodes (6): EmailVerificationSettingsController, SystemSettingEmailVerificationLimitController, SystemSettingEmailVerificationLimitResource, SystemSetting, EmailVerificationGate, EmailVerificationLimitSettings

### Community 15 - "App\Http\Controllers\Controller"
Cohesion: 0.09
Nodes (7): LoginController, TwoFactorChallengeController, TwoFactorSetupController, PendingTwoFactorLogin, TwoFactorAuthenticator, {closure#2}(), TwoFactorService

### Community 17 - "UserInvitation"
Cohesion: 0.14
Nodes (6): {closure#1}(), {closure#1}(), RecoverUserInvitationAction, InvitationRecoveryController, UserInvitation, InvitationRateLimitException

### Community 18 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.13
Nodes (3): InvitationLinkRequest, UserLevelAssignment, UserRoleAssignment

### Community 19 - "AuditLogger"
Cohesion: 0.20
Nodes (9): CancelUserInvitationAction, CompleteForcedPasswordResetAction, ResendUserInvitationAction, ForcedPasswordResetController, AuditLogger, CredentialHasher, InvitationCredentialGenerator, InvitationLinkRequestIssuer (+1 more)

### Community 20 - ".log"
Cohesion: 0.21
Nodes (5): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 21 - "CredentialHasher"
Cohesion: 0.17
Nodes (3): {closure#2}(), PasswordResetRequest, PasswordResetException

### Community 22 - "AppSettings"
Cohesion: 0.20
Nodes (3): AppSettings, {closure#3}(), AppSettingsComposer

### Community 23 - "NotificationDelivery"
Cohesion: 0.10
Nodes (10): NotificationDelivery, NotificationDeliveryRetry, {closure#1}(), {closure#2}(), {closure#3}(), NotificationDeliveryRecorder, {closure#1}(), {closure#2}() (+2 more)

### Community 24 - "ThemePolicyService"
Cohesion: 0.18
Nodes (3): {closure#4}(), ThemePolicyService, LayoutComposer

### Community 31 - "AccessService.php"
Cohesion: 0.20
Nodes (7): UserAccessController, UserRole, AccessMatrix, AccessService, {closure#1}(), {closure#2}(), {closure#3}()

### Community 33 - "User"
Cohesion: 0.11
Nodes (3): {closure#10}(), {closure#12}(), User

### Community 34 - "UserController.php"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#13}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 40 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (9): SystemSettingAccountLinkExpirationController, ApplyRuntimeSettings, EnforceAuthorizationCodePkce, EnsureActiveAccount, EnsureEmailLinkExpirationAccess, EnsureNotInMaintenance, SystemSettingAccountLinkExpirationResource, ServiceClientAuthorizer (+1 more)

### Community 46 - "NotificationInboxController"
Cohesion: 0.14
Nodes (4): AnnouncementDismissalController, {closure#14}(), NotificationInboxController, SessionHeartbeatController

### Community 47 - "UserEmailAddress"
Cohesion: 0.22
Nodes (3): {closure#1}(), UserEmailAddress, LegacyAccountBackfill

### Community 49 - "AppSettings.php"
Cohesion: 0.29
Nodes (3): AppSetting, {closure#1}(), {closure#2}()

## Knowledge Gaps
- **12 isolated node(s):** `ADD`, `ADMIN`, `ALL`, `DELETE`, `DENY` (+7 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 152 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **24 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `UserNotification`, `Allow`, `AccessService.php`, `AccountLinkExpirationSettings`, `Illuminate\View\View`, `EmailVerificationService`, `Illuminate\Database\Eloquent\Builder`, `UserLevel`, `RuntimeException`, `App\Models\User`, `EmailVerificationLimitSettings`, `App\Http\Controllers\Controller`, `UserInvitation`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `AuditLogger`, `.log`, `CredentialHasher`, `AppSettings`, `NotificationDelivery`, `ThemePolicyService`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `LayoutService`, `PreferenceService`, `AppearanceSettingsController`, `AccessService.php`, `UserController.php`, `Carbon\CarbonInterface`, `Illuminate\Database\Eloquent\Relations\BelongsToMany`, `IssueUserInvitationAction.php`, `Illuminate\Http\Request`, `InvalidArgumentException`, `AppSettings.php`, `ThemePolicyService.php`?**
  _High betweenness centrality (0.276) - this node is a cross-community bridge._
- **What connects `ADD`, `ADMIN`, `ALL` to the rest of the system?**
  _12 weakly-connected nodes found - possible missing edges._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.11255411255411256 - nodes in this community are weakly interconnected._
- **Why does `Allow` connect `Allow` to `Illuminate\Http\Request`, `Illuminate\View\View`, `NotificationDelivery`, `AccessService.php`?**
  _High betweenness centrality (0.042) - this node is a cross-community bridge._
- **Should `Allow` be split into smaller, more focused modules?**
  _Cohesion score 0.07607843137254902 - nodes in this community are weakly interconnected._
- **Why does `UserLevel` connect `UserLevel` to `AccessService.php`, `Illuminate\Database\Eloquent\Relations\BelongsToMany`, `App\Models\User`, `Illuminate\Database\Eloquent\Model`, `Illuminate\Database\Eloquent\Factories\HasFactory`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **Should `Illuminate\Mail\Mailable` be split into smaller, more focused modules?**
  _Cohesion score 0.05399719495091164 - nodes in this community are weakly interconnected._