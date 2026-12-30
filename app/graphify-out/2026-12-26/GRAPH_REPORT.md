# Graph Report - app  (2026-12-25)

## Corpus Check
- 140 files · ~38,758 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1139 nodes · 3307 edges · 60 communities (33 shown, 27 thin omitted)
- Extraction: 90% EXTRACTED · 10% INFERRED · 0% AMBIGUOUS · INFERRED: 320 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `35d5cf82`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- UserNotification
- AppServiceProvider.php
- NotificationDeliveryHistoryController.php
- Allow
- Illuminate\Mail\Mailable
- NotificationDeliveryRecorder
- AccountLinkExpirationSettings
- Illuminate\Http\Request
- EmailVerificationService
- Illuminate\Database\Eloquent\Builder
- UserLevel
- RuntimeException
- App\Services\Audit\AuditLogger
- .isEnabled
- EmailVerificationLimitSettings
- Controller
- UserLevelPermission
- RecoverUserInvitationAction
- Illuminate\Database\Eloquent\Relations\BelongsTo
- UserInvitation
- .log
- CredentialHasher
- AppSettings
- NotificationDelivery
- ThemePolicyService
- Illuminate\Database\Eloquent\Relations\HasMany
- OperationalSettings
- EmailVerificationAttemptCounter
- PreferenceService
- App\Models\User
- UserController
- AccessService.php
- PasswordChangedMailable
- User
- UserController.php
- App\Services\Notifications\InvitationDeliveryService
- Closure
- Illuminate\Database\Eloquent\Relations\BelongsToMany
- UserPasswordController.php
- App\Services\Auth\EmailVerificationService
- EnsureEmailLinkExpirationAccess
- AuditLogController.php
- .validate
- UserNotification.php
- .log
- App\Services\Authorization\PermissionResolver
- LegacyAccountBackfill.php
- SystemAnnouncementMailable
- AppSettings.php
- App\Models\User
- ThemePolicyService.php

## God Nodes (most connected - your core abstractions)
1. `User` - 139 edges
2. `ThemePolicyService` - 36 edges
3. `Allow` - 35 edges
4. `ForceLogout` - 32 edges
5. `NotificationDelivery` - 32 edges
6. `AccountLinkExpirationSettings` - 31 edges
7. `EmailVerificationService` - 31 edges
8. `AuditLogger` - 27 edges
9. `OperationalSettings` - 26 edges
10. `UserInvitation` - 25 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references--> `UserRole`  [EXTRACTED]
  app/Http/Controllers/UserController.php → app/Models/UserRole.php
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Http/Controllers/AuditLogController.php → app/Models/User.php
- `ChangeOwnPasswordAction` --references--> `ForceLogout`  [EXTRACTED]
  app/Actions/ChangeOwnPasswordAction.php → app/Services/Authorization/ForceLogout.php
- `ForceUserPasswordResetAction` --references--> `ForceLogout`  [EXTRACTED]
  app/Actions/ForceUserPasswordResetAction.php → app/Services/Authorization/ForceLogout.php
- `SetUserPasswordAction` --references--> `ForceLogout`  [EXTRACTED]
  app/Actions/SetUserPasswordAction.php → app/Services/Authorization/ForceLogout.php

## Import Cycles
- None detected.

## Communities (60 total, 27 thin omitted)

### Community 1 - "AppServiceProvider.php"
Cohesion: 0.13
Nodes (4): AppServiceProvider, OAuthScopes, {closure#1}(), ScopeRepository

### Community 2 - "NotificationDeliveryHistoryController.php"
Cohesion: 0.17
Nodes (7): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), NotificationDeliveryHistoryController

