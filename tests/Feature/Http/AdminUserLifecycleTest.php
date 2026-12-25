<?php

namespace Tests\Feature\Http;

use App\Actions\ForceUserPasswordResetAction;
use App\Actions\SetUserPasswordAction;
use App\Mail\EmailChangeCancelledMailable;
use App\Mail\PasswordResetMailable;
use App\Models\AuditLog;
use App\Models\NotificationDelivery;
use App\Models\PasswordResetRequest;
use App\Models\System;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserEmailAddress;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use App\Services\Settings\EmailVerificationLimitSettings;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class AdminUserLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private int $levelSequence = 3000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_admin_set_password_requires_current_password_policy_and_active_target(): void
    {
        $actor = $this->makeUser(
            ['UserPasswords.php' => Allow::EDIT->value],
            ['password' => 'Actor#Password1'],
        );
        $target = User::factory()->create(['password' => 'Original#Password1']);
        $invited = User::factory()->create([
            'account_status' => 'invited',
            'email_verified_at' => null,
            'password' => 'Invited#Password1',
        ]);

        $this->actingAs($actor)
            ->from(route('edit.users', $target))
            ->post(route('update.UserPasswords.php', $target), [
                'intent' => 'set',
                'current_password' => 'Wrong#Password1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHasErrors(['current_password']);

        $this->assertTrue(Hash::check('Original#Password1', $target->refresh()->password));

        $this->actingAs($actor)
            ->from(route('edit.users', $target))
            ->post(route('update.UserPasswords.php', $target), [
                'intent' => 'set',
                'current_password' => 'Actor#Password1',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHasErrors(['password']);

        $this->assertTrue(Hash::check('Original#Password1', $target->refresh()->password));

        $this->actingAs($actor)
            ->from(route('edit.users', $invited))
            ->post(route('update.UserPasswords.php', $invited), [
                'intent' => 'set',
                'current_password' => 'Actor#Password1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertRedirect(route('edit.users', $invited))
            ->assertSessionHasErrors(['user']);

        $this->assertTrue(Hash::check('Invited#Password1', $invited->refresh()->password));
    }

    public function test_admin_set_password_updates_hash_and_audits_without_password_changed_notice(): void
    {
        Mail::fake();

        $actor = $this->makeUser(
            ['UserPasswords.php' => Allow::EDIT->value],
            ['password' => 'Actor#Password1'],
        );
        $target = User::factory()->create(['password' => 'Original#Password1']);

        $this->actingAs($actor)
            ->post(route('update.UserPasswords.php', $target), [
                'intent' => 'set',
                'current_password' => 'Actor#Password1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHas('status', 'The password was updated. The user must sign in with the new password.');

        $this->assertTrue(Hash::check('N3w-Password#2026', $target->refresh()->password));

        $audit = AuditLog::query()->where('action', 'user.password.set')->sole();
        $this->assertSame($actor->getKey(), $audit->user_id);
        $this->assertSame($target->getKey(), $audit->subject_id);

        $this->assertDatabaseMissing('notification_deliveries', [
            'notification_type' => 'password_changed',
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'notification_type' => 'password_changed',
        ]);
    }

    public function test_admin_set_password_ends_the_targets_signed_in_session(): void
    {
        $actor = $this->makeUser(
            ['UserPasswords.php' => Allow::EDIT->value],
            ['password' => 'Actor#Password1'],
        );
        $target = $this->makeUser(
            ['Home.php' => Allow::VIEW->value],
            ['password' => 'Original#Password1'],
        );

        $this->login($target, 'Original#Password1');

        app(SetUserPasswordAction::class)->execute(
            $actor,
            $target,
            'Actor#Password1',
            'N3w-Password#2026',
        );

        $this->get(route('view.Home.php'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Your session has ended. Please sign in again.');
        $this->assertGuest();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $target->email,
                'password' => 'Original#Password1',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => $target->email,
            'password' => 'N3w-Password#2026',
        ])->assertRedirect(route('view.Home.php'));
        $this->assertAuthenticatedAs($target);
    }

    public function test_admin_force_reset_sets_flag_audits_revokes_sessions_emails_and_honours_cooldown(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserPasswords.php' => Allow::EDIT->value]);
        $target = User::factory()->create(['password' => 'Original#Password1']);

        $this->actingAs($actor)
            ->from(route('edit.users', $target))
            ->post(route('update.UserPasswords.php', $target), [
                'intent' => 'force_reset',
                'confirmed' => '1',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHas('status', 'A password reset link was emailed to the user. Their sessions were ended and sign-in is blocked until the reset is completed.');

        $target->refresh();
        $this->assertTrue((bool) $target->password_reset_required);
        $this->assertTrue(Hash::check('Original#Password1', $target->password));
        Mail::assertQueued(PasswordResetMailable::class);
        $this->assertSame(1, $this->workQueuedMailables(PasswordResetMailable::class));
        $this->assertDatabaseHas('password_reset_requests', [
            'user_id' => $target->getKey(),
            'state' => PasswordResetRequest::STATE_ISSUED,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.password.reset_forced',
            'user_id' => $actor->getKey(),
            'subject_id' => $target->getKey(),
        ]);
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $target->getKey(),
            'notification_type' => 'forced_password_reset',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
        Mail::assertQueued(PasswordResetMailable::class);

        $this->actingAs($actor)
            ->from(route('edit.users', $target))
            ->post(route('update.UserPasswords.php', $target), [
                'intent' => 'force_reset',
                'confirmed' => '1',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHasErrors(['force_reset']);

        $this->assertSame(1, PasswordResetRequest::query()->where('user_id', $target->getKey())->count());
    }

    public function test_admin_force_reset_ends_targets_signed_in_session_and_blocks_sign_in(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserPasswords.php' => Allow::EDIT->value]);
        $target = $this->makeUser(
            ['Home.php' => Allow::VIEW->value],
            ['password' => 'Original#Password1'],
        );

        $this->login($target, 'Original#Password1');

        app(ForceUserPasswordResetAction::class)->execute($actor, $target);

        $this->get(route('view.Home.php'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Your session has ended. Please sign in again.');
        $this->assertGuest();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $target->email,
                'password' => 'Original#Password1',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $message = (string) session('errors')->first('email');
        $this->assertStringContainsString('must be reset before signing in', $message);
        $this->assertGuest();
    }

    public function test_self_target_password_and_email_change_endpoints_are_forbidden_with_no_change(): void
    {
        Mail::fake();

        $actor = $this->makeUser(
            [
                'UserPasswords.php' => Allow::EDIT->value,
                'UserEmailChange.php' => Allow::EDIT->value,
            ],
            ['password' => 'Self#Password1'],
        );
        $pending = UserEmailAddress::query()->create([
            'user_id' => $actor->getKey(),
            'email' => 'self.pending@example.net',
            'status' => UserEmailAddress::STATUS_PENDING,
            'verified_at' => null,
        ]);

        $this->actingAs($actor)
            ->post(route('update.UserPasswords.php', $actor), [
                'intent' => 'set',
                'current_password' => 'Self#Password1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertForbidden();

        $this->assertTrue(Hash::check('Self#Password1', $actor->refresh()->password));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.password.set']);

        $this->actingAs($actor)
            ->post(route('update.UserPasswords.php', $actor), [
                'intent' => 'force_reset',
                'confirmed' => '1',
            ])
            ->assertForbidden();

        $this->assertFalse((bool) $actor->refresh()->password_reset_required);
        $this->assertDatabaseCount('password_reset_requests', 0);

        $this->actingAs($actor)
            ->post(route('update.UserEmailChange.php', $actor), [
                'reason' => 'Self cancel attempt.',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('user_email_addresses', [
            'id' => $pending->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        Mail::assertNothingOutgoing();
    }

    public function test_non_admin_cannot_target_administrator_but_can_target_ordinary_user(): void
    {
        Mail::fake();

        $actor = $this->makeUser(
            [
                'UserPasswords.php' => Allow::EDIT->value,
                'UserEmailChange.php' => Allow::EDIT->value,
            ],
            ['password' => 'Actor#Password1'],
        );
        $adminTarget = $this->makeAdmin(['password' => 'Admin#Password1']);
        $ordinary = User::factory()->create(['password' => 'Ordinary#Password1']);

        $adminPending = UserEmailAddress::query()->create([
            'user_id' => $adminTarget->getKey(),
            'email' => 'admin.pending@example.net',
            'status' => UserEmailAddress::STATUS_PENDING,
            'verified_at' => null,
        ]);

        $this->actingAs($actor)
            ->post(route('update.UserPasswords.php', $adminTarget), [
                'intent' => 'set',
                'current_password' => 'Actor#Password1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertForbidden();

        $this->actingAs($actor)
            ->post(route('update.UserPasswords.php', $adminTarget), [
                'intent' => 'force_reset',
                'confirmed' => '1',
            ])
            ->assertForbidden();

        $this->actingAs($actor)
            ->post(route('update.UserEmailChange.php', $adminTarget), [
                'reason' => 'Not allowed to cancel admin change.',
            ])
            ->assertForbidden();

        $this->assertTrue(Hash::check('Admin#Password1', $adminTarget->refresh()->password));
        $this->assertFalse((bool) $adminTarget->password_reset_required);
        $this->assertDatabaseHas('user_email_addresses', [
            'id' => $adminPending->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);

        $ordinaryPending = UserEmailAddress::query()->create([
            'user_id' => $ordinary->getKey(),
            'email' => 'ordinary.pending@example.net',
            'status' => UserEmailAddress::STATUS_PENDING,
            'verified_at' => null,
        ]);

        $this->actingAs($actor)
            ->post(route('update.UserPasswords.php', $ordinary), [
                'intent' => 'set',
                'current_password' => 'Actor#Password1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertRedirect(route('edit.users', $ordinary))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('N3w-Password#2026', $ordinary->refresh()->password));

        $this->actingAs($actor)
            ->post(route('update.UserEmailChange.php', $ordinary), [
                'reason' => 'Security concern.',
            ])
            ->assertRedirect(route('edit.users', $ordinary))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('user_email_addresses', ['id' => $ordinaryPending->getKey()]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.email.change_cancelled_by_admin',
            'user_id' => $actor->getKey(),
            'subject_id' => $ordinary->getKey(),
        ]);
    }

    public function test_administrator_can_target_another_administrator(): void
    {
        Mail::fake();

        $actor = $this->makeAdmin(['password' => 'AdminActor#Password1']);
        $target = $this->makeAdmin(['password' => 'AdminTarget#Password1']);

        $pending = UserEmailAddress::query()->create([
            'user_id' => $target->getKey(),
            'email' => 'second.admin.pending@example.net',
            'status' => UserEmailAddress::STATUS_PENDING,
            'verified_at' => null,
        ]);

        $this->actingAs($actor)
            ->post(route('update.UserPasswords.php', $target), [
                'intent' => 'set',
                'current_password' => 'AdminActor#Password1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('N3w-Password#2026', $target->refresh()->password));

        $this->actingAs($actor)
            ->post(route('update.UserPasswords.php', $target), [
                'intent' => 'force_reset',
                'confirmed' => '1',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHas('status');

        $this->assertTrue((bool) $target->refresh()->password_reset_required);

        $this->actingAs($actor)
            ->post(route('update.UserEmailChange.php', $target), [
                'reason' => 'Administrator review.',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('user_email_addresses', ['id' => $pending->getKey()]);
    }

    public function test_cancel_pending_email_change_requires_reason_notifies_current_address_and_audits(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserEmailChange.php' => Allow::EDIT->value]);
        $target = User::factory()->create(['email' => 'current.address@example.net']);

        $pending = UserEmailAddress::query()->create([
            'user_id' => $target->getKey(),
            'email' => 'new.address@example.net',
            'status' => UserEmailAddress::STATUS_PENDING,
            'verified_at' => null,
        ]);

        $this->actingAs($actor)
            ->from(route('edit.users', $target))
            ->post(route('update.UserEmailChange.php', $target), [
                'reason' => '',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHasErrors(['reason']);

        $this->assertDatabaseHas('user_email_addresses', [
            'id' => $pending->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);

        $this->actingAs($actor)
            ->post(route('update.UserEmailChange.php', $target), [
                'reason' => 'Security concern.',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHas('status', 'The pending email change was cancelled and the user was notified at their current verified address.');

        $this->assertDatabaseMissing('user_email_addresses', ['id' => $pending->getKey()]);
        $this->assertSame('current.address@example.net', $target->refresh()->email);

        $audit = AuditLog::query()->where('action', 'user.email.change_cancelled_by_admin')->sole();
        $this->assertSame($actor->getKey(), $audit->user_id);
        $this->assertSame($target->getKey(), $audit->subject_id);
        $this->assertSame('Security concern.', $audit->description);
        $this->assertSame(['cancelled_email' => 'new.address@example.net'], $audit->new_values);

        Mail::assertQueued(
            EmailChangeCancelledMailable::class,
            fn (EmailChangeCancelledMailable $mail): bool => $mail->hasTo('current.address@example.net'),
        );
        $this->assertSame(1, $this->workQueuedMailables(EmailChangeCancelledMailable::class));
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $target->getKey(),
            'recipient_email' => 'current.address@example.net',
            'notification_type' => 'email_change_cancelled',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
    }

    public function test_cancel_email_change_mail_failure_keeps_cancellation_and_records_failed_delivery(): void
    {
        Mail::fake();

        $actor = $this->makeUser(['UserEmailChange.php' => Allow::EDIT->value]);
        $target = User::factory()->create(['email' => 'failure.current@example.net']);

        $pending = UserEmailAddress::query()->create([
            'user_id' => $target->getKey(),
            'email' => 'failure.pending@example.net',
            'status' => UserEmailAddress::STATUS_PENDING,
            'verified_at' => null,
        ]);

        $this->actingAs($actor)
            ->post(route('update.UserEmailChange.php', $target), [
                'reason' => 'Suspicious request.',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHas('status');

        Mail::assertQueued(EmailChangeCancelledMailable::class);
        $this->assertSame(1, $this->failQueuedMailables(
            EmailChangeCancelledMailable::class,
            new RuntimeException('Mail transport is unavailable.'),
        ));

        $this->assertDatabaseMissing('user_email_addresses', ['id' => $pending->getKey()]);
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $target->getKey(),
            'recipient_email' => 'failure.current@example.net',
            'notification_type' => 'email_change_cancelled',
            'status' => NotificationDelivery::STATUS_FAILED,
        ]);
    }

    public function test_route_permission_middleware_denies_missing_table_bits(): void
    {
        Mail::fake();

        $viewer = $this->makeUser(['Home.php' => Allow::VIEW->value]);
        $target = User::factory()->create(['password' => 'Original#Password1']);

        $pending = UserEmailAddress::query()->create([
            'user_id' => $target->getKey(),
            'email' => 'middleware.pending@example.net',
            'status' => UserEmailAddress::STATUS_PENDING,
            'verified_at' => null,
        ]);

        $this->actingAs($viewer)
            ->post(route('update.UserPasswords.php', $target), [
                'intent' => 'set',
                'current_password' => 'anything',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error');

        $this->actingAs($viewer)
            ->post(route('update.UserEmailChange.php', $target), [
                'reason' => 'Not allowed.',
            ])
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error');

        $this->assertTrue(Hash::check('Original#Password1', $target->refresh()->password));
        $this->assertDatabaseHas('user_email_addresses', [
            'id' => $pending->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        Mail::assertNothingOutgoing();
    }

    public function test_edit_screen_shows_admin_password_and_email_change_controls_when_enabled(): void
    {
        $this->enableEmailVerification();

        $admin = $this->makeAdmin();
        $target = User::factory()->create(['name' => 'Managed User']);

        UserEmailAddress::query()->create([
            'user_id' => $target->getKey(),
            'email' => 'pending.visible@example.net',
            'status' => UserEmailAddress::STATUS_PENDING,
            'verified_at' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('edit.users', $target))
            ->assertOk()
            ->assertSee(route('update.UserPasswords.php', $target), false)
            ->assertSee(route('update.UserEmailChange.php', $target), false)
            ->assertSee('name="current_password"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('value="set"', false)
            ->assertSee('value="force_reset"', false)
            ->assertSee('name="confirmed"', false)
            ->assertSee('name="reason"', false)
            ->assertSee('pending.visible@example.net')
            ->assertDontSee('name="email"', false);
    }

    private function enableEmailVerification(): void
    {
        config(['uac.email_verification.enabled' => true]);
        SystemSetting::query()->updateOrCreate(
            ['setting_key' => EmailVerificationLimitSettings::KEY_ENABLED],
            ['setting_value' => '1'],
        );
    }

    private function login(User $user, string $password): void
    {
        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('view.Home.php'));

        $cookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($cookie);

        $this->withCookie(config('session.cookie'), $cookie->getValue());
    }

    private function makeAdmin(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $this->assignLevel($user, UserLevel::ADMIN_ID);

        return $user;
    }

    /**
     * @param  array<string, int>  $permissions
     * @param  array<string, mixed>  $attributes
     */
    private function makeUser(array $permissions, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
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

        $this->assignLevel($user, $levelId);

        return $user;
    }

    private function assignLevel(User $user, int $levelId): void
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
