# UAC Eloquent Relationships Cheat Sheet

**Purpose:** Reference for developers and AI coding assistants working with Laravel Eloquent relationships in UAC.

## 1. Relationship types

### `belongsTo()` — Many-to-One
The current model contains a foreign key referencing another model.

Example: `systems.system_id` on `user_levels`.

```php
public function system(): BelongsTo
{
    return $this->belongsTo(System::class, 'system_id', 'system_id');
}
```

Use cases: UserLevel → System/UserLevelModule; UserLevelModule → System; UserLevelAssignment → System/User/UserLevel; UserRoleAssignment → User/UserRole; AuditLog → User (actor); UserInvitation → User (owner/creator/canceller); InvitationLinkRequest → UserInvitation/User/NotificationDelivery; EmailVerificationRequest/EmailVerificationAttemptCounter/PasswordResetRequest/UserEmailAddress → User; ServiceClientPermission → Passport Client.

### `hasOne()` — One-to-One
The related model contains a foreign key referencing the current model.

```php
public function roleAssignment(): HasOne
{
    return $this->hasOne(UserRoleAssignment::class, 'user_id');
}
```

Use cases: User → UserRoleAssignment (at most one role per user); User → UserTwoFactorAuthentication (at most one 2FA record per user).

### `hasMany()` — One-to-Many
The related table contains a foreign key referencing the current model.

```php
public function modules(): HasMany
{
    return $this->hasMany(UserLevelModule::class, 'system_id', 'system_id');
}
```

Use cases: System → UserLevelModules/UserLevels/UserLevelAssignments; UserLevel → UserLevelPermissions/UserLevelAssignments; User → UserLevelAssignments/UserInvitations/UserEmailAddresses/EmailVerificationRequests/PasswordResetRequests; UserRole → UserRoleAssignments; UserInvitation → InvitationLinkRequests.

### `belongsToMany()` — Many-to-Many
Both models can have multiple associated records. A pivot table stores the associations.

```php
public function roles(): BelongsToMany
{
    return $this->belongsToMany(UserRole::class, 'user_role_levels', 'user_level_id', 'role_id');
}
```

Use cases: UserLevel ↔ UserRole through `user_role_levels`; User ↔ UserLevel through `user_level_assignments`; UserRole ↔ User through `user_role_assignments`.

### `hasManyThrough()` — Through an intermediate model
Access records through an intermediate model. Use only when the actual foreign-key structure and intended semantics support it. Verify key mapping before implementation.

## 2. Typical counterparts

| Relationship | Typical counterpart |
|---|---|
| `hasOne()` | `belongsTo()` |
| `hasMany()` | `belongsTo()` |
| `belongsTo()` | `hasOne()` or `hasMany()` |
| `belongsToMany()` | `belongsToMany()` |
| `hasManyThrough()` | Depends on model structure |

## 3. Foreign keys and pivot tables

Laravel convention: a `Project` model uses the `projects` table; a child table commonly references it with `project_id`.

```php
$table->foreignId('project_id')->constrained()->cascadeOnDelete();
```

For a custom foreign key or key name:

```php
$table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
```

Pivot table conventions:
- Use singular model names, alphabetically ordered, unless the schema uses an explicit table name.
- Include both foreign keys.
- Add extra pivot columns only when required.

UAC pivots:
- `user_role_levels` holds `(role_id, user_level_id)` with a composite primary key and no timestamps; `UserLevel::roles()` and `UserRole::levels()` specify the explicit pivot keys and must not call `withTimestamps()`.
- `user_role_assignments` holds one role per user keyed by `user_id` with timestamps; `UserRole::users()` uses `withTimestamps()`. There is no `belongsToMany` back-relation on `User`; the user side is `User::roleAssignment(): HasOne`. `user_two_factor_authentications` is keyed by `user_id` (cascade on user deletion) with no timestamps requirement beyond model timestamps; the user side is `User::twoFactorAuthentication(): HasOne`.
- `user_level_assignments` holds normalized grants with extra pivot columns (`system_id`, `assigned_by`, timestamps); `User::levels()` exposes them through `withPivot(['system_id', 'assigned_by', 'created_at', 'updated_at'])`.

