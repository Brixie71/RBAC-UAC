<?php

namespace Tests\Feature\Http;

use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Models\UserRole;
use App\Models\UserRoleAssignment;
use App\Services\Authorization\Allow;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
        $this->admin = $this->makeAdmin();
    }

    public function test_users_index_lists_users_with_levels_and_role(): void
    {
        $role = UserRole::factory()->create(['role_name' => 'Support']);
        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        UserRoleAssignment::query()->create(['user_id' => $user->id, 'role_id' => $role->role_id]);
        $this->assign($user, UserLevel::DEFAULT_ID);

        $this->actingAs($this->admin)
            ->get(route('list.users'))
            ->assertOk()
            ->assertSee('Jane Doe')
            ->assertSee('jane@example.com')
            ->assertSee('Support');
    }

    public function test_users_index_searches_by_name_or_email_case_insensitively(): void
    {
        User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        User::factory()->create(['name' => 'Bob Smith', 'email' => 'bob@example.com']);

        $this->actingAs($this->admin)
            ->get(route('list.users', ['search' => 'JANE']))
            ->assertOk()
            ->assertSee('Jane Doe')
            ->assertDontSee('Bob Smith');

        $this->actingAs($this->admin)
            ->get(route('list.users', ['search' => 'BOB@EXAMPLE']))
            ->assertOk()
            ->assertSee('Bob Smith')
            ->assertDontSee('Jane Doe');
    }

    public function test_users_index_filters_by_level_and_role(): void
    {
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();
        $level = UserLevel::factory()->create([
            'user_level_id' => 851,
            'level_name' => 'Operator',
            'system_id' => $system->system_id,
        ]);
        $support = UserRole::factory()->create(['role_name' => 'Support']);
        $qa = UserRole::factory()->create(['role_name' => 'Quality Assurance']);

        $alice = User::factory()->create(['name' => 'Alice Filter', 'email' => 'alice.filter@example.com']);
        UserRoleAssignment::query()->create(['user_id' => $alice->id, 'role_id' => $support->role_id]);
        $this->assign($alice, $level->user_level_id);

        $ben = User::factory()->create(['name' => 'Ben Filter', 'email' => 'ben.filter@example.com']);
        UserRoleAssignment::query()->create(['user_id' => $ben->id, 'role_id' => $qa->role_id]);
        $this->assign($ben, UserLevel::DEFAULT_ID);

        $this->actingAs($this->admin)
            ->get(route('list.users', ['level' => $level->user_level_id]))
            ->assertOk()
            ->assertSee('Alice Filter')
            ->assertDontSee('Ben Filter');

        $this->actingAs($this->admin)
            ->get(route('list.users', ['role' => $qa->role_id]))
            ->assertOk()
            ->assertSee('Ben Filter')
            ->assertDontSee('Alice Filter');
    }

    public function test_users_index_sorts_by_name_email_and_role(): void
    {
        $zeta = UserRole::factory()->create(['role_name' => 'Zeta Role']);
        $alpha = UserRole::factory()->create(['role_name' => 'Alpha Role']);
        $mu = UserRole::factory()->create(['role_name' => 'Mu Role']);

        $amy = User::factory()->create(['name' => 'Directory Amy', 'email' => 'z@example.com']);
        UserRoleAssignment::query()->create(['user_id' => $amy->id, 'role_id' => $zeta->role_id]);

        $mike = User::factory()->create(['name' => 'Directory Mike', 'email' => 'm@example.com']);
        UserRoleAssignment::query()->create(['user_id' => $mike->id, 'role_id' => $alpha->role_id]);

        $zed = User::factory()->create(['name' => 'Directory Zed', 'email' => 'a@example.com']);
        UserRoleAssignment::query()->create(['user_id' => $zed->id, 'role_id' => $mu->role_id]);

        $this->actingAs($this->admin)
            ->get(route('list.users', ['search' => 'Directory', 'sort' => 'name', 'direction' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Directory Amy', 'Directory Mike', 'Directory Zed']);

        $this->actingAs($this->admin)
            ->get(route('list.users', ['search' => 'Directory', 'sort' => 'email', 'direction' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Directory Zed', 'Directory Mike', 'Directory Amy']);

        $this->actingAs($this->admin)
            ->get(route('list.users', ['search' => 'Directory', 'sort' => 'role', 'direction' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Directory Mike', 'Directory Zed', 'Directory Amy']);
    }

    public function test_users_index_paginates_and_preserves_query_string(): void
    {
        foreach (range(1, 25) as $number) {
            User::factory()->create([
                'name' => sprintf('Bulk User %02d', $number),
                'email' => sprintf('bulk%02d@example.com', $number),
            ]);
        }

        $response = $this->actingAs($this->admin)
            ->get(route('list.users', ['search' => 'Bulk', 'per_page' => 20]))
            ->assertOk()
            ->assertSee('Page 1 of 2')
            ->assertSee('Bulk User 20')
            ->assertDontSee('Bulk User 21');

        preg_match('/href="([^"]*page=2[^"]*)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches, 'Expected a link to page 2.');
        $this->assertStringContainsString('search=Bulk', html_entity_decode($matches[1], ENT_QUOTES));
        $this->assertStringContainsString('per_page=20', html_entity_decode($matches[1], ENT_QUOTES));

        $this->actingAs($this->admin)
            ->get(route('list.users', ['search' => 'Bulk', 'per_page' => 40]))
            ->assertOk()
            ->assertDontSee('Page 1 of 2')
            ->assertSee('Bulk User 25');
    }

    public function test_users_index_shows_filtered_empty_state_and_ignores_invalid_filters(): void
    {
        $user = User::factory()->create(['name' => 'Visible User', 'email' => 'visible@example.com']);

        $this->actingAs($this->admin)
            ->get(route('list.users', ['search' => 'does-not-exist']))
            ->assertOk()
            ->assertSee('No matching users')
            ->assertSee('Clear search');

        $this->actingAs($this->admin)
            ->get(route('list.users', ['level' => '999999', 'role' => '999999', 'search' => ['invalid']]))
            ->assertOk()
            ->assertSee('Visible User')
            ->assertDontSee('No matching users');
    }

    public function test_create_user_screen_renders(): void
    {
        $this->actingAs($this->admin)
            ->get(route('add.users'))
            ->assertOk()
            ->assertSee('Add user');
    }

    public function test_user_can_be_created_with_default_level_and_hashed_password(): void
    {
        $response = $this->actingAs($this->admin)->post(route('create.users'), [
            'name' => 'New Person',
            'email' => 'new@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $response->assertRedirect(route('list.users'))->assertSessionHas('status', 'User created.');

        $user = User::query()->where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertSame(
            [UserLevel::DEFAULT_ID],
            UserLevelAssignment::query()->where('user_id', $user->id)->pluck('user_level_id')->all(),
        );
        $this->assertDatabaseHas('audit_logs', ['action' => 'access.user_levels', 'user_id' => $this->admin->id]);
    }

    public function test_create_user_validates_email_and_password(): void
    {
        $this->actingAs($this->admin)
            ->from(route('add.users'))
            ->post(route('create.users'), [
                'name' => '',
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect(route('add.users'))
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_edit_screen_and_update_keep_password_when_left_blank(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'password' => Hash::make('original-password'),
        ]);
        $this->assign($user, UserLevel::DEFAULT_ID);

        $this->actingAs($this->admin)
            ->get(route('edit.users', $user))
            ->assertOk()
            ->assertSee('Old Name');

        $this->actingAs($this->admin)
            ->put(route('update.users', $user), [
                'name' => 'New Name',
                'email' => 'new@example.com',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('edit.users', $user))
            ->assertSessionHas('status', 'User updated.');

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('new@example.com', $user->email);
        $this->assertTrue(Hash::check('original-password', $user->password));
    }

    public function test_update_changes_password_when_provided(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)
            ->put(route('update.users', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'password' => 'replacement-password',
                'password_confirmation' => 'replacement-password',
            ])
            ->assertRedirect(route('edit.users', $user));

        $this->assertTrue(Hash::check('replacement-password', $user->fresh()->password));
    }

    public function test_user_cannot_delete_themselves(): void
    {
        $this->actingAs($this->admin)
            ->from(route('list.users'))
            ->delete(route('delete.users', $this->admin))
            ->assertRedirect(route('list.users'))
            ->assertSessionHas('error', 'You cannot delete your own account.');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_last_administrator_cannot_be_deleted(): void
    {
        $operator = $this->makeOperatorWithUsersAccess();
        UserLevelAssignment::query()
            ->where('user_id', $this->admin->id)
            ->where('user_level_id', UserLevel::ADMIN_ID)
            ->delete();
        $lastAdmin = User::factory()->create();
        $this->assign($lastAdmin, UserLevel::ADMIN_ID);

        $this->actingAs($operator)
            ->from(route('list.users'))
            ->delete(route('delete.users', $lastAdmin))
            ->assertRedirect(route('list.users'))
            ->assertSessionHas('error', 'You cannot delete the last administrator account. Assign the Administrator level to another user first.');

        $this->assertDatabaseHas('users', ['id' => $lastAdmin->id]);

        $this->assign($operator, UserLevel::ADMIN_ID);

        $this->actingAs($operator)
            ->delete(route('delete.users', $lastAdmin))
            ->assertRedirect(route('list.users'));

        $this->assertDatabaseMissing('users', ['id' => $lastAdmin->id]);
    }

    private function makeOperatorWithUsersAccess(): User
    {
        $user = User::factory()->create(['password' => Hash::make('secret-password')]);
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();

        UserLevel::factory()->create([
            'user_level_id' => 850,
            'system_id' => $system->system_id,
        ]);

        UserLevelPermission::factory()->create([
            'user_level_id' => 850,
            'table_name' => '{UAC}users',
            'permission' => Allow::ALL->value,
        ]);

        $this->assign($user, 850);

        return $user;
    }

    private function makeAdmin(): User
    {
        $user = User::factory()->create();
        $this->assign($user, UserLevel::ADMIN_ID);

        return $user;
    }

    private function assign(User $user, int $levelId): void
    {
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();

        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $user->id,
            'user_level_id' => $levelId,
            'assigned_by' => $this->admin?->id ?? $user->id,
        ]);
    }
}
