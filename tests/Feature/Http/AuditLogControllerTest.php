<?php

namespace Tests\Feature\Http;

use App\Models\AuditLog;
use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AuditLogControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
        $this->admin = User::factory()->create(['name' => 'Audit Admin']);
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();

        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $this->admin->id,
            'user_level_id' => UserLevel::ADMIN_ID,
            'assigned_by' => $this->admin->id,
        ]);
    }

    public function test_audit_logs_page_renders_entries_for_administrator(): void
    {
        $actor = User::factory()->create(['name' => 'Jane Actor']);
        $log = AuditLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'access.user_levels',
            'subject_type' => User::class,
            'subject_id' => $actor->id,
            'description' => 'User Levels',
            'old_values' => ['levels' => [-2]],
            'new_values' => ['levels' => [-1, -2]],
        ]);
        $log->created_at = Carbon::parse('2026-12-16 10:00:00', 'UTC');
        $log->save();

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php'))
            ->assertOk()
            ->assertSee('Audit Logs')
            ->assertSee('When (Asia/Manila)')
            ->assertSee('2026-12-16 06:00 PM')
            ->assertSee('Jane Actor')
            ->assertSee('access.user_levels')
            ->assertSee('User Levels')
            ->assertSee('User #'.$actor->id)
            ->assertSee('View changes');
    }

    public function test_audit_logs_page_shows_empty_state(): void
    {
        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php'))
            ->assertOk()
            ->assertSee('No audit logs recorded yet.');
    }

    public function test_audit_logs_page_requires_list_permission_and_gates_sidebar_link(): void
    {
        $user = User::factory()->create();
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();
        $level = UserLevel::factory()->create([
            'user_level_id' => 910,
            'system_id' => $system->system_id,
        ]);

        UserLevelPermission::factory()->create([
            'user_level_id' => $level->user_level_id,
            'table_name' => '{UAC}Home.php',
            'permission' => Allow::VIEW->value,
        ]);

        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $user->id,
            'user_level_id' => $level->user_level_id,
            'assigned_by' => $this->admin->id,
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertDontSee(route('list.AuditLogs.php'));

        $this->actingAs($user)
            ->get(route('list.AuditLogs.php'))
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error', 'You do not have permission to access this page.');

        UserLevelPermission::factory()->create([
            'user_level_id' => $level->user_level_id,
            'table_name' => '{UAC}AuditLogs.php',
            'permission' => Allow::LIST->value,
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee('Audit Logs');

        $this->actingAs($user)
            ->get(route('list.AuditLogs.php'))
            ->assertOk()
            ->assertSee('Audit Logs');
    }
}
