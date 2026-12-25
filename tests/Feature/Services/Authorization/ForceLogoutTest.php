<?php

namespace Tests\Feature\Services\Authorization;

use App\Models\User;
use App\Models\UserSessionRevocation;
use App\Services\Authorization\ForceLogout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class ForceLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_revoke_all_increments_epoch_clears_exemption_and_rotates_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => 'original-token']);

        app(ForceLogout::class)->revokeOthers($user, str_repeat('c', 40), ForceLogout::REASON_OWN_PASSWORD_CHANGED);
        $tokenBefore = $user->fresh()->remember_token;

        $epoch = app(ForceLogout::class)->revokeAll($user, ForceLogout::REASON_PASSWORD_SET);

        $this->assertSame(2, $epoch);
        $this->assertSame(2, app(ForceLogout::class)->currentEpoch($user));
        $this->assertDatabaseHas('user_session_revocations', [
            'user_id' => $user->getKey(),
            'epoch' => 2,
            'exempt_session_id' => null,
            'reason' => ForceLogout::REASON_PASSWORD_SET,
        ]);
        $this->assertNotSame($tokenBefore, $user->fresh()->remember_token);
    }

    public function test_revoke_others_increments_epoch_sets_exempt_session_id_and_rotates_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => 'original-token']);
        $originalToken = $user->remember_token;

        $epoch = app(ForceLogout::class)->revokeOthers(
            $user,
            str_repeat('c', 40),
            ForceLogout::REASON_OWN_PASSWORD_CHANGED,
        );

        $this->assertSame(1, $epoch);
        $this->assertDatabaseHas('user_session_revocations', [
            'user_id' => $user->getKey(),
            'epoch' => 1,
            'exempt_session_id' => str_repeat('c', 40),
            'reason' => ForceLogout::REASON_OWN_PASSWORD_CHANGED,
        ]);
        $this->assertNotSame($originalToken, $user->fresh()->remember_token);
    }

    public function test_revoke_all_only_changes_the_target_users_revocation_state(): void
    {
        $target = User::factory()->create(['remember_token' => 'target-token']);
        $other = User::factory()->create(['remember_token' => 'other-token']);

        app(ForceLogout::class)->force($target);

        $this->assertSame(1, app(ForceLogout::class)->currentEpoch($target));
        $this->assertSame(0, app(ForceLogout::class)->currentEpoch($other));
        $this->assertNotSame('target-token', $target->fresh()->remember_token);
        $this->assertSame('other-token', $other->fresh()->remember_token);
        $this->assertDatabaseCount('user_session_revocations', 1);
    }

    public function test_transaction_rollback_restores_epoch_remember_token_and_exemption(): void
    {
        $user = User::factory()->create(['remember_token' => 'original-token']);
        $service = app(ForceLogout::class);

        $service->revokeOthers($user, str_repeat('c', 40), ForceLogout::REASON_OWN_PASSWORD_CHANGED);
        $tokenBefore = $user->fresh()->remember_token;

        try {
            DB::transaction(function () use ($service, $user): void {
                $service->revokeAll($user, ForceLogout::REASON_PASSWORD_SET);

                throw new RuntimeException('Roll back the surrounding transaction.');
            });

            $this->fail('Expected the surrounding transaction to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Roll back the surrounding transaction.', $exception->getMessage());
        }

        $state = UserSessionRevocation::query()->findOrFail($user->getKey());
        $this->assertSame(1, (int) $state->epoch);
        $this->assertSame(str_repeat('c', 40), $state->exempt_session_id);
        $this->assertSame(ForceLogout::REASON_OWN_PASSWORD_CHANGED, $state->reason);
        $this->assertSame($tokenBefore, $user->fresh()->remember_token);
    }

    public function test_missing_state_allows_legacy_session_and_first_revocation_rejects_it(): void
    {
        $user = User::factory()->create();
        $session = $this->sessionFor(str_repeat('l', 40));
        $service = app(ForceLogout::class);

        $this->assertSame(0, $service->currentEpoch($user));
        $this->assertNull($service->revocationReason($user, $session));

        $service->revokeAll($user, ForceLogout::REASON_ACCESS_CHANGED);

        $this->assertSame(ForceLogout::REASON_ACCESS_CHANGED, $service->revocationReason($user, $session));
    }

    public function test_revocation_reason_returns_access_changed_for_stale_session_and_null_for_current_exemption(): void
    {
        $user = User::factory()->create();
        $service = app(ForceLogout::class);

        $service->revokeOthers($user, str_repeat('c', 40), ForceLogout::REASON_OWN_PASSWORD_CHANGED);

        $this->assertNull($service->revocationReason($user, $this->sessionFor(str_repeat('c', 40))));
        $this->assertSame(
            ForceLogout::REASON_OWN_PASSWORD_CHANGED,
            $service->revocationReason($user, $this->sessionFor(str_repeat('o', 40))),
        );

        $service->revokeAll($user, ForceLogout::REASON_ACCESS_CHANGED);

        $this->assertSame(
            ForceLogout::REASON_ACCESS_CHANGED,
            $service->revocationReason($user, $this->sessionFor(str_repeat('c', 40))),
        );
    }

    public function test_stamp_session_writes_current_epoch(): void
    {
        $user = User::factory()->create();
        $session = $this->sessionFor(str_repeat('c', 40));
        $service = app(ForceLogout::class);

        $service->stampSession($user, $session);
        $this->assertSame(0, $session->get(ForceLogout::EPOCH_SESSION_KEY));

        $service->revokeAll($user, ForceLogout::REASON_FORCED_RESET);
        $service->stampSession($user, $session);

        $this->assertSame(1, $session->get(ForceLogout::EPOCH_SESSION_KEY));
    }

    private function sessionFor(string $id): Store
    {
        $session = new Store('test-session', new ArraySessionHandler(120));
        $session->setId($id);

        return $session;
    }
}
