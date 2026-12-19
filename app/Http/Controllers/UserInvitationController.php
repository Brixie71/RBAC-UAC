<?php

namespace App\Http\Controllers;

use App\Actions\CancelUserInvitationAction;
use App\Actions\ResendUserInvitationAction;
use App\Models\UserInvitation;
use App\Services\Auth\InvitationLinkException;
use App\Services\Auth\InvitationRateLimitException;
use App\Services\Notifications\InvitationDeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Administrative invitation lifecycle controls: resend a fresh emailed
 * link and cancel a pending invitation.
 *
 * Credentials are emailed to the recipient; no private response or view ever
 * contains a token, recovery code, or password.
 */
class UserInvitationController extends Controller
{
    public function __construct(
        private readonly ResendUserInvitationAction $resendAction,
        private readonly CancelUserInvitationAction $cancelAction,
        private readonly InvitationDeliveryService $deliveryService,
    ) {}

    /**
     * Rotate an invitation's credentials and email a fresh link.
     */
    public function resend(Request $request, UserInvitation $invitation): RedirectResponse
    {
        try {
            $issued = $this->resendAction->execute(
                $invitation,
                $request->user(),
                $request->ip(),
            );
        } catch (InvitationLinkException|InvitationRateLimitException $exception) {
            throw ValidationException::withMessages([
                'invitation' => $exception->getMessage(),
            ]);
        }

        $method = $issued['invitation']->method;

        if ($method === UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP) {
            $this->deliveryService->sendDirectAccountSetupLink(
                $issued['linkRequest'],
                $issued['token'],
            );
        } else {
            $this->deliveryService->sendInvitationLink(
                $issued['linkRequest'],
                $issued['token'],
                '',
            );
        }

        return back()->with('status', 'A fresh invitation link was sent to the recipient.');
    }

    /**
     * Cancel a pending invitation with a recorded reason.
     */
    public function cancel(Request $request, UserInvitation $invitation): RedirectResponse
    {
        $validated = $request->validate([
            'cancelled_reason' => ['required', 'string', 'max:255'],
        ]);

        $this->cancelAction->execute(
            $request->user(),
            $invitation,
            $validated['cancelled_reason'],
        );

        return back()->with('status', 'The invitation was cancelled.');
    }
}
