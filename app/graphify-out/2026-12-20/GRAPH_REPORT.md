# Graph Report - app  (2026-12-19)

## Corpus Check
- 119 files · ~29,644 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 924 nodes · 2687 edges · 35 communities (21 shown, 14 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 244 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `35754e3a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- UserController.php
- AppServiceProvider.php
- App\Models\User
- Allow
- SystemAnnouncementMailable
- User
- AccountLinkExpirationSettings
- Illuminate\Database\Eloquent\Relations\HasMany
- Illuminate\Database\Eloquent\Model
- App\Services\Audit\AuditLogger
- UserLevel
- RuntimeException
- UserInvitation
- Illuminate\Http\Request
- EmailVerificationGate
- NotificationDeliveryRetry.php
- UserLevelPermission
- EmailVerificationService
- InvitationDeliveryService
- AuditLogger
- UserRole
- PasswordResetService
- Illuminate\Database\Eloquent\Relations\BelongsTo
- AccessService
- AccessService.php
- NotificationDelivery
- Closure
- EmailVerificationAttemptCounter
- UserAccessController.php
- UserLevelModule.php
- EmailVerificationRequest
- AuditLog
- UserEmailAddress

## God Nodes (most connected - your core abstractions)
1. `User` - 129 edges
2. `NotificationDelivery` - 37 edges
3. `Allow` - 37 edges
4. `AuditLogger` - 36 edges
5. `EmailVerificationService` - 31 edges
6. `AccountLinkExpirationSettings` - 31 edges
7. `UserInvitation` - 25 edges
8. `CredentialHasher` - 24 edges
9. `PermissionResolver` - 23 edges
10. `UserNotification` - 22 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Http/Controllers/AuditLogController.php → app/Models/User.php
- `InvitationAcceptanceController` --references--> `AcceptInvitationAction`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationAcceptanceController.php → app/Actions/AcceptInvitationAction.php
- `{closure#1}()` --references_constant--> `EmailVerificationService`  [EXTRACTED]
  app/Actions/AcceptInvitationAction.php → app/Services/Auth/EmailVerificationService.php
- `EmailVerificationController` --references--> `CompleteAccountActivationAction`  [EXTRACTED]
  app/Http/Controllers/Auth/EmailVerificationController.php → app/Actions/CompleteAccountActivationAction.php
- `{closure#1}()` --calls--> `UserEmailAddress`  [INFERRED]
  app/Actions/CompleteAccountActivationAction.php → app/Models/UserEmailAddress.php

## Import Cycles
- None detected.

## Communities (35 total, 14 thin omitted)

### Community 0 - "UserController.php"
Cohesion: 0.05
Nodes (29): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}() (+21 more)

### Community 1 - "AppServiceProvider.php"
Cohesion: 0.15
Nodes (4): AppServiceProvider, OAuthScopes, {closure#1}(), ScopeRepository

### Community 2 - "App\Models\User"
Cohesion: 0.10
Nodes (6): LoginController, UserEmailChangeController, UserPasswordController, EmailVerificationGate, UserLifecycleAuthorizer, LayoutComposer

### Community 3 - "Allow"
Cohesion: 0.08
Nodes (16): PermissionMiddleware, Allow, ADD, ADMIN, ALL, DELETE, DENY, EDIT (+8 more)

### Community 4 - "SystemAnnouncementMailable"
Cohesion: 0.06
Nodes (10): AccessChangedMailable, DirectAccountSetupMailable, EmailChangeCancelledMailable, EmailChangeVerificationMailable, EmailVerificationMailable, InvitationLinkMailable, PasswordChangedMailable, PasswordResetMailable (+2 more)

### Community 5 - "User"
Cohesion: 0.11
Nodes (3): {closure#10}(), {closure#12}(), User

### Community 6 - "AccountLinkExpirationSettings"
Cohesion: 0.22
Nodes (4): {closure#1}(), {closure#1}(), InvitationAcceptanceController, AccountLinkExpirationSettings

### Community 9 - "App\Services\Audit\AuditLogger"
Cohesion: 0.09
Nodes (12): AcceptInvitationAction, CancelEmailChangeAction, CancelUserInvitationAction, CompleteAccountActivationAction, {closure#2}(), CompleteEmailChangeAction, IssueUserInvitationAction, {closure#2}() (+4 more)

### Community 10 - "UserLevel"
Cohesion: 0.17
Nodes (4): UserLevel, {closure#4}(), {closure#5}(), {closure#6}()

### Community 11 - "RuntimeException"
Cohesion: 0.10
Nodes (6): {closure#1}(), {closure#1}(), EmailVerificationException, EmailVerificationRateLimitException, InvitationLinkException, InvitationRateLimitException

### Community 12 - "UserInvitation"
Cohesion: 0.18
Nodes (3): UserInvitation, {closure#1}(), InvitationRateLimiter

### Community 13 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (13): AuditLogController, TwoFactorChallengeController, TwoFactorSetupController, Controller, HomeController, NotificationSettingsController, ProfileController, UserController (+5 more)

### Community 14 - "EmailVerificationGate"
Cohesion: 0.09
Nodes (7): EmailVerificationSettingsController, SystemSettingAccountLinkExpirationController, SystemSettingEmailVerificationLimitController, SystemSettingAccountLinkExpirationResource, SystemSettingEmailVerificationLimitResource, SystemSetting, EmailVerificationLimitSettings

### Community 17 - "EmailVerificationService"
Cohesion: 0.14
Nodes (5): {closure#1}(), {closure#1}(), ResendAccountActivationAction, EmailVerificationController, EmailVerificationService

### Community 18 - "InvitationDeliveryService"
Cohesion: 0.13
Nodes (3): InvitationRecoveryController, InvitationLinkRequest, InvitationDeliveryService

### Community 19 - "AuditLogger"
Cohesion: 0.25
Nodes (8): RecoverUserInvitationAction, ResendUserInvitationAction, {closure#2}(), SetUserPasswordAction, AuditLogger, CredentialHasher, InvitationCredentialGenerator, InvitationLinkRequestIssuer

### Community 21 - "PasswordResetService"
Cohesion: 0.11
Nodes (11): {closure#1}(), {closure#2}(), CompleteForcedPasswordResetAction, {closure#1}(), ForceUserPasswordResetAction, {closure#1}(), ForcedPasswordResetController, {closure#1}() (+3 more)

### Community 24 - "AccessService.php"
Cohesion: 0.24
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 25 - "NotificationDelivery"
Cohesion: 0.05
Nodes (22): AnnouncementController, {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), NotificationDeliveryHistoryController, NotificationDelivery, NotificationDeliveryRetry (+14 more)

### Community 26 - "Closure"
Cohesion: 0.06
Nodes (10): ChangeOwnPasswordAction, {closure#2}(), EnforceAuthorizationCodePkce, EnsureActiveAccount, EnsureEmailLinkExpirationAccess, EnsureSessionNotRevoked, ServiceClientPermission, PasswordPolicy (+2 more)

### Community 34 - "UserEmailAddress"
Cohesion: 0.22
Nodes (3): {closure#1}(), UserEmailAddress, LegacyAccountBackfill

## Knowledge Gaps
- **12 isolated node(s):** `ADD`, `ADMIN`, `ALL`, `DELETE`, `DENY` (+7 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 123 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **14 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `UserController.php`, `App\Models\User`, `Allow`, `SystemAnnouncementMailable`, `AccountLinkExpirationSettings`, `Illuminate\Database\Eloquent\Relations\HasMany`, `App\Services\Audit\AuditLogger`, `UserLevel`, `RuntimeException`, `UserInvitation`, `Illuminate\Http\Request`, `EmailVerificationGate`, `EmailVerificationService`, `InvitationDeliveryService`, `AuditLogger`, `UserRole`, `PasswordResetService`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `AccessService`, `AccessService.php`, `NotificationDelivery`, `Closure`, `UserAccessController.php`?**
  _High betweenness centrality (0.339) - this node is a cross-community bridge._
- **What connects `ADD`, `ADMIN`, `ALL` to the rest of the system?**
  _12 weakly-connected nodes found - possible missing edges._
- **Should `UserController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05325140809011777 - nodes in this community are weakly interconnected._
- **Why does `Allow` connect `Allow` to `UserController.php`, `App\Models\User`, `Illuminate\Http\Request`, `NotificationDelivery`, `UserAccessController.php`?**
  _High betweenness centrality (0.062) - this node is a cross-community bridge._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.14619883040935672 - nodes in this community are weakly interconnected._
- **Why does `NotificationDelivery` connect `NotificationDelivery` to `SystemAnnouncementMailable`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Illuminate\Database\Eloquent\Model`, `Illuminate\Http\Request`, `AccessService`, `NotificationDelivery.php`?**
  _High betweenness centrality (0.046) - this node is a cross-community bridge._
- **Should `App\Models\User` be split into smaller, more focused modules?**
  _Cohesion score 0.09743589743589744 - nodes in this community are weakly interconnected._