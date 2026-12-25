<?php

namespace Tests\Feature\Services\Notifications;

use App\Mail\AccessChangedMailable;
use App\Mail\DirectAccountSetupMailable;
use App\Mail\EmailChangeCancelledMailable;
use App\Mail\EmailChangeVerificationMailable;
use App\Mail\EmailVerificationMailable;
use App\Mail\InvitationLinkMailable;
use App\Mail\PasswordChangedMailable;
use App\Mail\PasswordResetMailable;
use App\Mail\SystemAnnouncementMailable;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\Notifications\AccountSecurityNotificationService;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class QueuedNotificationMailTest extends TestCase
{
    use DatabaseMigrations;

    public function test_notification_mailables_are_single_attempt_queued_jobs_with_token_encryption(): void
    {
        $mailables = [
            new InvitationLinkMailable('https://example.test/invitations/accept/token'),
            new DirectAccountSetupMailable('https://example.test/invitations/accept/token', 15),
            new EmailVerificationMailable('https://example.test/email-verification/token', 5),
            new EmailChangeVerificationMailable('https://example.test/email-change/token', 5),
            new PasswordResetMailable('https://example.test/password-reset/token', 60),
            new EmailChangeCancelledMailable('current@example.test'),
            new PasswordChangedMailable('user@example.test'),
            new AccessChangedMailable(['Default'], ['Default', 'Editor']),
            new SystemAnnouncementMailable('Maintenance', 'Read-only window.'),
        ];

        $encrypted = [
            InvitationLinkMailable::class,
            DirectAccountSetupMailable::class,
            EmailVerificationMailable::class,
            EmailChangeVerificationMailable::class,
            PasswordResetMailable::class,
        ];

        foreach ($mailables as $mailable) {
            $this->assertInstanceOf(ShouldQueue::class, $mailable);
            $this->assertSame(1, $mailable->tries);
            $this->assertSame(1, (new SendQueuedMailable($mailable))->tries);

            $mailable->recordDelivery(null, 'user@example.test', 'password_changed');

            $this->assertTrue($mailable->afterCommit);
            $this->assertSame(in_array($mailable::class, $encrypted, true), $mailable instanceof ShouldBeEncrypted);

            $job = new SendQueuedMailable($mailable);
            $this->assertTrue($job->afterCommit);
            $this->assertSame($mailable instanceof ShouldBeEncrypted, $job->shouldBeEncrypted);
        }
    }

    public function test_queued_mailable_is_pushed_only_after_the_transaction_commits_and_the_payload_is_encrypted(): void
    {
        config(['mail.default' => 'array', 'queue.default' => 'database']);

        $token = 'super-secret-invitation-token';
        $mailable = (new InvitationLinkMailable('https://example.test/invitations/accept/'.$token))
            ->recordDelivery(null, 'invitee@example.test', 'invitation_link');

        DB::beginTransaction();
        Mail::to('invitee@example.test')->send($mailable);
        $this->assertDatabaseCount('jobs', 0);
        DB::commit();

        $this->assertDatabaseCount('jobs', 1);

        $payload = (string) DB::table('jobs')->value('payload');
        $this->assertStringNotContainsString($token, $payload);
        $this->assertStringNotContainsString(InvitationLinkMailable::class, $payload);
    }

    public function test_dispatch_failure_records_a_failed_delivery_without_throwing(): void
    {
        $user = User::factory()->create([
            'email' => 'dispatch.failure@example.test',
            'account_status' => 'active',
            'email_verified_at' => now(),
        ]);

        Mail::shouldReceive('to')
            ->once()
            ->andThrow(new RuntimeException('Queue backend unavailable.'));

        app(AccountSecurityNotificationService::class)->sendPasswordChanged($user);

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(NotificationDelivery::STATUS_FAILED, $delivery->status);
        $this->assertSame('delivery_failed', $delivery->failure_code);
        $this->assertSame('password_changed', $delivery->notification_type);
        $this->assertSame('dispatch.failure@example.test', $delivery->recipient_email);
        $this->assertStringNotContainsString('Queue backend unavailable', (string) $delivery->failure_message);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $user->getKey(),
            'type' => 'password_changed',
        ]);
    }
}
