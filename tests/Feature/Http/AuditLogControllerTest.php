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

    public function test_audit_logs_index_searches_by_actor_action_description_and_subject_case_insensitively(): void
    {
        $jane = User::factory()->create(['name' => 'Jane Searchable']);
        $bob = User::factory()->create(['name' => 'Bob Searchable']);

        AuditLog::query()->create([
            'user_id' => $jane->id,
            'action' => 'access.user_levels',
            'subject_type' => User::class,
            'subject_id' => $jane->id,
            'description' => 'Alpha marker description',
        ]);
        AuditLog::query()->create([
            'user_id' => $bob->id,
            'action' => 'auth.login',
            'subject_type' => System::class,
            'subject_id' => 1,
            'description' => 'Beta marker description',
        ]);

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', ['search' => 'JANE SEARCH']))
            ->assertOk()
            ->assertSee('Alpha marker description')
            ->assertDontSee('Beta marker description');

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', ['search' => 'AUTH.LOGIN']))
            ->assertOk()
            ->assertSee('Beta marker description')
            ->assertDontSee('Alpha marker description');

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', ['search' => 'ALPHA MARKER']))
            ->assertOk()
            ->assertSee('Alpha marker description')
            ->assertDontSee('Beta marker description');

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', ['search' => 'SYSTEM']))
            ->assertOk()
            ->assertSee('Beta marker description')
            ->assertDontSee('Alpha marker description');
    }

    public function test_audit_logs_index_filters_by_actor_and_action(): void
    {
        $jane = User::factory()->create(['name' => 'Jane Filter']);
        $bob = User::factory()->create(['name' => 'Bob Filter']);

        AuditLog::query()->create([
            'user_id' => $jane->id,
            'action' => 'access.user_levels',
            'description' => 'Filtered marker one',
        ]);
        AuditLog::query()->create([
            'user_id' => $bob->id,
            'action' => 'auth.login',
            'description' => 'Filtered marker two',
        ]);

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', ['actor' => $jane->id]))
            ->assertOk()
            ->assertSee('Filtered marker one')
            ->assertDontSee('Filtered marker two');

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', ['action' => 'auth.login']))
            ->assertOk()
            ->assertSee('Filtered marker two')
            ->assertDontSee('Filtered marker one');

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', [
                'actor' => $jane->id,
                'action' => 'auth.login',
            ]))
            ->assertOk()
            ->assertSee('No matching audit logs')
            ->assertSee('Clear filters');
    }

    public function test_audit_logs_index_sorts_by_when_actor_and_action(): void
    {
        $zeta = User::factory()->create(['name' => 'Zeta Sorter']);
        $alpha = User::factory()->create(['name' => 'Alpha Sorter']);
        $mu = User::factory()->create(['name' => 'Mu Sorter']);

        $logA = AuditLog::query()->create([
            'user_id' => $zeta->id,
            'action' => 'alpha.action',
            'description' => 'Sort marker A',
        ]);
        $logB = AuditLog::query()->create([
            'user_id' => $alpha->id,
            'action' => 'zeta.action',
            'description' => 'Sort marker B',
        ]);
        $logC = AuditLog::query()->create([
            'user_id' => $mu->id,
            'action' => 'mu.action',
            'description' => 'Sort marker C',
        ]);

        $logA->created_at = Carbon::parse('2026-12-16 10:00:00', 'UTC');
        $logA->save();
        $logB->created_at = Carbon::parse('2026-12-16 12:00:00', 'UTC');
        $logB->save();
        $logC->created_at = Carbon::parse('2026-12-16 11:00:00', 'UTC');
        $logC->save();

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', [
                'search' => 'Sort marker',
                'sort' => 'created_at',
                'direction' => 'asc',
            ]))
            ->assertOk()
            ->assertSeeInOrder(['Sort marker A', 'Sort marker C', 'Sort marker B']);

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', [
                'search' => 'Sort marker',
                'sort' => 'created_at',
                'direction' => 'desc',
            ]))
            ->assertOk()
            ->assertSeeInOrder(['Sort marker B', 'Sort marker C', 'Sort marker A']);

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', [
                'search' => 'Sort marker',
                'sort' => 'actor',
                'direction' => 'asc',
            ]))
            ->assertOk()
            ->assertSeeInOrder(['Sort marker B', 'Sort marker C', 'Sort marker A']);

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', [
                'search' => 'Sort marker',
                'sort' => 'action',
                'direction' => 'asc',
            ]))
            ->assertOk()
            ->assertSeeInOrder(['Sort marker A', 'Sort marker C', 'Sort marker B']);
    }

    public function test_audit_logs_index_paginates_and_preserves_query_string(): void
    {
        $actor = User::factory()->create(['name' => 'Bulk Actor']);

        foreach (range(1, 25) as $number) {
            AuditLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'bulk.action',
                'description' => sprintf('Bulk audit marker %02d', $number),
            ]);
        }

        $response = $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', [
                'search' => 'Bulk audit marker',
                'per_page' => 20,
            ]))
            ->assertOk()
            ->assertSee('Page 1 of 2')
            ->assertSee('Bulk audit marker 25')
            ->assertDontSee('Bulk audit marker 05');

        preg_match('/href="([^"]*page=2[^"]*)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches, 'Expected a link to page 2.');
        $this->assertStringContainsString('search=Bulk', html_entity_decode($matches[1], ENT_QUOTES));
        $this->assertStringContainsString('per_page=20', html_entity_decode($matches[1], ENT_QUOTES));

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', [
                'search' => 'Bulk audit marker',
                'per_page' => 40,
            ]))
            ->assertOk()
            ->assertDontSee('Page 1 of 2')
            ->assertSee('Bulk audit marker 01');
    }

    public function test_audit_logs_index_filters_by_date_range_in_manila_time(): void
    {
        $actor = User::factory()->create(['name' => 'Date Filter Actor']);

        $included = AuditLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'access.user_levels',
            'description' => 'Included date marker',
        ]);
        $included->created_at = Carbon::parse('2026-12-16 10:00:00', 'Asia/Manila')->utc();
        $included->save();

        $afternoon = AuditLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'notification.retry',
            'description' => 'Afternoon date marker',
        ]);
        $afternoon->created_at = Carbon::parse('2026-12-16 13:00:00', 'Asia/Manila')->utc();
        $afternoon->save();

        $excluded = AuditLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'auth.login',
            'description' => 'Excluded date marker',
        ]);
        $excluded->created_at = Carbon::parse('2026-12-14 10:00:00', 'Asia/Manila')->utc();
        $excluded->save();

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', [
                'date_from' => '2026-12-16 00:00',
                'date_to' => '2026-12-16 11:59',
            ]))
            ->assertOk()
            ->assertSee('data-flatpickr', false)
            ->assertSee('name="date_from"', false)
            ->assertSee('name="date_to"', false)
            ->assertSee('flatpickr@4.6.13', false)
            ->assertSee('enableTime: true', false)
            ->assertSee('defaultHour: 0', false)
            ->assertSee('defaultMinute: 0', false)
            ->assertSee('value="2026-12-16 00:00"', false)
            ->assertSee('Included date marker')
            ->assertDontSee('Afternoon date marker')
            ->assertDontSee('Excluded date marker');

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', [
                'date_from' => '2026-12-16 12:00',
                'date_to' => '2026-12-16 23:59',
            ]))
            ->assertOk()
            ->assertSee('Afternoon date marker')
            ->assertDontSee('Included date marker')
            ->assertDontSee('Excluded date marker');

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', ['date_from' => '2026-12-15']))
            ->assertOk()
            ->assertSee('Included date marker')
            ->assertSee('Afternoon date marker')
            ->assertDontSee('Excluded date marker');

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', ['date_to' => '2026-12-15']))
            ->assertOk()
            ->assertSee('Excluded date marker')
            ->assertDontSee('Included date marker')
            ->assertDontSee('Afternoon date marker');
    }

    public function test_audit_logs_index_shows_filtered_empty_state_and_ignores_invalid_filters(): void
    {
        $actor = User::factory()->create(['name' => 'Visible Audit Actor']);
        AuditLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'access.user_levels',
            'description' => 'Visible audit log marker',
        ]);

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', ['search' => 'does-not-exist']))
            ->assertOk()
            ->assertSee('No matching audit logs')
            ->assertSee('Clear filters');

        $this->actingAs($this->admin)
            ->get(route('list.AuditLogs.php', [
                'actor' => '999999',
                'action' => 'missing.action',
                'date_from' => 'not-a-date',
                'date_to' => '2026-02-31',
                'search' => ['invalid'],
                'sort' => 'invalid',
                'direction' => 'sideways',
                'per_page' => '999',
            ]))
            ->assertOk()
            ->assertSee('Visible audit log marker')
            ->assertDontSee('No matching audit logs');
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
