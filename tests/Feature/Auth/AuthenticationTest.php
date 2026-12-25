<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Services\Authorization\ForceLogout;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_login_screen_is_available_to_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in');
    }

    public function test_user_can_log_in_and_is_redirected_to_home(): void
    {
        $user = $this->makeUserWithLevels([UserLevel::DEFAULT_ID]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('view.Home.php'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(session('auth_established_at'));
        $this->assertSame(0, session(ForceLogout::EPOCH_SESSION_KEY));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'description' => 'Signed in',
        ]);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = $this->makeUserWithLevels([UserLevel::DEFAULT_ID]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseMissing('audit_logs', ['action' => 'auth.login']);
    }

    public function test_force_logout_rotates_remember_token_and_invalidates_existing_recaller_cookie(): void
    {
        $user = $this->makeUserWithLevels([UserLevel::DEFAULT_ID]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('view.Home.php'));

        $recallerName = Auth::guard('web')->getRecallerName();
        $recaller = $response->getCookie($recallerName)?->getValue();
        $this->assertNotEmpty($recaller);
        $tokenBefore = $user->fresh()->remember_token;

        app(ForceLogout::class)->force($user);

        $this->assertNotSame($tokenBefore, $user->fresh()->remember_token);

        $this->flushSession();
        Auth::forgetGuards();

        $this->withCookie($recallerName, $recaller)
            ->get(route('view.Home.php'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_recaller_restoration_after_revocation_stamps_current_epoch_and_stays_signed_in(): void
    {
        $user = $this->makeUserWithLevels([UserLevel::DEFAULT_ID]);
        $service = app(ForceLogout::class);

        $service->force($user);
        $this->flushSession();
        Auth::forgetGuards();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('view.Home.php'));

        $recallerName = Auth::guard('web')->getRecallerName();
        $recaller = $response->getCookie($recallerName)?->getValue();
        $this->assertNotEmpty($recaller);
        $this->assertSame(1, session(ForceLogout::EPOCH_SESSION_KEY));

        $this->flushSession();
        Auth::forgetGuards();

        $this->withCookie($recallerName, $recaller)
            ->get(route('view.Home.php'))
            ->assertOk();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, session(ForceLogout::EPOCH_SESSION_KEY));
    }

    public function test_new_remembered_login_works_after_force_logout(): void
    {
        $user = $this->makeUserWithLevels([UserLevel::DEFAULT_ID]);

        app(ForceLogout::class)->force($user);
        $this->flushSession();
        Auth::forgetGuards();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('view.Home.php'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, session(ForceLogout::EPOCH_SESSION_KEY));
        $this->assertNotNull($response->getCookie(Auth::guard('web')->getRecallerName()));
        $this->get(route('view.Home.php'))->assertOk();
    }

    public function test_two_factor_enabled_requires_second_factor_before_authentication(): void
    {
        config(['uac.two_factor.enabled' => true]);

        $user = $this->makeUserWithLevels([UserLevel::DEFAULT_ID]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.setup'));

        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.logout',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'description' => 'Signed out',
        ]);
    }

    /**
     * @param  array<int>  $levelIds
     */
    private function makeUserWithLevels(array $levelIds): User
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);

        foreach ($levelIds as $levelId) {
            $level = UserLevel::query()->findOrFail($levelId);

            UserLevelAssignment::query()->create([
                'system_id' => $level->system_id,
                'user_id' => $user->id,
                'user_level_id' => $levelId,
                'assigned_by' => $user->id,
            ]);
        }

        return $user;
    }
}
