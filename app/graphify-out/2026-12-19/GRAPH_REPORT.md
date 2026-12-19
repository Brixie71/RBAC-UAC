# Graph Report - app  (2026-12-19)

## Corpus Check
- 118 files · ~29,307 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 1 file(s) not represented in the graph (top: (none) 1)

## Summary
- 911 nodes · 2646 edges · 34 communities (20 shown, 14 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 237 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `35754e3a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Database\Eloquent\Builder
- AppServiceProvider.php
- UserController.php
- Allow
- SystemAnnouncementMailable
- AccessService
- AccountLinkExpirationSettings
- Illuminate\Database\Eloquent\Relations\HasMany
- Illuminate\Database\Eloquent\Model
- App\Models\User
- UserLevel
- RuntimeException
- UserInvitation
- Illuminate\Http\Request
- EmailVerificationGate
- NotificationDeliveryRetry.php
- UserLevelPermission
- EmailVerificationService
- UserNotification
- IssueUserInvitationAction.php
- AcceptInvitationAction.php
- PasswordResetService
- Illuminate\Database\Eloquent\Relations\BelongsTo
- .consume
- NotificationDelivery
- Closure
- EmailVerificationAttemptCounter
- .authorizeServiceClient
- EnsureEmailLinkExpirationAccess
- ForceLogout
- UserInvitationController.php
- UserNotification.php
- .log

## God Nodes (most connected - your core abstractions)
1. `User` - 115 edges
2. `AuditLogger` - 45 edges
3. `NotificationDelivery` - 37 edges
4. `EmailVerificationService` - 37 edges
5. `Allow` - 37 edges
6. `AccountLinkExpirationSettings` - 34 edges
7. `CredentialHasher` - 30 edges
8. `UserInvitation` - 27 edges
9. `InvitationDeliveryService` - 23 edges
10. `PermissionResolver` - 23 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Http/Controllers/AuditLogController.php → app/Models/User.php
- `{closure#3}()` --references--> `System`  [EXTRACTED]
  app/Services/Authorization/AccessMatrix.php → app/Models/System.php
- `SystemSettingAccountLinkExpirationController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/SystemSettingAccountLinkExpirationController.php → app/Http/Controllers/Controller.php
- `SystemSettingEmailVerificationLimitController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/SystemSettingEmailVerificationLimitController.php → app/Http/Controllers/Controller.php
- `EnsureEmailLinkExpirationAccess` --references--> `ServiceClientAuthorizer`  [EXTRACTED]
  app/Http/Middleware/EnsureEmailLinkExpirationAccess.php → app/Services/Authorization/ServiceClientAuthorizer.php

## Import Cycles
- None detected.

## Communities (34 total, 14 thin omitted)

### Community 0 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.15
Nodes (19): {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}() (+11 more)

### Community 1 - "AppServiceProvider.php"
Cohesion: 0.14
Nodes (4): AppServiceProvider, OAuthScopes, {closure#1}(), ScopeRepository

### Community 2 - "UserController.php"
Cohesion: 0.13
Nodes (11): {closure#1}(), {closure#10}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}() (+3 more)

### Community 3 - "Allow"
Cohesion: 0.10
Nodes (14): Allow, ADD, ADMIN, ALL, DELETE, DENY, EDIT, EXPORT (+6 more)

### Community 4 - "SystemAnnouncementMailable"
Cohesion: 0.05
Nodes (11): AccessChangedMailable, DirectAccountSetupMailable, EmailChangeCancelledMailable, EmailChangeVerificationMailable, EmailVerificationMailable, InvitationLinkMailable, PasswordChangedMailable, PasswordResetMailable (+3 more)

### Community 5 - "AccessService"
Cohesion: 0.07
Nodes (6): User, {closure#5}(), AccessService, {closure#1}(), {closure#2}(), {closure#3}()

### Community 6 - "AccountLinkExpirationSettings"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#1}(), AccountLinkExpirationSettings

### Community 8 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.12
Nodes (4): AuditLog, ServiceClientPermission, UserNotificationPreference, UserTwoFactorAuthentication

### Community 9 - "App\Models\User"
Cohesion: 0.05
Nodes (17): CancelEmailChangeAction, ChangeOwnPasswordAction, {closure#2}(), {closure#2}(), CompleteEmailChangeAction, {closure#1}(), ForceUserPasswordResetAction, {closure#2}() (+9 more)

### Community 10 - "UserLevel"
Cohesion: 0.20
Nodes (4): UserLevel, {closure#3}(), {closure#4}(), {closure#6}()

### Community 12 - "UserInvitation"
Cohesion: 0.15
Nodes (5): RecoverUserInvitationAction, InvitationRecoveryController, UserInvitation, InvitationRateLimiter, InvitationRateLimitException

### Community 13 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (17): AuditLogController, TwoFactorChallengeController, TwoFactorSetupController, Controller, HomeController, NotificationInboxController, NotificationSettingsController, ProfileController (+9 more)

### Community 14 - "EmailVerificationGate"
Cohesion: 0.07
Nodes (10): LoginController, EmailVerificationSettingsController, SystemSettingAccountLinkExpirationController, SystemSettingEmailVerificationLimitController, SystemSettingAccountLinkExpirationResource, SystemSettingEmailVerificationLimitResource, SystemSetting, EmailVerificationGate (+2 more)

### Community 17 - "EmailVerificationService"
Cohesion: 0.14
Nodes (6): {closure#1}(), CompleteAccountActivationAction, ResendAccountActivationAction, EmailVerificationController, EmailVerificationRequest, EmailVerificationService

### Community 19 - "IssueUserInvitationAction.php"
Cohesion: 0.17
Nodes (9): AcceptInvitationAction, CancelUserInvitationAction, IssueUserInvitationAction, ResendUserInvitationAction, InvitationAcceptanceController, AuditLogger, CredentialHasher, InvitationCredentialGenerator (+1 more)

### Community 21 - "PasswordResetService"
Cohesion: 0.11
Nodes (7): {closure#2}(), CompleteForcedPasswordResetAction, ForcedPasswordResetController, PasswordResetRequest, PasswordPolicy, PasswordResetException, PasswordResetService

### Community 22 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.14
Nodes (3): InvitationLinkRequest, UserLevelAssignment, UserRoleAssignment

### Community 25 - "NotificationDelivery"
Cohesion: 0.06
Nodes (20): AnnouncementController, {closure#1}(), NotificationDeliveryHistoryController, NotificationDelivery, NotificationDeliveryRetry, PermissionResolver, AccountSecurityNotificationService, {closure#1}() (+12 more)

### Community 26 - "Closure"
Cohesion: 0.16
Nodes (3): EnforceAuthorizationCodePkce, EnsureActiveAccount, PermissionMiddleware

### Community 34 - ".log"
Cohesion: 0.16
Nodes (7): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), UserEmailAddress, {closure#1}()

## Knowledge Gaps
- **12 isolated node(s):** `ADD`, `ADMIN`, `ALL`, `DELETE`, `DENY` (+7 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 123 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **14 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `AccessService` to `Illuminate\Database\Eloquent\Builder`, `UserController.php`, `Allow`, `SystemAnnouncementMailable`, `AccountLinkExpirationSettings`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Illuminate\Database\Eloquent\Model`, `App\Models\User`, `RuntimeException`, `UserInvitation`, `Illuminate\Http\Request`, `EmailVerificationGate`, `EmailVerificationService`, `UserNotification`, `IssueUserInvitationAction.php`, `AcceptInvitationAction.php`, `PasswordResetService`, `Illuminate\Support\Str`, `NotificationDelivery`, `Closure`, `ForceLogout`, `.log`?**
  _High betweenness centrality (0.291) - this node is a cross-community bridge._
- **What connects `ADD`, `ADMIN`, `ALL` to the rest of the system?**
  _12 weakly-connected nodes found - possible missing edges._
- **Should `Illuminate\Database\Eloquent\Builder` be split into smaller, more focused modules?**
  _Cohesion score 0.14624505928853754 - nodes in this community are weakly interconnected._
- **Why does `Allow` connect `Allow` to `Illuminate\Database\Eloquent\Builder`, `NotificationDelivery`, `Closure`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.064) - this node is a cross-community bridge._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._
- **Why does `NotificationDelivery` connect `NotificationDelivery` to `SystemAnnouncementMailable`, `AccessService`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Illuminate\Database\Eloquent\Model`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Should `UserController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.13071895424836602 - nodes in this community are weakly interconnected._