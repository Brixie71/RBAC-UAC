<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserTwoFactorAuthentication;
use App\Services\Auth\TwoFactorAuthenticator;
use App\Services\Authorization\ForceLogout;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TwoFactorLoginTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_two_factor_is_bypassed_when_disabled(): void
    {
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();
        $this->createConfirmedTwoFactor($user);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('view.Home.php'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_are_rejected_when_two_factor_is_enabled(): void
    {
        $this->enableTwoFactor();
        $user = $this->makeUserWithDefaultLevel();
        $this->createConfirmedTwoFactor($user);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull(session('two_factor_login'));
    }

    public function test_enabled_two_factor_redirects_confirmed_user_to_challenge_before_authentication(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();
        $this->createConfirmedTwoFactor($user);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
        $this->assertSame($user->id, session('two_factor_login.user_id'));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'auth.login']);

        $this->get(route('two-factor.challenge'))
            ->assertOk()
            ->assertSee('Two-factor authentication');
    }

    public function test_challenge_without_pending_login_redirects_to_login(): void
    {
        $this->enableTwoFactor();

        $this->get(route('two-factor.challenge'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_challenge_rejects_invalid_code_and_keeps_user_guest(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();
        $this->createConfirmedTwoFactor($user);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->from(route('two-factor.challenge'))
            ->post(route('two-factor.challenge.verify'), ['code' => '000000'])
            ->assertRedirect(route('two-factor.challenge'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertSame($user->id, session('two_factor_login.user_id'));
    }

    public function test_valid_totp_completes_login_and_clears_pending_state(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();
        $this->createConfirmedTwoFactor($user);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->post(route('two-factor.challenge.verify'), ['code' => '081804'])
            ->assertRedirect(route('view.Home.php'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(session('auth_established_at'));
        $this->assertSame(0, session(ForceLogout::EPOCH_SESSION_KEY));
        $this->assertNull(session('two_factor_login'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'description' => 'Signed in',
        ]);
    }

    public function test_totp_cannot_be_replayed_on_a_new_pending_login(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();
        $this->createConfirmedTwoFactor($user);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);
        $this->post(route('two-factor.challenge.verify'), ['code' => '081804'])
            ->assertRedirect(route('view.Home.php'));

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->from(route('two-factor.challenge'))
            ->post(route('two-factor.challenge.verify'), ['code' => '081804'])
            ->assertRedirect(route('two-factor.challenge'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_backup_code_completes_login_and_is_consumed(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();
        $record = $this->createConfirmedTwoFactor($user, [Hash::make('BACKUP12')]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->post(route('two-factor.challenge.verify'), ['code' => 'backup12'])
            ->assertRedirect(route('view.Home.php'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame([], $record->fresh()->recovery_codes);
    }

    public function test_confirmed_user_without_forced_two_factor_is_redirected_to_challenge(): void
    {
        config(['uac.two_factor.enabled' => true, 'uac.two_factor.forced' => false]);
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();
        $this->createConfirmedTwoFactor($user);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
    }

    public function test_user_without_two_factor_is_sent_to_setup_when_forced(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.setup'));

        $this->assertGuest();
        $this->assertSame($user->id, session('two_factor_login.user_id'));

        $response = $this->get(route('two-factor.setup'))
            ->assertOk()
            ->assertSee('Set up two-factor authentication')
            ->assertSee('Save your backup codes');

        $record = UserTwoFactorAuthentication::query()->where('user_id', $user->id)->firstOrFail();
        $response->assertSee($record->secret);
        $this->assertNull($record->confirmed_at);
    }

    public function test_confirmed_user_visiting_setup_is_redirected_to_challenge(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();
        $this->createConfirmedTwoFactor($user);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->get(route('two-factor.setup'))
            ->assertRedirect(route('two-factor.challenge'));
    }

    public function test_setup_confirmation_rejects_invalid_code(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);
        $this->get(route('two-factor.setup'))->assertOk();

        $this->from(route('two-factor.setup'))
            ->post(route('two-factor.setup.confirm'), ['code' => '000000'])
            ->assertRedirect(route('two-factor.setup'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertNull(UserTwoFactorAuthentication::query()->where('user_id', $user->id)->value('confirmed_at'));
    }

    public function test_setup_confirmation_with_valid_code_confirms_and_completes_login(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);
        $this->get(route('two-factor.setup'))->assertOk();

        $record = UserTwoFactorAuthentication::query()->where('user_id', $user->id)->firstOrFail();
        $code = app(TwoFactorAuthenticator::class)->currentCode($record->secret, now()->timestamp);

        $this->post(route('two-factor.setup.confirm'), ['code' => $code])
            ->assertRedirect(route('view.Home.php'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(session('auth_established_at'));
        $this->assertSame(0, session(ForceLogout::EPOCH_SESSION_KEY));
        $this->assertNull(session('two_factor_login'));
        $this->assertNotNull($record->fresh()->confirmed_at);
        $this->assertSame(intdiv(1111111109, 30), $record->fresh()->last_used_timestep);
    }

    public function test_user_without_two_factor_can_log_in_without_setup_when_not_forced(): void
    {
        config(['uac.two_factor.enabled' => true, 'uac.two_factor.forced' => false]);
        $user = $this->makeUserWithDefaultLevel();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('view.Home.php'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_setup_without_pending_login_redirects_to_login(): void
    {
        $this->enableTwoFactor();

        $this->get(route('two-factor.setup'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_cancel_clears_pending_login_and_returns_to_login(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();
        $this->createConfirmedTwoFactor($user);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->post(route('two-factor.cancel'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();
        $this->assertNull(session('two_factor_login'));
    }

    public function test_two_factor_completion_preserves_remember_flag_and_stamps_current_epoch(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();
        $this->createConfirmedTwoFactor($user);

        app(ForceLogout::class)->revokeAll($user, ForceLogout::REASON_PASSWORD_SET);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
        $this->assertNull(session(ForceLogout::EPOCH_SESSION_KEY));

        $response = $this->post(route('two-factor.challenge.verify'), ['code' => '081804'])
            ->assertRedirect(route('view.Home.php'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, session(ForceLogout::EPOCH_SESSION_KEY));
        $this->assertNotNull($response->getCookie(Auth::guard('web')->getRecallerName()));
        $this->assertNull(session('two_factor_login'));
    }

    public function test_revocation_after_two_factor_completion_ends_the_session(): void
    {
        $this->enableTwoFactor();
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = $this->makeUserWithDefaultLevel();
        $this->createConfirmedTwoFactor($user);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);
        $this->post(route('two-factor.challenge.verify'), ['code' => '081804'])
            ->assertRedirect(route('view.Home.php'));

        $this->get(route('view.Home.php'))->assertOk();

        app(ForceLogout::class)->revokeAll($user, ForceLogout::REASON_PASSWORD_SET);

        $this->get(route('view.Home.php'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Your session has ended. Please sign in again.');
        $this->assertGuest();
    }

    private function enableTwoFactor(): void
    {
        config(['uac.two_factor.enabled' => true, 'uac.two_factor.forced' => true]);
    }

    /**
     * @param  array<int, string>  $recoveryCodeHashes
     */
    private function createConfirmedTwoFactor(User $user, array $recoveryCodeHashes = []): UserTwoFactorAuthentication
    {
        return UserTwoFactorAuthentication::query()->create([
            'user_id' => $user->id,
            'secret' => self::SECRET,
            'recovery_codes' => $recoveryCodeHashes,
            'confirmed_at' => now(),
            'last_used_timestep' => null,
        ]);
    }

    private function makeUserWithDefaultLevel(): User
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $level = UserLevel::query()->findOrFail(UserLevel::DEFAULT_ID);

        UserLevelAssignment::query()->create([
            'system_id' => $level->system_id,
            'user_id' => $user->id,
            'user_level_id' => $level->user_level_id,
            'assigned_by' => $user->id,
        ]);

        return $user;
    }
}
