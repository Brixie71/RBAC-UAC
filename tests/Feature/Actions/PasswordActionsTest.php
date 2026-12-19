<?php

namespace Tests\Feature\Actions;

use App\Actions\ChangeOwnPasswordAction;
use App\Actions\CompleteForcedPasswordResetAction;
use App\Actions\ForceUserPasswordResetAction;
use App\Actions\SetUserPasswordAction;
use App\Mail\PasswordChangedMailable;
use App\Mail\PasswordResetMailable;
use App\Models\AuditLog;
use App\Models\NotificationDelivery;
use App\Models\PasswordResetRequest;
use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Auth\PasswordResetException;
use App\Services\Auth\PasswordResetService;
use App\Services\Authorization\Allow;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class PasswordActionsTest extends TestCase
{
    use RefreshDatabase;

    private int $levelSequence = 1000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_force_reset_sets_flag_issues_token_revokes_sessions_audits_and_emails(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserPasswords.php' => Allow::EDIT->value]);
        $target = User::factory()->create(['password' => 'Old-Password#1']);
        $other = User::factory()->create();

        $this->insertSession('target-session-one', $target);
        $this->insertSession('target-session-two', $target);
        $this->insertSession('actor-session', $actor);
        $this->insertSession('other-session', $other);

        app(ForceUserPasswordResetAction::class)->execute($actor, $target);

        $target->refresh();
        $this->assertTrue((bool) $target->password_reset_required);
        $this->assertTrue(Hash::check('Old-Password#1', $target->password));

        $resetRequest = PasswordResetRequest::query()->where('user_id', $target->getKey())->sole();
        $this->assertSame(PasswordResetRequest::STATE_ISSUED, $resetRequest->state);
        $this->assertSame(0, $resetRequest->failed_attempts);
        $this->assertNull($resetRequest->consumed_at);

        $this->assertDatabaseMissing(config('session.table'), ['id' => 'target-session-one']);
        $this->assertDatabaseMissing(config('session.table'), ['id' => 'target-session-two']);
        $this->assertDatabaseHas(config('session.table'), ['id' => 'actor-session']);
        $this->assertDatabaseHas(config('session.table'), ['id' => 'other-session']);

        $audit = AuditLog::query()->where('action', 'user.password.reset_forced')->sole();
        $this->assertSame($actor->getKey(), $audit->user_id);
        $this->assertSame(User::class, $audit->subject_type);
        $this->assertSame($target->getKey(), $audit->subject_id);
        $this->assertSame(['password_reset_required' => true], $audit->new_values);

        $rawToken = null;

        Mail::assertSent(PasswordResetMailable::class, function (PasswordResetMailable $mail) use ($target, &$rawToken): bool {
            $rawToken = basename((string) parse_url($mail->resetUrl, PHP_URL_PATH));

            return $mail->hasTo($target->email);
        });

        $this->assertNotEmpty($rawToken);
        $this->assertStringNotContainsString($rawToken, json_encode($audit->new_values, JSON_THROW_ON_ERROR));
        $this->assertDatabaseMissing('password_reset_requests', ['token_hash' => $rawToken]);

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame($target->getKey(), $delivery->user_id);
        $this->assertSame($target->email, $delivery->recipient_email);
        $this->assertSame('forced_password_reset', $delivery->notification_type);
        $this->assertSame(NotificationDelivery::STATUS_DELIVERED, $delivery->status);
        $this->assertStringNotContainsString($rawToken, json_encode($delivery->context, JSON_THROW_ON_ERROR));
    }

    public function test_force_reset_transport_failure_keeps_flag_and_records_failed_delivery(): void
    {
        $actor = $this->makeUser(['UserPasswords.php' => Allow::EDIT->value]);
        $target = User::factory()->create(['password' => 'Old-Password#1']);

        Mail::shouldReceive('to')
            ->once()
            ->andThrow(new RuntimeException('Mail transport is unavailable.'));

        app(ForceUserPasswordResetAction::class)->execute($actor, $target);

        $this->assertTrue((bool) $target->refresh()->password_reset_required);
        $this->assertDatabaseHas('password_reset_requests', [
            'user_id' => $target->getKey(),
            'state' => PasswordResetRequest::STATE_ISSUED,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.password.reset_forced',
            'subject_id' => $target->getKey(),
        ]);
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $target->getKey(),
            'notification_type' => 'forced_password_reset',
            'status' => NotificationDelivery::STATUS_FAILED,
            'failure_code' => 'delivery_failed',
        ]);
    }

    public function test_force_reset_enforces_cooldown_and_hourly_limit(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserPasswords.php' => Allow::EDIT->value]);
        $target = User::factory()->create(['password' => 'Old-Password#1']);
        $action = app(ForceUserPasswordResetAction::class);

        $action->execute($actor, $target);

        try {
            $action->execute($actor, $target);
            $this->fail('Expected the cooldown to reject a second immediate issuance.');
        } catch (PasswordResetException $exception) {
            $this->assertStringContainsStringIgnoringCase('wait a minute', $exception->getMessage());
        }

        $this->assertSame(1, PasswordResetRequest::query()->where('user_id', $target->getKey())->count());

        // Four more issuances spaced past the cooldown reach the hourly cap.
        for ($i = 0; $i < 4; $i++) {
            $this->travel(61)->seconds();
            $action->execute($actor, $target);
        }

        $this->travel(61)->seconds();

        try {
            $action->execute($actor, $target);
            $this->fail('Expected the hourly cap to reject the sixth issuance.');
        } catch (PasswordResetException $exception) {
            $this->assertStringContainsStringIgnoringCase('within the last hour', $exception->getMessage());
        }

        $this->assertSame(5, PasswordResetRequest::query()->where('user_id', $target->getKey())->count());
        $this->assertTrue((bool) $target->refresh()->password_reset_required);
    }

    public function test_force_reset_rejects_self_targeting_invited_target_and_unauthorized_actors(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserPasswords.php' => Allow::EDIT->value]);
        $ordinary = User::factory()->create(['password' => 'Old-Password#1']);
        $invited = User::factory()->create([
            'password' => 'Old-Password#1',
            'account_status' => 'invited',
            'email_verified_at' => null,
        ]);
        $unprivileged = $this->makeUser();
        $denied = $this->makeUser(['UserPasswords.php' => Allow::EDIT->value | Allow::DENY->value]);
        $action = app(ForceUserPasswordResetAction::class);

        $this->assertAuthorizationDenied(fn () => $action->execute($actor, $actor));
        $this->assertAuthorizationDenied(fn () => $action->execute($unprivileged, $ordinary));
        $this->assertAuthorizationDenied(fn () => $action->execute($denied, $ordinary));

        try {
            $action->execute($actor, $invited);
            $this->fail('Expected an invited target to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('user', $exception->errors());
        }

        $this->assertFalse((bool) $ordinary->refresh()->password_reset_required);
        $this->assertFalse((bool) $invited->refresh()->password_reset_required);
        $this->assertDatabaseCount('password_reset_requests', 0);
        $this->assertDatabaseCount('audit_logs', 0);
        Mail::assertNothingSent();
    }

    public function test_complete_forced_reset_policy_failure_does_not_consume_token(): void
    {
        $user = User::factory()->create([
            'password' => 'Old-Password#1',
            'password_reset_required' => true,
        ]);

        $issued = app(PasswordResetService::class)->issue($user);

        try {
            app(CompleteForcedPasswordResetAction::class)->execute($issued['token'], 'short');
            $this->fail('Expected the password policy to reject the weak password.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('password', $exception->errors());
        }

        $request = $issued['request']->refresh();
        $this->assertSame(PasswordResetRequest::STATE_ISSUED, $request->state);
        $this->assertNull($request->consumed_at);
        $this->assertSame(0, $request->failed_attempts);
        $this->assertTrue(Hash::check('Old-Password#1', $user->refresh()->password));
        $this->assertTrue((bool) $user->password_reset_required);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.password.reset_completed']);
        $this->assertDatabaseCount('notification_deliveries', 0);
        $this->assertDatabaseCount('user_notifications', 0);
    }

    public function test_complete_forced_reset_updates_password_clears_flag_consumes_and_audits_without_security_notice(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'password' => 'Old-Password#1',
            'password_reset_required' => true,
        ]);

        $issued = app(PasswordResetService::class)->issue($user);
        $updated = app(CompleteForcedPasswordResetAction::class)->execute($issued['token'], 'N3w-Password#2026');

        $this->assertSame($user->getKey(), $updated->getKey());
        $this->assertTrue(Hash::check('N3w-Password#2026', $updated->password));
        $this->assertFalse((bool) $updated->password_reset_required);

        $request = $issued['request']->refresh();
        $this->assertSame(PasswordResetRequest::STATE_CONSUMED, $request->state);
        $this->assertNotNull($request->consumed_at);

        $audit = AuditLog::query()->where('action', 'user.password.reset_completed')->sole();
        $this->assertSame($user->getKey(), $audit->subject_id);
        $this->assertSame(User::class, $audit->subject_type);
        $this->assertSame([], $audit->old_values);
        $this->assertSame([], $audit->new_values);
        $this->assertStringNotContainsString('N3w-Password#2026', json_encode($audit->toArray(), JSON_THROW_ON_ERROR));

        Mail::assertNothingSent();
        $this->assertDatabaseCount('notification_deliveries', 0);
        $this->assertDatabaseCount('user_notifications', 0);
    }

    public function test_complete_forced_reset_expired_token_is_reclassified_outside_rollback(): void
    {
        $user = User::factory()->create([
            'password' => 'Old-Password#1',
            'password_reset_required' => true,
        ]);

        $issued = app(PasswordResetService::class)->issue($user);
        $this->travel(61)->minutes();

        try {
            app(CompleteForcedPasswordResetAction::class)->execute($issued['token'], 'N3w-Password#2026');
            $this->fail('Expected the expired reset link to be rejected.');
        } catch (PasswordResetException $exception) {
            $this->assertStringContainsStringIgnoringCase('expired', $exception->getMessage());
        }

        $request = $issued['request']->refresh();
        $this->assertSame(PasswordResetRequest::STATE_EXPIRED, $request->state);
        $this->assertNotNull($request->expired_at);
        $this->assertSame(1, AuditLog::query()->where('action', 'password_reset.expired')->count());
        $this->assertTrue(Hash::check('Old-Password#1', $user->refresh()->password));
        $this->assertTrue((bool) $user->password_reset_required);
    }

    public function test_set_user_password_requires_actor_confirmation_policy_and_active_target_and_revokes_sessions_without_notice(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserPasswords.php' => Allow::EDIT->value]);
        $target = User::factory()->create(['password' => 'Old-Password#1']);
        $other = User::factory()->create();
        $invited = User::factory()->create([
            'password' => 'Old-Password#1',
            'account_status' => 'invited',
            'email_verified_at' => null,
        ]);

        $this->insertSession('target-session', $target);
        $this->insertSession('actor-session', $actor);
        $this->insertSession('other-session', $other);

        $action = app(SetUserPasswordAction::class);

        try {
            $action->execute($actor, $target, 'Wrong-Password#1', 'N3w-Password#2026');
            $this->fail('Expected the wrong actor password to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('current_password', $exception->errors());
        }

        try {
            $action->execute($actor, $target, 'password', 'short');
            $this->fail('Expected the password policy to reject the weak password.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('password', $exception->errors());
        }

        try {
            $action->execute($actor, $invited, 'password', 'N3w-Password#2026');
            $this->fail('Expected an invited target to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('user', $exception->errors());
        }

        $this->assertTrue(Hash::check('Old-Password#1', $target->refresh()->password));
        $this->assertDatabaseHas(config('session.table'), ['id' => 'target-session']);
        $this->assertDatabaseCount('audit_logs', 0);

        $action->execute($actor, $target, 'password', 'N3w-Password#2026');

        $this->assertTrue(Hash::check('N3w-Password#2026', $target->refresh()->password));
        $this->assertDatabaseMissing(config('session.table'), ['id' => 'target-session']);
        $this->assertDatabaseHas(config('session.table'), ['id' => 'actor-session']);
        $this->assertDatabaseHas(config('session.table'), ['id' => 'other-session']);

        $audit = AuditLog::query()->where('action', 'user.password.set')->sole();
        $this->assertSame($actor->getKey(), $audit->user_id);
        $this->assertSame($target->getKey(), $audit->subject_id);
        $this->assertSame([], $audit->old_values);
        $this->assertSame([], $audit->new_values);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('notification_deliveries', 0);
        $this->assertDatabaseCount('user_notifications', 0);
    }

    public function test_set_user_password_rejects_self_targeting_and_unauthorized_actors(): void
    {
        $actor = $this->makeUser(['UserPasswords.php' => Allow::EDIT->value]);
        $target = User::factory()->create(['password' => 'Old-Password#1']);
        $unprivileged = $this->makeUser();
        $action = app(SetUserPasswordAction::class);

        $this->assertAuthorizationDenied(fn () => $action->execute($actor, $actor, 'password', 'N3w-Password#2026'));
        $this->assertAuthorizationDenied(fn () => $action->execute($unprivileged, $target, 'password', 'N3w-Password#2026'));

        $this->assertTrue(Hash::check('Old-Password#1', $target->refresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_change_own_password_keeps_current_session_revokes_others_sends_notice_and_audits(): void
    {
        Mail::fake();

        $user = User::factory()->create(['password' => 'Old-Password#1']);
        $other = User::factory()->create();

        $this->insertSession('current-session-id', $user);
        $this->insertSession('other-session-id', $user);
        $this->insertSession('unrelated-session-id', $other);

        app(ChangeOwnPasswordAction::class)->execute(
            $user,
            'Old-Password#1',
            'N3w-Password#2026',
            'current-session-id',
        );

        $this->assertTrue(Hash::check('N3w-Password#2026', $user->refresh()->password));
        $this->assertDatabaseHas(config('session.table'), ['id' => 'current-session-id']);
        $this->assertDatabaseMissing(config('session.table'), ['id' => 'other-session-id']);
        $this->assertDatabaseHas(config('session.table'), ['id' => 'unrelated-session-id']);

        $audit = AuditLog::query()->where('action', 'user.password.changed')->sole();
        $this->assertSame($user->getKey(), $audit->user_id);
        $this->assertSame($user->getKey(), $audit->subject_id);
        $this->assertSame([], $audit->old_values);
        $this->assertSame([], $audit->new_values);
        $this->assertStringNotContainsString('N3w-Password#2026', json_encode($audit->toArray(), JSON_THROW_ON_ERROR));

        Mail::assertSent(
            PasswordChangedMailable::class,
            fn (PasswordChangedMailable $mail): bool => $mail->hasTo($user->email),
        );

        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $user->getKey(),
            'recipient_email' => $user->email,
            'notification_type' => 'password_changed',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $user->getKey(),
            'type' => 'password_changed',
        ]);
    }

    public function test_change_own_password_rejects_wrong_current_password_and_policy_failure(): void
    {
        Mail::fake();

        $user = User::factory()->create(['password' => 'Old-Password#1']);
        $action = app(ChangeOwnPasswordAction::class);

        try {
            $action->execute($user, 'Wrong-Password#1', 'N3w-Password#2026', 'session-id');
            $this->fail('Expected the wrong current password to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('current_password', $exception->errors());
        }

        try {
            $action->execute($user, 'Old-Password#1', 'short', 'session-id');
            $this->fail('Expected the password policy to reject the weak password.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('password', $exception->errors());
        }

        $this->assertTrue(Hash::check('Old-Password#1', $user->refresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('notification_deliveries', 0);
        $this->assertDatabaseCount('user_notifications', 0);
        Mail::assertNothingSent();
    }

    public function test_change_own_password_transport_failure_never_rolls_back(): void
    {
        $user = User::factory()->create(['password' => 'Old-Password#1']);

        $this->insertSession('current-session-id', $user);
        $this->insertSession('other-session-id', $user);

        Mail::shouldReceive('to')
            ->once()
            ->andThrow(new RuntimeException('Mail transport is unavailable.'));

        app(ChangeOwnPasswordAction::class)->execute(
            $user,
            'Old-Password#1',
            'N3w-Password#2026',
            'current-session-id',
        );

        $this->assertTrue(Hash::check('N3w-Password#2026', $user->refresh()->password));
        $this->assertDatabaseHas(config('session.table'), ['id' => 'current-session-id']);
        $this->assertDatabaseMissing(config('session.table'), ['id' => 'other-session-id']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.password.changed']);
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $user->getKey(),
            'notification_type' => 'password_changed',
            'status' => NotificationDelivery::STATUS_FAILED,
            'failure_code' => 'delivery_failed',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $user->getKey(),
            'type' => 'password_changed',
        ]);
    }

    private function insertSession(string $id, User $user): void
    {
        DB::table(config('session.table'))->insert([
            'id' => $id,
            'user_id' => $user->getKey(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
    }

    private function assertAuthorizationDenied(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected an AuthorizationException.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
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

        $system = System::query()->where('system_code', 'UAC')->firstOrFail();
        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $levelId,
            'assigned_by' => $user->getKey(),
        ]);

        return $user;
    }
}
