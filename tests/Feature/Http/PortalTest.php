<?php

namespace Tests\Feature\Http;

use App\Models\Announcement;
use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_guests_are_redirected_from_the_portal_to_login(): void
    {
        $this->get(route('portal.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_the_uac_card_when_authorized(): void
    {
        $user = $this->makeUserWithLevels([UserLevel::DEFAULT_ID]);

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Module launcher')
            ->assertSee('data-module="uac"', false)
            ->assertSee('href="'.route('view.Home.php').'"', false);
    }

    public function test_uac_card_is_hidden_when_user_lacks_home_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('No modules available')
            ->assertDontSee('data-module="uac"', false)
            ->assertDontSee('href="'.route('view.Home.php').'"', false);
    }

    public function test_administrator_sees_the_uac_card(): void
    {
        $user = $this->makeUserWithLevels([UserLevel::ADMIN_ID]);

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('data-module="uac"', false);
    }

    public function test_registry_renders_enabled_accessible_modules_in_order(): void
    {
        config()->set('modules.modules', [
            'zeta' => [
                'name' => 'Zeta Suite',
                'description' => 'Second module.',
                'url' => 'https://zeta.example.test',
                'accent' => 'violet',
                'order' => 20,
                'enabled' => true,
                'open_in_new_tab' => true,
                'access' => ['type' => 'any'],
            ],
            'alpha' => [
                'name' => 'Alpha Portal',
                'description' => 'First module.',
                'url' => 'https://alpha.example.test',
                'order' => 10,
                'enabled' => true,
                'access' => ['type' => 'any'],
            ],
            'disabled' => [
                'name' => 'Disabled Module',
                'url' => 'https://disabled.example.test',
                'enabled' => false,
                'access' => ['type' => 'any'],
            ],
            'unsafe' => [
                'name' => 'Unsafe Module',
                'url' => 'javascript:alert(1)',
                'enabled' => true,
                'access' => ['type' => 'any'],
            ],
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSeeInOrder(['data-module="alpha"', 'data-module="zeta"'], false)
            ->assertSee('Alpha Portal')
            ->assertSee('Zeta Suite')
            ->assertSee('href="https://alpha.example.test"', false)
            ->assertSee('href="https://zeta.example.test"', false)
            ->assertSee('target="_blank"', false)
            ->assertDontSee('Disabled Module')
            ->assertDontSee('Unsafe Module')
            ->assertDontSee('javascript:alert(1)');
    }

    public function test_system_access_rule_requires_assignment_to_that_system(): void
    {
        config()->set('modules.modules', [
            'crm' => [
                'name' => 'CRM Suite',
                'description' => 'Customer relationship system.',
                'url' => 'https://crm.example.test',
                'order' => 10,
                'enabled' => true,
                'access' => ['type' => 'system', 'system_code' => 'CRM'],
            ],
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertDontSee('CRM Suite');

        $system = System::factory()->create(['system_code' => 'CRM']);
        $level = UserLevel::factory()->create([
            'user_level_id' => 901,
            'system_id' => $system->system_id,
        ]);

        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $level->user_level_id,
            'assigned_by' => $user->getKey(),
        ]);

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('CRM Suite')
            ->assertSee('href="https://crm.example.test"', false);
    }

    public function test_portal_replicates_the_announcements_sidebar_and_navbar_notifications(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertDontSee('data-announcements-open', false);

        Announcement::query()->create([
            'subject' => 'Portal notice',
            'body' => 'Shown in the portal sidebar.',
        ]);

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('data-announcements-open', false)
            ->assertSee('aria-controls="portal-announcements-panel"', false)
            ->assertSee('data-announcements-panel', false)
            ->assertSee('Public announcements')
            ->assertSee('Portal notice')
            ->assertSee('uac-login-announcements-seen', false)
            ->assertSee('data-notification-bell', false)
            ->assertSee('data-feed-url="'.route('notifications.feed').'"', false)
            ->assertSee('id="notification-menu"', false)
            ->assertSee('id="notification-modal"', false)
            ->assertSee('data-popup-enabled', false)
            ->assertDontSee('data-announcement-banner', false);
    }

    public function test_shell_user_menu_contains_home_link_to_the_portal(): void
    {
        $user = $this->makeUserWithLevels([UserLevel::DEFAULT_ID]);

        $html = (string) $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->getContent();

        $homeLink = 'href="'.route('portal.index').'"';
        $this->assertStringNotContainsString('aria-label="Home"', $html);
        $this->assertStringContainsString($homeLink, $html);

        $userMenuPosition = strpos($html, 'id="user-menu"');
        $homePosition = strpos($html, $homeLink);
        $logoutPosition = strpos($html, 'action="'.route('logout').'"');
        $this->assertNotFalse($userMenuPosition);
        $this->assertNotFalse($homePosition);
        $this->assertNotFalse($logoutPosition);
        $this->assertLessThan($homePosition, $userMenuPosition);
        $this->assertLessThan($logoutPosition, $homePosition);
    }

    public function test_authenticated_user_visiting_login_is_redirected_to_portal(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('portal.index'));
    }

    /**
     * @param  array<int>  $levelIds
     */
    private function makeUserWithLevels(array $levelIds): User
    {
        $user = User::factory()->create();

        foreach ($levelIds as $levelId) {
            $level = UserLevel::query()->findOrFail($levelId);

            UserLevelAssignment::query()->create([
                'system_id' => $level->system_id,
                'user_id' => $user->getKey(),
                'user_level_id' => $levelId,
                'assigned_by' => $user->getKey(),
            ]);
        }

        return $user;
    }
}
