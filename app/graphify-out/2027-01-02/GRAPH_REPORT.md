# Graph Report - app  (2027-01-02)

## Corpus Check
- 143 files · ~41,404 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1207 nodes · 3489 edges · 61 communities (31 shown, 30 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 324 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `95368201`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Http\RedirectResponse
- AppServiceProvider.php
- UserController.php
- Allow
- Illuminate\Mail\Mailable
- ThemePolicyService
- AccountLinkExpirationSettings
- Illuminate\View\View
- EmailVerificationService
- EnsureEmailLinkExpirationAccess.php
- OperationalSettings
- App\Services\Audit\AuditLogger
- App\Services\Auth\EmailVerificationService
- Illuminate\Database\Eloquent\Model
- Illuminate\Http\Request
- TwoFactorService
- BrandingService
- ThemePolicyService.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- AuditLogger
- Illuminate\Http\JsonResponse
- CredentialHasher
- AppSettings
- NotificationDelivery
- PreferenceService
- User
- ForceLogout
- EmailVerificationAttemptCounter
- BloodClient
- App\Http\Controllers\Controller
- {closure#1}
- NotificationDeliveryHistoryController.php
- UserInvitation
- Illuminate\Database\Eloquent\Relations\HasMany
- Illuminate\Database\Eloquent\Builder
- NotificationInboxController
- UserLevel
- UserLevelPermission
- App\Services\Settings\EmailVerificationGate
- EmailVerificationLimitSettings
- Closure
- AuditLogController.php
- ModuleRegistry
- .update
- RuntimeException
- App\Models\User
- UserEmailAddress
- UserNotification
- UserPasswordController.php
- App\Services\Authorization\PermissionResolver
- Carbon\CarbonInterface
- UserSessionRevocation
- AppSettings.php
- UserNotificationPreference
- AccessService.php
- RoleThemePolicy
- ModuleRegistry.php

## God Nodes (most connected - your core abstractions)
1. `User` - 128 edges
2. `Allow` - 35 edges
3. `ThemePolicyService` - 33 edges
4. `EmailVerificationService` - 31 edges
5. `ForceLogout` - 29 edges
6. `AccountLinkExpirationSettings` - 28 edges
7. `AuditLogger` - 27 edges
8. `OperationalSettings` - 26 edges
9. `BloodClient` - 25 edges
10. `UserInvitation` - 25 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Http/Controllers/AuditLogController.php → app/Models/User.php
- `{closure#1}()` --calls--> `UserEmailAddress`  [INFERRED]
  app/Actions/CompleteAccountActivationAction.php → app/Models/UserEmailAddress.php
- `{closure#2}()` --references--> `UserRole`  [EXTRACTED]
  app/Http/Controllers/UserController.php → app/Models/UserRole.php
- `ProfileController` --references--> `CancelEmailChangeAction`  [EXTRACTED]
  app/Http/Controllers/ProfileController.php → app/Actions/CancelEmailChangeAction.php
- `ProfileController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/ProfileController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (61 total, 30 thin omitted)

### Community 1 - "AppServiceProvider.php"
Cohesion: 0.11
Nodes (4): AppServiceProvider, OAuthScopes, {closure#1}(), ScopeRepository

### Community 2 - "UserController.php"
Cohesion: 0.14
Nodes (10): {closure#1}(), {closure#10}(), {closure#12}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+2 more)

### Community 3 - "Allow"
Cohesion: 0.10
Nodes (14): Allow, ADD, ADMIN, ALL, DELETE, DENY, EDIT, EXPORT (+6 more)

### Community 4 - "Illuminate\Mail\Mailable"
Cohesion: 0.06
Nodes (15): {closure#1}(), AccessChangedMailable, {closure#1}(), {closure#2}(), RecordsNotificationDelivery, DirectAccountSetupMailable, EmailChangeCancelledMailable, EmailChangeVerificationMailable (+7 more)

### Community 6 - "AccountLinkExpirationSettings"
Cohesion: 0.12
Nodes (4): InvitationAcceptanceController, InvitationRecoveryController, InvitationDeliveryService, AccountLinkExpirationSettings

### Community 7 - "Illuminate\View\View"
Cohesion: 0.07
Nodes (10): AnnouncementController, AppearanceSettingsController, AuditLogController, Controller, HomeController, NotificationSettingsController, {closure#1}(), {closure#2}() (+2 more)

### Community 8 - "EmailVerificationService"
Cohesion: 0.15
Nodes (7): {closure#1}(), CompleteAccountActivationAction, {closure#1}(), ResendAccountActivationAction, EmailVerificationController, EmailVerificationRequest, EmailVerificationService

### Community 10 - "OperationalSettings"
Cohesion: 0.16
Nodes (3): ApplyRuntimeSettings, PasswordPolicy, OperationalSettings

### Community 11 - "App\Services\Audit\AuditLogger"
Cohesion: 0.18
Nodes (4): CancelEmailChangeAction, ForceUserPasswordResetAction, SetUserPasswordAction, UserController

### Community 12 - "App\Services\Auth\EmailVerificationService"
Cohesion: 0.09
Nodes (9): AcceptInvitationAction, {closure#1}(), {closure#2}(), CompleteEmailChangeAction, IssueUserInvitationAction, {closure#2}(), EmailChangeVerificationController, UserInvitationController (+1 more)

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.11
Nodes (6): Announcement, AuditLog, ServiceClientPermission, SystemSetting, UserPreference, UserTwoFactorAuthentication

### Community 15 - "TwoFactorService"
Cohesion: 0.20
Nodes (3): TwoFactorAuthenticator, {closure#2}(), TwoFactorService

### Community 16 - "BrandingService"
Cohesion: 0.09
Nodes (4): BrandingService, {closure#1}(), ColorService, LayoutService

### Community 18 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.09
Nodes (5): AppSetting, InvitationLinkRequest, UserLevelAssignment, UserRoleAssignment, {closure#2}()

### Community 19 - "AuditLogger"
Cohesion: 0.17
Nodes (9): CompleteForcedPasswordResetAction, RecoverUserInvitationAction, ResendUserInvitationAction, ForcedPasswordResetController, AuditLogger, CredentialHasher, InvitationCredentialGenerator, InvitationLinkRequestIssuer (+1 more)

### Community 21 - "CredentialHasher"
Cohesion: 0.11
Nodes (8): {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#13}(), PasswordResetRequest, PasswordResetException

### Community 22 - "AppSettings"
Cohesion: 0.20
Nodes (3): ApplyThemeContext, AppSettings, AppSettingsComposer

### Community 23 - "NotificationDelivery"
Cohesion: 0.07
Nodes (13): PermissionMiddleware, NotificationDelivery, {closure#1}(), NotificationDeliveryRetry, PermissionResolver, {closure#1}(), {closure#2}(), {closure#3}() (+5 more)

### Community 26 - "ForceLogout"
Cohesion: 0.17
Nodes (6): ChangeOwnPasswordAction, {closure#2}(), {closure#1}(), {closure#2}(), EnsureSessionNotRevoked, ForceLogout

### Community 28 - "BloodClient"
Cohesion: 0.12
Nodes (3): BloodClient, {closure#1}(), {closure#2}()

### Community 29 - "App\Http\Controllers\Controller"
Cohesion: 0.28
Nodes (3): LoginController, TwoFactorChallengeController, TwoFactorSetupController

### Community 31 - "NotificationDeliveryHistoryController.php"
Cohesion: 0.17
Nodes (6): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), NotificationDeliveryHistoryController

### Community 32 - "UserInvitation"
Cohesion: 0.23
Nodes (3): CancelUserInvitationAction, {closure#1}(), UserInvitation

### Community 33 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.10
Nodes (3): System, UserLevelModule, {closure#3}()

### Community 34 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.26
Nodes (13): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+5 more)

### Community 35 - "NotificationInboxController"
Cohesion: 0.21
Nodes (4): {closure#14}(), {closure#15}(), {closure#16}(), NotificationInboxController

### Community 36 - "UserLevel"
Cohesion: 0.15
Nodes (4): UserLevel, {closure#4}(), {closure#5}(), {closure#6}()

### Community 40 - "EmailVerificationLimitSettings"
Cohesion: 0.15
Nodes (4): EmailVerificationSettingsController, EmailVerificationRateLimitException, EmailVerificationGate, EmailVerificationLimitSettings

### Community 42 - "AuditLogController.php"
Cohesion: 0.20
Nodes (8): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 52 - "Carbon\CarbonInterface"
Cohesion: 0.20
Nodes (3): {closure#1}(), InvitationRateLimiter, InvitationRateLimitException

### Community 56 - "AccessService.php"
Cohesion: 0.08
Nodes (11): UserAccessController, UserRole, AccessMatrix, AccessService, {closure#1}(), {closure#2}(), {closure#3}(), AccountSecurityNotificationService (+3 more)

## Knowledge Gaps
- **12 isolated node(s):** `ADD`, `ADMIN`, `ALL`, `DELETE`, `DENY` (+7 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 154 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **30 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Illuminate\Http\RedirectResponse`, `UserController.php`, `Allow`, `ThemePolicyService`, `AccountLinkExpirationSettings`, `Illuminate\View\View`, `EmailVerificationService`, `OperationalSettings`, `App\Services\Audit\AuditLogger`, `App\Services\Auth\EmailVerificationService`, `Illuminate\Http\Request`, `TwoFactorService`, `ThemePolicyService.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `AuditLogger`, `CredentialHasher`, `AppSettings`, `NotificationDelivery`, `PreferenceService`, `App\Http\Controllers\Controller`, `UserInvitation`, `Illuminate\Database\Eloquent\Relations\HasMany`, `UserLevel`, `EmailVerificationLimitSettings`, `Closure`, `AuditLogController.php`, `App\Models\User`, `UserNotification`, `Carbon\CarbonInterface`, `AppSettings.php`, `UserNotificationPreference`, `AccessService.php`?**
  _High betweenness centrality (0.269) - this node is a cross-community bridge._
- **What connects `ADD`, `ADMIN`, `ALL` to the rest of the system?**
  _12 weakly-connected nodes found - possible missing edges._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.11255411255411256 - nodes in this community are weakly interconnected._
- **Why does `Allow` connect `Allow` to `Illuminate\View\View`, `Closure`, `App\Models\User`, `NotificationDelivery`, `AccessService.php`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **Should `UserController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.14166666666666666 - nodes in this community are weakly interconnected._
- **Should `Allow` be split into smaller, more focused modules?**
  _Cohesion score 0.09815078236130868 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Mail\Mailable` be split into smaller, more focused modules?**
  _Cohesion score 0.0629746835443038 - nodes in this community are weakly interconnected._