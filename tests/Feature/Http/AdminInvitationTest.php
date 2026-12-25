<?php

namespace Tests\Feature\Http;

use App\Actions\IssueUserInvitationAction;
use App\Mail\DirectAccountSetupMailable;
use App\Mail\InvitationLinkMailable;
use App\Mail\PasswordChangedMailable;
use App\Models\AuditLog;
use App\Models\InvitationLinkRequest;
use App\Models\NotificationDelivery;
use App\Models\System;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserInvitation;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use App\Services\Settings\EmailVerificationLimitSettings;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminInvitationTest extends TestCase
{
    use RefreshDatabase;

    private int $levelSequence = 2000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_enabled_create_issues_invitation_with_default_level_and_hides_credentials(): void
    {
        $this->enableEmailVerification();
        Mail::fake();

        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)
            ->post(route('create.users'), [
                'name' => '  New Member  ',
                'email' => '  New.Member@Example.NET ',
                'method' => UserInvitation::METHOD_INVITATION_LINK,
            ]);

        $response->assertRedirect(route('list.users'))
            ->assertSessionHas('status', 'Account offer issued. The credentials were emailed to new.member@example.net.');

        $user = User::query()->where('email', 'new.member@example.net')->sole();
        $this->assertSame('New Member', $user->name);
        $this->assertSame('invited', $user->account_status);
        $this->assertNull($user->email_verified_at);

        $this->assertSame(
            [UserLevel::DEFAULT_ID],
            UserLevelAssignment::query()->where('user_id', $user->getKey())->pluck('user_level_id')->all(),
        );

        $invitation = UserInvitation::query()->where('user_id', $user->getKey())->sole();
        $this->assertSame('new.member@example.net', $invitation->invited_email);
        $this->assertSame(UserInvitation::METHOD_INVITATION_LINK, $invitation->method);
        $this->assertSame(UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY, $invitation->acceptance_flow);
        $this->assertSame(1, $invitation->credential_generation);

        $mailable = Mail::queued(InvitationLinkMailable::class)->sole();
        $this->assertTrue($mailable->hasTo('new.member@example.net'));
        $this->assertNotNull($mailable->recoveryCode);

        $this->assertSame(1, $this->workQueuedMailables(InvitationLinkMailable::class));

        $rawToken = basename((string) parse_url($mailable->acceptUrl, PHP_URL_PATH));
        $rawRecoveryCode = (string) $mailable->recoveryCode;

        $this->assertNotSame('', $rawToken);
        $this->assertStringNotContainsString($rawToken, $response->getContent());
        $this->assertStringNotContainsString($rawRecoveryCode, $response->getContent());
        $this->assertDatabaseMissing('invitation_link_requests', ['token_hash' => $rawToken]);
        $this->assertDatabaseMissing('user_invitations', ['recovery_code_hash' => $rawRecoveryCode]);

        $auditPayload = AuditLog::query()->get()->toJson();
        $this->assertStringNotContainsString($rawToken, $auditPayload);
        $this->assertStringNotContainsString($rawRecoveryCode, $auditPayload);

        $deliveryPayload = NotificationDelivery::query()->get()->toJson();
        $this->assertStringNotContainsString($rawToken, $deliveryPayload);
        $this->assertStringNotContainsString($rawRecoveryCode, $deliveryPayload);

        $this->assertDatabaseHas('notification_deliveries', [
            'recipient_email' => 'new.member@example.net',
            'notification_type' => 'invitation_link',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
    }

    public function test_enabled_create_direct_account_setup_sends_direct_setup_email(): void
    {
        $this->enableEmailVerification();
        Mail::fake();

        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('create.users'), [
                'email' => 'direct.member@example.net',
                'method' => UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP,
            ])
            ->assertRedirect(route('list.users'))
            ->assertSessionHas('status');

        $invitation = UserInvitation::query()
            ->where('invited_email', 'direct.member@example.net')
            ->sole();

        $this->assertSame(UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP, $invitation->method);
        $this->assertNull($invitation->user->name);

        Mail::assertQueued(
            DirectAccountSetupMailable::class,
            fn (DirectAccountSetupMailable $mail): bool => $mail->hasTo('direct.member@example.net'),
        );
        Mail::assertNotQueued(InvitationLinkMailable::class);

        $this->assertSame(1, $this->workQueuedMailables(DirectAccountSetupMailable::class));

        $this->assertDatabaseHas('notification_deliveries', [
            'recipient_email' => 'direct.member@example.net',
            'notification_type' => 'direct_account_setup',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
    }

    public function test_enabled_create_validates_required_fields_method_and_acceptance_flow(): void
    {
        $this->enableEmailVerification();
        Mail::fake();

        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->from(route('add.users'))
            ->post(route('create.users'), [
                'name' => str_repeat('a', 256),
                'email' => 'not-an-email',
                'method' => 'carrier_pigeon',
                'acceptance_flow' => 'anything',
            ])
            ->assertRedirect(route('add.users'))
            ->assertSessionHasErrors(['name', 'email', 'method', 'acceptance_flow']);

        $this->assertDatabaseCount('user_invitations', 0);

        $this->actingAs($admin)
            ->from(route('add.users'))
            ->post(route('create.users'), [
                'email' => 'missing.method@example.net',
            ])
            ->assertRedirect(route('add.users'))
            ->assertSessionHasErrors(['method']);

        $this->assertDatabaseMissing('users', ['email' => 'missing.method@example.net']);
    }

    public function test_enabled_create_rejects_duplicate_email_with_validation_error(): void
    {
        $this->enableEmailVerification();
        Mail::fake();

        $admin = $this->makeAdmin();
        User::factory()->create(['email' => 'taken@example.net']);

        $this->actingAs($admin)
            ->from(route('add.users'))
            ->post(route('create.users'), [
                'email' => 'taken@example.net',
                'method' => UserInvitation::METHOD_INVITATION_LINK,
            ])
            ->assertRedirect(route('add.users'))
            ->assertSessionHasErrors(['email']);

        $this->assertDatabaseCount('user_invitations', 0);
        Mail::assertNothingOutgoing();
    }

    public function test_enabled_update_only_updates_name_ignores_extra_fields_and_audits_changes(): void
    {
        $this->enableEmailVerification();
        Mail::fake();

        $admin = $this->makeAdmin();
        $target = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'target@example.net',
            'password' => Hash::make('Original#Password1'),
        ]);

        $this->actingAs($admin)
            ->put(route('update.users', $target), [
                'name' => '  Updated Name  ',
                'email' => 'ignored@example.net',
                'password' => 'Injected#Password1',
                'password_confirmation' => 'Injected#Password1',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHas('status', 'User updated.');

        $target->refresh();
        $this->assertSame('Updated Name', $target->name);
        $this->assertSame('target@example.net', $target->email);
        $this->assertTrue(Hash::check('Original#Password1', $target->password));

        $audit = AuditLog::query()->where('action', 'user.profile_updated')->sole();
        $this->assertSame($admin->getKey(), $audit->user_id);
        $this->assertSame($target->getKey(), $audit->subject_id);
        $this->assertSame(['name' => 'Old Name'], $audit->old_values);
        $this->assertSame(['name' => 'Updated Name'], $audit->new_values);
        $this->assertStringNotContainsString(
            'Injected#Password1',
            json_encode($audit->toArray(), JSON_THROW_ON_ERROR),
        );

        $this->actingAs($admin)
            ->put(route('update.users', $target), ['name' => 'Updated Name'])
            ->assertRedirect(route('edit.users', $target));

        $this->assertSame(1, AuditLog::query()->where('action', 'user.profile_updated')->count());
        $this->assertSame(0, NotificationDelivery::query()->where('notification_type', 'password_changed')->count());
    }

    public function test_enabled_update_rejects_self_edit_with_forbidden_message(): void
    {
        $this->enableEmailVerification();

        $actor = $this->makeUser(['users' => Allow::EDIT->value, 'Home.php' => Allow::VIEW->value], [
            'name' => 'Self Name',
        ]);

        $this->actingAs($actor)
            ->put(route('update.users', $actor), ['name' => 'Changed Self'])
            ->assertForbidden()
            ->assertSeeText('Use your profile page to edit your own details.');

        $this->assertSame('Self Name', $actor->refresh()->name);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.profile_updated']);
    }

    public function test_enabled_update_non_admin_cannot_edit_administrator_but_can_edit_ordinary_user(): void
    {
        $this->enableEmailVerification();

        $actor = $this->makeUser(['users' => Allow::EDIT->value, 'Home.php' => Allow::VIEW->value]);
        $adminTarget = $this->makeAdmin(['name' => 'Protected Admin']);
        $ordinary = User::factory()->create(['name' => 'Ordinary User']);

        $this->actingAs($actor)
            ->put(route('update.users', $adminTarget), ['name' => 'Hijacked'])
            ->assertForbidden();

        $this->assertSame('Protected Admin', $adminTarget->refresh()->name);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.profile_updated']);

        $this->actingAs($actor)
            ->put(route('update.users', $ordinary), ['name' => 'Managed User'])
            ->assertRedirect(route('edit.users', $ordinary))
            ->assertSessionHas('status', 'User updated.');

        $this->assertSame('Managed User', $ordinary->refresh()->name);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.profile_updated',
            'user_id' => $actor->getKey(),
            'subject_id' => $ordinary->getKey(),
        ]);
    }

    public function test_resend_and_cancel_require_permission_middleware(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();
        $invited = $this->issueInvitation($admin, 'permission.target@example.net');

        $viewer = $this->makeUser(['Home.php' => Allow::VIEW->value]);

        $this->actingAs($viewer)
            ->from(route('list.users'))
            ->post(route('add.UserInvitations.php', $invited['invitation']))
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error');

        $this->actingAs($viewer)
            ->from(route('list.users'))
            ->post(route('delete.UserInvitations.php', $invited['invitation']), [
                'cancelled_reason' => 'Not allowed.',
            ])
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error');

        $invitation = $invited['invitation']->refresh();
        $this->assertSame(1, $invitation->credential_generation);
        $this->assertNull($invitation->revoked_at);
        Mail::assertNothingOutgoing();
    }

    public function test_permitted_admin_resends_invitation_rotates_credentials_and_delivers(): void
    {
        $this->enableEmailVerification();
        Mail::fake();

        $admin = $this->makeAdmin();
        $issued = $this->issueInvitation($admin, 'rotate.me@example.net');

        $this->travel(2)->minutes();

        $this->actingAs($admin)
            ->from(route('list.users'))
            ->post(route('add.UserInvitations.php', $issued['invitation']))
            ->assertRedirect(route('list.users'))
            ->assertSessionHas('status', 'A fresh invitation link was sent to the recipient.');

        Mail::assertQueued(
            InvitationLinkMailable::class,
            fn (InvitationLinkMailable $mail): bool => $mail->hasTo('rotate.me@example.net')
                && $mail->recoveryCode === null,
        );

        $this->assertSame(1, $this->workQueuedMailables(InvitationLinkMailable::class));

        $invitation = $issued['invitation']->refresh();
        $this->assertSame(2, $invitation->credential_generation);
        $this->assertSame(2, $invitation->sent_count);

        $newLink = $invitation->linkRequests()
            ->where('credential_generation', 2)
            ->sole();
        $this->assertNotNull($newLink->delivery_id);

        $this->assertDatabaseHas('notification_deliveries', [
            'id' => $newLink->delivery_id,
            'recipient_email' => 'rotate.me@example.net',
            'notification_type' => 'invitation_link',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
    }

    public function test_permitted_admin_resends_direct_account_setup_with_direct_setup_email(): void
    {
        $this->enableEmailVerification();
        Mail::fake();

        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('create.users'), [
                'email' => 'direct.resend@example.net',
                'method' => UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP,
            ])
            ->assertRedirect(route('list.users'));

        $invitation = UserInvitation::query()
            ->where('invited_email', 'direct.resend@example.net')
            ->sole();

        $this->travel(2)->minutes();

        $this->actingAs($admin)
            ->from(route('edit.users', $invitation->user))
            ->post(route('add.UserInvitations.php', $invitation))
            ->assertRedirect(route('edit.users', $invitation->user))
            ->assertSessionHas('status', 'A fresh invitation link was sent to the recipient.');

        Mail::assertQueued(
            DirectAccountSetupMailable::class,
            fn (DirectAccountSetupMailable $mail): bool => $mail->hasTo('direct.resend@example.net'),
        );

        $this->assertSame(2, $this->workQueuedMailables(DirectAccountSetupMailable::class));

        $this->assertDatabaseHas('notification_deliveries', [
            'recipient_email' => 'direct.resend@example.net',
            'notification_type' => 'direct_account_setup',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
    }

    public function test_resend_rate_limit_returns_validation_error_without_rotating(): void
    {
        $this->enableEmailVerification();
        Mail::fake();

        $admin = $this->makeAdmin();
        $issued = $this->issueInvitation($admin, 'cooldown@example.net');

        $this->actingAs($admin)
            ->from(route('list.users'))
            ->post(route('add.UserInvitations.php', $issued['invitation']))
            ->assertRedirect(route('list.users'))
            ->assertSessionHasErrors(['invitation']);

        $invitation = $issued['invitation']->refresh();
        $this->assertSame(1, $invitation->credential_generation);
        $this->assertSame(1, $invitation->sent_count);
    }

    public function test_permitted_admin_cancels_pending_invitation_and_requires_reason(): void
    {
        $this->enableEmailVerification();
        Mail::fake();

        $admin = $this->makeAdmin();
        $issued = $this->issueInvitation($admin, 'cancel.me@example.net');

        $this->actingAs($admin)
            ->from(route('edit.users', $issued['invitation']->user))
            ->post(route('delete.UserInvitations.php', $issued['invitation']), [
                'cancelled_reason' => '',
            ])
            ->assertRedirect(route('edit.users', $issued['invitation']->user))
            ->assertSessionHasErrors(['cancelled_reason']);

        $this->assertNull($issued['invitation']->refresh()->revoked_at);

        $this->actingAs($admin)
            ->from(route('edit.users', $issued['invitation']->user))
            ->post(route('delete.UserInvitations.php', $issued['invitation']), [
                'cancelled_reason' => 'Requested by the team lead.',
            ])
            ->assertRedirect(route('edit.users', $issued['invitation']->user))
            ->assertSessionHas('status', 'The invitation was cancelled.');

        $invitation = $issued['invitation']->refresh();
        $this->assertNotNull($invitation->revoked_at);
        $this->assertSame('Requested by the team lead.', $invitation->cancelled_reason);
        $this->assertSame($admin->getKey(), $invitation->cancelled_by);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'invitation.cancelled',
            'user_id' => $admin->getKey(),
            'subject_id' => $invitation->user_id,
        ]);
    }

    public function test_index_shows_account_status_and_derived_invitation_state_when_enabled(): void
    {
        $this->enableEmailVerification();
        Mail::fake();

        $admin = $this->makeAdmin();

        $pending = $this->issueInvitation($admin, 'pending.user@example.net');
        $expired = $this->issueInvitation($admin, 'expired.user@example.net');
        $expired['invitation']->forceFill(['expires_at' => now()->subMinute()])->save();
        $cancelled = $this->issueInvitation($admin, 'cancelled.user@example.net');
        $cancelled['invitation']->forceFill(['revoked_at' => now()])->save();
        $accepted = $this->issueInvitation($admin, 'accepted.user@example.net');
        $accepted['invitation']->forceFill(['accepted_at' => now()])->save();

        $active = User::factory()->create(['name' => null, 'email' => 'nameless.active@example.net']);

        $response = $this->actingAs($admin)
            ->get(route('list.users'))
            ->assertOk();

        $response->assertSee('pending.user@example.net')
            ->assertSee('expired.user@example.net')
            ->assertSee('cancelled.user@example.net')
            ->assertSee('accepted.user@example.net')
            ->assertSee('nameless.active@example.net')
            ->assertSee('invited')
            ->assertSee('active')
            ->assertSee('pending')
            ->assertSee('expired')
            ->assertSee('cancelled')
            ->assertSee('accepted')
            ->assertSee('nameless');

        $this->assertTrue($pending['invitation']->user->account_status === 'invited');
        $this->assertSame('active', $active->account_status);
    }

    public function test_edit_screen_shows_invitation_controls_when_enabled_and_legacy_fields_when_disabled(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();
        $issued = $this->issueInvitation($admin, 'edit.screen@example.net');

        $this->enableEmailVerification();

        $this->actingAs($admin)
            ->get(route('edit.users', $issued['invitation']->user))
            ->assertOk()
            ->assertSee(route('add.UserInvitations.php', $issued['invitation']), false)
            ->assertSee(route('delete.UserInvitations.php', $issued['invitation']), false)
            ->assertSee('invitation')
            ->assertDontSee('name="email"', false);

        config(['uac.email_verification.enabled' => false]);

        $this->actingAs($admin)
            ->get(route('edit.users', $issued['invitation']->user))
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee(route('add.UserInvitations.php', $issued['invitation']), false);
    }

    public function test_disabled_create_keeps_legacy_password_flow_and_syncs_current_registry(): void
    {
        config(['uac.email_verification.enabled' => false]);
        Mail::fake();

        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('create.users'), [
                'name' => 'Legacy User',
                'email' => 'legacy.created@example.net',
                'password' => 'Legacy#Password1',
                'password_confirmation' => 'Legacy#Password1',
            ])
            ->assertRedirect(route('list.users'))
            ->assertSessionHas('status', 'User created.');

        $user = User::query()->where('email', 'legacy.created@example.net')->sole();
        $this->assertSame('active', $user->account_status);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Legacy#Password1', $user->password));
        $this->assertSame(
            [UserLevel::DEFAULT_ID],
            UserLevelAssignment::query()->where('user_id', $user->getKey())->pluck('user_level_id')->all(),
        );
        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => 'legacy.created@example.net',
            'status' => 'current',
        ]);
        $this->assertNotNull(
            $user->emailAddresses()->where('email', 'legacy.created@example.net')->sole()->verified_at,
        );
        $this->assertDatabaseCount('user_invitations', 0);
    }

    public function test_legacy_update_syncs_email_registry_and_verified_state(): void
    {
        config(['uac.email_verification.enabled' => false]);
        Mail::fake();

        $admin = $this->makeAdmin();
        $target = User::factory()->create([
            'name' => 'Registry Target',
            'email' => 'before.sync@example.net',
            'email_verified_at' => null,
        ]);

        $this->actingAs($admin)
            ->put(route('update.users', $target), [
                'name' => 'Registry Target',
                'email' => 'after.sync@example.net',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('edit.users', $target))
            ->assertSessionHas('status', 'User updated.');

        $target->refresh();
        $this->assertSame('after.sync@example.net', $target->email);
        $this->assertNotNull($target->email_verified_at);
        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $target->getKey(),
            'email' => 'after.sync@example.net',
            'status' => 'current',
        ]);
        $this->assertDatabaseMissing('user_email_addresses', [
            'user_id' => $target->getKey(),
            'email' => 'after.sync@example.net',
            'status' => 'previous',
        ]);
        $this->assertDatabaseMissing('user_email_addresses', [
            'user_id' => $target->getKey(),
            'email' => 'before.sync@example.net',
            'status' => 'current',
        ]);
    }

    public function test_legacy_password_update_clears_reset_flag_and_notifies(): void
    {
        config(['uac.email_verification.enabled' => false]);
        Mail::fake();

        $admin = $this->makeAdmin();
        $target = User::factory()->create([
            'email' => 'reset.flag@example.net',
            'password_reset_required' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('update.users', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'password' => 'Cleared#Password1',
                'password_confirmation' => 'Cleared#Password1',
            ])
            ->assertRedirect(route('edit.users', $target));

        $this->assertFalse($target->refresh()->password_reset_required);
        $this->assertTrue(Hash::check('Cleared#Password1', $target->password));
        Mail::assertQueued(PasswordChangedMailable::class);
        $this->assertSame(1, $this->workQueuedMailables(PasswordChangedMailable::class));
        $this->assertDatabaseHas('notification_deliveries', [
            'recipient_email' => 'reset.flag@example.net',
            'notification_type' => 'password_changed',
            'status' => NotificationDelivery::STATUS_DELIVERED,
        ]);
    }

    public function test_legacy_blank_password_update_leaves_reset_flag(): void
    {
        config(['uac.email_verification.enabled' => false]);
        Mail::fake();

        $admin = $this->makeAdmin();
        $target = User::factory()->create([
            'email' => 'keep.flag@example.net',
            'password_reset_required' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('update.users', $target), [
                'name' => 'Renamed Without Password',
                'email' => $target->email,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('edit.users', $target));

        $target->refresh();
        $this->assertSame('Renamed Without Password', $target->name);
        $this->assertTrue($target->password_reset_required);
        $this->assertDatabaseMissing('notification_deliveries', [
            'notification_type' => 'password_changed',
        ]);
    }

    private function enableEmailVerification(): void
    {
        config(['uac.email_verification.enabled' => true]);
        SystemSetting::query()->updateOrCreate(
            ['setting_key' => EmailVerificationLimitSettings::KEY_ENABLED],
            ['setting_value' => '1'],
        );
    }

    /**
     * @return array{invitation: UserInvitation, linkRequest: InvitationLinkRequest, token: string, recoveryCode: string}
     */
    private function issueInvitation(User $actor, string $email): array
    {
        return app(IssueUserInvitationAction::class)->execute(
            $actor,
            $email,
            UserInvitation::METHOD_INVITATION_LINK,
            UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY,
        );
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
