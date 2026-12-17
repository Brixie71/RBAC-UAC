<?php

namespace Tests\Feature\Http;

use App\Models\NotificationDelivery;
use App\Models\NotificationDeliveryRetry;
use App\Models\User;
use App\Models\UserNotificationPreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_renders_optional_categories_enabled_by_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('notifications.settings'))
            ->assertOk()
            ->assertSee(route('notifications.preferences.update'), false)
            ->assertSee('name="system_announcements_enabled"', false)
            ->assertSee('System announcements')
            ->assertSee('Always on');

        $this->assertDatabaseCount('user_notification_preferences', 0);
    }

    public function test_a_user_can_disable_and_reenable_system_announcements(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('notifications.preferences.update'), [])
            ->assertRedirect(route('notifications.settings'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $preferences = UserNotificationPreference::query()
            ->where('user_id', $user->getKey())
            ->sole();

        $this->assertFalse($preferences->system_announcements_enabled);

        $this->actingAs($user)
            ->patch(route('notifications.preferences.update'), [
                'system_announcements_enabled' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('user_notification_preferences', 1);
        $this->assertTrue($preferences->fresh()->system_announcements_enabled);
    }

    public function test_only_the_signed_in_users_preferences_are_changed(): void
    {
        $actor = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($actor)
            ->patch(route('notifications.preferences.update'), [
                'user_id' => $other->getKey(),
                'system_announcements_enabled' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('user_notification_preferences', [
            'user_id' => $actor->getKey(),
            'system_announcements_enabled' => true,
        ]);
        $this->assertDatabaseMissing('user_notification_preferences', [
            'user_id' => $other->getKey(),
        ]);
    }

    public function test_guests_cannot_update_notification_preferences(): void
    {
        $this->patch(route('notifications.preferences.update'), [
            'system_announcements_enabled' => '1',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('user_notification_preferences', 0);
    }

    public function test_the_page_lists_only_the_users_own_deliveries(): void
    {
        $user = User::factory()->create();

        NotificationDelivery::factory()->create([
            'user_id' => $user->getKey(),
            'recipient_email' => $user->email,
            'notification_type' => 'password_changed',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);

        NotificationDelivery::factory()->create([
            'user_id' => User::factory()->create()->getKey(),
            'notification_type' => 'someone_elses_notification',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.settings'))
            ->assertOk()
            ->assertSee('Password changed')
            ->assertSee('Delivered')
            ->assertDontSee('Someone elses notification');
    }

    public function test_a_failed_delivery_shows_only_the_simple_explanation(): void
    {
        $user = User::factory()->create();

        NotificationDelivery::factory()->failed()->create([
            'user_id' => $user->getKey(),
            'recipient_email' => $user->email,
            'notification_type' => 'password_changed',
            'failure_code' => 'smtp_auth_failed',
            'failure_message' => 'Internal SMTP diagnostic text.',
            'user_message' => 'Your email could not be delivered. Please try again later.',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.settings'))
            ->assertOk()
            ->assertSee('Failed')
            ->assertSee('Your email could not be delivered. Please try again later.')
            ->assertDontSee('Internal SMTP diagnostic text.')
            ->assertDontSee('smtp_auth_failed');
    }

    public function test_the_displayed_status_reflects_the_latest_retry(): void
    {
        $user = User::factory()->create();

        $delivery = NotificationDelivery::factory()->failed()->create([
            'user_id' => $user->getKey(),
            'recipient_email' => $user->email,
            'notification_type' => 'password_changed',
        ]);

        NotificationDeliveryRetry::factory()->delivered()->create([
            'notification_delivery_id' => $delivery->getKey(),
            'attempt_number' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('notifications.settings'))
            ->assertOk()
            ->assertSee('Delivered')
            ->assertDontSee('Failed')
            ->assertDontSee('Your email could not be delivered. Please try again later.');
    }

    public function test_a_suppressed_delivery_shows_the_preference_reason(): void
    {
        $user = User::factory()->create();

        NotificationDelivery::factory()->suppressed()->create([
            'user_id' => $user->getKey(),
            'recipient_email' => $user->email,
            'notification_type' => 'system_announcement',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.settings'))
            ->assertOk()
            ->assertSee('Suppressed')
            ->assertSee('Disabled in your notification preferences.')
            ->assertDontSee('Failed');
    }

    public function test_the_page_offers_no_retry_control(): void
    {
        $user = User::factory()->create();

        $delivery = NotificationDelivery::factory()->failed()->create([
            'user_id' => $user->getKey(),
            'recipient_email' => $user->email,
            'notification_type' => 'password_changed',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.settings'))
            ->assertOk()
            ->assertDontSee(route('admin.Notifications.php', $delivery), false)
            ->assertDontSee('Retry');
    }

    public function test_the_page_shows_an_empty_state_without_deliveries(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('notifications.settings'))
            ->assertOk()
            ->assertSee('No notifications sent to your account yet.');
    }
}
