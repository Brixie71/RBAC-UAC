<?php

namespace Tests\Feature\Http;

use App\Mail\AccessChangedMailable;
use App\Mail\PasswordChangedMailable;
use App\Models\AuditLog;
use App\Models\NotificationDelivery;
use App\Models\NotificationDeliveryRetry;
use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationDeliveryHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
        $this->admin = $this->makeAdmin();
    }

    public function test_a_permitted_admin_sees_the_delivery_history(): void
    {
        NotificationDelivery::factory()->failed()->create([
            'recipient_email' => 'history@example.test',
            'notification_type' => 'password_changed',
        ]);

        $this->actingAs($this->admin)
            ->get(route('list.Notifications.php'))
            ->assertOk()
            ->assertSee('Notification center')
            ->assertSee('Inbox')
            ->assertSee('Sent')
            ->assertSee(route('notifications.index'), false)
            ->assertSee('history@example.test')
            ->assertSee('password_changed')
            ->assertSee('Failed');
    }

    public function test_a_user_with_the_list_permission_sees_the_page_without_retry_controls(): void
    {
        $actor = $this->makeUserWithNotificationPermission(Allow::LIST->value);

        $delivery = NotificationDelivery::factory()->failed()->create([
            'notification_type' => 'password_changed',
        ]);

        $this->actingAs($actor)
            ->get(route('list.Notifications.php'))
            ->assertOk()
            ->assertDontSee(route('admin.Notifications.php', $delivery), false)
            ->assertDontSee('Retry');
    }

    public function test_a_user_without_the_permission_is_redirected_with_an_error(): void
    {
        $actor = User::factory()->create();
        $this->assign($actor, UserLevel::DEFAULT_ID);

        $this->actingAs($actor)
            ->get(route('list.Notifications.php'))
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error', 'You do not have permission to access this page.');
    }

    public function test_the_recipient_search_filters_results(): void
    {
        NotificationDelivery::factory()->failed()->create([
            'recipient_email' => 'wanted@example.test',
            'notification_type' => 'password_changed',
        ]);

        NotificationDelivery::factory()->failed()->create([
            'recipient_email' => 'other@example.test',
            'notification_type' => 'password_changed',
        ]);

        $this->actingAs($this->admin)
            ->get(route('list.Notifications.php', ['search' => 'wanted@example.test']))
            ->assertOk()
            ->assertSee('wanted@example.test')
            ->assertDontSee('other@example.test');
    }

    public function test_the_delivery_history_supports_rows_per_page(): void
    {
        NotificationDelivery::factory()->failed()->count(25)->create([
            'notification_type' => 'system_announcement',
        ]);

        $this->actingAs($this->admin)
            ->get(route('list.Notifications.php', ['per_page' => 40]))
            ->assertOk()
            ->assertSee('Rows per page')
            ->assertSee('id="delivery-per-page"', false)
            ->assertSee('name="per_page" value="40"', false)
            ->assertSee('Showing 1&ndash;25 of', false);
    }

    public function test_the_status_and_type_filters_restrict_results(): void
    {
        NotificationDelivery::factory()->suppressed()->create([
            'recipient_email' => 'suppressed@example.test',
            'notification_type' => 'system_announcement',
        ]);

        NotificationDelivery::factory()->create([
            'recipient_email' => 'delivered@example.test',
            'notification_type' => 'system_announcement',
        ]);

        NotificationDelivery::factory()->failed()->create([
            'recipient_email' => 'failed@example.test',
            'notification_type' => 'password_changed',
        ]);

        $this->actingAs($this->admin)
            ->get(route('list.Notifications.php', ['status' => 'suppressed']))
            ->assertOk()
            ->assertSee('suppressed@example.test')
            ->assertDontSee('delivered@example.test')
            ->assertDontSee('failed@example.test');

        $this->actingAs($this->admin)
            ->get(route('list.Notifications.php', ['type' => 'password_changed']))
            ->assertOk()
            ->assertSee('failed@example.test')
            ->assertDontSee('suppressed@example.test');
    }

    public function test_the_delivery_history_filters_by_date_time_range_in_manila_time(): void
    {
        $included = NotificationDelivery::factory()->failed()->create([
            'recipient_email' => 'included-delivery@example.test',
            'notification_type' => 'password_changed',
        ]);
        DB::table('notification_deliveries')->where('id', $included->getKey())->update([
            'created_at' => Carbon::parse('2026-12-16 10:00:00', 'Asia/Manila')->utc(),
        ]);

        $afternoon = NotificationDelivery::factory()->failed()->create([
            'recipient_email' => 'afternoon-delivery@example.test',
            'notification_type' => 'password_changed',
        ]);
        DB::table('notification_deliveries')->where('id', $afternoon->getKey())->update([
            'created_at' => Carbon::parse('2026-12-16 13:00:00', 'Asia/Manila')->utc(),
        ]);

        $excluded = NotificationDelivery::factory()->failed()->create([
            'recipient_email' => 'excluded-delivery@example.test',
            'notification_type' => 'password_changed',
        ]);
        DB::table('notification_deliveries')->where('id', $excluded->getKey())->update([
            'created_at' => Carbon::parse('2026-12-14 10:00:00', 'Asia/Manila')->utc(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('list.Notifications.php', [
                'date_from' => '2026-12-16 00:00',
                'date_to' => '2026-12-16 11:59',
            ]))
            ->assertOk()
            ->assertSee('data-flatpickr', false)
            ->assertSee('name="date_from"', false)
            ->assertSee('name="date_to"', false)
            ->assertSee('value="2026-12-16 00:00"', false)
            ->assertSee('included-delivery@example.test')
            ->assertDontSee('afternoon-delivery@example.test')
            ->assertDontSee('excluded-delivery@example.test')
            ->assertSee('class="space-y-3 md:hidden"', false);
    }

    public function test_a_suppressed_delivery_shows_its_reason_and_has_no_retry_control(): void
    {
        NotificationDelivery::factory()->suppressed()->create([
            'recipient_email' => 'suppressed@example.test',
            'notification_type' => 'system_announcement',
        ]);

        $this->actingAs($this->admin)
            ->get(route('list.Notifications.php'))
            ->assertOk()
            ->assertSee('suppressed@example.test')
            ->assertSee('Suppressed')
            ->assertSee('Disabled in your notification preferences')
            ->assertDontSee('Retry');
    }

    public function test_the_retry_button_renders_only_for_eligible_failures(): void
    {
        NotificationDelivery::factory()->failed()->create([
            'notification_type' => 'password_changed',
        ]);

        NotificationDelivery::factory()->failed()->create([
            'notification_type' => 'system_announcement',
        ]);

        NotificationDelivery::factory()->create([
            'notification_type' => 'password_changed',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('list.Notifications.php'));

        $response->assertOk();

        $this->assertSame(1, substr_count($response->getContent(), '/retry'));
    }

    public function test_a_password_change_security_notification_can_be_retried(): void
    {
        Mail::fake();

        $target = User::factory()->create();

        $delivery = NotificationDelivery::factory()->failed()->create([
            'user_id' => $target->getKey(),
            'recipient_email' => $target->email,
            'notification_type' => 'password_changed',
        ]);

        $this->actingAs($this->admin)
            ->from(route('list.Notifications.php'))
            ->post(route('admin.Notifications.php', $delivery))
            ->assertRedirect(route('list.Notifications.php'))
            ->assertSessionHas('status');

        $retry = NotificationDeliveryRetry::query()
            ->where('notification_delivery_id', $delivery->getKey())
            ->sole();

        $this->assertSame(1, (int) $retry->attempt_number);
        $this->assertSame(NotificationDeliveryRetry::STATUS_DELIVERED, $retry->status);

        $this->assertDatabaseHas('notification_deliveries', [
            'id' => $delivery->getKey(),
            'status' => NotificationDelivery::STATUS_FAILED,
        ]);

        Mail::assertSent(
            PasswordChangedMailable::class,
            fn (PasswordChangedMailable $mail): bool => $mail->hasTo($target->email),
        );

        $audit = AuditLog::query()->where('action', 'notification.retry')->sole();

        $this->assertSame($this->admin->getKey(), $audit->user_id);
        $this->assertSame(NotificationDelivery::class, $audit->subject_type);
        $this->assertSame($delivery->getKey(), $audit->subject_id);
        $this->assertSame('delivered', $audit->new_values['outcome']);
    }

    public function test_an_access_change_retry_rebuilds_the_message_from_context(): void
    {
        Mail::fake();

        $target = User::factory()->create();

        $delivery = NotificationDelivery::factory()->failed()->create([
            'user_id' => $target->getKey(),
            'recipient_email' => $target->email,
            'notification_type' => 'access_changed',
            'context' => [
                'previous_levels' => ['Default'],
                'new_levels' => ['Default', 'Editor'],
                'role_name' => 'Operations',
            ],
        ]);

        $this->actingAs($this->admin)
            ->from(route('list.Notifications.php'))
            ->post(route('admin.Notifications.php', $delivery))
            ->assertRedirect(route('list.Notifications.php'))
            ->assertSessionHas('status');

        Mail::assertSent(
            AccessChangedMailable::class,
            fn (AccessChangedMailable $mail): bool => $mail->hasTo($target->email)
                && $mail->previousLevelNames === ['Default']
                && $mail->newLevelNames === ['Default', 'Editor']
                && $mail->roleName === 'Operations',
        );
    }

    public function test_non_retryable_deliveries_have_no_resend_path(): void
    {
        $delivery = NotificationDelivery::factory()->failed()->create([
            'notification_type' => 'system_announcement',
        ]);

        $this->actingAs($this->admin)
            ->from(route('list.Notifications.php'))
            ->post(route('admin.Notifications.php', $delivery))
            ->assertRedirect(route('list.Notifications.php'))
            ->assertSessionHasErrors('retry');

        $this->assertSame(0, NotificationDeliveryRetry::query()->count());
    }

    public function test_a_successful_delivery_cannot_be_retried(): void
    {
        Mail::fake();

        $delivery = NotificationDelivery::factory()->create([
            'notification_type' => 'password_changed',
        ]);

        $this->actingAs($this->admin)
            ->from(route('list.Notifications.php'))
            ->post(route('admin.Notifications.php', $delivery))
            ->assertRedirect(route('list.Notifications.php'))
            ->assertSessionHasErrors('retry');

        $this->assertSame(0, NotificationDeliveryRetry::query()->count());
    }

    public function test_the_retry_limit_is_enforced(): void
    {
        Mail::fake();

        $delivery = NotificationDelivery::factory()->failed()->create([
            'notification_type' => 'password_changed',
        ]);

        foreach ([30, 20, 10] as $index => $minutesAgo) {
            NotificationDeliveryRetry::factory()->create([
                'notification_delivery_id' => $delivery->getKey(),
                'attempt_number' => $index + 1,
                'attempted_at' => now()->subMinutes($minutesAgo),
                'completed_at' => now()->subMinutes($minutesAgo - 1),
            ]);
        }

        $this->actingAs($this->admin)
            ->from(route('list.Notifications.php'))
            ->post(route('admin.Notifications.php', $delivery))
            ->assertRedirect(route('list.Notifications.php'))
            ->assertSessionHasErrors('retry');

        $this->assertSame(3, NotificationDeliveryRetry::query()->count());
    }

    public function test_a_user_without_the_admin_bit_cannot_post_a_retry(): void
    {
        Mail::fake();

        $actor = $this->makeUserWithNotificationPermission(Allow::LIST->value);
        $delivery = NotificationDelivery::factory()->failed()->create([
            'notification_type' => 'password_changed',
        ]);

        $this->actingAs($actor)
            ->from(route('list.Notifications.php'))
            ->post(route('admin.Notifications.php', $delivery))
            ->assertRedirect(route('list.Notifications.php'))
            ->assertSessionHas('error', 'You do not have permission to access this page.');

        $this->assertSame(0, NotificationDeliveryRetry::query()->count());
    }

    private function makeAdmin(): User
    {
        $user = User::factory()->create();
        $this->assign($user, UserLevel::ADMIN_ID);

        return $user;
    }

    private function makeUserWithNotificationPermission(int $permission): User
    {
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();

        $level = UserLevel::factory()->create([
            'user_level_id' => 940,
            'level_name' => 'Notification Lister',
            'system_id' => $system->system_id,
        ]);

        UserLevelPermission::factory()->forTable('{UAC}Notifications.php', $permission)->create([
            'user_level_id' => $level->user_level_id,
        ]);

        $user = User::factory()->create();
        $this->assign($user, $level->user_level_id);

        return $user;
    }

    private function assign(User $user, int $levelId): void
    {
        $level = UserLevel::query()->findOrFail($levelId);

        UserLevelAssignment::query()->create([
            'system_id' => $level->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $levelId,
            'assigned_by' => $user->getKey(),
        ]);
    }
}
