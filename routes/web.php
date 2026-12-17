<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationDeliveryHistoryController;
use App\Http\Controllers\NotificationInboxController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\RoleAccessController;
use App\Http\Controllers\UserAccessController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::get('/two-factor/challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
Route::post('/two-factor/challenge', [TwoFactorChallengeController::class, 'store'])->name('two-factor.challenge.verify');
Route::get('/two-factor/setup', [TwoFactorSetupController::class, 'create'])->name('two-factor.setup');
Route::post('/two-factor/setup', [TwoFactorSetupController::class, 'store'])->name('two-factor.setup.confirm');
Route::post('/two-factor/cancel', [TwoFactorSetupController::class, 'cancel'])->name('two-factor.cancel');
Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Personal notification inbox and preferences: available to every signed-in
// user, so they intentionally sit outside the table-permission middleware.
Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('feed', [NotificationInboxController::class, 'feed'])->name('feed');
    Route::post('read-all', [NotificationInboxController::class, 'readAll'])->name('read-all');
    Route::post('{notification}/read', [NotificationInboxController::class, 'read'])->name('read');
    Route::get('settings', [NotificationSettingsController::class, 'index'])->name('settings');
    Route::patch('preferences', [NotificationSettingsController::class, 'updatePreferences'])->name('preferences.update');
});

Route::middleware(['auth', 'permission'])->group(function (): void {
    Route::get('/', HomeController::class)->name('view.Home.php');

    Route::get('/users', [UserController::class, 'index'])->name('list.users');
    Route::get('/users/create', [UserController::class, 'create'])->name('add.users');
    Route::post('/users', [UserController::class, 'store'])->name('create.users');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('edit.users');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('update.users');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('delete.users');

    Route::get('/access/users', [UserAccessController::class, 'index'])->name('list.UserAccess.php');
    Route::get('/access/users/{user}', [UserAccessController::class, 'edit'])->name('edit.UserAccess.php');
    Route::put('/access/users/{user}', [UserAccessController::class, 'update'])->name('update.UserAccess.php');
    Route::post('/access/users/{user}/apply-role', [UserAccessController::class, 'applyRole'])->name('apply.UserAccess.php');

    Route::get('/access/roles', [RoleAccessController::class, 'index'])->name('list.RoleAccess.php');
    Route::post('/access/roles', [RoleAccessController::class, 'store'])->name('add.RoleAccess.php');
    Route::get('/access/roles/{role}', [RoleAccessController::class, 'edit'])->name('edit.RoleAccess.php');
    Route::put('/access/roles/{role}', [RoleAccessController::class, 'update'])->name('update.RoleAccess.php');
    Route::delete('/access/roles/{role}', [RoleAccessController::class, 'destroy'])->name('delete.RoleAccess.php');
    Route::put('/access/roles/{role}/access', [RoleAccessController::class, 'saveAccess'])->name('apply.RoleAccess.php');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('list.AuditLogs.php');

    Route::get('/notifications/deliveries', [NotificationDeliveryHistoryController::class, 'index'])->name('list.Notifications.php');
    Route::post('/notifications/deliveries/{delivery}/retry', [NotificationDeliveryHistoryController::class, 'retry'])->name('admin.Notifications.php');
    Route::get('/notifications/announcements', [AnnouncementController::class, 'index'])->name('add.Notifications.php');
    Route::post('/notifications/announcements', [AnnouncementController::class, 'store'])->name('create.Notifications.php');
});
