# Admin Account Activity Notifications Design

## Intent

Notify the administrator who added a user when that user reaches each lifecycle milestone: account added, password set up, and account verified. Notifications appear in the existing in-app notification bell/inbox and pop up automatically through the existing top-center toast stack.

## Scope

- Add nullable `users.added_by` foreign key to `users.id` (`nullOnDelete`).
- Backfill existing users from their latest `user_invitations.created_by` when available.
- Set `added_by` on new invitation-created accounts (`IssueUserInvitationAction`) and legacy direct creates (`UserController::store`).
- Add `AdminAccountActivityNotificationService` using the existing `UserNotificationRecorder`.
- Send notifications only to the recorded `added_by` user, including when the acting admin added the user themselves.
- Hook events after lifecycle transactions commit:
  - New account created/invited: `admin_user_added`, title `New user added`.
  - Invitation password setup completed: `admin_user_password_set`, title `User set up password`.
  - Account activation/email verification completed: `admin_user_verified`, title `User verified account`.
- Notification body names the user and email, describes the state, and links to that user's edit page.

## Non-goals

- No new popup/bell UI; unread `user_notifications` rows already drive badges, popups, sound, and history.
- No email delivery rows or mailables for these admin activity notifications.
- No notification preference toggle; these are mandatory account-activity notices.
- Re-inviting a cancelled invitation does not send a second `New user added` notification.
- If `added_by` is null or the recorded admin no longer exists, no notification is sent (no broadcast fallback).

## Approaches Considered

1. Broadcast to all `-1` administrators — rejected after user clarification; notifications must target only the admin who added the user.
2. Derive recipient from `user_invitations.created_by` — rejected because legacy direct creates have no invitation and future lifecycle events need a stable owner column.
3. Add `users.added_by` and route all three events to that recipient — chosen; explicit, survives invitation reissues, and supports both invitation and legacy creation.

## Testing

Feature tests cover schema/backfill, recipient isolation, new-user notification on invitation issue and legacy create, password-setup notification, verification notification, null/missing recipient skip, and no notification for reissues.
