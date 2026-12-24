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
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SiteAnnouncementBannerTest extends TestCase
{
    use RefreshDatabase;

    private int $levelSequence = 4000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
        Mail::fake();
    }

    public function test_store_validates_banner_options_and_persists_them_with_audit(): void
    {
        $admin = $this->makeUser([], UserLevel::ADMIN_ID);
        User::factory()->create(['email' => 'recipient@example.test']);

        $this->actingAs($admin)
            ->post(route('create.Notifications.php'), [
                'subject' => 'Read-only window',
                'body' => 'Maintenance runs tonight.',
                'style' => 'critical',
                'position' => 'inline',
                'dismissible' => '1',
            ])
            ->assertRedirect(route('add.Notifications.php'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $announcement = Announcement::query()->sole();
        $this->assertSame('critical', $announcement->style);
        $this->assertSame('inline', $announcement->position);
        $this->assertTrue($announcement->dismissible);

        $audit = AuditLog::query()->where('action', 'announcement.sent')->sole();
        $this->assertSame('critical', $audit->new_values['style']);
        $this->assertSame('inline', $audit->new_values['position']);
        $this->assertTrue($audit->new_values['dismissible']);

        foreach ([
            ['style' => 'rainbow'],
            ['position' => 'bottom'],
        ] as $invalid) {
            $this->actingAs($admin)
                ->post(route('create.Notifications.php'), array_merge([
                    'subject' => 'Invalid options',
                    'body' => 'Body text',
                ], $invalid))
                ->assertSessionHasErrors(array_key_first($invalid));
        }

        $this->assertDatabaseCount('announcements', 1);
    }

    public function test_user_can_dismiss_announcement_and_it_stays_hidden_for_them(): void
    {
        $user = $this->makeUser(['Home.php' => Allow::VIEW->value]);
        $other = $this->makeUser(['Home.php' => Allow::VIEW->value]);
        $announcement = Announcement::query()->create([
            'subject' => 'Dismissible banner',
            'body' => 'Hide me after reading.',
            'style' => 'warning',
            'position' => 'top',
            'dismissible' => true,
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee('Dismissible banner')
            ->assertSee(route('announcements.dismiss', $announcement), false);

        $this->actingAs($user)
            ->post(route('announcements.dismiss', $announcement), [], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('dismissed', true);

        $this->assertDatabaseHas('announcement_dismissals', [
            'announcement_id' => $announcement->getKey(),
            'user_id' => $user->getKey(),
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertDontSee('Dismissible banner');

        $this->actingAs($other)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee('Dismissible banner');

        // Dismissing twice is idempotent.
        $this->actingAs($user)
            ->post(route('announcements.dismiss', $announcement), [], ['Accept' => 'application/json'])
            ->assertOk();
        $this->assertDatabaseCount('announcement_dismissals', 1);
    }

    public function test_non_dismissible_announcement_rejects_dismissal_and_guests_cannot_dismiss(): void
    {
        $user = $this->makeUser(['Home.php' => Allow::VIEW->value]);
        $pinned = Announcement::query()->create([
            'subject' => 'Pinned banner',
            'body' => 'Always visible.',
            'style' => 'info',
            'position' => 'top',
            'dismissible' => false,
        ]);

        $this->actingAs($user)
            ->post(route('announcements.dismiss', $pinned), [], ['Accept' => 'application/json'])
            ->assertForbidden();

        $dismissible = Announcement::query()->create([
            'subject' => 'Guest cannot dismiss',
            'body' => 'Body',
            'style' => 'success',
            'position' => 'top',
            'dismissible' => true,
        ]);

        auth()->logout();

        $this->post(route('announcements.dismiss', $dismissible), [], ['Accept' => 'application/json'])
            ->assertUnauthorized();

        $this->assertDatabaseCount('announcement_dismissals', 0);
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
