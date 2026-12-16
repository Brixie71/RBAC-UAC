<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
