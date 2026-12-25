<?php

namespace Tests\Feature\Auth;

use App\Actions\AcceptInvitationAction;
use App\Actions\IssueUserInvitationAction;
use App\Actions\ResendUserInvitationAction;
use App\Mail\EmailVerificationMailable;
use App\Models\AuditLog;
use App\Models\EmailVerificationRequest;
use App\Models\InvitationLinkRequest;
use App\Models\NotificationDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvitationAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private function issueInvitation(string $email = 'accept.me@example.net'): array
    {
        $actor = User::factory()->create();

        return app(IssueUserInvitationAction::class)->execute($actor, $email);
    }

    public function test_usable_link_renders_acceptance_page_without_consuming(): void
    {
        $issued = $this->issueInvitation();

        $this->get('/invitations/accept/'.$issued['token'])
            ->assertOk()
            ->assertViewIs('invitations.accept')
            ->assertSeeText('accept.me@example.net');

        $this->assertNull($issued['linkRequest']->refresh()->consumed_at);
        $this->assertNull($issued['invitation']->refresh()->accepted_at);
        $this->assertSame(0, EmailVerificationRequest::query()->count());
        $this->assertSame(0, AuditLog::query()->where('action', 'invitation.accepted')->count());
    }

    public function test_unknown_consumed_expired_cancelled_and_rotated_links_render_invalid_page(): void
    {
        $this->get('/invitations/accept/never-issued-token')
            ->assertOk()
            ->assertViewIs('invitations.invalid')
            ->assertSeeText('no longer valid');

        $consumed = $this->issueInvitation('consumed@example.net');
        $consumed['linkRequest']->forceFill(['consumed_at' => now()])->save();

        $this->get('/invitations/accept/'.$consumed['token'])
            ->assertOk()
            ->assertViewIs('invitations.invalid')
            ->assertSeeText('already been used');

        $expired = $this->issueInvitation('expired@example.net');
        $this->travel(16)->minutes();

        $this->get('/invitations/accept/'.$expired['token'])
            ->assertOk()
            ->assertViewIs('invitations.invalid')
            ->assertSeeText('expired');

        $cancelled = $this->issueInvitation('cancelled@example.net');
        $cancelled['invitation']->forceFill(['revoked_at' => now()])->save();

        $this->get('/invitations/accept/'.$cancelled['token'])
            ->assertOk()
            ->assertViewIs('invitations.invalid')
            ->assertSeeText('cancelled');

        $rotated = $this->issueInvitation('rotated@example.net');
        $this->travel(2)->minutes();
        app(ResendUserInvitationAction::class)->execute($rotated['invitation'], null, null);

        $this->get('/invitations/accept/'.$rotated['token'])
            ->assertOk()
            ->assertViewIs('invitations.invalid')
            ->assertSeeText('no longer valid');
    }

    public function test_weak_or_unconfirmed_password_fails_validation_without_consuming_link(): void
    {
        $issued = $this->issueInvitation();

        $this->from('/invitations/accept/'.$issued['token'])
            ->post('/invitations/accept/'.$issued['token'], [
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors(['password']);

        $this->from('/invitations/accept/'.$issued['token'])
            ->post('/invitations/accept/'.$issued['token'], [
                'password' => 'Strong-Passphrase-1',
                'password_confirmation' => 'Different-Passphrase-1',
            ])
            ->assertSessionHasErrors(['password']);

        $this->assertNull($issued['linkRequest']->refresh()->consumed_at);
        $this->assertNull($issued['invitation']->refresh()->accepted_at);
        $this->assertSame(0, EmailVerificationRequest::query()->count());
    }

    public function test_acceptance_hashes_password_consumes_link_issues_activation_and_emails_without_storing_token(): void
    {
        Mail::fake();

        $issued = $this->issueInvitation();

        $response = $this->post('/invitations/accept/'.$issued['token'], [
            'password' => 'Accept-Passphrase-1',
            'password_confirmation' => 'Accept-Passphrase-1',
        ]);

        $response->assertOk()
            ->assertViewIs('invitations.accept-success')
            ->assertSeeText('accept.me@example.net');

        $user = User::query()->where('email', 'accept.me@example.net')->sole();
        $invitation = $issued['invitation']->refresh();
        $linkRequest = $issued['linkRequest']->refresh();

        $this->assertTrue(Hash::check('Accept-Passphrase-1', $user->password));
        $this->assertSame('invited', $user->account_status);
        $this->assertNotNull($invitation->accepted_at);
        $this->assertNotNull($linkRequest->consumed_at);

        $verification = EmailVerificationRequest::query()->sole();
        $this->assertSame($user->getKey(), $verification->user_id);
        $this->assertSame(EmailVerificationRequest::PURPOSE_ACCOUNT_ACTIVATION, $verification->purpose);
        $this->assertSame(EmailVerificationRequest::STATE_ISSUED, $verification->state);
        $this->assertNotNull($verification->expires_at);

        $verificationToken = null;

        Mail::assertQueued(EmailVerificationMailable::class, function (EmailVerificationMailable $mail) use (&$verificationToken): bool {
            parse_str((string) parse_url($mail->verificationUrl, PHP_URL_QUERY), $query);
            $verificationToken = (string) ($query['token'] ?? '');

            return true;
        });

        $this->assertSame(1, $this->workQueuedMailables(EmailVerificationMailable::class));

        $this->assertNotSame('', $verificationToken);
        $this->assertNotSame($verificationToken, $verification->token_hash);
        $this->assertSame(64, strlen($verification->token_hash));
        $this->assertStringNotContainsString($verificationToken, $response->getContent());

        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $user->getKey(),
            'recipient_email' => 'accept.me@example.net',
            'notification_type' => 'account_activation',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);

        $audit = AuditLog::query()->where('action', 'invitation.accepted')->sole();
        $this->assertSame($user->getKey(), $audit->user_id);
        $this->assertStringNotContainsString($verificationToken, json_encode($audit->new_values, JSON_THROW_ON_ERROR));
        $this->assertDatabaseMissing('email_verification_requests', ['token_hash' => $verificationToken]);
        $this->assertDatabaseMissing('user_invitations', ['token_hash' => $issued['token']]);
    }

    public function test_consumed_link_cannot_be_accepted_twice(): void
    {
        Mail::fake();

        $issued = $this->issueInvitation();

        $this->post('/invitations/accept/'.$issued['token'], [
            'password' => 'Accept-Passphrase-1',
            'password_confirmation' => 'Accept-Passphrase-1',
        ])->assertOk();

        $this->post('/invitations/accept/'.$issued['token'], [
            'password' => 'Accept-Passphrase-2',
            'password_confirmation' => 'Accept-Passphrase-2',
        ])
            ->assertOk()
            ->assertViewIs('invitations.invalid')
            ->assertSeeText('already been used');

        $user = User::query()->where('email', 'accept.me@example.net')->sole();
        $this->assertTrue(Hash::check('Accept-Passphrase-1', $user->password));
        $this->assertSame(1, EmailVerificationRequest::query()->count());
    }

    public function test_action_can_accept_and_return_verification_request_without_raw_token(): void
    {
        Mail::fake();

        $issued = $this->issueInvitation('action@example.net');

        $result = app(AcceptInvitationAction::class)->execute(
            $issued['token'],
            'Action-Passphrase-1',
        );

        $this->assertSame('action@example.net', $result['user']->email);
        $this->assertSame($issued['invitation']->getKey(), $result['invitation']->getKey());
        $this->assertArrayHasKey('verificationRequest', $result);
        $this->assertArrayNotHasKey('verificationToken', $result);
        $this->assertNotNull(InvitationLinkRequest::query()->find($issued['linkRequest']->getKey())->consumed_at);
    }
}
