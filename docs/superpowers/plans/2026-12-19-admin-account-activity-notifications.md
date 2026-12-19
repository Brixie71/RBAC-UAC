# Admin Account Activity Notifications Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add `users.added_by` and notify only that admin when a user is added, sets a password, and verifies their account.

**Architecture:** A nullable self-referencing `added_by` FK stores the admin who added each user. A focused notification service writes `user_notifications` rows through the existing recorder, and lifecycle actions/controllers call it after their transactions commit.

**Tech Stack:** Laravel 13, PHP 8.3, PHPUnit 12, Blade notification bell/popup (unchanged).

**Spec:** `docs/superpowers/specs/2026-12-19-admin-account-activity-notifications-design.md`

## Global Constraints

- Notifications target only `users.added_by`; no all-admin fallback.
- No email/delivery rows for these notifications.
- Notification writes happen after lifecycle commits and never roll back account changes.
- New PHP code follows `.ai/rules/*` and uses Pint.

## Review Focus

- Deleting the adding admin must null `added_by` without deleting the user.
- Missing `added_by` must produce no notification and no error.
- Reissuing a cancelled invitation must not emit another "New user added" notice.
- Actor admins must still receive their own new-user notification (`sender_id` null).
- Password-setup and verification notifications must not fire on failed/rolled-back attempts.

---

### Task 1: Schema, model, backfill

**Files:**
- Create: `database/migrations/2026_12_19_030000_add_added_by_to_users_table.php`
- Modify: `app/Models/User.php`
- Test: `tests/Feature/Database/AccountLifecycleSchemaTest.php`

**Interfaces:**
- Produces: nullable `users.added_by` FK; `User::addedBy(): BelongsTo`.

- [ ] **Step 1:** Add schema assertions for `added_by` and self-FK in `AccountLifecycleSchemaTest`.
- [ ] **Step 2:** Run `php artisan test --compact tests/Feature/Database/AccountLifecycleSchemaTest.php` and confirm failure.
- [ ] **Step 3:** Create migration adding `foreignId('added_by')->nullable()->constrained('users')->nullOnDelete()` and backfilling from latest invitation `created_by`; add `addedBy()` relation on `User`.
- [ ] **Step 4:** Rerun schema test and confirm pass.

### Task 2: Admin activity notification service

**Files:**
- Create: `app/Services/Notifications/AdminAccountActivityNotificationService.php`
- Test: `tests/Feature/Services/Notifications/AdminAccountActivityNotificationTest.php`

**Interfaces:**
- Produces: `userAdded(User $user): void`, `passwordSet(User $user): void`, `accountVerified(User $user): void`.

- [ ] **Step 1:** Write failing tests for recipient targeting, null `added_by`, titles/types/URLs, and `sender_id` null.
- [ ] **Step 2:** Run the new test file and confirm failure.
- [ ] **Step 3:** Implement service using `UserNotificationRecorder`; skip when `added_by` is null or recipient missing.
- [ ] **Step 4:** Rerun test file and confirm pass.

### Task 3: Lifecycle hooks and documentation

**Files:**
- Modify: `app/Actions/IssueUserInvitationAction.php`
- Modify: `app/Actions/AcceptInvitationAction.php`
- Modify: `app/Actions/CompleteAccountActivationAction.php`
- Modify: `app/Http/Controllers/UserController.php`
- Test: `tests/Feature/Services/Notifications/AdminAccountActivityNotificationTest.php`
- Modify: `.ai/rules/{models,migrations,app,factories}.md`, `.ai/guides/ACCOUNT-LIFECYCLE-AND-PASSPORT.md`, `AGENTS.md`

**Interfaces:**
- Consumes: `AdminAccountActivityNotificationService` methods from Task 2.

- [ ] **Step 1:** Add failing integration tests for invitation issue (new vs reissue), legacy create, password setup, and account verification.
- [ ] **Step 2:** Run test file and confirm failure.
- [ ] **Step 3:** Inject/call notification service after commit; set `added_by` on new invited and legacy-created users.
- [ ] **Step 4:** Run narrow tests, Pint, full suite, migrate local DB, update rules/guides/AGENTS.
