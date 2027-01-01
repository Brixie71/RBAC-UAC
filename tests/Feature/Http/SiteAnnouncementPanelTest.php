<?php

namespace Tests\Feature\Http;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use App\Services\Settings\AppSettings;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SiteAnnouncementPanelTest extends TestCase
{
    use RefreshDatabase;

    private int $levelSequence = 4000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
        Mail::fake();
    }

    public function test_store_creates_a_public_announcement_for_all_recipients_and_audits_counts_only(): void
    {
        $admin = $this->makeUser([], UserLevel::ADMIN_ID);
        User::factory()->create(['email' => 'recipient@example.test']);

        $this->actingAs($admin)
            ->post(route('create.Notifications.php'), [
                'subject' => 'Read-only window',
                'body' => 'Maintenance runs tonight.',
            ])
            ->assertRedirect(route('add.Notifications.php'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $announcement = Announcement::query()->sole();
        $this->assertSame('Read-only window', $announcement->subject);
        $this->assertSame('Maintenance runs tonight.', $announcement->body);

        $audit = AuditLog::query()->where('action', 'announcement.sent')->sole();
        $this->assertSame('all', $audit->new_values['recipient_mode']);
        $this->assertSame(1, $audit->new_values['recipients']);
        foreach (['style', 'position', 'dismissible', 'body'] as $key) {
            $this->assertArrayNotHasKey($key, $audit->new_values);
        }
    }

    public function test_selected_recipients_do_not_create_a_public_login_announcement(): void
    {
        $admin = $this->makeUser([], UserLevel::ADMIN_ID);
        $selected = User::factory()->create(['email' => 'selected@example.test']);

        $this->actingAs($admin)
            ->post(route('create.Notifications.php'), [
                'subject' => 'Only for selected users',
                'body' => 'Private release note.',
                'recipient_mode' => 'selected',
                'recipient_ids' => [$selected->getKey()],
            ])
            ->assertRedirect(route('add.Notifications.php'));

        $this->assertDatabaseCount('announcements', 0);

        auth()->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Only for selected users')
            ->assertDontSee('data-announcements-open', false);
    }

    public function test_login_page_shows_announcements_button_and_right_sidebar_with_dates(): void
    {
        $announcement = Announcement::query()->create([
            'subject' => 'Welcome to the UAC system',
            'body' => "First line.\nSecond line.",
        ]);

        $formattedDate = $announcement->created_at
            ->copy()
            ->timezone('Asia/Manila')
            ->format('M d, Y h:i A');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Announcements')
            ->assertSee('Public announcements')
            ->assertSee('data-announcements-open', false)
            ->assertSee('data-announcements-unseen', false)
            ->assertSee('aria-controls="login-announcements-panel"', false)
            ->assertSee('data-announcements-panel', false)
            ->assertSee('data-announcement-item', false)
            ->assertSee('data-announcement-id="'.$announcement->getKey().'"', false)
            ->assertSee('data-state="new"', false)
            ->assertSee('uac-login-announcements-seen', false)
            ->assertSee('Read status is saved on this browser only.')
            ->assertSee('Welcome to the UAC system')
            ->assertSee('First line.')
            ->assertSee($formattedDate)
            ->assertDontSee('data-announcement-banner', false);
    }

    public function test_login_panel_keeps_maintenance_out_of_the_new_count_and_renders_seen_items_as_muted(): void
    {
        $admin = $this->makeUser([], UserLevel::ADMIN_ID);
        Announcement::query()->create([
            'subject' => 'Public notice one',
            'body' => 'First notice body.',
        ]);
        Announcement::query()->create([
            'subject' => 'Public notice two',
            'body' => 'Second notice body.',
        ]);
        $this->app->make(AppSettings::class)->put(
            'operations.maintenance_message',
            'UAC is read-only tonight.',
            $admin,
        );

        auth()->logout();

        $response = $this->get(route('login'))->assertOk();
        $html = $response->getContent();

        $response
            ->assertSee('2 announcements')
            ->assertSee('Maintenance')
            ->assertSee('Active now')
            ->assertSee('UAC is read-only tonight.')
            ->assertSee('login-announcement-new', false)
            ->assertSee('maxAgeMs = 30 * 24 * 60 * 60 * 1000', false);

        $this->assertLessThan(
            strpos($html, 'data-announcement-item'),
            strpos($html, 'UAC is read-only tonight.'),
        );
    }

    public function test_login_panel_includes_the_active_maintenance_message(): void
    {
        $admin = $this->makeUser([], UserLevel::ADMIN_ID);
        $this->app->make(AppSettings::class)->put(
            'operations.maintenance_message',
            'UAC is read-only from 22:00 to 23:00.',
            $admin,
        );

        auth()->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-announcements-open', false)
            ->assertSee('Maintenance')
            ->assertSee('Active now')
            ->assertSee('UAC is read-only from 22:00 to 23:00.');
    }

    public function test_signed_in_pages_do_not_render_banners_and_the_dismiss_route_is_removed(): void
    {
        $user = $this->makeUser(['Home.php' => Allow::VIEW->value]);
        Announcement::query()->create([
            'subject' => 'Banner that should not show',
            'body' => 'No more stacked banners.',
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertDontSee('Banner that should not show')
            ->assertDontSee('data-announcement-banner', false);

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Banner that should not show')
            ->assertSee('data-announcements-open', false)
            ->assertSee('data-announcements-panel', false)
            ->assertDontSee('data-announcement-banner', false);

        $this->assertFalse(Route::has('announcements.dismiss'));
    }

    /**
     * @param  array<string, int>  $permissions
     */
    private function makeUser(array $permissions, ?int $levelId = null): User
    {
        $user = User::factory()->create();

        if ($levelId === null) {
            $levelId = $this->levelSequence++;
            $system = System::query()->where('system_code', 'UAC')->firstOrFail();

            UserLevel::factory()->create([
                'user_level_id' => $levelId,
                'system_id' => $system->system_id,
            ]);

            foreach ($permissions as $table => $mask) {
                UserLevelPermission::factory()->create([
                    'user_level_id' => $levelId,
                    'table_name' => '{UAC}'.$table,
                    'permission' => $mask,
                ]);
            }
        }

        $system = System::query()->where('system_code', 'UAC')->firstOrFail();
        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $levelId,
            'assigned_by' => $user->getKey(),
        ]);

        return $user;
    }
}