For pivot attributes in Eloquent, use `withPivot()`; use `withTimestamps()` only when the pivot has timestamp columns.

### UAC relationship map (continued)

| Model | Method | Related model | Type | Required schema |
|---|---|---|---|---|
| User | userNotifications | UserNotification | hasMany | `user_notifications.user_id` |
| User | notificationDeliveries | NotificationDelivery | hasMany | `notification_deliveries.user_id` |
| User | notificationPreference | UserNotificationPreference | hasOne | `user_notification_preferences.user_id` |
| User | invitations | UserInvitation | hasMany | `user_invitations.user_id` |
| User | emailAddresses | UserEmailAddress | hasMany | `user_email_addresses.user_id` |
| User | emailVerificationRequests | EmailVerificationRequest | hasMany | `email_verification_requests.user_id` |
| User | passwordResetRequests | PasswordResetRequest | hasMany | `password_reset_requests.user_id` |
| UserInvitation | user / createdBy / cancelledBy | User | belongsTo | `user_invitations.user_id` / `created_by` / `cancelled_by` |
| UserInvitation | linkRequests | InvitationLinkRequest | hasMany | `invitation_link_requests.user_invitation_id` |
| InvitationLinkRequest | invitation | UserInvitation | belongsTo | `invitation_link_requests.user_invitation_id` |
| InvitationLinkRequest | requestedBy / delivery | User / NotificationDelivery | belongsTo | `invitation_link_requests.requested_by` / `delivery_id` |
| UserEmailAddress / EmailVerificationRequest / EmailVerificationAttemptCounter / PasswordResetRequest | user | User | belongsTo | `*.user_id` |
| ServiceClientPermission | oauthClient | Laravel\Passport\Client | belongsTo | `service_client_permissions.oauth_client_id` |

`User` uses `Laravel\Passport\HasApiTokens` and carries approved lifecycle columns (`account_status`, `password_reset_required`, nullable `name`); these are written through actions/services, not mass assignment from requests.

## 4. Relationship return type imports

```php
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
```

Declare an explicit return type on every relationship method.

## 5. UAC relationship map

Confirm actual foreign keys and cardinality in the migrations before implementation.

