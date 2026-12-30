<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AnnouncementDismissalController;
use App\Http\Controllers\AppearanceSettingsController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\EmailChangeVerificationController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForcedPasswordResetController;
use App\Http\Controllers\Auth\InvitationAcceptanceController;
use App\Http\Controllers\Auth\InvitationRecoveryController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\EmailVerificationSettingsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationDeliveryHistoryController;
use App\Http\Controllers\NotificationInboxController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PreferencesController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleAccessController;
use App\Http\Controllers\SessionHeartbeatController;
use App\Http\Controllers\UserAccessController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserEmailChangeController;
use App\Http\Controllers\UserInvitationController;
use App\Http\Controllers\UserPasswordController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::get('/two-factor/challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
Route::post('/two-factor/challenge', [TwoFactorChallengeController::class, 'store'])->name('two-factor.challenge.verify');
Route::get('/two-factor/setup', [TwoFactorSetupController::class, 'create'])->name('two-factor.setup');
Route::post('/two-factor/setup', [TwoFactorSetupController::class, 'store'])->name('two-factor.setup.confirm');
Route::post('/two-factor/cancel', [TwoFactorSetupController::class, 'cancel'])->name('two-factor.cancel');

// Guest account lifecycle flows: throttle separately from authenticated
// routes and never sit behind the table-permission middleware.
Route::get('/invitations/accept/{token}', [InvitationAcceptanceController::class, 'show'])
    ->middleware('throttle:20,1')
    ->name('invitations.accept.show');
Route::post('/invitations/accept/{token}', [InvitationAcceptanceController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('invitations.accept.store');
Route::middleware('throttle:10,1')->group(function (): void {
    Route::get('/invitations/recover', [InvitationRecoveryController::class, 'show'])
        ->name('invitations.recover.show');
    Route::post('/invitations/recover', [InvitationRecoveryController::class, 'store'])
        ->name('invitations.recover.store');
    Route::get('/email-verification/verify', [EmailVerificationController::class, 'show'])
        ->name('email-verification.show');
    Route::post('/email-verification/verify', [EmailVerificationController::class, 'store'])
        ->name('email-verification.store');
    Route::get('/email-verification/resend', [EmailVerificationController::class, 'showResend'])
        ->name('email-verification.resend.show');
    Route::post('/email-verification/resend', [EmailVerificationController::class, 'resend'])
        ->name('email-verification.resend.store');
    Route::get('/password-reset/{token}', [ForcedPasswordResetController::class, 'show'])
        ->name('password-reset.show');
    Route::post('/password-reset/{token}', [ForcedPasswordResetController::class, 'store'])
        ->name('password-reset.store');
    Route::get('/email-change/confirm/{token}', [EmailChangeVerificationController::class, 'show'])
        ->name('email-change.confirm.show');
    Route::post('/email-change/confirm/{token}', [EmailChangeVerificationController::class, 'store'])
        ->name('email-change.confirm.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/portal', PortalController::class)
    ->middleware('auth')
    ->name('portal.index');

// Personal notification inbox and preferences: available to every signed-in
// user, so they intentionally sit outside the table-permission middleware.
Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('/', [NotificationInboxController::class, 'index'])->name('index');
    Route::get('feed', [NotificationInboxController::class, 'feed'])->name('feed');
    Route::post('read-all', [NotificationInboxController::class, 'readAll'])->name('read-all');
    Route::post('{notification}/read', [NotificationInboxController::class, 'read'])->name('read');
    Route::post('{notification}/star', [NotificationInboxController::class, 'star'])->name('star');
    Route::delete('{notification}', [NotificationInboxController::class, 'destroy'])->name('destroy');
    Route::get('settings', [NotificationSettingsController::class, 'index'])->name('settings');
    Route::patch('preferences', [NotificationSettingsController::class, 'updatePreferences'])->name('preferences.update');
});

// Self-service profile: available to every signed-in user while the account
// verification module is effectively enabled (enforced by the controller).
Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:10,1')
        ->name('profile.password.update');
    Route::post('/profile/email', [ProfileController::class, 'requestEmailChange'])
        ->middleware('throttle:10,1')
        ->name('profile.email.update');
    Route::post('/profile/email/cancel', [ProfileController::class, 'cancelEmailChange'])
        ->middleware('throttle:10,1')
        ->name('profile.email.cancel');

    // Personal appearance preferences and session keepalive.
    Route::middleware('throttle:120,1')->prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/preferences', [PreferencesController::class, 'show'])->name('preferences.show');
        Route::put('/preferences', [PreferencesController::class, 'update'])->name('preferences.update');
    });
    Route::post('/session/heartbeat', SessionHeartbeatController::class)->name('session.heartbeat');
    Route::post('/announcements/{announcement}/dismiss', AnnouncementDismissalController::class)
        ->name('announcements.dismiss');
});

