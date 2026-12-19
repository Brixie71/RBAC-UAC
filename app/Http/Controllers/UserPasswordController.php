<?php

namespace App\Http\Controllers;

use App\Actions\ForceUserPasswordResetAction;
use App\Actions\SetUserPasswordAction;
use App\Models\User;
use App\Services\Auth\PasswordPolicy;
use App\Services\Auth\PasswordResetException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Administrative password management on the user edit page: manually set a
 * new password or force a single-use email-link reset.
 *
 * Controllers only validate request shape; the actions own the
 * authorization invariants, transactions, session invalidation, and audit.
 * Self-password management is denied here and belongs on the profile page.
 */
class UserPasswordController extends Controller
{
    public function __construct(
        private readonly SetUserPasswordAction $setUserPasswordAction,
        private readonly ForceUserPasswordResetAction $forceUserPasswordResetAction,
    ) {}

    /**
     * Set a target user's password or force a password reset.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $intent = $request->validate([
            'intent' => ['required', Rule::in(['set', 'force_reset'])],
        ])['intent'];

        if ($intent === 'set') {
            $validated = $request->validate([
                'current_password' => ['required', 'string'],
                'password' => [
                    'required',
                    'string',
                    'max:64',
                    'confirmed',
                    new PasswordPolicy,
                ],
            ]);

            try {
                $this->setUserPasswordAction->execute(
                    $request->user(),
                    $user,
                    $validated['current_password'],
                    $validated['password'],
                );
            } catch (AuthorizationException $exception) {
                abort(403, $exception->getMessage());
            }

            return redirect()
                ->route('edit.users', $user)
                ->with('status', 'The password was updated. The user must sign in with the new password.');
        }

        $request->validate([
            'confirmed' => ['accepted'],
        ]);

        try {
            $this->forceUserPasswordResetAction->execute($request->user(), $user);
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (PasswordResetException $exception) {
            throw ValidationException::withMessages([
                'force_reset' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('edit.users', $user)
            ->with('status', 'A password reset link was emailed to the user. Their sessions were ended and sign-in is blocked until the reset is completed.');
    }
}