### Community 3 - "Allow"
Cohesion: 0.05
Nodes (22): PermissionMiddleware, {closure#1}(), NotificationDeliveryRetry, Allow, ADD, ADMIN, ALL, DELETE (+14 more)

### Community 4 - "Illuminate\Mail\Mailable"
Cohesion: 0.17
Nodes (7): AccessChangedMailable, DirectAccountSetupMailable, EmailChangeCancelledMailable, EmailChangeVerificationMailable, EmailVerificationMailable, InvitationLinkMailable, PasswordResetMailable

### Community 5 - "NotificationDeliveryRecorder"
Cohesion: 0.19
Nodes (6): AccountSecurityNotificationService, NotificationDeliveryRecorder, NotificationPreferenceChecker, {closure#1}(), SystemAnnouncementNotificationService, UserNotificationRecorder

### Community 6 - "AccountLinkExpirationSettings"
Cohesion: 0.18
Nodes (4): {closure#1}(), InvitationAcceptanceController, InvitationDeliveryService, AccountLinkExpirationSettings

### Community 7 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (18): AnnouncementController, AnnouncementDismissalController, AuditLogController, LoginController, TwoFactorChallengeController, TwoFactorSetupController, Controller, NotificationInboxController (+10 more)

### Community 8 - "EmailVerificationService"
Cohesion: 0.15
Nodes (6): {closure#1}(), CompleteAccountActivationAction, {closure#1}(), ResendAccountActivationAction, EmailVerificationController, EmailVerificationService

### Community 9 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.26
Nodes (13): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+5 more)

### Community 10 - "UserLevel"
Cohesion: 0.19
Nodes (4): UserLevel, {closure#4}(), {closure#5}(), {closure#6}()

### Community 11 - "RuntimeException"
Cohesion: 0.14
Nodes (3): {closure#1}(), EmailVerificationRateLimitException, InvitationLinkException

### Community 12 - "App\Services\Audit\AuditLogger"
Cohesion: 0.19
Nodes (4): {closure#2}(), ForceUserPasswordResetAction, {closure#2}(), SetUserPasswordAction

### Community 13 - ".isEnabled"
Cohesion: 0.20
Nodes (3): CancelEmailChangeAction, RequestEmailChangeAction, ProfileController

### Community 14 - "EmailVerificationLimitSettings"
Cohesion: 0.09
Nodes (8): EmailVerificationSettingsController, SystemSettingAccountLinkExpirationController, SystemSettingEmailVerificationLimitController, SystemSettingAccountLinkExpirationResource, SystemSettingEmailVerificationLimitResource, SystemSetting, EmailVerificationGate, EmailVerificationLimitSettings

### Community 15 - "Controller"
Cohesion: 0.15
Nodes (4): UserTwoFactorAuthentication, TwoFactorAuthenticator, {closure#2}(), TwoFactorService

### Community 17 - "RecoverUserInvitationAction"
Cohesion: 0.29
Nodes (3): RecoverUserInvitationAction, InvitationRecoveryController, InvitationRateLimitException

### Community 18 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.07
Nodes (8): AuditLog, InvitationLinkRequest, RoleThemePolicy, ServiceClientPermission, UserLevelAssignment, UserNotificationPreference, UserRoleAssignment, UserSessionRevocation

### Community 19 - "UserInvitation"
Cohesion: 0.13
Nodes (6): {closure#1}(), ResendUserInvitationAction, UserInvitation, InvitationCredentialGenerator, InvitationLinkRequestIssuer, InvitationRateLimiter

### Community 20 - ".log"
Cohesion: 0.16
Nodes (6): CancelUserInvitationAction, {closure#1}(), {closure#1}(), {closure#1}(), AuditLogger, {closure#1}()

### Community 21 - "CredentialHasher"
Cohesion: 0.14
Nodes (7): {closure#2}(), CompleteForcedPasswordResetAction, ForcedPasswordResetController, PasswordResetRequest, CredentialHasher, PasswordResetException, PasswordResetService

### Community 22 - "AppSettings"
Cohesion: 0.18
Nodes (3): ApplyThemeContext, AppSettings, AppSettingsComposer

### Community 23 - "NotificationDelivery"
Cohesion: 0.18
Nodes (5): NotificationDelivery, {closure#1}(), {closure#2}(), {closure#3}(), SecurityNotificationRetryService

### Community 25 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.09
Nodes (3): System, UserLevelModule, {closure#3}()

### Community 29 - "App\Models\User"
Cohesion: 0.06
Nodes (5): AppearanceSettingsController, HomeController, BrandingService, ColorService, LayoutService

### Community 31 - "AccessService.php"
Cohesion: 0.19
Nodes (5): UserRole, AccessService, {closure#1}(), {closure#2}(), {closure#3}()

### Community 33 - "User"
Cohesion: 0.12
Nodes (3): {closure#10}(), {closure#12}(), User

### Community 34 - "UserController.php"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#13}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 36 - "Closure"
Cohesion: 0.18
Nodes (3): ApplyRuntimeSettings, EnforceAuthorizationCodePkce, EnsureActiveAccount

### Community 39 - "App\Services\Auth\EmailVerificationService"
Cohesion: 0.15
Nodes (5): AcceptInvitationAction, CompleteEmailChangeAction, IssueUserInvitationAction, EmailChangeVerificationController, AdminAccountActivityNotificationService

### Community 41 - "AuditLogController.php"
Cohesion: 0.20
Nodes (8): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 45 - ".log"
Cohesion: 0.15
Nodes (5): {closure#1}(), {closure#1}(), EmailVerificationRequest, UserEmailAddress, EmailVerificationException

### Community 49 - "AppSettings.php"
Cohesion: 0.22
Nodes (4): AppSetting, {closure#1}(), {closure#2}(), {closure#3}()

### Community 50 - "App\Models\User"
Cohesion: 0.16
Nodes (6): {closure#2}(), {closure#1}(), {closure#2}(), EnsureSessionNotRevoked, ForceLogout, UserLifecycleAuthorizer

## Knowledge Gaps
- **12 isolated node(s):** `ADD`, `ADMIN`, `ALL`, `DELETE`, `DENY` (+7 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 146 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **27 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `UserNotification`, `Allow`, `Illuminate\Mail\Mailable`, `NotificationDeliveryRecorder`, `AccountLinkExpirationSettings`, `Illuminate\Http\Request`, `EmailVerificationService`, `UserLevel`, `RuntimeException`, `App\Services\Audit\AuditLogger`, `.isEnabled`, `EmailVerificationLimitSettings`, `Controller`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `UserInvitation`, `.log`, `CredentialHasher`, `AppSettings`, `NotificationDelivery`, `ThemePolicyService`, `Illuminate\Database\Eloquent\Relations\HasMany`, `OperationalSettings`, `PreferenceService`, `App\Models\User`, `UserController`, `AccessService.php`, `PasswordChangedMailable`, `UserController.php`, `Closure`, `Illuminate\Database\Eloquent\Relations\BelongsToMany`, `App\Services\Auth\EmailVerificationService`, `AuditLogController.php`, `App\Services\Authorization\PermissionResolver`, `SystemAnnouncementMailable`, `AppSettings.php`, `ThemePolicyService.php`?**
  _High betweenness centrality (0.332) - this node is a cross-community bridge._
- **What connects `ADD`, `ADMIN`, `ALL` to the rest of the system?**
  _12 weakly-connected nodes found - possible missing edges._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.12631578947368421 - nodes in this community are weakly interconnected._
- **Why does `Allow` connect `Allow` to `Illuminate\Http\Request`?**
  _High betweenness centrality (0.038) - this node is a cross-community bridge._
- **Should `Allow` be split into smaller, more focused modules?**
  _Cohesion score 0.050721954831543875 - nodes in this community are weakly interconnected._
- **Why does `ThemePolicyService` connect `ThemePolicyService` to `Closure`, `Illuminate\Http\Request`, `App\Services\Audit\AuditLogger`, `App\Services\Authorization\PermissionResolver`, `ThemePolicyService.php`, `AppSettings`, `PreferenceService`, `App\Models\User`?**
  _High betweenness centrality (0.029) - this node is a cross-community bridge._
- **Should `Illuminate\Http\Request` be split into smaller, more focused modules?**
  _Cohesion score 0.053211351755041075 - nodes in this community are weakly interconnected._