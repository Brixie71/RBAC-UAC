<?php

namespace App\Http\Controllers;

use App\Actions\CancelEmailChangeAction;
use App\Actions\ChangeOwnPasswordAction;
use App\Actions\RequestEmailChangeAction;
use App\Models\User;
use App\Models\UserEmailAddress;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\PasswordPolicy;
use App\Services\Settings\EmailVerificationGate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The signed-in user's own profile.
 *
 * Profile and email changes are self-service: profile fields are edited
 * directly, while the current email address stays active until a new one is
 * verified through an emailed single-use link. Password changes are
 * self-service too, confirmed with the current password. The whole profile
 * area is available only while the account verification module is
 * effectively enabled.
 */
class ProfileController extends Controller
{
    public function __construct(
        private readonly EmailVerificationGate $gate,
        private readonly ChangeOwnPasswordAction $changeOwnPasswordAction,
        private readonly RequestEmailChangeAction $requestEmailChangeAction,
        private readonly CancelEmailChangeAction $cancelEmailChangeAction,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function edit(Request $request): View|RedirectResponse
    {
        if (! $this->gate->isEnabled()) {
            return $this->unavailable();
        }

        $user = $request->user();

        return view('profile.index', [
            'user' => $user,
            'pendingEmailChange' => UserEmailAddress::query()
                ->where('user_id', $user->getKey())
                ->where('status', UserEmailAddress::STATUS_PENDING)
                ->first(),
        ]);
    }

    /**
     * Update the signed-in user's own display name.
     *
     * Email, password, and account status keep their separate workflows, so
     * any extra submitted input is ignored. An unchanged submission writes
     * and audits nothing.
     */
    public function update(Request $request): RedirectResponse
    {
        if (! $this->gate->isEnabled()) {
            return $this->unavailable();
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $name = $validated['name'] ?? null;

        if (is_string($name)) {
            $name = trim($name);
            $name = $name === '' ? null : $name;
        }

        DB::transaction(function () use ($user, $name): void {
            $lockedUser = User::query()->lockForUpdate()->find($user->getKey());

            if ($lockedUser === null) {
                throw ValidationException::withMessages([
                    'account' => 'This account no longer exists.',
                ]);
            }

            $oldName = $lockedUser->name;

            if ($oldName === $name) {
                return;
            }

            $lockedUser->forceFill(['name' => $name])->save();

            $this->auditLogger->log(
                $user,
                $lockedUser,
                'user.profile_updated',
                ['name' => $oldName],
                ['name' => $name],
            );
        });

        return redirect()
            ->route('profile')
            ->with('status', 'Your profile was updated.');
    }

    /**
     * Change the signed-in user's own password.
     *
     * The current password must be confirmed and the new password must
     * satisfy the approved policy. The current session stays signed in,
     * every other database session is ended, and existing OAuth tokens are
     * left untouched.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        if (! $this->gate->isEnabled()) {
            return $this->unavailable();
        }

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

        $this->changeOwnPasswordAction->execute(
            $request->user(),
            $validated['current_password'],
            $validated['password'],
            $request->session()->getId(),
        );

        return redirect()
            ->route('profile')
            ->with('status', 'Your password was changed. Your other signed-in sessions have been ended.');
    }

    /**
     * Start or replace a self-service email change.
     */
    public function requestEmailChange(Request $request): RedirectResponse
    {
        if (! $this->gate->isEnabled()) {
            return $this->unavailable();
        }

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'current_password' => ['required', 'string'],
        ]);

        $this->requestEmailChangeAction->execute(
            $request->user(),
            $validated['current_password'],
            $validated['email'],
            $request->ip(),
        );

        return redirect()
            ->route('profile')
            ->with('status', 'A verification link was sent to your new address. Your current email stays active until you confirm it.');
    }

    /**
     * Cancel the signed-in user's own pending email change.
     */
    public function cancelEmailChange(Request $request): RedirectResponse
    {
        if (! $this->gate->isEnabled()) {
            return $this->unavailable();
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        $this->cancelEmailChangeAction->execute(
            $request->user(),
            $request->user(),
            $validated['current_password'],
        );

        return redirect()
            ->route('profile')
            ->with('status', 'Your pending email change was cancelled. Your current email remains unchanged.');
    }

    private function unavailable(): RedirectResponse
    {
        return redirect()
            ->route('view.Home.php')
            ->with('error', 'Profile is unavailable while email verification is disabled.');
    }
}
