<?php

namespace Tests\Feature\Services\Authorization;

use App\Models\AuditLog;
use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserRole;
use App\Models\UserRoleAssignment;
use App\Services\Authorization\AccessService;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccessServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_sort_level_ids_puts_administrator_first_then_descending(): void
    {
        $service = $this->service();

        $this->assertSame(
            [-1, 505, 301, 101, 0, -2],
            $service->sortLevelIds([-2, 101, -1, 505, 301, 0]),
        );
    }

    public function test_save_user_access_normalises_default_detaches_role_audits_and_revokes_session(): void
    {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $originalToken = $target->remember_token;
        $level = $this->makeLevel(511, 'Level 511');
        $oldLevel = $this->makeLevel(510, 'Level 510');
        $role = UserRole::factory()->create();
        UserRoleAssignment::query()->create(['user_id' => $target->id, 'role_id' => $role->role_id]);
        $this->assignLevel($target, $oldLevel->user_level_id);

        $this->service()->saveUserAccess($actor, $target, [$level->user_level_id, 510]);

        $ids = UserLevelAssignment::query()
            ->where('user_id', $target->id)
            ->orderBy('assignment_id')
            ->pluck('user_level_id')
            ->all();

        $this->assertSame([511, 510, -2], $ids);
        $this->assertNull(UserRoleAssignment::query()->where('user_id', $target->id)->first());
        $this->assertNotSame($originalToken, $target->fresh()->remember_token);

        $audit = AuditLog::query()->where('action', 'access.user_levels')->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertSame($actor->id, $audit->user_id);
        $this->assertSame('User Levels', $audit->description);
        $this->assertSame([510], $audit->old_values['levels']);
        $this->assertSame([511, 510, -2], $audit->new_values['levels']);
    }

    public function test_save_user_access_does_not_revoke_session_when_levels_are_unchanged(): void
    {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $this->service()->saveUserAccess($actor, $target, [-2]);
        $token = $target->fresh()->remember_token;

        $this->service()->saveUserAccess($actor, $target, [-2]);

        $this->assertSame($token, $target->fresh()->remember_token);
    }

    public function test_save_user_access_rejects_unknown_level_ids(): void
    {
        $actor = User::factory()->create();
        $target = User::factory()->create();

        $this->expectException(ValidationException::class);

        try {
            $this->service()->saveUserAccess($actor, $target, [9999]);
        } finally {
            $this->assertDatabaseCount('user_level_assignments', 0);
        }
    }

    public function test_save_role_access_propagates_levels_and_audits_applied_users(): void
    {
        $actor = User::factory()->create();
        $role = UserRole::factory()->create();
        $first = $this->makeLevel(521, 'Role Level A');
        $second = $this->makeLevel(522, 'Role Level B');
        $oldLevel = $this->makeLevel(510, 'Level 510');
        $userA = User::factory()->create(['name' => 'Alice']);
        $userB = User::factory()->create(['name' => 'Bob']);
        UserRoleAssignment::query()->create(['user_id' => $userA->id, 'role_id' => $role->role_id]);
        UserRoleAssignment::query()->create(['user_id' => $userB->id, 'role_id' => $role->role_id]);
        $this->assignLevel($userA, $oldLevel->user_level_id);

        $this->service()->saveRoleAccess($actor, $role, [$second->user_level_id, $first->user_level_id]);

        $roleIds = $role->levels()->orderBy('user_levels.user_level_id')->pluck('user_levels.user_level_id')->all();
        $this->assertSame([-2, 521, 522], $roleIds);

        foreach ([$userA, $userB] as $user) {
            $ids = UserLevelAssignment::query()
                ->where('user_id', $user->id)
                ->orderBy('assignment_id')
                ->pluck('user_level_id')
                ->all();

            $this->assertSame([522, 521, -2], $ids);
            $this->assertSame($role->role_id, UserRoleAssignment::query()->where('user_id', $user->id)->value('role_id'));
        }

        $levelsAudit = AuditLog::query()->where('action', 'access.role_levels')->firstOrFail();
        $this->assertSame('User Levels', $levelsAudit->description);
        $this->assertSame([], $levelsAudit->old_values['levels']);
        $this->assertSame([522, 521, -2], $levelsAudit->new_values['levels']);

        $appliedAudit = AuditLog::query()->where('action', 'access.role_applied_to_users')->firstOrFail();
        $this->assertSame('Applied To Users', $appliedAudit->description);
        $this->assertSame(['Alice', 'Bob'], $appliedAudit->new_values['users']);
    }

    public function test_apply_role_preset_only_revokes_session_when_effective_levels_change(): void
    {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $level = $this->makeLevel(531, 'Preset Level');
        $role = UserRole::factory()->create();
        $role->levels()->sync([$level->user_level_id, -2]);

        $changed = $this->service()->applyRolePreset($actor, $target, $role);
        $token = $target->fresh()->remember_token;

        $this->assertTrue($changed);
        $this->assertSame($role->role_id, UserRoleAssignment::query()->where('user_id', $target->id)->value('role_id'));

        $unchanged = $this->service()->applyRolePreset($actor, $target, $role);

        $this->assertFalse($unchanged);
        $this->assertSame($token, $target->fresh()->remember_token);
        $this->assertSame(2, AuditLog::query()->where('action', 'access.role_applied')->count());
    }

    private function service(): AccessService
    {
        return $this->app->make(AccessService::class);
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
