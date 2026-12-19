<?php

namespace App\Services\Settings;

/**
 * Effective enablement of the account creation and email verification suite.
 *
 * The environment/config switch is the master kill switch; the runtime
 * setting in system_settings only takes effect while the master switch is on.
 */
class EmailVerificationGate
{
    public function __construct(
        private readonly EmailVerificationLimitSettings $settings,
    ) {}

    public function isConfigEnabled(): bool
    {
        return (bool) config('uac.email_verification.enabled', false);
    }

    public function isEnabled(): bool
    {
        return $this->isConfigEnabled() && $this->settings->isRuntimeEnabled();
    }
}
