<?php

namespace Tests\Feature\Http;

use App\Mail\SystemAnnouncementMailable;
use App\Models\AuditLog;
use App\Models\NotificationDelivery;
use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserNotification;
use App\Models\UserNotificationPreference;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class AnnouncementControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
        $this->admin = $this->makeAdmin();
        Mail::fake();
    }

    public function test_the_page_shows_the_other_recipient_count_and_selector(): void
    {
        $first = User::factory()->create(['name' => 'First Recipient']);
        User::factory()->create(['name' => 'Second Recipient']);

        $this->actingAs($this->admin)
            ->get(route('add.Notifications.php'))
            ->assertOk()
            ->assertSee('Send a system announcement')
            ->assertSee('2 accounts')
            ->assertSee('name="recipient_mode"', false)
            ->assertSee('name="recipient_ids[]"', false)
            ->assertSee('First Recipient')
            ->assertDontSee($this->admin->email);
    }

    public function test_a_user_without_the_add_permission_is_redirected(): void
    {
        $actor = User::factory()->create();
        $this->assign($actor, UserLevel::DEFAULT_ID);

        $this->actingAs($actor)
            ->get(route('add.Notifications.php'))
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error', 'You do not have permission to access this page.');
    }

    public function test_an_administrator_can_send_to_every_other_account_and_gets_delivered_history(): void
    {
        $first = User::factory()->create(['email' => 'first@example.test']);
        $second = User::factory()->create(['email' => 'second@example.test']);

        $this->actingAs($this->admin)
            ->post(route('create.Notifications.php'), [
                'subject' => 'Saturday maintenance',
                'body' => "UAC is read-only from 22:00 to 23:00.\nPlan accordingly.",
            ])
            ->assertRedirect(route('add.Notifications.php'))
            ->assertSessionHas('status');

        Mail::assertQueued(SystemAnnouncementMailable::class, 2);
        Mail::assertQueued(
            SystemAnnouncementMailable::class,
            fn (SystemAnnouncementMailable $mail): bool => $mail->hasTo($first->email)
                && $mail->announcementSubject === 'Saturday maintenance'
                && str_contains($mail->render(), 'UAC is read-only from 22:00 to 23:00.'),
        );
        Mail::assertQueued(
            SystemAnnouncementMailable::class,
            fn (SystemAnnouncementMailable $mail): bool => $mail->hasTo($second->email),
        );
        Mail::assertNotQueued(
            SystemAnnouncementMailable::class,
            fn (SystemAnnouncementMailable $mail): bool => $mail->hasTo($this->admin->email),
        );

        $this->assertSame(2, $this->workQueuedMailables(SystemAnnouncementMailable::class));

        $this->assertSame(
            2,
            NotificationDelivery::query()
                ->where('notification_type', 'system_announcement')
                ->where('status', NotificationDelivery::STATUS_DELIVERED)
                ->count(),
        );

        foreach ([$first, $second] as $recipient) {
            $this->assertDatabaseHas('user_notifications', [
                'user_id' => $recipient->getKey(),
                'sender_id' => $this->admin->getKey(),
                'title' => 'Saturday maintenance',
                'read_at' => null,
            ]);
        }

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $this->admin->getKey(),
            'sender_id' => $this->admin->getKey(),
            'title' => 'Saturday maintenance',
        ]);
        $this->assertNotNull(
            UserNotification::query()
                ->where('user_id', $this->admin->getKey())
                ->where('sender_id', $this->admin->getKey())
                ->sole()
                ->read_at,
        );

        $entry = AuditLog::query()->where('action', 'announcement.sent')->sole();

        $this->assertSame('Saturday maintenance', $entry->new_values['subject']);
        $this->assertSame('all', $entry->new_values['recipient_mode']);
        $this->assertSame(2, $entry->new_values['recipients']);
        $this->assertSame(2, $entry->new_values['queued']);
        $this->assertSame(0, $entry->new_values['suppressed']);
        $this->assertArrayNotHasKey('body', $entry->new_values);
    }

    public function test_selected_recipients_receive_the_announcement_and_the_sender_does_not(): void
    {
        $selected = User::factory()->create(['email' => 'selected@example.test']);
        $unselected = User::factory()->create(['email' => 'unselected@example.test']);

        $this->actingAs($this->admin)
            ->post(route('create.Notifications.php'), [
                'subject' => 'Release v2',
                'body' => 'The access console has been refreshed.',
                'recipient_mode' => 'selected',
                'recipient_ids' => [$selected->getKey(), $this->admin->getKey()],
            ])
            ->assertRedirect(route('add.Notifications.php'))
            ->assertSessionHas('status');

        Mail::assertQueued(SystemAnnouncementMailable::class, 1);
        Mail::assertQueued(
            SystemAnnouncementMailable::class,
            fn (SystemAnnouncementMailable $mail): bool => $mail->hasTo($selected->email),
        );
        Mail::assertNotQueued(
            SystemAnnouncementMailable::class,
            fn (SystemAnnouncementMailable $mail): bool => $mail->hasTo($unselected->email)
                || $mail->hasTo($this->admin->email),
        );

        $this->assertSame(1, $this->workQueuedMailables(SystemAnnouncementMailable::class));

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $selected->getKey(),
            'sender_id' => $this->admin->getKey(),
            'title' => 'Release v2',
            'read_at' => null,
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $unselected->getKey(),
        ]);

        $entry = AuditLog::query()->where('action', 'announcement.sent')->sole();
        $this->assertSame('selected', $entry->new_values['recipient_mode']);
        $this->assertSame(1, $entry->new_values['recipients']);
        $this->assertSame(1, $entry->new_values['queued']);
    }

    public function test_selected_mode_requires_a_recipient_other_than_the_sender(): void
    {
        $this->actingAs($this->admin)
            ->post(route('create.Notifications.php'), [
                'subject' => 'Release v2',
                'body' => 'The access console has been refreshed.',
                'recipient_mode' => 'selected',
                'recipient_ids' => [],
            ])
            ->assertSessionHasErrors('recipient_ids');

        $this->actingAs($this->admin)
            ->post(route('create.Notifications.php'), [
                'subject' => 'Release v2',
                'body' => 'The access console has been refreshed.',
                'recipient_mode' => 'selected',
                'recipient_ids' => [$this->admin->getKey()],
            ])
            ->assertSessionHasErrors('recipient_ids');

        Mail::assertNothingOutgoing();
    }

    public function test_a_recipient_who_disabled_announcements_is_suppressed_not_emailed(): void
    {
        $optedOut = User::factory()->create(['email' => 'opted-out@example.test']);

        UserNotificationPreference::query()->create([
            'user_id' => $optedOut->getKey(),
            'system_announcements_enabled' => false,
        ]);

        $this->actingAs($this->admin)
            ->post(route('create.Notifications.php'), [
                'subject' => 'Release v2',
                'body' => 'The access console has been refreshed.',
            ])
            ->assertRedirect(route('add.Notifications.php'));

        Mail::assertNothingOutgoing();
        Mail::assertNotQueued(
            SystemAnnouncementMailable::class,
            fn (SystemAnnouncementMailable $mail): bool => $mail->hasTo($optedOut->email)
                || $mail->hasTo($this->admin->email),
        );

        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $optedOut->getKey(),
            'notification_type' => 'system_announcement',
            'status' => NotificationDelivery::STATUS_SUPPRESSED,
            'suppression_reason' => NotificationDelivery::SUPPRESSION_REASON_PREFERENCE_DISABLED,
            'failure_code' => null,
            'failure_message' => null,
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $optedOut->getKey(),
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $this->admin->getKey(),
            'sender_id' => $this->admin->getKey(),
            'title' => 'Release v2',
        ]);
    }

    public function test_a_mail_failure_is_recorded_without_rolling_back_the_send(): void
    {
        $recipient = User::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('create.Notifications.php'), [
                'subject' => 'Release v2',
                'body' => 'The access console has been refreshed.',
            ])
            ->assertRedirect(route('add.Notifications.php'))
            ->assertSessionHas('status');

        Mail::assertQueued(SystemAnnouncementMailable::class);
        $this->assertSame(1, $this->failQueuedMailables(
            SystemAnnouncementMailable::class,
            new RuntimeException('Mail transport is unavailable.'),
        ));

        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $recipient->getKey(),
            'notification_type' => 'system_announcement',
            'status' => NotificationDelivery::STATUS_FAILED,
            'failure_code' => 'delivery_failed',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'announcement.sent']);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $recipient->getKey(),
            'title' => 'Release v2',
        ]);
    }

    public function test_subject_and_body_are_required(): void
    {
        $this->actingAs($this->admin)
            ->post(route('create.Notifications.php'), ['subject' => '', 'body' => ''])
            ->assertSessionHasErrors(['subject', 'body']);

        Mail::assertNothingOutgoing();
    }

    public function test_recent_announcement_deliveries_are_listed(): void
    {
        NotificationDelivery::query()->create([
            'user_id' => $this->admin->getKey(),
            'recipient_email' => $this->admin->email,
            'notification_type' => 'system_announcement',
            'status' => NotificationDelivery::STATUS_DELIVERED,
            'delivered_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('add.Notifications.php'))
            ->assertOk()
            ->assertSee($this->admin->email)
            ->assertSee('Delivered');
    }

    public function test_the_announcement_email_ships_html_and_plain_text_parts(): void
    {
        $mail = new SystemAnnouncementMailable('Release v2', 'The access console has been refreshed.');
        $mail->build();

        $this->assertSame('mail.announcement.system', $mail->view);
        $this->assertSame('mail.announcement.system-text', $mail->textView);
    }

    public function test_the_html_part_renders_paragraphs_links_and_the_footer(): void
    {
        $html = (new SystemAnnouncementMailable(
            'Scheduled maintenance',
            "UAC is read-only from 22:00 to 23:00.\nPlan accordingly.\n\nTrack progress at https://status.example.test.",
        ))->render();

        $this->assertStringContainsString('Scheduled maintenance', $html);
        $this->assertStringContainsString('UAC is read-only from 22:00 to 23:00.<br>', $html);
        $this->assertStringContainsString('Plan accordingly.', $html);
        $this->assertStringContainsString('<a class="link" href="https://status.example.test"', $html);
        $this->assertStringContainsString(route('notifications.settings'), $html);
        $this->assertStringContainsString('You are receiving this because system announcements are enabled', $html);
        $this->assertStringContainsString('System&nbsp;announcement', $html);
    }

    public function test_the_html_part_escapes_administrator_markup(): void
    {
        $html = (new SystemAnnouncementMailable('Release', '<script>alert(1)</script>'))->render();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_enabled_blood_fanout_skips_failed_recipients_before_queueing(): void
    {
        config([
            'uac.blood.enabled' => true,
            'services.blood.url' => 'http://blood.test',
        ]);

        $dispatched = User::factory()->create(['email' => 'dispatched@example.test']);
        $failed = User::factory()->create(['email' => 'failed@example.test']);

        Http::fake([
            'http://blood.test/fanout' => Http::response([
                'notification_type' => 'system_announcement',
                'total' => 2,
                'dispatched' => 1,
                'failed' => 1,
                'results' => [
                    ['recipient_id' => $dispatched->getKey(), 'status' => 'dispatched', 'reason' => null],
                    ['recipient_id' => $failed->getKey(), 'status' => 'failed', 'reason' => 'invalid recipient id'],
                ],
            ], 200),
        ]);

        $this->actingAs($this->admin)
            ->post(route('create.Notifications.php'), [
                'subject' => 'Release v2',
                'body' => 'The access console has been refreshed.',
            ])
            ->assertRedirect(route('add.Notifications.php'));

        Mail::assertQueued(SystemAnnouncementMailable::class, 1);
        Mail::assertQueued(
            SystemAnnouncementMailable::class,
            fn (SystemAnnouncementMailable $mail): bool => $mail->hasTo($dispatched->email),
        );
        Mail::assertNotQueued(
            SystemAnnouncementMailable::class,
            fn (SystemAnnouncementMailable $mail): bool => $mail->hasTo($failed->email),
        );
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $dispatched->getKey(),
            'title' => 'Release v2',
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $failed->getKey(),
        ]);

        $entry = AuditLog::query()->where('action', 'announcement.sent')->sole();
        $this->assertSame(2, $entry->new_values['recipients']);
        $this->assertSame(1, $entry->new_values['queued']);

        Http::assertSent(function (ClientRequest $request) use ($dispatched, $failed): bool {
            return $request->url() === 'http://blood.test/fanout'
                && $request['notification_type'] === 'system_announcement'
                && in_array($dispatched->getKey(), $request['recipients'], true)
                && in_array($failed->getKey(), $request['recipients'], true);
        });
    }

    public function test_blood_fanout_failure_falls_back_to_php_and_queues_all_recipients(): void
    {
        config([
            'uac.blood.enabled' => true,
            'services.blood.url' => 'http://blood.test',
        ]);
        Http::fake([
            'http://blood.test/fanout' => Http::response(['error' => 'down'], 503),
        ]);

        $first = User::factory()->create(['email' => 'first@example.test']);
        $second = User::factory()->create(['email' => 'second@example.test']);

        $this->actingAs($this->admin)
            ->post(route('create.Notifications.php'), [
                'subject' => 'Release v2',
                'body' => 'The access console has been refreshed.',
            ])
            ->assertRedirect(route('add.Notifications.php'));

        Mail::assertQueued(SystemAnnouncementMailable::class, 2);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $first->getKey()]);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $second->getKey()]);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'http://blood.test/fanout');
    }

    private function makeAdmin(): User
    {
        $user = User::factory()->create();
        $this->assign($user, UserLevel::ADMIN_ID);

        return $user;
    }

    private function assign(User $user, int $levelId): void
    {
        $level = UserLevel::query()->findOrFail($levelId);
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();

        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $level->user_level_id,
            'assigned_by' => $user->getKey(),
        ]);
    }
}
