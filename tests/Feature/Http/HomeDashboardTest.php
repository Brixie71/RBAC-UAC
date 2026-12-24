<?php

namespace Tests\Feature\Http;

use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserNotification;
use App\Services\Settings\PreferenceService;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_home_dashboard_renders_kpi_cards_scoped_to_the_signed_in_user(): void
    {
        $user = $this->makeAdminUser();
        $uac = System::query()->where('system_code', 'UAC')->firstOrFail();

        UserLevelAssignment::query()->create([
            'system_id' => $uac->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => UserLevel::DEFAULT_ID,
            'assigned_by' => $user->getKey(),
        ]);

        $other = User::factory()->create();
        User::factory()->create();

        $otherSystem = System::factory()->create(['system_code' => 'CRM']);
        $otherLevel = UserLevel::factory()->create([
            'user_level_id' => 900,
            'system_id' => $otherSystem->system_id,
        ]);
        UserLevelAssignment::query()->create([
            'system_id' => $otherSystem->system_id,
            'user_id' => $other->getKey(),
            'user_level_id' => $otherLevel->user_level_id,
            'assigned_by' => $other->getKey(),
        ]);

        UserNotification::factory()->count(2)->create([
            'user_id' => $user->getKey(),
            'title' => 'Received today',
        ]);
        $yesterday = UserNotification::factory()->create([
            'user_id' => $user->getKey(),
            'title' => 'Received yesterday',
        ]);
        $yesterday->forceFill(['created_at' => now()->subDay()])->save();

        UserNotification::factory()->create([
            'user_id' => $user->getKey(),
            'sender_id' => $user->getKey(),
            'title' => 'Sender-owned copy',
        ]);
        UserNotification::factory()->create([
            'user_id' => $other->getKey(),
            'title' => 'Other user today',
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSeeInOrder([
                'data-kpi="users"',
                'data-kpi-value>3</p>',
                'Total accounts',
            ], false)
            ->assertSeeInOrder([
                'data-kpi="notifications"',
                'data-kpi-value>2</p>',
                'Your user notifications received today',
            ], false)
            ->assertSeeInOrder([
                'data-kpi="systems"',
                'data-kpi-value>1</p>',
                'data-kpi-detail="UAC"',
            ], false);
    }

    public function test_home_dashboard_kpi_cards_follow_user_dashboard_widget_preferences(): void
    {
        $user = $this->makeAdminUser();

        $this->app->make(PreferenceService::class)->set($user, [
            'dashboard_widgets' => [
                'kpi_users' => false,
                'kpi_notifications' => false,
            ],
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertDontSee('data-kpi="users"', false)
            ->assertDontSee('data-kpi="notifications"', false)
            ->assertSee('data-kpi="systems"', false);
    }

    private function makeAdminUser(): User
    {
        $user = User::factory()->create();
        $uac = System::query()->where('system_code', 'UAC')->firstOrFail();

        UserLevelAssignment::query()->create([
            'system_id' => $uac->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => UserLevel::ADMIN_ID,
            'assigned_by' => $user->getKey(),
        ]);

        return $user;
    }
}
