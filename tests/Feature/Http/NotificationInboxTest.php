<?php

namespace Tests\Feature\Http;

use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserNotification;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationInboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_the_bell_splits_new_from_earlier_and_shows_the_unread_count(): void
    {
        $user = $this->userWithHomeAccess();

        UserNotification::factory()->for($user)->create(['title' => 'Fresh addition']);
        UserNotification::factory()->for($user)->create(['title' => 'Second fresh']);
        UserNotification::factory()->for($user)->create(['title' => 'Third fresh']);
        UserNotification::factory()->for($user)->read()->create(['title' => 'Old news']);

        $response = $this->actingAs($user)->get(route('view.Home.php'));

        $response->assertOk();
        $response->assertSeeText('3 unread');
        $response->assertSeeText('Mark all read');
        $response->assertSeeText('Fresh addition');
        $response->assertSeeText('Old news');
        $response->assertSeeText('Earlier');
    }

    public function test_the_bell_badge_is_hidden_when_nothing_is_unread(): void
    {
        $user = $this->userWithHomeAccess();

        UserNotification::factory()->for($user)->read()->create();

        $badge = $this->badgeTag($this->actingAs($user)->get(route('view.Home.php'))->getContent());

        $this->assertStringContainsString('hidden', $badge);
        $this->assertStringNotContainsString('inline-flex', $badge);
    }

    public function test_the_bell_badge_shows_the_count_while_an_unread_notification_exists(): void
    {
        $user = $this->userWithHomeAccess();

        UserNotification::factory()->for($user)->create();

        $badge = $this->badgeTag($this->actingAs($user)->get(route('view.Home.php'))->getContent());

        $this->assertStringContainsString('inline-flex', $badge);
        $this->assertStringNotContainsString('hidden', $badge);
    }

    public function test_only_the_recipient_can_mark_a_notification_read(): void
    {
        $recipient = $this->userWithHomeAccess();
        $stranger = $this->userWithHomeAccess();
        $notification = UserNotification::factory()->for($recipient)->create();

        $this->actingAs($stranger)
            ->postJson(route('notifications.read', $notification))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($recipient)
            ->postJson(route('notifications.read', $notification))
            ->assertOk()
            ->assertJson(['unread' => 0]);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_all_read_clears_only_the_recipients_own_notifications(): void
    {
        $recipient = $this->userWithHomeAccess();
        $stranger = $this->userWithHomeAccess();

        UserNotification::factory()->for($recipient)->count(2)->create();
        $strangerNotification = UserNotification::factory()->for($stranger)->create();

        $this->actingAs($recipient)
            ->post(route('notifications.read-all'))
            ->assertRedirect()
            ->assertSessionHas('status', 'All notifications marked as read.');

        $this->assertSame(0, $recipient->userNotifications()->unread()->count());
        $this->assertSame(1, $stranger->userNotifications()->unread()->count());
        $this->assertNull($strangerNotification->fresh()->read_at);
    }

    public function test_the_feed_returns_only_notifications_newer_than_the_cursor(): void
    {
        $recipient = $this->userWithHomeAccess();

        $older = UserNotification::factory()->for($recipient)->create();
        $newer = UserNotification::factory()->for($recipient)->create();
        UserNotification::factory()->for(User::factory())->create();

        $response = $this->actingAs($recipient)
            ->getJson(route('notifications.feed', ['after' => $older->getKey()]));

        $response->assertOk()
            ->assertJsonPath('unread', 2)
            ->assertJsonPath('max_id', (int) $newer->getKey())
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', (int) $newer->getKey())
            ->assertJsonPath('items.0.read', false);
    }

    public function test_guests_cannot_reach_the_inbox_endpoints(): void
    {
        $notification = UserNotification::factory()->create();

        $this->getJson(route('notifications.feed'))->assertUnauthorized();
        $this->post(route('notifications.read-all'))->assertRedirect(route('login'));
        $this->post(route('notifications.read', $notification))->assertRedirect(route('login'));
    }

    public function test_marking_a_notification_read_twice_keeps_the_first_timestamp(): void
    {
        $notification = UserNotification::factory()->create();

        $notification->markAsRead();
        $firstReadAt = $notification->fresh()->read_at;

        $this->travel(5)->minutes();

        $notification->fresh()->markAsRead();

        $this->assertTrue($firstReadAt->equalTo($notification->fresh()->read_at));
    }

    private function userWithHomeAccess(): User
    {
        $user = User::factory()->create();
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();

        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => UserLevel::DEFAULT_ID,
            'assigned_by' => $user->getKey(),
        ]);

        return $user;
    }

    private function badgeTag(string $html): string
    {
        preg_match('/<span\s+data-notification-badge\b[^>]*>/s', $html, $matches);

        return $matches[0] ?? '';
    }
}
