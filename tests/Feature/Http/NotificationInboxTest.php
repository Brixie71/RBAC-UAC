<?php

namespace Tests\Feature\Http;

use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserNotification;
use App\Models\UserNotificationPreference;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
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

    public function test_the_bell_exposes_the_users_popup_display_preferences(): void
    {
        $user = $this->userWithHomeAccess();

        UserNotificationPreference::query()->create([
            'user_id' => $user->getKey(),
            'notification_popup_duration_seconds' => 10,
            'notification_popup_enabled' => false,
            'notification_popup_stack_size' => 5,
            'notification_popup_width_px' => 512,
            'notification_sound' => 'ping',
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee('data-popup-duration="10"', false)
            ->assertSee('data-popup-enabled="false"', false)
            ->assertSee('data-popup-stack="5"', false)
            ->assertSee('data-popup-width="512"', false)
            ->assertSee('data-popup-sound="ping"', false);
    }

    public function test_the_bell_defaults_to_five_seconds_three_cards_and_the_chime(): void
    {
        $user = $this->userWithHomeAccess();

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee('data-popup-duration="5"', false)
            ->assertSee('data-popup-enabled="true"', false)
            ->assertSee('data-popup-stack="3"', false)
            ->assertSee('data-popup-width="448"', false)
            ->assertSee('data-popup-sound="chime"', false);
    }

    public function test_delivered_entries_are_excluded_from_the_bell_and_delta_feed(): void
    {
        $user = $this->userWithHomeAccess();

        $received = UserNotification::factory()->for($user)->create(['title' => 'Incoming notification']);
        UserNotification::factory()->for($user)->read()->create([
            'sender_id' => $user->getKey(),
            'title' => 'My delivered announcement',
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee('Incoming notification')
            ->assertDontSee('My delivered announcement')
            ->assertSeeText('1 unread')
            ->assertSee('href="'.route('notifications.index').'"', false);

        $this->actingAs($user)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('max_id', (int) $received->getKey())
            ->assertJsonCount(1, 'items');
    }

    public function test_all_notifications_page_shows_received_and_delivered_history_with_sender_username(): void
    {
        $viewer = $this->userWithHomeAccess();
        $other = User::factory()->create(['name' => 'Sender Person']);

        UserNotification::factory()->for($viewer)->create([
            'sender_id' => $other->getKey(),
            'title' => 'Team update',
            'body' => 'Received from another account.',
        ]);
        UserNotification::factory()->for($viewer)->read()->create([
            'sender_id' => $viewer->getKey(),
            'title' => 'My announcement',
            'body' => 'Delivered from my own account.',
        ]);
        UserNotification::factory()->for($other)->create([
            'title' => 'Private notification',
        ]);

        $this->actingAs($viewer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notification center')
            ->assertSee('Inbox')
            ->assertSee('All Notifications')
            ->assertSee('Username')
            ->assertSee('Type')
            ->assertSee('Sender Person')
            ->assertSee('Team update')
            ->assertSee('Received')
            ->assertSee($viewer->name)
            ->assertSee('My announcement')
            ->assertSee('Delivered')
            ->assertDontSee('Private notification');
    }

    public function test_the_inbox_unread_filter_shows_only_unread_received_notifications(): void
    {
        $viewer = $this->userWithHomeAccess();
        $other = User::factory()->create();

        UserNotification::factory()->for($viewer)->create([
            'sender_id' => $other->getKey(),
            'title' => 'Unread item',
        ]);
        UserNotification::factory()->for($viewer)->read()->create([
            'sender_id' => $other->getKey(),
            'title' => 'Read item',
        ]);
        UserNotification::factory()->for($viewer)->read()->create([
            'sender_id' => $viewer->getKey(),
            'title' => 'Delivered item',
        ]);

        $response = $this->actingAs($viewer)
            ->get(route('notifications.index', ['filter' => 'unread']));

        $response->assertOk();
        $unreadMain = $this->mainContent($response->getContent());
        $this->assertStringContainsString('Unread item', $unreadMain);
        $this->assertStringNotContainsString('Read item', $unreadMain);
        $this->assertStringNotContainsString('Delivered item', $unreadMain);

        $response = $this->actingAs($viewer)
            ->get(route('notifications.index', ['filter' => 'all']));

        $response->assertOk();
        $allMain = $this->mainContent($response->getContent());
        $this->assertStringContainsString('Unread item', $allMain);
        $this->assertStringContainsString('Read item', $allMain);
        $this->assertStringContainsString('Delivered item', $allMain);
    }

    public function test_the_inbox_starred_filter_shows_only_starred_notifications(): void
    {
        $viewer = $this->userWithHomeAccess();
        $other = User::factory()->create();

        UserNotification::factory()->for($viewer)->starred()->create([
            'sender_id' => $other->getKey(),
            'title' => 'Starred unread',
        ]);
        UserNotification::factory()->for($viewer)->create([
            'sender_id' => $other->getKey(),
            'title' => 'Unstarred unread',
        ]);
        UserNotification::factory()->for($viewer)->read()->starred()->create([
            'sender_id' => $other->getKey(),
            'title' => 'Starred read',
        ]);
        UserNotification::factory()->for($viewer)->read()->create([
            'sender_id' => $other->getKey(),
            'title' => 'Unstarred read',
        ]);
        UserNotification::factory()->for($viewer)->read()->starred()->create([
            'sender_id' => $viewer->getKey(),
            'title' => 'Delivered starred',
        ]);
        UserNotification::factory()->for($viewer)->read()->create([
            'sender_id' => $viewer->getKey(),
            'title' => 'Delivered unstarred',
        ]);
        UserNotification::factory()->for($other)->starred()->create([
            'title' => 'Private starred',
        ]);

        $response = $this->actingAs($viewer)
            ->get(route('notifications.index', ['filter' => 'starred']));

        $response->assertOk()
            ->assertSee('Unread')
            ->assertSee('Starred')
            ->assertSee('href="'.route('notifications.index', ['filter' => 'starred']).'"', false);

        $starredMain = $this->mainContent($response->getContent());
        $this->assertStringContainsString('Starred unread', $starredMain);
        $this->assertStringContainsString('Starred read', $starredMain);
        $this->assertStringContainsString('Delivered starred', $starredMain);
        $this->assertStringNotContainsString('Unstarred unread', $starredMain);
        $this->assertStringNotContainsString('Unstarred read', $starredMain);
        $this->assertStringNotContainsString('Delivered unstarred', $starredMain);
        $this->assertStringNotContainsString('Private starred', $starredMain);

        $allResponse = $this->actingAs($viewer)
            ->get(route('notifications.index', ['filter' => 'all']));
        $allMain = $this->mainContent($allResponse->getContent());
        $this->assertStringContainsString('Starred unread', $allMain);
        $this->assertStringContainsString('Unstarred unread', $allMain);
        $this->assertStringContainsString('Starred read', $allMain);
        $this->assertStringContainsString('Unstarred read', $allMain);
        $this->assertStringContainsString('Delivered starred', $allMain);
        $this->assertStringContainsString('Delivered unstarred', $allMain);

        $unreadResponse = $this->actingAs($viewer)
            ->get(route('notifications.index', ['filter' => 'unread']));
        $unreadMain = $this->mainContent($unreadResponse->getContent());
        $this->assertStringContainsString('Starred unread', $unreadMain);
        $this->assertStringContainsString('Unstarred unread', $unreadMain);
        $this->assertStringNotContainsString('Starred read', $unreadMain);
        $this->assertStringNotContainsString('Unstarred read', $unreadMain);
    }

    public function test_a_user_can_toggle_a_star_only_on_their_own_notifications(): void
    {
        $viewer = $this->userWithHomeAccess();
        $other = $this->userWithHomeAccess();
        $notification = UserNotification::factory()->for($viewer)->create([
            'title' => 'Important update',
        ]);
        $otherNotification = UserNotification::factory()->for($other)->create();

        $this->actingAs($viewer)
            ->post(route('notifications.star', $otherNotification))
            ->assertNotFound();

        $this->assertFalse($otherNotification->fresh()->isStarred());

        $this->actingAs($viewer)
            ->from(route('notifications.index'))
            ->post(route('notifications.star', $notification))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', 'Notification starred.');

        $this->assertTrue($notification->fresh()->isStarred());

        $this->actingAs($viewer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('aria-label="Remove Important update from starred"', false)
            ->assertSee('fill="currentColor"', false);

        $this->actingAs($viewer)
            ->from(route('notifications.index'))
            ->post(route('notifications.star', $notification))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', 'Notification removed from starred.');

        $this->assertFalse($notification->fresh()->isStarred());
    }

    public function test_the_inbox_has_a_view_modal_for_notification_details(): void
    {
        $viewer = $this->userWithHomeAccess();
        $other = User::factory()->create(['name' => 'Sender Person']);

        UserNotification::factory()->for($viewer)->create([
            'sender_id' => $other->getKey(),
            'title' => 'Subject line',
            'body' => 'Message details.',
        ]);

        $this->actingAs($viewer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('data-notification-view', false)
            ->assertSee('aria-label="View Subject line"', false)
            ->assertSee('data-title="Subject line"', false)
            ->assertSee('data-body="Message details."', false)
            ->assertSee('data-username="Sender Person"', false)
            ->assertSee('id="inbox-notification-modal"', false)
            ->assertSee('data-inbox-modal-title', false)
            ->assertSee('data-inbox-modal-body', false)
            ->assertSee('data-inbox-modal-username', false)
            ->assertSee('data-inbox-modal-created', false)
            ->assertSee('aria-label="Close notification"', false)
            ->assertSeeText('Username:')
            ->assertSeeText('Date:');
    }

    public function test_the_inbox_search_filters_by_title_message_or_sender_name(): void
    {
        $viewer = $this->userWithHomeAccess();
        $alice = User::factory()->create(['name' => 'Alice Sender']);
        $bob = User::factory()->create(['name' => 'Bob Sender']);

        UserNotification::factory()->for($viewer)->create([
            'sender_id' => $alice->getKey(),
            'title' => 'Release notes',
            'body' => 'Deployment finished on schedule.',
        ]);
        UserNotification::factory()->for($viewer)->create([
            'sender_id' => $bob->getKey(),
            'title' => 'Password changed',
            'body' => 'Your account password was updated.',
        ]);

        $response = $this->actingAs($viewer)
            ->get(route('notifications.index', ['q' => 'Alice']));

        $response->assertOk();
        $senderMain = $this->mainContent($response->getContent());
        $this->assertStringContainsString('Release notes', $senderMain);
        $this->assertStringNotContainsString('Password changed', $senderMain);

        $response = $this->actingAs($viewer)
            ->get(route('notifications.index', ['q' => 'Deployment']));

        $response->assertOk();
        $bodyMain = $this->mainContent($response->getContent());
        $this->assertStringContainsString('Release notes', $bodyMain);
        $this->assertStringNotContainsString('Password changed', $bodyMain);
    }

    public function test_the_inbox_filters_by_read_status_delivery_and_type(): void
    {
        $viewer = $this->userWithHomeAccess();
        $other = User::factory()->create();

        UserNotification::factory()->for($viewer)->create([
            'sender_id' => $other->getKey(),
            'type' => 'access_changed',
            'title' => 'Unread received marker',
        ]);
        UserNotification::factory()->for($viewer)->read()->create([
            'sender_id' => $other->getKey(),
            'type' => 'access_changed',
            'title' => 'Read received marker',
        ]);
        UserNotification::factory()->for($viewer)->read()->create([
            'sender_id' => $viewer->getKey(),
            'type' => 'password_changed',
            'title' => 'Delivered own marker',
        ]);

        $this->actingAs($viewer)
            ->get(route('notifications.index', ['filter' => 'all']))
            ->assertOk()
            ->assertSee('All read statuses')
            ->assertSee('All entries')
            ->assertSee('All types');

        $readMain = $this->mainContent(
            $this->actingAs($viewer)
                ->get(route('notifications.index', ['status' => 'read']))
                ->assertOk()
                ->getContent()
        );
        $this->assertStringContainsString('Read received marker', $readMain);
        $this->assertStringContainsString('Delivered own marker', $readMain);
        $this->assertStringNotContainsString('Unread received marker', $readMain);

        $receivedMain = $this->mainContent(
            $this->actingAs($viewer)
                ->get(route('notifications.index', ['delivery' => 'received']))
                ->assertOk()
                ->getContent()
        );
        $this->assertStringContainsString('Unread received marker', $receivedMain);
        $this->assertStringContainsString('Read received marker', $receivedMain);
        $this->assertStringNotContainsString('Delivered own marker', $receivedMain);

        $deliveredMain = $this->mainContent(
            $this->actingAs($viewer)
                ->get(route('notifications.index', ['delivery' => 'delivered']))
                ->assertOk()
                ->getContent()
        );
        $this->assertStringContainsString('Delivered own marker', $deliveredMain);
        $this->assertStringNotContainsString('Read received marker', $deliveredMain);

        $typeMain = $this->mainContent(
            $this->actingAs($viewer)
                ->get(route('notifications.index', ['type' => 'password_changed']))
                ->assertOk()
                ->getContent()
        );
        $this->assertStringContainsString('Delivered own marker', $typeMain);
        $this->assertStringNotContainsString('Unread received marker', $typeMain);
    }

    public function test_the_inbox_supports_rows_per_page_and_renders_iconized_row_actions_in_responsive_cards(): void
    {
        $viewer = $this->userWithHomeAccess();
        $sender = User::factory()->create(['name' => 'Paged Sender']);

        UserNotification::factory()->for($viewer)->count(25)->create([
            'sender_id' => $sender->getKey(),
        ]);

        $this->actingAs($viewer)
            ->get(route('notifications.index', ['filter' => 'all', 'per_page' => 40]))
            ->assertOk()
            ->assertSee('Rows per page')
            ->assertSee('id="notification-per-page"', false)
            ->assertSee('name="per_page" value="40"', false)
            ->assertSee('Showing 1&ndash;25 of', false)
            ->assertSee('data-notification-view', false)
            ->assertSee('class="space-y-3 md:hidden"', false);

        $this->actingAs($viewer)
            ->get(route('notifications.index', ['filter' => 'all']))
            ->assertOk()
            ->assertSee('Showing 1&ndash;20 of', false);
    }

    public function test_the_inbox_filters_by_date_time_range_in_manila_time(): void
    {
        $viewer = $this->userWithHomeAccess();
        $sender = User::factory()->create(['name' => 'Schedule Sender']);

        $included = UserNotification::factory()->for($viewer)->create([
            'sender_id' => $sender->getKey(),
            'title' => 'Included inbox marker',
        ]);
        $included->created_at = Carbon::parse('2026-12-16 10:00:00', 'Asia/Manila')->utc();
        $included->save();

        $afternoon = UserNotification::factory()->for($viewer)->create([
            'sender_id' => $sender->getKey(),
            'title' => 'Afternoon inbox marker',
        ]);
        $afternoon->created_at = Carbon::parse('2026-12-16 13:00:00', 'Asia/Manila')->utc();
        $afternoon->save();

        $excluded = UserNotification::factory()->for($viewer)->create([
            'sender_id' => $sender->getKey(),
            'title' => 'Excluded inbox marker',
        ]);
        $excluded->created_at = Carbon::parse('2026-12-14 10:00:00', 'Asia/Manila')->utc();
        $excluded->save();

        $response = $this->actingAs($viewer)
            ->get(route('notifications.index', [
                'filter' => 'all',
                'date_from' => '2026-12-16 00:00',
                'date_to' => '2026-12-16 11:59',
            ]));

        $response->assertOk()
            ->assertSee('data-flatpickr', false)
            ->assertSee('name="date_from"', false)
            ->assertSee('name="date_to"', false)
            ->assertSee('enableTime: true', false)
            ->assertSee('defaultHour: 0', false)
            ->assertSee('defaultMinute: 0', false)
            ->assertSee('value="2026-12-16 00:00"', false);

        $main = $this->mainContent($response->getContent());
        $this->assertStringContainsString('Included inbox marker', $main);
        $this->assertStringNotContainsString('Afternoon inbox marker', $main);
        $this->assertStringNotContainsString('Excluded inbox marker', $main);
        $this->assertStringContainsString('date_from=2026-12-16', $response->getContent());

        $afternoonResponse = $this->actingAs($viewer)
            ->get(route('notifications.index', [
                'date_from' => '2026-12-16 12:00',
                'date_to' => '2026-12-16 23:59',
            ]));

        $afternoonResponse->assertOk();
        $afternoonMain = $this->mainContent($afternoonResponse->getContent());
        $this->assertStringContainsString('Afternoon inbox marker', $afternoonMain);
        $this->assertStringNotContainsString('Included inbox marker', $afternoonMain);
        $this->assertStringNotContainsString('Excluded inbox marker', $afternoonMain);

        $emptyResponse = $this->actingAs($viewer)
            ->get(route('notifications.index', [
                'date_from' => '2026-12-20 00:00',
                'date_to' => '2026-12-20 23:59',
            ]));

        $emptyResponse->assertOk();
        $emptyMain = $this->mainContent($emptyResponse->getContent());
        $this->assertStringContainsString('No matching notifications', $emptyMain);
        $this->assertStringContainsString('No notifications match your current search or date filters.', $emptyMain);
    }

    public function test_a_user_can_mark_a_notification_read_from_the_notification_center(): void
    {
        $viewer = $this->userWithHomeAccess();
        $notification = UserNotification::factory()->for($viewer)->create();

        $this->actingAs($viewer)
            ->from(route('notifications.index'))
            ->post(route('notifications.read', $notification))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', 'Notification marked as read.');

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_a_user_can_delete_only_their_own_notifications(): void
    {
        $viewer = $this->userWithHomeAccess();
        $other = $this->userWithHomeAccess();
        $ownNotification = UserNotification::factory()->for($viewer)->create();
        $otherNotification = UserNotification::factory()->for($other)->create();

        $this->actingAs($viewer)
            ->delete(route('notifications.destroy', $otherNotification))
            ->assertNotFound();

        $this->assertDatabaseHas('user_notifications', ['id' => $otherNotification->getKey()]);

        $this->actingAs($viewer)
            ->from(route('notifications.index'))
            ->delete(route('notifications.destroy', $ownNotification))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', 'Notification deleted.');

        $this->assertDatabaseMissing('user_notifications', ['id' => $ownNotification->getKey()]);
    }

    public function test_the_sent_tab_requires_notification_list_permission(): void
    {
        $viewer = $this->userWithHomeAccess();
        $admin = $this->makeAdmin();

        $this->actingAs($viewer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Inbox')
            ->assertDontSee(route('list.Notifications.php'), false)
            ->assertDontSee('Send notification');

        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Inbox')
            ->assertSee('Sent')
            ->assertSee(route('list.Notifications.php'), false)
            ->assertDontSee('Send notification');
    }

    public function test_the_bell_exposes_unread_items_for_the_initial_popup(): void
    {
        $user = $this->userWithHomeAccess();
        $notification = UserNotification::factory()->for($user)->create([
            'title' => 'Deploy finished',
            'body' => 'Version 2 is live.',
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee('data-user-id="'.$user->getKey().'"', false)
            ->assertSee('data-last-notification-id="'.$notification->getKey().'"', false)
            ->assertSee('data-notification-id="'.$notification->getKey().'"', false)
            ->assertSee('data-unread="true"', false)
            ->assertSee('data-title="Deploy finished"', false)
            ->assertSee('data-body="Version 2 is live."', false);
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

    public function test_mark_all_read_can_update_the_panel_without_a_page_reload(): void
    {
        $recipient = $this->userWithHomeAccess();
        $other = User::factory()->create();

        $received = UserNotification::factory()->for($recipient)->create();
        UserNotification::factory()->for($other)->create();

        $this->actingAs($recipient)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJson(['unread' => 0]);

        $this->assertNotNull($received->fresh()->read_at);
        $this->assertSame(0, $recipient->userNotifications()->received()->unread()->count());
        $this->assertSame(1, $other->userNotifications()->unread()->count());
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
            ->assertJsonPath('has_more', false)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', (int) $newer->getKey())
            ->assertJsonPath('items.0.read', false);
    }

    public function test_the_feed_drains_batches_forward_without_skipping_notifications(): void
    {
        $recipient = $this->userWithHomeAccess();

        $ids = UserNotification::factory()
            ->for($recipient)
            ->count(7)
            ->create()
            ->pluck('id')
            ->sort()
            ->values()
            ->all();

        $first = $this->actingAs($recipient)
            ->getJson(route('notifications.feed'));

        $first->assertOk()
            ->assertJsonPath('has_more', true)
            ->assertJsonPath('max_id', $ids[4])
            ->assertJsonCount(5, 'items')
            ->assertJsonPath('items.0.id', $ids[0])
            ->assertJsonPath('items.4.id', $ids[4]);

        $second = $this->actingAs($recipient)
            ->getJson(route('notifications.feed', ['after' => $ids[4]]));

        $second->assertOk()
            ->assertJsonPath('has_more', false)
            ->assertJsonPath('max_id', $ids[6])
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.id', $ids[5])
            ->assertJsonPath('items.1.id', $ids[6]);
    }

    public function test_the_feed_uses_blood_filter_for_unread_items_and_keeps_the_cursor_over_read_rows(): void
    {
        config([
            'uac.blood.enabled' => true,
            'services.blood.url' => 'http://blood.test',
        ]);

        $recipient = $this->userWithHomeAccess();
        $unread = UserNotification::factory()->for($recipient)->create();
        $read = UserNotification::factory()->for($recipient)->read()->create();

        Http::fake([
            'http://blood.test/filter' => function (ClientRequest $request) {
                $items = array_values(array_filter(
                    $request['items'],
                    fn (array $item): bool => $item['read_at'] === null,
                ));

                return Http::response($items, 200);
            },
        ]);

        $this->actingAs($recipient)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('max_id', (int) $read->getKey())
            ->assertJsonPath('has_more', false)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', (int) $unread->getKey())
            ->assertJsonPath('items.0.read', false);

        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'http://blood.test/filter'
                && $request['filter'] === '.read_at == null'
                && count($request['items']) === 2;
        });
    }

    public function test_the_feed_falls_back_to_the_php_filter_when_blood_is_unavailable(): void
    {
        config([
            'uac.blood.enabled' => true,
            'services.blood.url' => 'http://blood.test',
        ]);

        $recipient = $this->userWithHomeAccess();
        $unread = UserNotification::factory()->for($recipient)->create();
        $read = UserNotification::factory()->for($recipient)->read()->create();

        Http::fake([
            'http://blood.test/filter' => Http::response('down', 500),
        ]);

        $this->actingAs($recipient)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('max_id', (int) $read->getKey())
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', (int) $unread->getKey());

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'http://blood.test/filter');
    }

    public function test_guests_cannot_reach_the_inbox_endpoints(): void
    {
        $notification = UserNotification::factory()->create();

        $this->getJson(route('notifications.feed'))->assertUnauthorized();
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->post(route('notifications.read-all'))->assertRedirect(route('login'));
        $this->post(route('notifications.read', $notification))->assertRedirect(route('login'));
        $this->post(route('notifications.star', $notification))->assertRedirect(route('login'));
        $this->delete(route('notifications.destroy', $notification))->assertRedirect(route('login'));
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

    private function makeAdmin(): User
    {
        $user = User::factory()->create();
        $level = UserLevel::query()->findOrFail(UserLevel::ADMIN_ID);

        UserLevelAssignment::query()->create([
            'system_id' => $level->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => UserLevel::ADMIN_ID,
            'assigned_by' => $user->getKey(),
        ]);

        return $user;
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

    private function mainContent(string $html): string
    {
        if (preg_match('/<main\b[^>]*>(.*?)<\/main>/s', $html, $matches) !== 1) {
            return '';
        }

        return $matches[1];
    }

    private function badgeTag(string $html): string
    {
        preg_match('/<span\s+data-notification-badge\b[^>]*>/s', $html, $matches);

        return $matches[0] ?? '';
    }
}
