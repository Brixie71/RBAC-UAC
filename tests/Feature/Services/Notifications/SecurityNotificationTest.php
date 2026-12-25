<?php

namespace Tests\Feature\Services\Notifications;

use App\Mail\AccessChangedMailable;
use App\Mail\PasswordChangedMailable;
use App\Models\NotificationDelivery;
use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserNotificationPreference;
use App\Services\Authorization\AccessService;
use App\Services\Notifications\AccountSecurityNotificationService;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class SecurityNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
        Mail::fake();
    }

    public function test_password_changed_sends_mail_inbox_and_delivered_record(): void
    {
        $user = User::factory()->create();

        $this->app->make(AccountSecurityNotificationService::class)
            ->sendPasswordChanged($user);

        Mail::assertQueued(
            PasswordChangedMailable::class,
            fn (PasswordChangedMailable $mail): bool => $mail->hasTo($user->email)
                && $mail->accountEmail === $user->email,
        );

        $this->assertSame(1, $this->workQueuedMailables(PasswordChangedMailable::class));

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $user->getKey(),
            'type' => 'password_changed',
            'title' => 'Your password was changed',
        ]);
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $user->getKey(),
            'recipient_email' => $user->email,
            'notification_type' => 'password_changed',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
    }

    public function test_the_password_changed_message_never_includes_a_password(): void
    {
        $mailable = new PasswordChangedMailable('person@example.test');
        $mailable->build();

        $this->assertSame('mail.account.password-changed', $mailable->textView);

        $rendered = view('mail.account.password-changed', [
            'accountEmail' => 'person@example.test',
        ])->render();

        $this->assertStringContainsString('person@example.test', $rendered);
        $this->assertStringContainsString('was changed', $rendered);
        $this->assertStringNotContainsString('password=', $rendered);
    }

    public function test_access_changed_sends_previous_and_new_levels_and_records_context(): void
    {
        $user = User::factory()->create();

        $this->app->make(AccountSecurityNotificationService::class)
            ->sendAccessChanged(
                $user,
                ['Default'],
                ['Default', 'Editor'],
                'Operations',
            );

        Mail::assertQueued(
            AccessChangedMailable::class,
            fn (AccessChangedMailable $mail): bool => $mail->hasTo($user->email)
                && $mail->previousLevelNames === ['Default']
                && $mail->newLevelNames === ['Default', 'Editor']
                && $mail->roleName === 'Operations',
        );

        $this->assertSame(1, $this->workQueuedMailables(AccessChangedMailable::class));

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(NotificationDelivery::STATUS_DELIVERED, $delivery->status);
        $this->assertSame(
            [
                'previous_levels' => ['Default'],
                'new_levels' => ['Default', 'Editor'],
                'role_name' => 'Operations',
            ],
            $delivery->context,
        );

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $user->getKey(),
            'type' => 'access_changed',
            'title' => 'Your access was changed',
        ]);
    }

    public function test_mandatory_security_notification_ignores_disabled_announcement_preference(): void
    {
        $user = User::factory()->create();

        UserNotificationPreference::query()->create([
            'user_id' => $user->getKey(),
            'system_announcements_enabled' => false,
        ]);

        $this->app->make(AccountSecurityNotificationService::class)->sendPasswordChanged($user);

        Mail::assertQueued(
            PasswordChangedMailable::class,
            fn (PasswordChangedMailable $mail): bool => $mail->hasTo($user->email),
        );
    }

    public function test_mail_failure_is_recorded_without_throwing(): void
    {
        $user = User::factory()->create();

        $this->app->make(AccountSecurityNotificationService::class)
            ->sendPasswordChanged($user);

        Mail::assertQueued(PasswordChangedMailable::class);
        $this->assertSame(1, $this->failQueuedMailables(
            PasswordChangedMailable::class,
            new RuntimeException('Mail transport is unavailable.'),
        ));

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(NotificationDelivery::STATUS_FAILED, $delivery->status);
        $this->assertSame('delivery_failed', $delivery->failure_code);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $user->getKey(),
            'type' => 'password_changed',
        ]);
    }

    public function test_updating_a_user_password_triggers_the_security_notification(): void
    {
        $admin = $this->makeAdmin();
        $target = User::factory()->create(['name' => 'Target User', 'email' => 'target@example.test']);

        $this->actingAs($admin)
            ->put(route('update.users', $target), [
                'name' => 'Target User',
                'email' => 'target@example.test',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHas('status', 'User updated.');

        Mail::assertQueued(
            PasswordChangedMailable::class,
            fn (PasswordChangedMailable $mail): bool => $mail->hasTo($target->email),
        );

        $this->assertSame(1, $this->workQueuedMailables(PasswordChangedMailable::class));

        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $target->getKey(),
            'notification_type' => 'password_changed',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
    }

    public function test_changing_access_records_and_emails_the_access_notification(): void
    {
        $admin = $this->makeAdmin();
        $target = User::factory()->create();

        $this->app->make(AccessService::class)
            ->saveUserAccess($admin, $target, [UserLevel::DEFAULT_ID]);

        Mail::assertQueued(
            AccessChangedMailable::class,
            fn (AccessChangedMailable $mail): bool => $mail->hasTo($target->email)
                && $mail->newLevelNames === ['Default'],
        );

        $this->assertSame(1, $this->workQueuedMailables(AccessChangedMailable::class));

        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $target->getKey(),
            'notification_type' => 'access_changed',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
    }

    private function makeAdmin(): User
    {
        $user = User::factory()->create();
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();
        $level = UserLevel::query()->findOrFail(UserLevel::ADMIN_ID);

        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $level->user_level_id,
            'assigned_by' => $user->getKey(),
        ]);

        return $user;
    }
}
