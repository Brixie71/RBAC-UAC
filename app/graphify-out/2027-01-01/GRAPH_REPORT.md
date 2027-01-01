# Graph Report - app  (2027-01-01)

## Corpus Check
- 144 files · ~41,469 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1208 nodes · 3488 edges · 68 communities (29 shown, 39 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 321 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `95368201`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Http\RedirectResponse
- AppServiceProvider.php
- NotificationDeliveryHistoryController.php
- Allow
- Illuminate\Mail\Mailable
- App\Models\User
- AccountLinkExpirationSettings
- Illuminate\View\View
- EmailVerificationService
- .authorizeServiceClient
- OperationalSettings
- .assertReplacementAllowed
- App\Services\Audit\AuditLogger
- AppSettings.php
- Illuminate\Http\Request
- TwoFactorService
- ColorService
- UserInvitation
- Illuminate\Database\Eloquent\Relations\BelongsTo
- AuditLogger
- NotificationInboxController
- CredentialHasher
- AppSettings
- NotificationDelivery
- ThemePolicyService
- User
- LayoutService
- EmailVerificationAttemptCounter
- BloodClient
- AppearanceSettingsController
- {closure#1}
- SystemAnnouncementNotificationService
- NotificationDeliveryRetry.php
- Illuminate\Database\Eloquent\Relations\HasMany
- UserController.php
- RoleAccessController
- UserLevel
- Illuminate\Database\Eloquent\Factories\HasFactory
- BrandingService
- Illuminate\Validation\ValidationException
- Closure
- ModuleRegistry
- EmailVerificationLimitSettings
- .consume
- App\Services\Authorization\PermissionResolver
- UserEmailAddress
- UserNotification
- Illuminate\Database\Eloquent\Builder
- PermissionResolver
- Carbon\CarbonInterface
- Illuminate\Database\Eloquent\Model
- .update
- UserPasswordController.php
- AccessService
- AccessService.php
- UserEmailChangeController.php
- Controller
- App\Services\Settings\EmailVerificationGate
- AuditLogController.php
- EnsureEmailLinkExpirationAccess
- InvitationLinkRequest
- Announcement
- AuditLog
- RoleThemePolicy

## God Nodes (most connected - your core abstractions)
1. `User` - 128 edges
2. `ThemePolicyService` - 36 edges
3. `Allow` - 35 edges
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
- `{closure#2}()` --references--> `UserRole`  [EXTRACTED]
  app/Http/Controllers/UserController.php → app/Models/UserRole.php
- `{closure#1}()` --calls--> `UserEmailAddress`  [INFERRED]
  app/Actions/CompleteAccountActivationAction.php → app/Models/UserEmailAddress.php
- `ProfileController` --references--> `CancelEmailChangeAction`  [EXTRACTED]
  app/Http/Controllers/ProfileController.php → app/Actions/CancelEmailChangeAction.php
- `ProfileController` --references--> `RequestEmailChangeAction`  [EXTRACTED]
  app/Http/Controllers/ProfileController.php → app/Actions/RequestEmailChangeAction.php

## Import Cycles
- None detected.

## Communities (68 total, 39 thin omitted)

### Community 1 - "AppServiceProvider.php"
Cohesion: 0.11
Nodes (4): AppServiceProvider, OAuthScopes, {closure#1}(), ScopeRepository

### Community 2 - "NotificationDeliveryHistoryController.php"
Cohesion: 0.18
Nodes (6): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), NotificationDeliveryHistoryController

### Community 3 - "Allow"
Cohesion: 0.10
Nodes (14): Allow, ADD, ADMIN, ALL, DELETE, DENY, EDIT, EXPORT (+6 more)

### Community 4 - "Illuminate\Mail\Mailable"
Cohesion: 0.05
Nodes (18): InvitationRecoveryController, {closure#1}(), AccessChangedMailable, {closure#1}(), {closure#2}(), RecordsNotificationDelivery, DirectAccountSetupMailable, EmailChangeCancelledMailable (+10 more)

### Community 8 - "EmailVerificationService"
Cohesion: 0.12
Nodes (6): CompleteAccountActivationAction, ResendAccountActivationAction, EmailVerificationController, EmailVerificationRequest, {closure#1}(), EmailVerificationService

### Community 10 - "OperationalSettings"
Cohesion: 0.20
Nodes (3): ApplyRuntimeSettings, PasswordPolicy, OperationalSettings

### Community 12 - "App\Services\Audit\AuditLogger"
Cohesion: 0.06
Nodes (20): AcceptInvitationAction, CancelEmailChangeAction, ChangeOwnPasswordAction, {closure#2}(), {closure#1}(), {closure#2}(), CompleteEmailChangeAction, {closure#1}() (+12 more)

### Community 13 - "AppSettings.php"
Cohesion: 0.14
Nodes (4): AppSetting, {closure#1}(), {closure#2}(), {closure#3}()

### Community 15 - "TwoFactorService"
Cohesion: 0.14
Nodes (4): UserTwoFactorAuthentication, TwoFactorAuthenticator, {closure#2}(), TwoFactorService

### Community 17 - "UserInvitation"
Cohesion: 0.18
Nodes (3): CancelUserInvitationAction, {closure#1}(), UserInvitation

### Community 19 - "AuditLogger"
Cohesion: 0.24
Nodes (9): CompleteForcedPasswordResetAction, RecoverUserInvitationAction, ResendUserInvitationAction, ForcedPasswordResetController, AuditLogger, CredentialHasher, InvitationCredentialGenerator, InvitationLinkRequestIssuer (+1 more)

### Community 21 - "CredentialHasher"
Cohesion: 0.12
Nodes (9): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), PasswordResetRequest (+1 more)

### Community 23 - "NotificationDelivery"
Cohesion: 0.10
Nodes (10): NotificationDelivery, NotificationDeliveryRetry, {closure#1}(), {closure#2}(), {closure#3}(), NotificationDeliveryRecorder, {closure#1}(), {closure#2}() (+2 more)

### Community 24 - "ThemePolicyService"
Cohesion: 0.06
Nodes (8): PreferencesController, UserPreference, PreferenceRules, {closure#2}(), PreferenceService, {closure#4}(), ThemePolicyService, LayoutComposer

### Community 25 - "User"
Cohesion: 0.12
Nodes (3): {closure#10}(), {closure#12}(), User

### Community 31 - "SystemAnnouncementNotificationService"
Cohesion: 0.17
Nodes (5): AnnouncementController, AccountSecurityNotificationService, NotificationPreferenceChecker, SystemAnnouncementNotificationService, UserNotificationRecorder

### Community 34 - "UserController.php"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#13}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 35 - "RoleAccessController"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#2}(), RoleAccessController

### Community 36 - "UserLevel"
Cohesion: 0.16
Nodes (4): UserLevel, {closure#4}(), {closure#5}(), {closure#6}()

### Community 37 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.13
Nodes (3): UserLevelModule, UserLevelPermission, UserRole

### Community 40 - "Illuminate\Validation\ValidationException"
Cohesion: 0.26
Nodes (3): LoginController, TwoFactorChallengeController, TwoFactorSetupController

### Community 41 - "Closure"
Cohesion: 0.16
Nodes (3): EnforceAuthorizationCodePkce, EnsureActiveAccount, PermissionMiddleware

### Community 43 - "EmailVerificationLimitSettings"
Cohesion: 0.25
Nodes (3): EmailVerificationSettingsController, EmailVerificationGate, EmailVerificationLimitSettings

### Community 49 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.26
Nodes (13): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+5 more)

### Community 51 - "PermissionResolver"
Cohesion: 0.25
Nodes (3): UserAccessController, AccessMatrix, PermissionResolver

### Community 53 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.19
Nodes (3): SystemSetting, UserNotificationPreference, UserSessionRevocation

### Community 57 - "AccessService.php"
Cohesion: 0.24
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 60 - "Controller"
Cohesion: 0.13
Nodes (3): Controller, NotificationSettingsController, SessionHeartbeatController

### Community 62 - "AuditLogController.php"
Cohesion: 0.20
Nodes (8): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}()

## Knowledge Gaps
- **12 isolated node(s):** `ADD`, `ADMIN`, `ALL`, `DELETE`, `DENY` (+7 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 156 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **39 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Illuminate\Http\RedirectResponse`, `App\Models\User`, `AccountLinkExpirationSettings`, `Illuminate\View\View`, `EmailVerificationService`, `OperationalSettings`, `.assertReplacementAllowed`, `App\Services\Audit\AuditLogger`, `AppSettings.php`, `Illuminate\Http\Request`, `TwoFactorService`, `UserInvitation`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `AuditLogger`, `CredentialHasher`, `AppSettings`, `NotificationDelivery`, `ThemePolicyService`, `LayoutService`, `AppearanceSettingsController`, `SystemAnnouncementNotificationService`, `Illuminate\Database\Eloquent\Relations\HasMany`, `UserController.php`, `UserLevel`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `BrandingService`, `Illuminate\Validation\ValidationException`, `Closure`, `ModuleRegistry`, `EmailVerificationLimitSettings`, `App\Services\Authorization\PermissionResolver`, `UserNotification`, `PermissionResolver`, `Carbon\CarbonInterface`, `Illuminate\Database\Eloquent\Model`, `AccessService`, `AccessService.php`, `Controller`, `AuditLogController.php`?**
  _High betweenness centrality (0.264) - this node is a cross-community bridge._
- **What connects `ADD`, `ADMIN`, `ALL` to the rest of the system?**
  _12 weakly-connected nodes found - possible missing edges._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.11255411255411256 - nodes in this community are weakly interconnected._
- **Why does `Allow` connect `Allow` to `App\Models\User`, `Illuminate\View\View`, `Closure`, `PermissionResolver`, `NotificationDelivery`?**
  _High betweenness centrality (0.072) - this node is a cross-community bridge._
- **Should `Allow` be split into smaller, more focused modules?**
  _Cohesion score 0.10338680926916222 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Mail\Mailable` be split into smaller, more focused modules?**
  _Cohesion score 0.050284031138228484 - nodes in this community are weakly interconnected._
- **Should `EmailVerificationService` be split into smaller, more focused modules?**
  _Cohesion score 0.11895161290322581 - nodes in this community are weakly interconnected._