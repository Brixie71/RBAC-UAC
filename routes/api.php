<?php

use App\Http\Controllers\SystemSettingAccountLinkExpirationController;
use App\Http\Controllers\SystemSettingEmailVerificationLimitController;
use App\Http\Middleware\EnsureEmailLinkExpirationAccess;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Machine clients (Passport client credentials) may read the account
    // link expiration settings with the required OAuth scope and service
    // permission; human users authenticate with their OAuth user token and
    // keep the existing table permission rules. Machine-client write access
    // stays disabled in this release.
    Route::get(
        'system-settings/account-link-expirations',
        [SystemSettingAccountLinkExpirationController::class, 'show'],
    )
        ->middleware(EnsureEmailLinkExpirationAccess::using('read'))
        ->name('system-settings.account-link-expirations.show');

    Route::put(
        'system-settings/account-link-expirations',
        [SystemSettingAccountLinkExpirationController::class, 'update'],
    )
        ->middleware(EnsureEmailLinkExpirationAccess::using('write'))
        ->name('system-settings.account-link-expirations.update');

    // The configurable email-verification limits reuse the same authorization
    // rules: human reads need EmailVerification.php LIST, writes need EDIT,
    // and machine clients may read but never write.
    Route::get(
        'system-settings/email-verification-limits',
        [SystemSettingEmailVerificationLimitController::class, 'show'],
    )
        ->middleware(EnsureEmailLinkExpirationAccess::using('read'))
        ->name('system-settings.email-verification-limits.show');

    Route::put(
        'system-settings/email-verification-limits',
        [SystemSettingEmailVerificationLimitController::class, 'update'],
    )
        ->middleware(EnsureEmailLinkExpirationAccess::using('write'))
        ->name('system-settings.email-verification-limits.update');
});
