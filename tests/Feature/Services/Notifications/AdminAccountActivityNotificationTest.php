<?php

namespace Tests\Feature\Services\Notifications;

use App\Actions\AcceptInvitationAction;
use App\Actions\CancelUserInvitationAction;
use App\Actions\CompleteAccountActivationAction;
use App\Actions\IssueUserInvitationAction;
use App\Mail\EmailVerificationMailable;
use App\Models\NotificationDelivery;
use App\Models\System;
use App\Models\User;
use App\Models\UserInvitation;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserNotification;
use App\Services\Auth\EmailVerificationException;
use App\Services\Notifications\AdminAccountActivityNotificationService;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminAccountActivityNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_added_notifies_only_the_recorded_adder(): void
    {
        $adder = User::factory()->create();
        $otherAdmin = User::factory()->create();
        $added = User::factory()->create([
            'name' => 'New Person',
            'email' => 'new.person@example.test',
            'account_status' => 'invited',
            'email_verified_at' => null,
            'added_by' => $adder->getKey(),
        ]);

        $this->service()->userAdded($added);

        $notification = UserNotification::query()->sole();

        $this->assertSame($adder->getKey(), $notification->user_id);
        $this->assertNull($notification->sender_id);
        $this->assertSame('admin_user_added', $notification->type);
        $this->assertSame('New user added', $notification->title);
        $this->assertSame(
            'New Person (new.person@example.test) has been added and is pending activation.',
            $notification->body,
        );
        $this->assertSame(route('edit.users', $added), $notification->url);
        $this->assertSame($added->getKey(), $notification->data['target_user_id']);
        $this->assertSame('new.person@example.test', $notification->data['target_email']);
        $this->assertSame(0, UserNotification::query()->where('user_id', $otherAdmin->getKey())->count());
        $this->assertSame(0, NotificationDelivery::query()->count());
    }

    public function test_password_setup_and_account_verification_notify_the_recorded_adder(): void
    {
        $adder = User::factory()->create();
        $added = User::factory()->create([
            'name' => 'Lifecycle Person',
            'email' => 'lifecycle@example.test',
            'added_by' => $adder->getKey(),
        ]);

        $this->service()->passwordSet($added);
        $this->service()->accountVerified($added);

        $notifications = UserNotification::query()
            ->where('user_id', $adder->getKey())
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $notifications);
        $this->assertSame('admin_user_password_set', $notifications[0]->type);
        $this->assertSame('User set up password', $notifications[0]->title);
        $this->assertSame(
            'Lifecycle Person (lifecycle@example.test) has set up their password and is pending email verification.',
            $notifications[0]->body,
        );
        $this->assertSame('admin_user_verified', $notifications[1]->type);
        $this->assertSame('User verified account', $notifications[1]->title);
        $this->assertSame(
            'Lifecycle Person (lifecycle@example.test) has verified their account and is now active.',
            $notifications[1]->body,
        );
    }

    public function test_no_notification_is_recorded_when_added_by_is_missing(): void
    {
        $added = User::factory()->create(['added_by' => null]);

        $this->service()->userAdded($added);
        $this->service()->passwordSet($added);
        $this->service()->accountVerified($added);

        $this->assertSame(0, UserNotification::query()->count());
    }

    public function test_no_notification_is_recorded_when_the_adding_admin_was_deleted(): void
    {
        $adder = User::factory()->create();
        $added = User::factory()->create(['added_by' => $adder->getKey()]);

        $adder->delete();

        $this->assertNull($added->refresh()->added_by);

        $this->service()->userAdded($added);

        $this->assertSame(0, UserNotification::query()->count());
    }

    public function test_invitation_issue_sets_added_by_and_notifies_only_the_adding_admin(): void
    {
        $this->seed(UacFoundationSeeder::class);

        $actor = User::factory()->create();
        $other = User::factory()->create();

        $issued = app(IssueUserInvitationAction::class)->execute(
            $actor,
            'invited@example.test',
            UserInvitation::METHOD_INVITATION_LINK,
            UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY,
            'Invited Person',
        );

        $invited = $issued['invitation']->user;

        $this->assertSame($actor->getKey(), $invited->added_by);

        $notification = UserNotification::query()
            ->where('user_id', $actor->getKey())
            ->sole();

        $this->assertSame('admin_user_added', $notification->type);
        $this->assertSame('New user added', $notification->title);
        $this->assertSame(
            'Invited Person (invited@example.test) has been added and is pending activation.',
            $notification->body,
        );
        $this->assertSame(route('edit.users', $invited), $notification->url);
        $this->assertSame(0, UserNotification::query()->where('user_id', $other->getKey())->count());
    }

    public function test_reissuing_cancelled_invitation_does_not_send_a_second_user_added_notification(): void
    {
        $this->seed(UacFoundationSeeder::class);
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $actor = User::factory()->create();
            $issue = app(IssueUserInvitationAction::class);
            $first = $issue->execute($actor, 'reissue@example.test');

            app(CancelUserInvitationAction::class)->execute($actor, $first['invitation'], 'Invited in error.');

            Carbon::setTestNow('2026-01-01 12:01:05');

            $second = $issue->execute($actor, 'reissue@example.test');

            $this->assertSame($actor->getKey(), $second['invitation']->user->added_by);
            $this->assertSame(
                1,
                UserNotification::query()
                    ->where('user_id', $actor->getKey())
                    ->where('type', 'admin_user_added')
                    ->count(),
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_password_setup_and_verification_notify_only_the_adding_admin_and_failed_attempts_do_not(): void
    {
        $this->seed(UacFoundationSeeder::class);
        Mail::fake();

        $actor = User::factory()->create();
        $other = User::factory()->create();

        $issued = app(IssueUserInvitationAction::class)->execute(
            $actor,
            'lifecycle@example.test',
            UserInvitation::METHOD_INVITATION_LINK,
            UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY,
            'Lifecycle Person',
        );

        app(AcceptInvitationAction::class)->execute($issued['token'], 'Lifecycle-Passphrase-1');

        $token = null;

        Mail::assertQueued(EmailVerificationMailable::class, function (EmailVerificationMailable $mail) use (&$token): bool {
            parse_str((string) parse_url($mail->verificationUrl, PHP_URL_QUERY), $query);
            $token = (string) ($query['token'] ?? '');

            return true;
        });

        $this->assertNotSame('', (string) $token);

        $activate = app(CompleteAccountActivationAction::class);
        $activate->execute((string) $token);

        try {
            $activate->execute((string) $token);
            $this->fail('Replaying a consumed activation token should fail.');
        } catch (EmailVerificationException) {
            // Expected: failed activation must not record another notice.
        }

        $notifications = UserNotification::query()
            ->where('user_id', $actor->getKey())
            ->orderBy('id')
            ->get();

        $this->assertSame(
            ['admin_user_added', 'admin_user_password_set', 'admin_user_verified'],
            $notifications->pluck('type')->all(),
        );
        $this->assertSame(
            'Lifecycle Person (lifecycle@example.test) has set up their password and is pending email verification.',
            $notifications[1]->body,
        );
        $this->assertSame(
            'Lifecycle Person (lifecycle@example.test) has verified their account and is now active.',
            $notifications[2]->body,
        );
        $this->assertSame(0, UserNotification::query()->where('user_id', $other->getKey())->count());
    }

    public function test_legacy_creation_records_added_by_and_notifies_the_creating_admin(): void
    {
        $this->seed(UacFoundationSeeder::class);
        config(['uac.email_verification.enabled' => false]);

        $admin = User::factory()->create();
        $this->assignLevel($admin, UserLevel::ADMIN_ID);

        $this->actingAs($admin)
            ->post(route('create.users'), [
                'name' => 'Legacy Person',
                'email' => 'legacy@example.test',
                'password' => 'secret-password',
                'password_confirmation' => 'secret-password',
            ])
            ->assertRedirect(route('list.users'));

        $created = User::query()->where('email', 'legacy@example.test')->sole();

        $this->assertSame($admin->getKey(), $created->added_by);

        $notification = UserNotification::query()
            ->where('user_id', $admin->getKey())
            ->sole();

        $this->assertSame('admin_user_added', $notification->type);
        $this->assertSame('New user added', $notification->title);
        $this->assertSame('Legacy Person (legacy@example.test) has been added.', $notification->body);
        $this->assertSame(route('edit.users', $created), $notification->url);
        $this->assertSame(
            0,
            NotificationDelivery::query()->where('notification_type', 'admin_user_added')->count(),
        );
    }

    private function assignLevel(User $user, int $levelId): void
    {
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();

        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $levelId,
            'assigned_by' => $user->getKey(),
        ]);
    }

    private function service(): AdminAccountActivityNotificationService
    {
        return $this->app->make(AdminAccountActivityNotificationService::class);
    }
}
