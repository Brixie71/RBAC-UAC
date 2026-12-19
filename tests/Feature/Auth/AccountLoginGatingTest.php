<?php

namespace Tests\Feature\Auth;

use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserTwoFactorAuthentication;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountLoginGatingTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_non_active_account_fails_with_generic_credentials_error(): void
    {
        $user = $this->makeUser([
            'account_status' => 'invited',
            'email_verified_at' => null,
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => trans('auth.failed'),
            ]);

        $this->assertGuest();
        $this->assertNull(session('two_factor_login'));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'auth.login']);
    }

    public function test_unverified_active_user_can_log_in_when_email_verification_is_disabled(): void
    {
        config(['uac.email_verification.enabled' => false]);
        $user = $this->makeUser(['email_verified_at' => null]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('view.Home.php'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(session('auth_established_at'));
    }

    public function test_unverified_active_user_is_blocked_with_resend_guidance_when_verification_is_enabled(): void
    {
        $this->enableEmailVerification();
        $user = $this->makeUser(['email_verified_at' => null]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $message = (string) session('errors')->first('email');
        $this->assertStringContainsStringIgnoringCase('verify your email', $message);
        $this->assertStringContainsString('/email-verification/resend', $message);

        $this->assertGuest();
        $this->assertNull(session('two_factor_login'));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'auth.login']);
    }

    public function test_forced_password_reset_blocks_login_even_when_module_is_disabled(): void
    {
        config(['uac.email_verification.enabled' => false]);
        $user = $this->makeUser(['password_reset_required' => true]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $message = (string) session('errors')->first('email');
        $this->assertStringContainsStringIgnoringCase('reset link', $message);

        $this->assertGuest();
        $this->assertNull(session('two_factor_login'));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'auth.login']);
    }

    public function test_forced_password_reset_blocks_login_when_module_is_enabled(): void
    {
        $this->enableEmailVerification();
        $user = $this->makeUser(['password_reset_required' => true]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull(session('two_factor_login'));
    }

    public function test_two_factor_enabled_unverified_and_forced_reset_users_never_start_pending_two_factor(): void
    {
        $this->enableTwoFactor();
        $this->enableEmailVerification();

        $unverified = $this->makeUser(['email_verified_at' => null]);
        $this->createConfirmedTwoFactor($unverified);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $unverified->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull(session('two_factor_login'));

        $forcedReset = $this->makeUser(['password_reset_required' => true]);
        $this->createConfirmedTwoFactor($forcedReset);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $forcedReset->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull(session('two_factor_login'));
    }

    public function test_active_verified_user_still_enters_two_factor_challenge_or_setup(): void
    {
        $this->enableTwoFactor();
        $this->enableEmailVerification();

        $confirmed = $this->makeUser();
        $this->createConfirmedTwoFactor($confirmed);

        $this->post(route('login.store'), [
            'email' => $confirmed->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
        $this->assertSame($confirmed->id, session('two_factor_login.user_id'));

        $this->post(route('logout'));

        $unconfigured = $this->makeUser();

        $this->post(route('login.store'), [
            'email' => $unconfigured->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.setup'));

        $this->assertGuest();
        $this->assertSame($unconfigured->id, session('two_factor_login.user_id'));
    }

    public function test_non_active_authenticated_session_is_logged_out_on_next_request(): void
    {
        $user = $this->makeUser([
            'account_status' => 'invited',
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    private function enableTwoFactor(): void
    {
        config(['uac.two_factor.enabled' => true, 'uac.two_factor.forced' => true]);
    }

    private function enableEmailVerification(): void
    {
        config(['uac.email_verification.enabled' => true]);
        SystemSetting::query()->updateOrCreate(
            ['setting_key' => 'accounts.email_verification_enabled'],
            ['setting_value' => '1'],
        );
    }

    private function createConfirmedTwoFactor(User $user): UserTwoFactorAuthentication
    {
        return UserTwoFactorAuthentication::query()->create([
            'user_id' => $user->id,
            'secret' => self::SECRET,
            'recovery_codes' => [],
            'confirmed_at' => now(),
            'last_used_timestep' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'password' => Hash::make('password'),
            'account_status' => 'active',
            'email_verified_at' => now(),
            'password_reset_required' => false,
        ], $attributes));
    }
}