| Model | Method | Related model | Type | Required schema |
|---|---|---|---|---|
| System | modules | UserLevelModule | hasMany | `user_level_module.system_id` |
| System | levels | UserLevel | hasMany | `user_levels.system_id` |
| System | assignments | UserLevelAssignment | hasMany | `user_level_assignments.system_id` |
| UserLevelModule | system | System | belongsTo | `user_level_module.system_id` |
| UserLevelModule | levels | UserLevel | hasMany | `user_levels.module_id` |
| UserLevel | system | System | belongsTo | `user_levels.system_id` |
| UserLevel | module | UserLevelModule | belongsTo | `user_levels.module_id` |
| UserLevel | permissions | UserLevelPermission | hasMany | `user_level_permissions.user_level_id` |
| UserLevel | assignments | UserLevelAssignment | hasMany | `user_level_assignments.user_level_id` |
| UserLevel | roles | UserRole | belongsToMany | `user_role_levels` |
| UserLevelPermission | level | UserLevel | belongsTo | `user_level_permissions.user_level_id` |
| UserLevelAssignment | system | System | belongsTo | `user_level_assignments.system_id` |
| UserLevelAssignment | user | User | belongsTo | `user_level_assignments.user_id` |
| UserLevelAssignment | assigner | User | belongsTo | `user_level_assignments.assigned_by` |
| UserLevelAssignment | level | UserLevel | belongsTo | `user_level_assignments.user_level_id` |
| UserRole | levels | UserLevel | belongsToMany | `user_role_levels` |
| UserRole | assignments | UserRoleAssignment | hasMany | `user_role_assignments.role_id` |
| UserRole | users | User | belongsToMany | `user_role_assignments` |
| UserRoleAssignment | user | User | belongsTo | `user_role_assignments.user_id` |
| UserRoleAssignment | role | UserRole | belongsTo | `user_role_assignments.role_id` |
| AuditLog | actor | User | belongsTo | `audit_logs.user_id` |
| User | levelAssignments | UserLevelAssignment | hasMany | `user_level_assignments.user_id` |
| User | levels | UserLevel | belongsToMany | `user_level_assignments` |
| User | roleAssignment | UserRoleAssignment | hasOne | `user_role_assignments.user_id` |
| User | twoFactorAuthentication | UserTwoFactorAuthentication | hasOne | `user_two_factor_authentications.user_id` |
| UserTwoFactorAuthentication | user | User | belongsTo | `user_two_factor_authentications.user_id` |
| User | userNotifications | UserNotification | hasMany | `user_notifications.user_id` |
| User | notificationDeliveries | NotificationDelivery | hasMany | `notification_deliveries.user_id` |
| User | notificationPreference | UserNotificationPreference | hasOne | `user_notification_preferences.user_id` |
| User | invitations | UserInvitation | hasMany | `user_invitations.user_id` |
| User | emailAddresses | UserEmailAddress | hasMany | `user_email_addresses.user_id` |
| User | emailVerificationRequests | EmailVerificationRequest | hasMany | `email_verification_requests.user_id` |
| User | passwordResetRequests | PasswordResetRequest | hasMany | `password_reset_requests.user_id` |
| UserInvitation | user | User | belongsTo | `user_invitations.user_id` |
| UserInvitation | createdBy | User | belongsTo | `user_invitations.created_by` |
| UserInvitation | cancelledBy | User | belongsTo | `user_invitations.cancelled_by` |
| UserInvitation | linkRequests | InvitationLinkRequest | hasMany | `invitation_link_requests.user_invitation_id` |
| InvitationLinkRequest | invitation | UserInvitation | belongsTo | `invitation_link_requests.user_invitation_id` |
| InvitationLinkRequest | requestedBy | User | belongsTo | `invitation_link_requests.requested_by` |
| InvitationLinkRequest | delivery | NotificationDelivery | belongsTo | `invitation_link_requests.delivery_id` |
| UserEmailAddress | user | User | belongsTo | `user_email_addresses.user_id` |
| EmailVerificationRequest | user | User | belongsTo | `email_verification_requests.user_id` |
| EmailVerificationAttemptCounter | user | User | belongsTo | `email_verification_attempt_counters.user_id` |
| PasswordResetRequest | user | User | belongsTo | `password_reset_requests.user_id` |
| ServiceClientPermission | oauthClient | Laravel\Passport\Client | belongsTo | `service_client_permissions.oauth_client_id` |

**Cautions:** `user_role_levels` has no timestamps; do not call `withTimestamps()`. `UserRole::users()` reads the `user_role_assignments` table, not `user_level_assignments`. Deleting a user cascades their assignments; deleting a role cascades role-level pivot rows and role assignments, leaving users' levels intact.

## 6. AI coding assistant rules

1. Read `.ai/rules/index.md`.
2. Read applicable model and application rules.
3. Inspect model files and existing migrations.
4. Identify actual foreign keys, pivot tables, pivot attributes, and deletion behavior.
5. Determine cardinality before choosing an Eloquent method.
6. Explain the relationship and purpose before proposing code.
7. Work one logical step at a time when the developer is learning or requests guided work.
8. Use explicit return types.
9. Specify custom keys and pivot tables when conventions do not match the schema.
10. Never invent tables, models, keys, pivot columns, or relationships.
11. Do not change migrations to make an assumed relationship work.
12. Review the implementation and run focused tests.

## 7. Quick decision guide

| Question | Method |
|---|---|
| Does this model reference one parent through a foreign key? | `belongsTo()` |
| Does this model have one related record? | `hasOne()` |
| Does this model have multiple related records? | `hasMany()` |
| Can both models have multiple associated records? | `belongsToMany()` |
| Are records reached through an intermediate model? | `hasManyThrough()` |

**Core rule:** Let the actual database schema determine the relationship. Eloquent methods describe the database structure; they do not replace it.
