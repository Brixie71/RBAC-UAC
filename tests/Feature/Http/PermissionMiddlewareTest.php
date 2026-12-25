<?php

namespace Tests\Feature\Http;

use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Authorization\AccessService;
use App\Services\Authorization\Allow;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_default_level_user_can_view_home_but_is_denied_the_users_list(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::ALL->value & ~Allow::PUSH->value & ~Allow::IMPORT->value,
        ]);

        $this->actingAs($user)->get(route('view.Home.php'))->assertOk();

        $this->actingAs($user)
            ->get(route('list.users'))
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error', 'You do not have permission to access this page.');
    }

    public function test_denied_user_without_home_access_is_sent_to_login_with_flash(): void
    {
        $user = $this->makeUser(['Home.php' => Allow::EXPORT->value]);

        $this->actingAs($user)
            ->get(route('list.users'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_list_grant_allows_users_index_and_redirects_denied_record_actions_to_the_list(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'users' => Allow::LIST->value,
        ]);
        $target = User::factory()->create();

        $this->actingAs($user)
            ->get(route('list.users'))
            ->assertOk()
            ->assertSee('Users');

        $this->actingAs($user)
            ->get(route('edit.users', $target))
            ->assertRedirect(route('list.users'))
            ->assertSessionHas('error');
    }

    public function test_unauthenticated_users_are_sent_to_login(): void
    {
        $this->get(route('list.users'))->assertRedirect(route('login'));
        $this->post(route('create.users'), [])->assertRedirect(route('login'));
    }

    public function test_granted_add_bit_passes_middleware_into_validation(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'users' => Allow::ADD->value,
        ]);

        $this->actingAs($user)
            ->from(route('add.users'))
            ->post(route('create.users'), [])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_level_bypasses_permission_middleware(): void
    {
        $admin = $this->makeUser([], UserLevel::ADMIN_ID);

        $this->actingAs($admin)->get(route('list.users'))->assertOk();
        $this->actingAs($admin)->get(route('list.UserAccess.php'))->assertOk();
        $this->actingAs($admin)->get(route('list.RoleAccess.php'))->assertOk();
    }

    public function test_levels_changed_mid_session_sign_the_user_out(): void
    {
        $target = $this->makeUser(
            ['Home.php' => Allow::VIEW->value],
            null,
            ['password' => Hash::make('password')],
        );
        $actor = $this->makeUser([], UserLevel::ADMIN_ID);

        $this->post(route('login.store'), [
            'email' => $target->email,
            'password' => 'password',
        ])->assertRedirect(route('view.Home.php'));

        $this->get(route('view.Home.php'))->assertOk();

        $this->app->make(AccessService::class)->saveUserAccess($actor, $target, [UserLevel::DEFAULT_ID]);

        $this->get(route('view.Home.php'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Your account access was changed by an administrator.');

        $this->assertGuest();
    }

    /**
     * @param  array<string, int>  $grants  table key suffix => permission bitmask
     * @param  array<string, mixed>  $attributes
     */
    private function makeUser(array $grants, ?int $customLevelId = null, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $levelId = $customLevelId;

        if ($levelId === null) {
            $levelId = 700;
            $system = System::query()->where('system_code', 'UAC')->firstOrFail();

            UserLevel::factory()->create([
                'user_level_id' => $levelId,
                'system_id' => $system->system_id,
            ]);

            foreach ($grants as $table => $permission) {
                UserLevelPermission::factory()->create([
                    'user_level_id' => $levelId,
                    'table_name' => '{UAC}'.$table,
                    'permission' => $permission,
                ]);
            }
        }

        $level = UserLevel::query()->findOrFail($levelId);

        UserLevelAssignment::query()->create([
            'system_id' => $level->system_id,
            'user_id' => $user->id,
            'user_level_id' => $levelId,
            'assigned_by' => $user->id,
        ]);

        return $user;
    }
}
