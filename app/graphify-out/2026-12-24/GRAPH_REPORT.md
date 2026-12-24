# Graph Report - app  (2026-12-24)

## Corpus Check
- 139 files · ~38,025 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1109 nodes · 3215 edges · 57 communities (28 shown, 29 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 305 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `20c7dcaa`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- UserController.php
- AppServiceProvider.php
- Illuminate\Validation\ValidationException
- Allow
- SystemAnnouncementMailable
- NotificationDeliveryRecorder
- AccountLinkExpirationSettings
- Illuminate\View\View
- EmailVerificationService
- App\Models\User
- UserLevel
- RuntimeException
- UserInvitation
- Illuminate\Http\Request
- EmailVerificationLimitSettings
- Controller
- UserLevelPermission
- InvitationDeliveryService
- Illuminate\Database\Eloquent\Relations\BelongsTo
- AuditLogger
- NotificationDelivery
- .log
- ThemePolicyService
- UserRole
- NotificationInboxController
- Illuminate\Database\Eloquent\Relations\HasMany
- OperationalSettings
- EmailVerificationAttemptCounter
- Illuminate\Http\RedirectResponse
- AppearanceSettingsController
- AnnouncementController.php
- AccessService.php
- Illuminate\Database\Eloquent\Model
- User
- AccessService
- AppSettings
- Closure
- Illuminate\Database\Eloquent\Relations\BelongsToMany
- PreferenceService
- App\Services\Audit\AuditLogger
- EnsureEmailLinkExpirationAccess
- App\Services\Settings\EmailVerificationGate
- ColorService
- .update
- LayoutService
- .consume
- App\Services\Authorization\PermissionResolver
- BrandingService
- AppSettings.php
- NotificationDelivery.php
- AppServiceProvider.php
- ServiceClientPermission
- UserPreference

## God Nodes (most connected - your core abstractions)
1. `User` - 153 edges
2. `ThemePolicyService` - 36 edges
3. `Allow` - 36 edges
4. `AuditLogger` - 36 edges
5. `NotificationDelivery` - 36 edges
6. `EmailVerificationService` - 31 edges
7. `AccountLinkExpirationSettings` - 31 edges
8. `OperationalSettings` - 26 edges
9. `UserInvitation` - 25 edges
10. `Controller` - 24 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `System`  [EXTRACTED]
  app/Services/Authorization/AccessMatrix.php → app/Models/System.php
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Http/Controllers/AuditLogController.php → app/Models/User.php
- `AppearanceSettingsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AppearanceSettingsController.php → app/Http/Controllers/Controller.php
- `AppearanceSettingsController` --references--> `LayoutService`  [EXTRACTED]
  app/Http/Controllers/AppearanceSettingsController.php → app/Services/Theme/LayoutService.php
- `UserController` --references--> `LayoutService`  [EXTRACTED]
  app/Http/Controllers/UserController.php → app/Services/Theme/LayoutService.php

## Import Cycles
- None detected.

## Communities (57 total, 29 thin omitted)

### Community 0 - "UserController.php"
Cohesion: 0.09
Nodes (19): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}() (+11 more)

### Community 1 - "AppServiceProvider.php"
Cohesion: 0.21
Nodes (3): OAuthScopes, {closure#1}(), ScopeRepository

### Community 3 - "Allow"
Cohesion: 0.08
Nodes (16): PermissionMiddleware, Allow, ADD, ADMIN, ALL, DELETE, DENY, EDIT (+8 more)

### Community 4 - "SystemAnnouncementMailable"
Cohesion: 0.06
Nodes (10): AccessChangedMailable, DirectAccountSetupMailable, EmailChangeCancelledMailable, EmailChangeVerificationMailable, EmailVerificationMailable, InvitationLinkMailable, PasswordChangedMailable, PasswordResetMailable (+2 more)

### Community 5 - "NotificationDeliveryRecorder"
Cohesion: 0.19
Nodes (6): AccountSecurityNotificationService, NotificationDeliveryRecorder, NotificationPreferenceChecker, {closure#1}(), SystemAnnouncementNotificationService, UserNotificationRecorder

### Community 6 - "AccountLinkExpirationSettings"
Cohesion: 0.20
Nodes (4): {closure#1}(), {closure#1}(), InvitationAcceptanceController, AccountLinkExpirationSettings

### Community 7 - "Illuminate\View\View"
Cohesion: 0.17
Nodes (3): AuditLogController, NotificationSettingsController, VIEW

### Community 8 - "EmailVerificationService"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#1}(), ResendAccountActivationAction, EmailVerificationController, EmailVerificationRequest, EmailVerificationService

### Community 9 - "App\Models\User"
Cohesion: 0.13
Nodes (5): {closure#2}(), SetUserPasswordAction, UserEmailChangeController, UserPasswordController, UserLifecycleAuthorizer

### Community 10 - "UserLevel"
Cohesion: 0.15
Nodes (5): UserLevel, {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 11 - "RuntimeException"
Cohesion: 0.15
Nodes (3): {closure#1}(), EmailVerificationRateLimitException, InvitationLinkException

### Community 12 - "UserInvitation"
Cohesion: 0.13
Nodes (6): {closure#1}(), {closure#1}(), UserInvitation, {closure#1}(), InvitationRateLimiter, InvitationRateLimitException

### Community 13 - "Illuminate\Http\Request"
Cohesion: 0.21
Nodes (4): TwoFactorChallengeController, TwoFactorSetupController, Controller, PendingTwoFactorLogin

### Community 14 - "EmailVerificationLimitSettings"
Cohesion: 0.23
Nodes (3): EmailVerificationSettingsController, EmailVerificationGate, EmailVerificationLimitSettings

### Community 15 - "Controller"
Cohesion: 0.18
Nodes (3): TwoFactorAuthenticator, {closure#2}(), TwoFactorService

### Community 17 - "InvitationDeliveryService"
Cohesion: 0.24
Nodes (3): RecoverUserInvitationAction, InvitationRecoveryController, InvitationDeliveryService

### Community 18 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.11
Nodes (4): InvitationLinkRequest, UserLevelAssignment, UserRoleAssignment, UserTwoFactorAuthentication

### Community 19 - "AuditLogger"
Cohesion: 0.18
Nodes (10): CancelUserInvitationAction, CompleteForcedPasswordResetAction, ForceUserPasswordResetAction, ResendUserInvitationAction, ForcedPasswordResetController, AuditLogger, CredentialHasher, InvitationCredentialGenerator (+2 more)

### Community 20 - "NotificationDelivery"
Cohesion: 0.08
Nodes (15): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), NotificationDeliveryHistoryController, NotificationDelivery, NotificationDeliveryRetry, {closure#1}() (+7 more)

### Community 21 - ".log"
Cohesion: 0.12
Nodes (6): {closure#2}(), {closure#1}(), {closure#1}(), PasswordResetRequest, PasswordPolicy, PasswordResetException

### Community 23 - "UserRole"
Cohesion: 0.21
Nodes (5): RoleAccessController, UserAccessController, {closure#2}(), UserRole, AccessMatrix

### Community 24 - "NotificationInboxController"
Cohesion: 0.13
Nodes (4): AnnouncementDismissalController, NotificationInboxController, PreferencesController, SessionHeartbeatController

### Community 31 - "AccessService.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 32 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.12
Nodes (6): {closure#1}(), AuditLog, RoleThemePolicy, SystemSetting, UserEmailAddress, UserNotificationPreference

### Community 33 - "User"
Cohesion: 0.09
Nodes (4): {closure#10}(), {closure#12}(), User, AdminAccountActivityNotificationService

### Community 36 - "Closure"
Cohesion: 0.20
Nodes (4): EnforceAuthorizationCodePkce, EnsureActiveAccount, EnsureSessionNotRevoked, ForceLogout

### Community 39 - "App\Services\Audit\AuditLogger"
Cohesion: 0.06
Nodes (22): AcceptInvitationAction, CancelEmailChangeAction, ChangeOwnPasswordAction, {closure#2}(), CompleteAccountActivationAction, {closure#2}(), CompleteEmailChangeAction, IssueUserInvitationAction (+14 more)

### Community 49 - "AppSettings.php"
Cohesion: 0.25
Nodes (4): AppSetting, {closure#1}(), {closure#2}(), {closure#3}()

## Knowledge Gaps
- **12 isolated node(s):** `ADD`, `ADMIN`, `ALL`, `DELETE`, `DENY` (+7 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 142 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **29 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `UserController.php`, `Illuminate\Validation\ValidationException`, `Allow`, `SystemAnnouncementMailable`, `NotificationDeliveryRecorder`, `AccountLinkExpirationSettings`, `Illuminate\View\View`, `EmailVerificationService`, `App\Models\User`, `UserLevel`, `RuntimeException`, `UserInvitation`, `Illuminate\Http\Request`, `EmailVerificationLimitSettings`, `Controller`, `InvitationDeliveryService`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `AuditLogger`, `NotificationDelivery`, `.log`, `ThemePolicyService`, `UserRole`, `Illuminate\Database\Eloquent\Relations\HasMany`, `OperationalSettings`, `Illuminate\Http\RedirectResponse`, `AppearanceSettingsController`, `AnnouncementController.php`, `AccessService.php`, `Illuminate\Database\Eloquent\Model`, `AccessService`, `AppSettings`, `Closure`, `Illuminate\Database\Eloquent\Relations\BelongsToMany`, `PreferenceService`, `App\Services\Audit\AuditLogger`, `App\Services\Authorization\PermissionResolver`, `BrandingService`, `InvalidArgumentException`, `AppSettings.php`, `UserPreference`, `Illuminate\Validation\ValidationException`?**
  _High betweenness centrality (0.377) - this node is a cross-community bridge._
- **What connects `ADD`, `ADMIN`, `ALL` to the rest of the system?**
  _12 weakly-connected nodes found - possible missing edges._
- **Should `UserController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.08858858858858859 - nodes in this community are weakly interconnected._
- **Why does `Allow` connect `Allow` to `App\Models\User`, `NotificationDelivery`, `Illuminate\View\View`, `UserRole`?**
  _High betweenness centrality (0.058) - this node is a cross-community bridge._
- **Should `Allow` be split into smaller, more focused modules?**
  _Cohesion score 0.07890070921985816 - nodes in this community are weakly interconnected._
- **Why does `NotificationDelivery` connect `NotificationDelivery` to `Illuminate\Database\Eloquent\Model`, `User`, `AccessService`, `SystemAnnouncementMailable`, `NotificationDeliveryRecorder`, `Illuminate\View\View`, `NotificationDelivery.php`, `Illuminate\Database\Eloquent\Relations\HasMany`?**
  _High betweenness centrality (0.034) - this node is a cross-community bridge._
- **Should `SystemAnnouncementMailable` be split into smaller, more focused modules?**
  _Cohesion score 0.06345848757271286 - nodes in this community are weakly interconnected._