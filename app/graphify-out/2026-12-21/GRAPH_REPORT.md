# Graph Report - app  (2026-12-21)

## Corpus Check
- 139 files · ~37,828 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1101 nodes · 3206 edges · 54 communities (32 shown, 22 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 304 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `20c7dcaa`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- UserController.php
- AppServiceProvider.php
- Allow
- SystemAnnouncementMailable
- User
- AnnouncementController.php
- Illuminate\View\View
- EmailVerificationService
- App\Models\User
- UserLevel
- RuntimeException
- UserInvitation
- Illuminate\Http\Request
- EmailVerificationGate
- TwoFactorService
- UserLevelPermission
- EmailVerificationService
- Illuminate\Database\Eloquent\Relations\BelongsTo
- AuditLogger
- Carbon\CarbonInterface
- PasswordResetService
- ThemePolicyService
- AccessService
- NotificationInboxController
- Illuminate\Database\Eloquent\Relations\HasMany
- Closure
- EmailVerificationAttemptCounter
- Illuminate\Http\RedirectResponse
- Illuminate\Support\Facades\DB
- Illuminate\Support\Facades\DB
- .update
- Illuminate\Database\Eloquent\Model
- UserController.php
- .log
- AppSettings
- ServiceClientPermission
- Illuminate\Database\Eloquent\Relations\BelongsToMany
- PreferenceService
- App\Services\Auth\EmailVerificationService
- App\Services\Audit\AuditLogger
- LoginController.php
- BrandingService
- AdminAccountActivityNotificationService
- LayoutService
- UserInvitationController.php
- AppearanceSettingsController
- PreferenceService.php
- IssueUserInvitationAction.php
- AppSettings.php
- NotificationDeliveryRetry.php
- .validate

## God Nodes (most connected - your core abstractions)
1. `User` - 163 edges
2. `ThemePolicyService` - 42 edges
3. `AuditLogger` - 36 edges
4. `NotificationDelivery` - 36 edges
5. `Allow` - 36 edges
6. `EmailVerificationService` - 31 edges
7. `AccountLinkExpirationSettings` - 31 edges
8. `OperationalSettings` - 29 edges
9. `AppSettings` - 28 edges
10. `UserInvitation` - 25 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Http/Controllers/AuditLogController.php → app/Models/User.php
- `{closure#1}()` --references--> `NotificationDelivery`  [EXTRACTED]
  app/Http/Controllers/NotificationDeliveryHistoryController.php → app/Models/NotificationDelivery.php
- `AnnouncementController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AnnouncementController.php → app/Http/Controllers/Controller.php
- `AnnouncementDismissalController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AnnouncementDismissalController.php → app/Http/Controllers/Controller.php
- `AppearanceSettingsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AppearanceSettingsController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (54 total, 22 thin omitted)

### Community 0 - "UserController.php"
Cohesion: 0.07
Nodes (23): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}() (+15 more)

### Community 1 - "AppServiceProvider.php"
Cohesion: 0.12
Nodes (4): AppServiceProvider, OAuthScopes, {closure#1}(), ScopeRepository

### Community 3 - "Allow"
Cohesion: 0.07
Nodes (16): PermissionMiddleware, Allow, ADD, ADMIN, ALL, DELETE, DENY, EDIT (+8 more)

### Community 4 - "SystemAnnouncementMailable"
Cohesion: 0.06
Nodes (12): NotificationDeliveryHistoryController, AccessChangedMailable, DirectAccountSetupMailable, EmailChangeCancelledMailable, EmailChangeVerificationMailable, EmailVerificationMailable, InvitationLinkMailable, PasswordChangedMailable (+4 more)

### Community 5 - "User"
Cohesion: 0.07
Nodes (14): NotificationDelivery, NotificationDeliveryRetry, User, AccountSecurityNotificationService, {closure#1}(), {closure#2}(), {closure#3}(), NotificationDeliveryRecorder (+6 more)

### Community 7 - "Illuminate\View\View"
Cohesion: 0.13
Nodes (4): AuditLogController, HomeController, NotificationSettingsController, VIEW

### Community 8 - "EmailVerificationService"
Cohesion: 0.17
Nodes (4): ResendAccountActivationAction, EmailVerificationController, EmailVerificationRequest, EmailVerificationService

### Community 9 - "App\Models\User"
Cohesion: 0.11
Nodes (7): {closure#1}(), ForceUserPasswordResetAction, {closure#2}(), SetUserPasswordAction, UserEmailChangeController, UserPasswordController, UserLifecycleAuthorizer

### Community 10 - "UserLevel"
Cohesion: 0.17
Nodes (4): UserLevel, {closure#4}(), {closure#5}(), {closure#6}()

### Community 11 - "RuntimeException"
Cohesion: 0.11
Nodes (5): {closure#1}(), EmailVerificationRateLimitException, InvitationLinkException, {closure#1}(), NotificationRetryException

### Community 12 - "UserInvitation"
Cohesion: 0.16
Nodes (5): CancelUserInvitationAction, {closure#1}(), {closure#1}(), {closure#1}(), UserInvitation

### Community 13 - "Illuminate\Http\Request"
Cohesion: 0.17
Nodes (4): TwoFactorChallengeController, TwoFactorSetupController, Controller, PendingTwoFactorLogin

### Community 14 - "EmailVerificationGate"
Cohesion: 0.18
Nodes (4): EmailVerificationSettingsController, SystemSettingEmailVerificationLimitController, SystemSetting, EmailVerificationLimitSettings

### Community 15 - "TwoFactorService"
Cohesion: 0.10
Nodes (4): TwoFactorAuthenticator, {closure#2}(), TwoFactorService, ColorService

### Community 17 - "EmailVerificationService"
Cohesion: 0.15
Nodes (4): InvitationAcceptanceController, InvitationRecoveryController, InvitationDeliveryService, AccountLinkExpirationSettings

### Community 18 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.12
Nodes (3): InvitationLinkRequest, UserLevelAssignment, UserRoleAssignment

### Community 19 - "AuditLogger"
Cohesion: 0.29
Nodes (6): RecoverUserInvitationAction, ResendUserInvitationAction, AuditLogger, CredentialHasher, InvitationCredentialGenerator, InvitationLinkRequestIssuer

### Community 20 - "Carbon\CarbonInterface"
Cohesion: 0.26
Nodes (3): {closure#1}(), InvitationRateLimiter, InvitationRateLimitException

### Community 21 - "PasswordResetService"
Cohesion: 0.12
Nodes (7): {closure#2}(), CompleteForcedPasswordResetAction, ForcedPasswordResetController, PasswordResetRequest, PasswordPolicy, PasswordResetException, PasswordResetService

### Community 22 - "ThemePolicyService"
Cohesion: 0.15
Nodes (3): {closure#4}(), ThemePolicyService, LayoutComposer

### Community 23 - "AccessService"
Cohesion: 0.13
Nodes (8): RoleAccessController, {closure#2}(), UserRole, AccessMatrix, AccessService, {closure#1}(), {closure#2}(), {closure#3}()

### Community 24 - "NotificationInboxController"
Cohesion: 0.17
Nodes (3): AnnouncementDismissalController, NotificationInboxController, SessionHeartbeatController

### Community 25 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.10
Nodes (3): System, UserLevelModule, {closure#3}()

### Community 26 - "Closure"
Cohesion: 0.07
Nodes (9): ApplyRuntimeSettings, EnforceAuthorizationCodePkce, EnsureActiveAccount, EnsureEmailLinkExpirationAccess, EnsureNotInMaintenance, EnsureSessionNotRevoked, ForceLogout, ServiceClientAuthorizer (+1 more)

### Community 29 - "Illuminate\Support\Facades\DB"
Cohesion: 0.14
Nodes (3): {closure#2}(), {closure#2}(), LegacyAccountBackfill

### Community 31 - ".update"
Cohesion: 0.20
Nodes (3): SystemSettingAccountLinkExpirationController, SystemSettingAccountLinkExpirationResource, SystemSettingEmailVerificationLimitResource

### Community 32 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.15
Nodes (4): AuditLog, RoleThemePolicy, UserNotificationPreference, UserTwoFactorAuthentication

### Community 33 - "UserController.php"
Cohesion: 0.12
Nodes (11): {closure#1}(), {closure#10}(), {closure#12}(), {closure#13}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+3 more)

### Community 34 - ".log"
Cohesion: 0.13
Nodes (8): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), UserEmailAddress, EmailVerificationException

### Community 35 - "AppSettings"
Cohesion: 0.18
Nodes (3): AppSettings, {closure#3}(), AppSettingsComposer

### Community 39 - "App\Services\Auth\EmailVerificationService"
Cohesion: 0.36
Nodes (3): AcceptInvitationAction, CompleteEmailChangeAction, EmailChangeVerificationController

### Community 49 - "AppSettings.php"
Cohesion: 0.33
Nodes (3): AppSetting, {closure#1}(), {closure#2}()

## Knowledge Gaps
- **12 isolated node(s):** `ADD`, `ADMIN`, `ALL`, `DELETE`, `DENY` (+7 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 140 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **22 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `UserController.php`, `ThemePolicyService.php`, `Allow`, `SystemAnnouncementMailable`, `AnnouncementController.php`, `Illuminate\View\View`, `EmailVerificationService`, `App\Models\User`, `UserLevel`, `RuntimeException`, `UserInvitation`, `Illuminate\Http\Request`, `EmailVerificationGate`, `TwoFactorService`, `EmailVerificationService`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `AuditLogger`, `Carbon\CarbonInterface`, `PasswordResetService`, `ThemePolicyService`, `AccessService`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Closure`, `Illuminate\Http\RedirectResponse`, `Illuminate\Support\Facades\DB`, `Illuminate\Support\Facades\DB`, `UserController.php`, `.log`, `AppSettings`, `Illuminate\Database\Eloquent\Relations\BelongsToMany`, `PreferenceService`, `App\Services\Auth\EmailVerificationService`, `LoginController.php`, `BrandingService`, `AdminAccountActivityNotificationService`, `LayoutService`, `AppearanceSettingsController`, `PreferenceService.php`, `IssueUserInvitationAction.php`, `AppSettings.php`?**
  _High betweenness centrality (0.390) - this node is a cross-community bridge._
- **What connects `ADD`, `ADMIN`, `ALL` to the rest of the system?**
  _12 weakly-connected nodes found - possible missing edges._
- **Should `UserController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.07419712070874862 - nodes in this community are weakly interconnected._
- **Why does `Allow` connect `Allow` to `UserController.php`, `User`, `Illuminate\View\View`, `App\Models\User`, `Illuminate\Http\RedirectResponse`?**
  _High betweenness centrality (0.061) - this node is a cross-community bridge._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.11904761904761904 - nodes in this community are weakly interconnected._
- **Why does `AccountLinkExpirationSettings` connect `EmailVerificationService` to `.log`, `SystemAnnouncementMailable`, `EmailVerificationService`, `UserInvitation`, `EmailVerificationGate`, `TwoFactorService`, `AuditLogger`, `Carbon\CarbonInterface`, `.update`?**
  _High betweenness centrality (0.031) - this node is a cross-community bridge._
- **Should `Allow` be split into smaller, more focused modules?**
  _Cohesion score 0.07215686274509804 - nodes in this community are weakly interconnected._