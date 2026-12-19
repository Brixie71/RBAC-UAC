<?php

namespace App\Http\Controllers;

use App\Services\Settings\AccountLinkExpirationSettings;
use App\Services\Settings\EmailVerificationGate;
use App\Services\Settings\EmailVerificationLimitSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationSettingsController extends Controller
{
    public function index(
        AccountLinkExpirationSettings $expirations,
        EmailVerificationLimitSettings $limits,
        EmailVerificationGate $gate,
    ): View {
        return view('settings.email-verification', [
            'expirations' => $expirations->all(),
            'ipHourlyLimit' => $limits->getIpHourlyLimit(),
            'runtimeEnabled' => $limits->isRuntimeEnabled(),
            'configEnabled' => $gate->isConfigEnabled(),
        ]);
    }

    public function update(
        Request $request,
        AccountLinkExpirationSettings $expirations,
        EmailVerificationLimitSettings $limits,
    ): RedirectResponse {
        $validated = $request->validate([
            'email_verification_enabled' => ['sometimes', 'boolean'],
            'invitation_link_expiration_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'recovery_code_expiration_minutes' => ['required', 'integer', 'min:1', 'max:30'],
            'email_verification_expiration_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'email_verification_ip_hourly_limit' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $actor = $request->user();

        $expirations->update(
            AccountLinkExpirationSettings::KEY_INVITATION_LINK,
            (int) $validated['invitation_link_expiration_minutes'],
            $actor,
        );
        $expirations->update(
            AccountLinkExpirationSettings::KEY_RECOVERY_CODE,
            (int) $validated['recovery_code_expiration_minutes'],
            $actor,
        );
        $expirations->update(
            AccountLinkExpirationSettings::KEY_EMAIL_VERIFICATION,
            (int) $validated['email_verification_expiration_minutes'],
            $actor,
        );
        $limits->updateIpHourlyLimit((int) $validated['email_verification_ip_hourly_limit'], $actor);

        if ($request->has('email_verification_enabled')) {
            $limits->setRuntimeEnabled($request->boolean('email_verification_enabled'), $actor);
        }

        return redirect()
            ->route('list.EmailVerification.php')
            ->with('status', 'Email verification settings were updated.');
    }
}