Route::middleware(['auth', 'permission'])->group(function (): void {
    Route::get('/', HomeController::class)->name('view.Home.php');

    Route::get('/users', [UserController::class, 'index'])->name('list.users');
    Route::get('/users/create', [UserController::class, 'create'])->name('add.users');
    Route::post('/users', [UserController::class, 'store'])->name('create.users');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('edit.users');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('update.users');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('delete.users');
    Route::post('/users/invitations/{invitation}/resend', [UserInvitationController::class, 'resend'])
        ->name('add.UserInvitations.php');
    Route::post('/users/invitations/{invitation}/cancel', [UserInvitationController::class, 'cancel'])
        ->name('delete.UserInvitations.php');
    Route::post('/users/{user}/password', [UserPasswordController::class, 'update'])
        ->name('update.UserPasswords.php');
    Route::post('/users/{user}/email-change/cancel', [UserEmailChangeController::class, 'cancel'])
        ->name('update.UserEmailChange.php');

    Route::get('/access/users', [UserAccessController::class, 'index'])->name('list.UserAccess.php');
    Route::get('/access/users/{user}', [UserAccessController::class, 'edit'])->name('edit.UserAccess.php');
    Route::put('/access/users/{user}', [UserAccessController::class, 'update'])->name('update.UserAccess.php');
    Route::post('/access/users/{user}/apply-role', [UserAccessController::class, 'applyRole'])->name('apply.UserAccess.php');

    Route::get('/access/roles', [RoleAccessController::class, 'index'])->name('list.RoleAccess.php');
    Route::get('/access/roles/create', [RoleAccessController::class, 'create'])->name('add.RoleAccess.php');
    Route::post('/access/roles/create', [RoleAccessController::class, 'store'])->name('create.RoleAccess.php');
    Route::post('/access/roles', [RoleAccessController::class, 'store'])->name('store.RoleAccess.php');
    Route::get('/access/roles/{role}', [RoleAccessController::class, 'edit'])->name('edit.RoleAccess.php');
    Route::put('/access/roles/{role}', [RoleAccessController::class, 'update'])->name('update.RoleAccess.php');
    Route::delete('/access/roles/{role}', [RoleAccessController::class, 'destroy'])->name('delete.RoleAccess.php');
    Route::put('/access/roles/{role}/access', [RoleAccessController::class, 'saveAccess'])->name('apply.RoleAccess.php');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('list.AuditLogs.php');

    Route::get('/notifications/deliveries', [NotificationDeliveryHistoryController::class, 'index'])->name('list.Notifications.php');
    Route::post('/notifications/deliveries/{delivery}/retry', [NotificationDeliveryHistoryController::class, 'retry'])->name('admin.Notifications.php');
    Route::get('/notifications/announcements', [AnnouncementController::class, 'index'])->name('add.Notifications.php');
    Route::post('/notifications/announcements', [AnnouncementController::class, 'store'])->name('create.Notifications.php');

    Route::get('/settings/email-verification', [EmailVerificationSettingsController::class, 'index'])
        ->name('list.EmailVerification.php');
    Route::match(['put', 'patch'], '/settings/email-verification', [EmailVerificationSettingsController::class, 'update'])
        ->name('update.EmailVerification.php');

    Route::get('/settings/appearance', [AppearanceSettingsController::class, 'index'])
        ->name('list.AppearanceSettings.php');
    Route::match(['put', 'patch'], '/settings/appearance', [AppearanceSettingsController::class, 'update'])
        ->name('update.AppearanceSettings.php');
});
