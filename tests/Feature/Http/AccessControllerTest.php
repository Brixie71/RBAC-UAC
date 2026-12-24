<?php

namespace Tests\Feature\Http;

use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserRole;
use App\Models\UserRoleAssignment;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
        $this->admin = User::factory()->create();
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();

        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $this->admin->id,
            'user_level_id' => UserLevel::ADMIN_ID,
            'assigned_by' => $this->admin->id,
        ]);
    }

    public function test_user_access_index_and_edit_render_the_matrix(): void
    {
        $target = User::factory()->create(['name' => 'Matrix Target']);
        $this->assign($target, UserLevel::DEFAULT_ID);

        $this->actingAs($this->admin)
            ->get(route('list.UserAccess.php'))
            ->assertOk()
            ->assertSee('Matrix Target');

        $this->actingAs($this->admin)
            ->get(route('edit.UserAccess.php', $target))
            ->assertOk()
            ->assertSee('User Access: Matrix Target')
            ->assertSee('Default')
            ->assertSee('Administrator');
    }

    public function test_user_access_update_saves_levels_and_validates_unknown_ids(): void
    {
        $target = User::factory()->create();
        $level = $this->makeLevel(810, 'Editor');
        $this->assign($target, UserLevel::DEFAULT_ID);

        $this->actingAs($this->admin)
            ->put(route('update.UserAccess.php', $target), ['level_ids' => [$level->user_level_id]])
            ->assertRedirect(route('edit.UserAccess.php', $target))
            ->assertSessionHas('status', 'User access saved.');

        $ids = UserLevelAssignment::query()
            ->where('user_id', $target->id)
            ->orderBy('user_level_id')
            ->pluck('user_level_id')
            ->all();

        $this->assertSame([-2, 810], $ids);

        $this->actingAs($this->admin)
            ->from(route('edit.UserAccess.php', $target))
            ->put(route('update.UserAccess.php', $target), ['level_ids' => [99999]])
            ->assertRedirect(route('edit.UserAccess.php', $target))
            ->assertSessionHasErrors('level_ids');
    }

    public function test_apply_role_from_user_access_screen_attaches_the_role(): void
    {
        $target = User::factory()->create();
        $this->assign($target, UserLevel::DEFAULT_ID);
        $level = $this->makeLevel(820, 'Operator');
        $role = UserRole::factory()->create(['role_name' => 'Operator Role']);
        $role->levels()->sync([$level->user_level_id, UserLevel::DEFAULT_ID]);

        $this->actingAs($this->admin)
            ->post(route('apply.UserAccess.php', $target), ['role_id' => $role->role_id])
            ->assertRedirect(route('edit.UserAccess.php', $target))
            ->assertSessionHas('status', 'Role "Operator Role" applied.');

        $this->assertSame($role->role_id, UserRoleAssignment::query()->where('user_id', $target->id)->value('role_id'));
        $this->assertTrue(UserLevelAssignment::query()->where('user_id', $target->id)->where('user_level_id', $level->user_level_id)->exists());
    }

    public function test_role_access_index_searches_roles_and_renders_users_style_controls(): void
    {
        UserRole::factory()->create(['role_name' => 'Alpha Role', 'role_description' => 'Handles first steps']);
        UserRole::factory()->create(['role_name' => 'Beta Role', 'role_description' => 'Handles second steps']);

        $this->actingAs($this->admin)
            ->get(route('list.RoleAccess.php'))
            ->assertOk()
            ->assertSee('Role directory')
            ->assertSee('Add role')
            ->assertSee('Rows per page')
            ->assertSee('Alpha Role')
            ->assertSee('Beta Role');

        $this->actingAs($this->admin)
            ->get(route('list.RoleAccess.php', ['search' => 'ALPHA']))
            ->assertOk()
            ->assertSee('Alpha Role')
            ->assertDontSee('Beta Role');

        $this->actingAs($this->admin)
            ->get(route('list.RoleAccess.php', ['search' => 'second']))
            ->assertOk()
            ->assertSee('Beta Role')
            ->assertDontSee('Alpha Role');
    }

    public function test_role_creation_has_its_own_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('add.RoleAccess.php'))
            ->assertOk()
            ->assertSee('Add role')
            ->assertSee('action="'.route('create.RoleAccess.php').'"', false);

        $this->actingAs($this->admin)
            ->post(route('create.RoleAccess.php'), [
                'role_name' => 'Page Created Role',
                'role_description' => 'Created from its own page',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('user_roles', ['role_name' => 'Page Created Role']);
    }

    public function test_role_access_can_create_update_assign_levels_and_delete_roles(): void
    {
        $this->actingAs($this->admin)
            ->post(route('add.RoleAccess.php'), [
                'role_name' => 'Auditor',
                'role_description' => 'Read only',
            ])
            ->assertRedirect();

        $role = UserRole::query()->where('role_name', 'Auditor')->firstOrFail();
        $this->assertSame([UserLevel::DEFAULT_ID], $role->levels()->pluck('user_levels.user_level_id')->all());

        $level = $this->makeLevel(830, 'Audit Level');
        $target = User::factory()->create();
        UserRoleAssignment::query()->create(['user_id' => $target->id, 'role_id' => $role->role_id]);
        $this->assign($target, UserLevel::DEFAULT_ID);

        $this->actingAs($this->admin)
            ->get(route('list.RoleAccess.php'))
            ->assertOk()
            ->assertSee('Auditor');

        $this->actingAs($this->admin)
            ->get(route('edit.RoleAccess.php', $role))
            ->assertOk()
            ->assertSee('Role Access: Auditor')
            ->assertSee('Audit Level');

        $this->actingAs($this->admin)
            ->put(route('update.RoleAccess.php', $role), [
                'role_name' => 'Senior Auditor',
                'role_description' => 'Read only',
            ])
            ->assertRedirect(route('edit.RoleAccess.php', $role));

        $this->assertSame('Senior Auditor', $role->fresh()->role_name);

        $this->actingAs($this->admin)
            ->put(route('apply.RoleAccess.php', $role), ['level_ids' => [$level->user_level_id]])
            ->assertRedirect(route('edit.RoleAccess.php', $role))
            ->assertSessionHas('status', 'Role access saved and propagated to assigned users.');

        $this->assertTrue(
            UserLevelAssignment::query()
                ->where('user_id', $target->id)
                ->where('user_level_id', $level->user_level_id)
                ->exists(),
        );

        $this->actingAs($this->admin)
            ->delete(route('delete.RoleAccess.php', $role))
            ->assertRedirect(route('list.RoleAccess.php'))
            ->assertSessionHas('status', 'Role deleted.');

        $this->assertDatabaseMissing('user_roles', ['role_id' => $role->role_id]);
        $this->assertDatabaseMissing('user_role_assignments', ['role_id' => $role->role_id]);
    }

    private function makeLevel(int $id, string $name): UserLevel
    {
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();

        return UserLevel::factory()->create([
            'user_level_id' => $id,
            'level_name' => $name,
            'system_id' => $system->system_id,
        ]);
    }

    private function assign(User $user, int $levelId): void
    {
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();

        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $user->id,
            'user_level_id' => $levelId,
            'assigned_by' => $this->admin->id,
        ]);
    }
}
