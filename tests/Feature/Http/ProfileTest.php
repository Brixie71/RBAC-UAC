<?php

namespace Tests\Feature\Http;

use App\Actions\CancelEmailChangeAction;
use App\Mail\EmailChangeCancelledMailable;
use App\Mail\EmailChangeVerificationMailable;
use App\Models\AuditLog;
use App\Models\EmailVerificationRequest;
use App\Models\NotificationDelivery;
use App\Models\System;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserEmailAddress;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Auth\EmailVerificationService;
use App\Services\Authorization\Allow;
use App\Services\Settings\EmailVerificationLimitSettings;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Current#Password1';

    private int $levelSequence = 1000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_profile_update_updates_own_name_trims_clears_and_audits_only_changes(): void
    {
        $this->enableEmailVerification();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], [
            'name' => 'Old Name',
            'password' => self::PASSWORD,
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => '  New Name  ',
                'email' => 'attacker@example.com',
                'password' => 'Injected#Password1',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertNotSame('attacker@example.com', $user->email);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));

        $audit = AuditLog::query()->where('action', 'user.profile_updated')->sole();
        $this->assertSame($user->getKey(), $audit->user_id);
        $this->assertSame($user->getKey(), $audit->subject_id);
        $this->assertSame(['name' => 'Old Name'], $audit->old_values);
        $this->assertSame(['name' => 'New Name'], $audit->new_values);
        $this->assertStringNotContainsString(
            'Injected#Password1',
            json_encode($audit->toArray(), JSON_THROW_ON_ERROR),
        );

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'New Name'])
            ->assertRedirect(route('profile'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, AuditLog::query()->where('action', 'user.profile_updated')->count());

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => ''])
            ->assertRedirect(route('profile'))
            ->assertSessionHasNoErrors();

        $this->assertNull($user->refresh()->name);
        $this->assertSame(2, AuditLog::query()->where('action', 'user.profile_updated')->count());
    }

    public function test_profile_update_rejects_name_longer_than_255_without_audit(): void
    {
        $this->enableEmailVerification();
        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => self::PASSWORD]);

        $this->actingAs($user)
            ->from(route('profile'))
            ->patch(route('profile.update'), ['name' => str_repeat('a', 256)])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_profile_actions_are_unavailable_when_module_is_disabled(): void
    {
        Mail::fake();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], [
            'name' => 'Original Name',
            'password' => self::PASSWORD,
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'Changed Name'])
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error');

        $this->actingAs($user)
            ->post(route('profile.email.update'), [
                'email' => 'new-address@example.com',
                'current_password' => self::PASSWORD,
            ])
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error');

        $this->actingAs($user)
            ->post(route('profile.email.cancel'), [
                'current_password' => self::PASSWORD,
            ])
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error');

        $user->refresh();
        $this->assertSame('Original Name', $user->name);
        $this->assertDatabaseMissing('user_email_addresses', [
            'user_id' => $user->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        $this->assertDatabaseCount('email_verification_requests', 0);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('notification_deliveries', 0);
        Mail::assertNothingOutgoing();
    }

    public function test_email_change_request_validates_password_and_available_unique_email(): void
    {
        Mail::fake();
        $this->enableEmailVerification();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => self::PASSWORD]);
        $other = User::factory()->create(['email' => 'taken@example.com']);
        $other->emailAddresses()->create([
            'email' => 'reserved@example.com',
            'status' => UserEmailAddress::STATUS_PREVIOUS,
            'verified_at' => now()->subYear(),
        ]);

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.email.update'), [
                'email' => 'new-address@example.com',
                'current_password' => 'Wrong-Password#1',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.email.update'), [
                'email' => $user->email,
                'current_password' => self::PASSWORD,
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('email');

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.email.update'), [
                'email' => 'taken@example.com',
                'current_password' => self::PASSWORD,
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('email');

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.email.update'), [
                'email' => 'reserved@example.com',
                'current_password' => self::PASSWORD,
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('user_email_addresses', [
            'user_id' => $user->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        $this->assertDatabaseCount('email_verification_requests', 0);
        $this->assertDatabaseCount('audit_logs', 0);
        Mail::assertNothingOutgoing();
    }

    public function test_email_change_request_reserves_pending_issues_token_sends_email_and_audits(): void
    {
        Mail::fake();
        $this->enableEmailVerification();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => self::PASSWORD]);
        $currentEmail = $user->email;

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.email.update'), [
                'email' => '  New.Address@Example.COM  ',
                'current_password' => self::PASSWORD,
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => 'new.address@example.com',
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => $currentEmail,
            'status' => UserEmailAddress::STATUS_CURRENT,
        ]);
        $this->assertDatabaseHas('email_verification_requests', [
            'user_id' => $user->getKey(),
            'purpose' => EmailVerificationService::PURPOSE_EMAIL_CHANGE,
            'email' => 'new.address@example.com',
            'state' => EmailVerificationRequest::STATE_ISSUED,
        ]);

        $audit = AuditLog::query()->where('action', 'user.email.change_requested')->sole();
        $this->assertSame($user->getKey(), $audit->user_id);
        $this->assertSame($user->getKey(), $audit->subject_id);
        $this->assertSame([], $audit->old_values);
        $this->assertSame(['pending_email' => 'new.address@example.com'], $audit->new_values);

        $mailable = Mail::queued(EmailChangeVerificationMailable::class)->sole();
        $this->assertTrue($mailable->hasTo('new.address@example.com'));
        $rawToken = basename((string) parse_url($mailable->verificationUrl, PHP_URL_PATH));

        $this->assertSame(1, $this->workQueuedMailables(EmailChangeVerificationMailable::class));

        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $user->getKey(),
            'recipient_email' => 'new.address@example.com',
            'notification_type' => 'email_change_verification',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);

        $request = EmailVerificationRequest::query()->sole();
        $this->assertNotSame($rawToken, $request->getAttribute('token_hash'));
        $this->assertStringNotContainsString($rawToken, json_encode($audit->toArray(), JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString(
            $rawToken,
            json_encode(NotificationDelivery::query()->get()->toArray(), JSON_THROW_ON_ERROR),
        );
        $this->assertSame($currentEmail, $user->refresh()->email);
    }

    public function test_email_change_request_replaces_pending_and_invalidates_previous_token(): void
    {
        Mail::fake();
        $this->enableEmailVerification();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => self::PASSWORD]);

        $this->actingAs($user)
            ->post(route('profile.email.update'), [
                'email' => 'first@example.com',
                'current_password' => self::PASSWORD,
            ])
            ->assertSessionHasNoErrors();

        $firstRequest = EmailVerificationRequest::query()->sole();

        $this->travel(61)->seconds();

        $this->actingAs($user)
            ->post(route('profile.email.update'), [
                'email' => 'second@example.com',
                'current_password' => self::PASSWORD,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('user_email_addresses', [
            'email' => 'first@example.com',
        ]);
        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => 'second@example.com',
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('email_verification_requests', [
            'id' => $firstRequest->getKey(),
            'state' => EmailVerificationRequest::STATE_INVALIDATED,
        ]);
        $this->assertSame(1, EmailVerificationRequest::query()
            ->where('purpose', EmailVerificationService::PURPOSE_EMAIL_CHANGE)
            ->where('state', EmailVerificationRequest::STATE_ISSUED)
            ->count());
        $this->assertSame(2, AuditLog::query()->where('action', 'user.email.change_requested')->count());
    }

    public function test_email_change_request_rate_limit_keeps_pending_and_token(): void
    {
        Mail::fake();
        $this->enableEmailVerification();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => self::PASSWORD]);

        $this->actingAs($user)
            ->post(route('profile.email.update'), [
                'email' => 'first@example.com',
                'current_password' => self::PASSWORD,
            ])
            ->assertSessionHasNoErrors();

        $firstRequest = EmailVerificationRequest::query()->sole();

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.email.update'), [
                'email' => 'second@example.com',
                'current_password' => self::PASSWORD,
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => 'first@example.com',
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        $this->assertDatabaseMissing('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => 'second@example.com',
        ]);
        $this->assertDatabaseHas('email_verification_requests', [
            'id' => $firstRequest->getKey(),
            'state' => EmailVerificationRequest::STATE_ISSUED,
        ]);
        $this->assertSame(1, EmailVerificationRequest::query()->count());
    }

    public function test_profile_shows_pending_email_and_cancel_form(): void
    {
        Mail::fake();
        $this->enableEmailVerification();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => self::PASSWORD]);

        $this->actingAs($user)
            ->post(route('profile.email.update'), [
                'email' => 'pending-view@example.com',
                'current_password' => self::PASSWORD,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('pending-view@example.com')
            ->assertSee('awaiting')
            ->assertSee(route('profile.email.update'), false)
            ->assertSee(route('profile.email.cancel'), false);
    }

    public function test_self_cancel_requires_current_password_releases_pending_and_invalidates_token(): void
    {
        Mail::fake();
        $this->enableEmailVerification();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => self::PASSWORD]);

        $this->actingAs($user)
            ->post(route('profile.email.update'), [
                'email' => 'pending@example.com',
                'current_password' => self::PASSWORD,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.email.cancel'), [
                'current_password' => 'Wrong-Password#1',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('current_password');

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => 'pending@example.com',
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.email.cancel'), [
                'current_password' => self::PASSWORD,
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('user_email_addresses', [
            'user_id' => $user->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        $this->assertSame(0, EmailVerificationRequest::query()
            ->where('state', EmailVerificationRequest::STATE_ISSUED)
            ->count());
        $this->assertDatabaseHas('email_verification_requests', [
            'purpose' => EmailVerificationService::PURPOSE_EMAIL_CHANGE,
            'state' => EmailVerificationRequest::STATE_INVALIDATED,
        ]);

        $audit = AuditLog::query()->where('action', 'user.email.change_cancelled')->sole();
        $this->assertSame($user->getKey(), $audit->user_id);
        $this->assertSame($user->getKey(), $audit->subject_id);
        $this->assertSame([], $audit->old_values);
        $this->assertSame(['cancelled_email' => 'pending@example.com'], $audit->new_values);
        $this->assertNull($audit->description);

        $this->assertSame($user->email, $user->refresh()->email);
        Mail::assertNotQueued(EmailChangeCancelledMailable::class);
        $this->assertSame(0, NotificationDelivery::query()
            ->where('notification_type', 'email_change_cancelled')
            ->count());
    }

    public function test_self_cancel_without_pending_change_is_rejected(): void
    {
        Mail::fake();
        $this->enableEmailVerification();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => self::PASSWORD]);

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.email.cancel'), [
                'current_password' => self::PASSWORD,
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.email.change_cancelled']);
    }

    public function test_admin_cancel_requires_authorization(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['Home.php' => Allow::VIEW->value]);
        $target = $this->targetWithPendingChange();

        try {
            app(CancelEmailChangeAction::class)->execute($actor, $target, null, 'Not allowed.');
            $this->fail('Expected the admin cancellation to require permission.');
        } catch (AuthorizationException) {
            // expected
        }

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $target->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.email.change_cancelled_by_admin']);
        Mail::assertNothingOutgoing();
    }

    public function test_permitted_admin_can_cancel_pending_change_and_notifies_current_address(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserEmailChange.php' => Allow::EDIT->value]);
        $target = $this->targetWithPendingChange();
        $reason = 'Requested by the account holder by phone.';

        app(CancelEmailChangeAction::class)->execute($actor, $target, null, $reason);

        $this->assertDatabaseMissing('user_email_addresses', [
            'user_id' => $target->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        $this->assertSame(0, EmailVerificationRequest::query()
            ->where('state', EmailVerificationRequest::STATE_ISSUED)
            ->count());
        $this->assertDatabaseHas('email_verification_requests', [
            'purpose' => EmailVerificationService::PURPOSE_EMAIL_CHANGE,
            'state' => EmailVerificationRequest::STATE_INVALIDATED,
        ]);

        $audit = AuditLog::query()->where('action', 'user.email.change_cancelled_by_admin')->sole();
        $this->assertSame($actor->getKey(), $audit->user_id);
        $this->assertSame($target->getKey(), $audit->subject_id);
        $this->assertSame([], $audit->old_values);
        $this->assertSame(['cancelled_email' => 'pending-address@example.com'], $audit->new_values);
        $this->assertSame($reason, $audit->description);

        Mail::assertQueued(
            EmailChangeCancelledMailable::class,
            fn (EmailChangeCancelledMailable $mail): bool => $mail->hasTo($target->email),
        );
        $this->assertSame(1, $this->workQueuedMailables(EmailChangeCancelledMailable::class));
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $target->getKey(),
            'recipient_email' => $target->email,
            'notification_type' => 'email_change_cancelled',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
        $this->assertSame($target->email, $target->refresh()->email);
    }

    public function test_admin_cancel_rejects_self_target_and_protected_admin_target(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserEmailChange.php' => Allow::EDIT->value], [
            'password' => self::PASSWORD,
        ]);
        $this->createPendingChange($actor, 'actor-new@example.com');

        try {
            app(CancelEmailChangeAction::class)->execute($actor, $actor, null, 'Self cancellation attempt.');
            $this->fail('Expected self-target cancellation to be rejected.');
        } catch (AuthorizationException) {
            // expected
        }

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $actor->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);

        $adminTarget = $this->makeUser([], [], UserLevel::ADMIN_ID);
        $this->createPendingChange($adminTarget, 'admin-new@example.com');

        try {
            app(CancelEmailChangeAction::class)->execute($actor, $adminTarget, null, 'Protected target.');
            $this->fail('Expected protected administrator target cancellation to be rejected.');
        } catch (AuthorizationException) {
            // expected
        }

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $adminTarget->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        Mail::assertNothingOutgoing();
    }

    public function test_admin_cancel_mail_failure_keeps_cancellation_and_records_failed_delivery(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserEmailChange.php' => Allow::EDIT->value]);
        $target = $this->targetWithPendingChange();

        app(CancelEmailChangeAction::class)->execute($actor, $target, null, 'Suspicious change request.');

        Mail::assertQueued(EmailChangeCancelledMailable::class);
        $this->assertSame(1, $this->failQueuedMailables(
            EmailChangeCancelledMailable::class,
            new RuntimeException('Mail transport is unavailable.'),
        ));

        $this->assertDatabaseMissing('user_email_addresses', [
            'user_id' => $target->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('email_verification_requests', [
            'purpose' => EmailVerificationService::PURPOSE_EMAIL_CHANGE,
            'state' => EmailVerificationRequest::STATE_INVALIDATED,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.email.change_cancelled_by_admin',
            'user_id' => $actor->getKey(),
            'subject_id' => $target->getKey(),
        ]);
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $target->getKey(),
            'recipient_email' => $target->email,
            'notification_type' => 'email_change_cancelled',
            'status' => NotificationDelivery::STATUS_FAILED,
            'failure_code' => 'delivery_failed',
        ]);
        $this->assertSame($target->email, $target->refresh()->email);
    }

    public function test_admin_cancel_without_pending_change_is_rejected(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserEmailChange.php' => Allow::EDIT->value]);
        $target = User::factory()->create();

        try {
            app(CancelEmailChangeAction::class)->execute($actor, $target, null, 'Nothing pending.');
            $this->fail('Expected cancellation without a pending change to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('email', $exception->errors());
        }

        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.email.change_cancelled_by_admin']);
        Mail::assertNothingOutgoing();
    }

    private function enableEmailVerification(): void
    {
        config(['uac.email_verification.enabled' => true]);
        SystemSetting::query()->updateOrCreate(
            ['setting_key' => EmailVerificationLimitSettings::KEY_ENABLED],
            ['setting_value' => '1'],
        );
    }

    private function targetWithPendingChange(string $pendingEmail = 'pending-address@example.com'): User
    {
        $target = User::factory()->create(['password' => self::PASSWORD]);
        $this->createPendingChange($target, $pendingEmail);

        return $target;
    }

    private function createPendingChange(User $user, string $pendingEmail): void
    {
        UserEmailAddress::query()->create([
            'user_id' => $user->getKey(),
            'email' => $pendingEmail,
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);

        app(EmailVerificationService::class)->issue(
            $user,
            EmailVerificationService::PURPOSE_EMAIL_CHANGE,
            $pendingEmail,
        );
    }

    /**
     * @param  array<string, int>  $permissions
     * @param  array<string, mixed>  $attributes
     */
    private function makeUser(array $permissions = [], array $attributes = [], ?int $levelId = null): User
    {
        $user = User::factory()->create($attributes);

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

        $level = UserLevel::query()->findOrFail($levelId);

        UserLevelAssignment::query()->create([
            'system_id' => $level->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $level->user_level_id,
            'assigned_by' => $user->getKey(),
        ]);

        return $user;
    }
}
