<?php

namespace App\Http\Controllers;

use App\Http\Resources\SystemSettingEmailVerificationLimitResource;
use App\Services\Settings\EmailVerificationGate;
use App\Services\Settings\EmailVerificationLimitSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SystemSettingEmailVerificationLimitController extends Controller
{
    /**
     * Show the configured email-verification limits and enable state.
     */
    public function show(
        EmailVerificationLimitSettings $settings,
        EmailVerificationGate $gate
    ): SystemSettingEmailVerificationLimitResource {
        return new SystemSettingEmailVerificationLimitResource(
            $this->currentState($settings, $gate),
        );
    }

    /**
     * Update the per-IP hourly issuance limit and/or the runtime enable
     * switch.
     *
     * Machine clients are always denied at the authorization middleware. An
     * unchanged value writes and audits nothing. Unknown keys are ignored.
     */
    public function update(
        Request $request,
        EmailVerificationLimitSettings $settings,
        EmailVerificationGate $gate
    ): SystemSettingEmailVerificationLimitResource {
        $actor = $request->user() ?? Auth::guard('api')->user();

        $validated = $request->validate([
            'email_verification_ip_hourly_limit' => ['sometimes', 'integer'],
            'email_verification_enabled' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('email_verification_ip_hourly_limit', $validated)) {
            $settings->updateIpHourlyLimit(
                (int) $validated['email_verification_ip_hourly_limit'],
                $actor,
            );
        }

        if (array_key_exists('email_verification_enabled', $validated)) {
            $settings->setRuntimeEnabled(
                filter_var($validated['email_verification_enabled'], FILTER_VALIDATE_BOOLEAN),
                $actor,
            );
        }

        return new SystemSettingEmailVerificationLimitResource(
            $this->currentState($settings, $gate),
        );
    }

    /**
     * @return array{ip_hourly_limit: int, runtime_enabled: bool, effective_enabled: bool}
     */
    private function currentState(
        EmailVerificationLimitSettings $settings,
        EmailVerificationGate $gate
    ): array {
        return [
            'ip_hourly_limit' => $settings->getIpHourlyLimit(),
            'runtime_enabled' => $settings->isRuntimeEnabled(),
            'effective_enabled' => $gate->isEnabled(),
        ];
    }
}
