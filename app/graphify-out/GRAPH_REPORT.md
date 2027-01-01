# Graph Report - app  (2027-01-02)

## Corpus Check
- 143 files · ~41,421 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 1208 nodes · 3494 edges · 62 communities (28 shown, 34 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 325 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `95368201`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Http\RedirectResponse
- AppServiceProvider.php
- RoleAccessController
- Allow
- Illuminate\Mail\Mailable
- ThemePolicyService
- AccountLinkExpirationSettings
- Illuminate\View\View
- EmailVerificationService
- EnsureEmailLinkExpirationAccess.php
- OperationalSettings
- RuntimeException
- App\Services\Audit\AuditLogger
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
- Illuminate\Database\Eloquent\Builder
- UserInvitation
- Illuminate\Database\Eloquent\Relations\HasMany
- AccessService.php
- AppearanceSettingsController
- UserLevel
- Illuminate\Database\Eloquent\Factories\HasFactory
- App\Services\Settings\EmailVerificationGate
- EmailVerificationLimitSettings
- Closure
- InvitationLinkRequest
- App\Services\Authorization\PermissionResolver
- .update
- RuntimeException
- App\Models\User
- UserEmailAddress
- PreferenceService.php
- NotificationDeliveryRetry.php
- Carbon\CarbonInterface
- ServiceClientPermission
- AppSettings.php
- UserNotificationPreference
- AccessService
- .validate
- Controller
- UserEmailChangeController.php
- AuditLog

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
- `{closure#2}()` --references--> `UserRole`  [EXTRACTED]
  app/Http/Controllers/UserController.php → app/Models/UserRole.php
- `ProfileController` --references--> `RequestEmailChangeAction`  [EXTRACTED]
  app/Http/Controllers/ProfileController.php → app/Actions/RequestEmailChangeAction.php
- `ProfileController` --references--> `CancelEmailChangeAction`  [EXTRACTED]
  app/Http/Controllers/ProfileController.php → app/Actions/CancelEmailChangeAction.php
- `ProfileController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/ProfileController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (62 total, 34 thin omitted)

### Community 1 - "AppServiceProvider.php"
Cohesion: 0.11
Nodes (4): AppServiceProvider, OAuthScopes, {closure#1}(), ScopeRepository

### Community 2 - "RoleAccessController"
Cohesion: 0.21
Nodes (3): {closure#1}(), {closure#2}(), RoleAccessController

### Community 3 - "Allow"
Cohesion: 0.08
Nodes (16): PermissionMiddleware, Allow, ADD, ADMIN, ALL, DELETE, DENY, EDIT (+8 more)

### Community 4 - "Illuminate\Mail\Mailable"
Cohesion: 0.05
Nodes (16): {closure#1}(), AccessChangedMailable, {closure#1}(), {closure#2}(), RecordsNotificationDelivery, DirectAccountSetupMailable, EmailChangeCancelledMailable, EmailChangeVerificationMailable (+8 more)

### Community 6 - "AccountLinkExpirationSettings"
Cohesion: 0.28
Nodes (4): {closure#1}(), {closure#1}(), InvitationAcceptanceController, AccountLinkExpirationSettings

### Community 7 - "Illuminate\View\View"
Cohesion: 0.14
Nodes (5): AuditLogController, UserAccessController, {closure#10}(), AccessMatrix, VIEW

### Community 8 - "EmailVerificationService"
Cohesion: 0.13
Nodes (7): {closure#1}(), CompleteAccountActivationAction, {closure#1}(), ResendAccountActivationAction, EmailVerificationController, EmailVerificationRequest, EmailVerificationService

### Community 12 - "App\Services\Audit\AuditLogger"
Cohesion: 0.05
Nodes (24): AcceptInvitationAction, CancelEmailChangeAction, ChangeOwnPasswordAction, CompleteEmailChangeAction, ForceUserPasswordResetAction, IssueUserInvitationAction, {closure#2}(), RequestEmailChangeAction (+16 more)

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.21
Nodes (3): Announcement, SystemSetting, UserSessionRevocation

### Community 15 - "TwoFactorService"
Cohesion: 0.15
Nodes (4): UserTwoFactorAuthentication, TwoFactorAuthenticator, {closure#2}(), TwoFactorService

### Community 16 - "BrandingService"
Cohesion: 0.08
Nodes (4): BrandingService, {closure#1}(), ColorService, LayoutService

### Community 19 - "AuditLogger"
Cohesion: 0.23
Nodes (6): CancelUserInvitationAction, ResendUserInvitationAction, AuditLogger, CredentialHasher, InvitationCredentialGenerator, InvitationLinkRequestIssuer

### Community 21 - "CredentialHasher"
Cohesion: 0.14
Nodes (6): {closure#2}(), CompleteForcedPasswordResetAction, ForcedPasswordResetController, PasswordResetRequest, PasswordResetException, PasswordResetService

### Community 22 - "AppSettings"
Cohesion: 0.18
Nodes (3): ApplyThemeContext, AppSettings, AppSettingsComposer

### Community 23 - "NotificationDelivery"
Cohesion: 0.06
Nodes (15): AnnouncementController, NotificationDelivery, NotificationDeliveryRetry, {closure#1}(), {closure#2}(), {closure#3}(), NotificationDeliveryRecorder, {closure#1}() (+7 more)

### Community 26 - "ForceLogout"
Cohesion: 0.23
Nodes (5): {closure#2}(), {closure#1}(), {closure#2}(), EnsureSessionNotRevoked, ForceLogout

### Community 29 - "App\Http\Controllers\Controller"
Cohesion: 0.29
Nodes (3): LoginController, TwoFactorChallengeController, TwoFactorSetupController

### Community 31 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.05
Nodes (33): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}() (+25 more)

### Community 32 - "UserInvitation"
Cohesion: 0.21
Nodes (3): RecoverUserInvitationAction, InvitationRecoveryController, UserInvitation

### Community 33 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.13
Nodes (3): {closure#12}(), System, {closure#3}()

### Community 36 - "UserLevel"
Cohesion: 0.17
Nodes (4): UserLevel, {closure#4}(), {closure#5}(), {closure#6}()

### Community 38 - "App\Services\Settings\EmailVerificationGate"
Cohesion: 0.19
Nodes (4): HomeController, SystemSettingEmailVerificationLimitController, SystemSettingEmailVerificationLimitResource, LayoutComposer

### Community 40 - "EmailVerificationLimitSettings"
Cohesion: 0.27
Nodes (3): EmailVerificationSettingsController, EmailVerificationGate, EmailVerificationLimitSettings

### Community 45 - "RuntimeException"
Cohesion: 0.23
Nodes (5): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), EmailVerificationException

### Community 47 - "UserEmailAddress"
Cohesion: 0.20
Nodes (4): {closure#1}(), {closure#2}(), UserEmailAddress, LegacyAccountBackfill

### Community 52 - "Carbon\CarbonInterface"
Cohesion: 0.29
Nodes (3): {closure#1}(), InvitationRateLimiter, InvitationRateLimitException

### Community 54 - "AppSettings.php"
Cohesion: 0.22
Nodes (4): AppSetting, {closure#1}(), {closure#2}(), {closure#3}()

### Community 56 - "AccessService"
Cohesion: 0.28
Nodes (5): UserRole, AccessService, {closure#1}(), {closure#2}(), {closure#3}()

## Knowledge Gaps
- **12 isolated node(s):** `ADD`, `ADMIN`, `ALL`, `DELETE`, `DENY` (+7 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 154 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **34 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Illuminate\Http\RedirectResponse`, `Allow`, `ThemePolicyService`, `AccountLinkExpirationSettings`, `Illuminate\View\View`, `EmailVerificationService`, `OperationalSettings`, `RuntimeException`, `App\Services\Audit\AuditLogger`, `Illuminate\Database\Eloquent\Model`, `Illuminate\Http\Request`, `TwoFactorService`, `BrandingService`, `ThemePolicyService.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `AuditLogger`, `CredentialHasher`, `AppSettings`, `NotificationDelivery`, `PreferenceService`, `App\Http\Controllers\Controller`, `Illuminate\Database\Eloquent\Builder`, `UserInvitation`, `Illuminate\Database\Eloquent\Relations\HasMany`, `AccessService.php`, `AppearanceSettingsController`, `UserLevel`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `EmailVerificationLimitSettings`, `Closure`, `InvitationLinkRequest`, `App\Services\Authorization\PermissionResolver`, `RuntimeException`, `App\Models\User`, `Illuminate\Database\Eloquent\Relations\BelongsToMany`, `PreferenceService.php`, `Carbon\CarbonInterface`, `AppSettings.php`, `AccessService`?**
  _High betweenness centrality (0.293) - this node is a cross-community bridge._
- **What connects `ADD`, `ADMIN`, `ALL` to the rest of the system?**
  _12 weakly-connected nodes found - possible missing edges._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.1067193675889328 - nodes in this community are weakly interconnected._
- **Why does `Allow` connect `Allow` to `NotificationDelivery`, `App\Models\User`, `Illuminate\View\View`?**
  _High betweenness centrality (0.051) - this node is a cross-community bridge._
- **Should `Allow` be split into smaller, more focused modules?**
  _Cohesion score 0.08456659619450317 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Mail\Mailable` be split into smaller, more focused modules?**
  _Cohesion score 0.0546984572230014 - nodes in this community are weakly interconnected._
- **Should `Illuminate\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.14492753623188406 - nodes in this community are weakly interconnected._