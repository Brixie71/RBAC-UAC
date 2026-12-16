<?php

namespace Tests\Feature\Services\Authorization;

use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionResolverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_default_level_can_reach_home_without_push_or_import(): void
    {
        $user = User::factory()->create();
        $this->assignLevel($user, UserLevel::DEFAULT_ID);

        $permission = $this->resolver()->forTable($user, 'Home.php');

        $this->assertTrue($permission->canView());
        $this->assertTrue($permission->canExport());
        $this->assertFalse($permission->canPush());
        $this->assertFalse($permission->canImport());
        $this->assertFalse($this->resolver()->isAdmin($user, 'users'));
    }

    public function test_or_combines_allow_bits_across_assigned_levels(): void
    {
        $user = User::factory()->create();
        $first = $this->makeLevel(501, Allow::VIEW->value | Allow::LIST->value);
        $second = $this->makeLevel(502, Allow::ADD->value | Allow::LIST->value);

        $this->assignLevel($user, $first->user_level_id);
        $this->assignLevel($user, $second->user_level_id);

        $permission = $this->resolver()->forTable($user, 'users');

        $this->assertTrue($permission->canView());
        $this->assertTrue($permission->canList());
        $this->assertTrue($permission->canAdd());
        $this->assertFalse($permission->canDelete());
        $this->assertFalse($permission->canEdit());
    }

    public function test_deny_bit_from_any_level_removes_bits_granted_by_another_level(): void
    {
        $user = User::factory()->create();
        $grant = $this->makeLevel(503, Allow::ALL->value & ~Allow::ADMIN->value);
        $deny = $this->makeLevel(504, Allow::DENY->value | Allow::EXPORT->value | Allow::DELETE->value);

        $this->assignLevel($user, $grant->user_level_id);
        $this->assignLevel($user, $deny->user_level_id);

        $permission = $this->resolver()->forTable($user, 'users');

        $this->assertTrue($permission->canView());
        $this->assertTrue($permission->canEdit());
        $this->assertFalse($permission->canExport());
        $this->assertFalse($permission->canDelete());
        $this->assertSame(
            (Allow::ALL->value & ~Allow::ADMIN->value) & ~Allow::EXPORT->value & ~Allow::DELETE->value,
            $permission->value(),
        );
    }

    public function test_admin_level_bypasses_even_an_explicit_deny(): void
    {
        $user = User::factory()->create();
        $deny = $this->makeLevel(505, Allow::DENY->value | Allow::ALL->value);

        $this->assignLevel($user, UserLevel::ADMIN_ID);
        $this->assignLevel($user, $deny->user_level_id);

        $permission = $this->resolver()->forTable($user, 'users');

        $this->assertTrue($this->resolver()->isAdmin($user, 'users'));
        $this->assertTrue($permission->canView());
        $this->assertTrue($permission->canExport());
        $this->assertSame(Allow::ALL->value, $permission->value());
    }

    public function test_admin_bit_is_scoped_to_the_table_it_was_granted_on(): void
    {
        $user = User::factory()->create();
        $level = $this->makeLevel(506, Allow::ADMIN->value, '{UAC}reports');

        $this->assignLevel($user, $level->user_level_id);

        $this->assertTrue($this->resolver()->isAdmin($user, 'reports'));
        $this->assertTrue($this->resolver()->forTable($user, 'reports')->canAdmin());
        $this->assertFalse($this->resolver()->isAdmin($user, 'users'));
        $this->assertFalse($this->resolver()->forTable($user, 'users')->canView());
    }

    public function test_denied_admin_bit_does_not_grant_global_bypass(): void
    {
        $user = User::factory()->create();
        $grant = $this->makeLevel(507, Allow::ADMIN->value, '{UAC}reports');
        $deny = $this->makeLevel(508, Allow::DENY->value | Allow::ADMIN->value, '{UAC}reports');

        $this->assignLevel($user, $grant->user_level_id);
        $this->assignLevel($user, $deny->user_level_id);

        $this->assertFalse($this->resolver()->isAdmin($user, 'reports'));
        $this->assertFalse($this->resolver()->forTable($user, 'users')->canView());
        $this->assertFalse($this->resolver()->forTable($user, 'reports')->canAdmin());
    }

    public function test_user_without_assignments_has_no_permissions(): void
    {
        $user = User::factory()->create();

        $permission = $this->resolver()->forTable($user, 'users');

        $this->assertFalse($permission->canView());
        $this->assertFalse($permission->canList());
        $this->assertSame(0, $permission->value());
        $this->assertFalse($this->resolver()->isAdmin($user, 'users'));
    }

    public function test_table_keys_are_prefixed_with_the_uac_system_code(): void
    {
        $resolver = $this->resolver();

        $this->assertSame('{UAC}users', $resolver->tableKey('users'));
        $this->assertSame('{UAC}Home.php', $resolver->tableKey('Home.php'));
        $this->assertSame('{UAC}Home.php', $resolver->tableKey('{UAC}Home.php'));
    }

    private function resolver(): PermissionResolver
    {
        return $this->app->make(PermissionResolver::class);
    }

    private function makeLevel(int $id, int $permission, string $table = '{UAC}users'): UserLevel
    {
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();

        $level = UserLevel::factory()->create([
            'user_level_id' => $id,
            'system_id' => $system->system_id,
        ]);

        UserLevelPermission::factory()->create([
            'user_level_id' => $id,
            'table_name' => $table,
            'permission' => $permission,
        ]);

        return $level;
    }

    private function assignLevel(User $user, int $levelId): void
    {
        $level = UserLevel::query()->findOrFail($levelId);

        UserLevelAssignment::query()->create([
            'system_id' => $level->system_id,
            'user_id' => $user->id,
            'user_level_id' => $levelId,
            'assigned_by' => $user->id,
        ]);
    }
}
