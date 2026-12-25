<?php

namespace Tests\Feature\Auth;

use App\Actions\IssueUserInvitationAction;
use App\Mail\InvitationLinkMailable;
use App\Models\AuditLog;
use App\Models\InvitationLinkRequest;
use App\Models\NotificationDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvitationRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private const RECOVER_ENDPOINT = '/invitations/recover';

    private function issueInvitation(string $email = 'recover.me@example.net'): array
    {
        $actor = User::factory()->create();

        return app(IssueUserInvitationAction::class)->execute($actor, $email);
    }

    private function recoverPost(string $email, string $code)
    {
        return $this->from(self::RECOVER_ENDPOINT)->post(self::RECOVER_ENDPOINT, [
            'email' => $email,
            'recovery_code' => $code,
        ]);
    }

    public function test_recovery_form_renders(): void
    {
        $this->get(self::RECOVER_ENDPOINT)
            ->assertOk()
            ->assertViewIs('invitations.recover')
            ->assertSeeText('Recover the invitation');
    }

    public function test_valid_recovery_rotates_invitation_consumes_code_sends_email_and_audits(): void
    {
        Mail::fake();

        $issued = $this->issueInvitation();
        $this->travel(2)->minutes();

        $this->recoverPost('RECOVER.ME@example.net', $issued['recoveryCode'])
            ->assertOk()
            ->assertViewIs('invitations.recovery-success')
            ->assertSeeText('recover.me@example.net');

        Mail::assertQueued(InvitationLinkMailable::class, 1);
        $this->assertSame(1, $this->workQueuedMailables(InvitationLinkMailable::class));

        $invitation = $issued['invitation']->refresh();
        $this->assertSame(2, $invitation->credential_generation);
        $this->assertNull($invitation->recovery_code_hash);
        $this->assertNull($invitation->recovery_code_expires_at);
        $this->assertSame(0, $invitation->recovery_attempts);

        $newLink = InvitationLinkRequest::query()
            ->where('user_invitation_id', $invitation->getKey())
            ->where('credential_generation', 2)
            ->sole();

        $this->assertNotNull($newLink->delivery_id);
        $this->assertDatabaseHas('notification_deliveries', [
            'id' => $newLink->delivery_id,
            'notification_type' => 'invitation_link',
            'recipient_email' => 'recover.me@example.net',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);

        $this->assertSame(1, AuditLog::query()->where('action', 'invitation.recovered')->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'invitation.resent',
        ]);
    }

    public function test_recovery_does_not_expose_raw_token_in_response_database_or_audit(): void
    {
        Mail::fake();

        $issued = $this->issueInvitation();
        $this->travel(2)->minutes();

        $response = $this->recoverPost('recover.me@example.net', $issued['recoveryCode']);
        $response->assertOk();

        $freshToken = null;

        Mail::assertQueued(InvitationLinkMailable::class, function (InvitationLinkMailable $mail) use (&$freshToken): bool {
            $freshToken = basename((string) parse_url($mail->acceptUrl, PHP_URL_PATH));

            return true;
        });

        $this->assertNotSame('', $freshToken);
        $this->assertStringNotContainsString($freshToken, $response->getContent());
        $this->assertStringNotContainsString($issued['recoveryCode'], $response->getContent());

        $auditPayload = AuditLog::query()
            ->whereIn('action', ['invitation.recovered', 'invitation.resent'])
            ->get()
            ->toJson();

        $this->assertStringNotContainsString($freshToken, $auditPayload);
        $this->assertStringNotContainsString($issued['recoveryCode'], $auditPayload);
        $this->assertDatabaseMissing('invitation_link_requests', ['token_hash' => $freshToken]);
        $this->assertDatabaseMissing('user_invitations', ['recovery_code_hash' => $issued['recoveryCode']]);
    }

    public function test_wrong_unknown_and_cancelled_recoveries_are_neutral_and_send_nothing(): void
    {
        Mail::fake();

        $issued = $this->issueInvitation();
        $this->travel(2)->minutes();

        $this->recoverPost('recover.me@example.net', '000000')
            ->assertSessionHasErrors(['recovery']);

        $this->recoverPost('unknown@example.net', $issued['recoveryCode'])
            ->assertSessionHasErrors(['recovery']);

        $cancelled = $this->issueInvitation('cancelled.recover@example.net');
        $cancelled['invitation']->forceFill([
            'revoked_at' => now(),
            'cancelled_reason' => 'Cancelled.',
        ])->save();

        $this->recoverPost('cancelled.recover@example.net', $cancelled['recoveryCode'])
            ->assertSessionHasErrors(['recovery']);

        Mail::assertNothingOutgoing();
        $this->assertSame(1, $issued['invitation']->refresh()->credential_generation);
        $this->assertNotNull($issued['invitation']->refresh()->recovery_code_hash);
    }

    public function test_recovery_cooldown_is_enforced_without_rotating_or_sending(): void
    {
        Mail::fake();

        $issued = $this->issueInvitation();

        $this->recoverPost('recover.me@example.net', $issued['recoveryCode'])
            ->assertSessionHasErrors(['recovery']);

        Mail::assertNothingOutgoing();
        $invitation = $issued['invitation']->refresh();
        $this->assertSame(1, $invitation->credential_generation);
        $this->assertNotNull($invitation->recovery_code_hash);
        $this->assertSame(0, NotificationDelivery::query()->count());
    }

    public function test_five_failed_attempts_lock_recovery_for_thirty_minutes(): void
    {
        Mail::fake();

        $issued = $this->issueInvitation();
        $this->travel(2)->minutes();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->recoverPost('recover.me@example.net', '999999')
                ->assertSessionHasErrors(['recovery']);
            $this->travel(1)->minute();
        }

        $invitation = $issued['invitation']->refresh();
        $this->assertSame(5, $invitation->recovery_attempts);
        $this->assertNotNull($invitation->recovery_locked_until);
        $this->assertTrue($invitation->recovery_locked_until->greaterThan(now()));

        $this->assertSame(1, AuditLog::query()->where('action', 'invitation.recovery_locked')->count());

        $this->recoverPost('recover.me@example.net', $issued['recoveryCode'])
            ->assertSessionHasErrors(['recovery']);

        Mail::assertNothingOutgoing();
        $this->assertSame(1, $invitation->refresh()->credential_generation);
        $this->assertNotNull($invitation->recovery_code_hash);
    }
}
