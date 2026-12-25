<?php

namespace Tests\Feature\Http;

use App\Mail\PasswordChangedMailable;
use App\Models\AuditLog;
use App\Models\NotificationDelivery;
use App\Models\System;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Models\UserNotification;
use App\Services\Authorization\Allow;
use App\Services\Settings\EmailVerificationLimitSettings;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProfilePasswordTest extends TestCase
{
    use RefreshDatabase;

    private int $levelSequence = 1000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_profile_and_password_update_require_authentication(): void
    {
        $this->get(route('profile'))->assertRedirect(route('login'));
        $this->patch(route('profile.password.update'), [
            'current_password' => 'Old-Password#1',
            'password' => 'N3w-Password#2026',
            'password_confirmation' => 'N3w-Password#2026',
        ])->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_profile_renders_password_form_and_sidebar_link_when_enabled(): void
    {
        $this->enableEmailVerification();
        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => 'Old-Password#1']);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertViewIs('profile.index')
            ->assertSee('Change password')
            ->assertSee(route('profile.password.update'), false)
            ->assertSee(route('profile'), false);
    }

    public function test_profile_and_password_update_are_unavailable_when_module_is_disabled(): void
    {
        Mail::fake();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => 'Old-Password#1']);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error');

        $this->actingAs($user)
            ->patch(route('profile.password.update'), [
                'current_password' => 'Old-Password#1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error');

        $this->assertTrue(Hash::check('Old-Password#1', $user->refresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('notification_deliveries', 0);
        $this->assertDatabaseCount('user_notifications', 0);
        Mail::assertNothingOutgoing();

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertDontSee(route('profile'), false);

        // Runtime toggle off while the config switch is on still disables it.
        config(['uac.email_verification.enabled' => true]);
        SystemSetting::query()->updateOrCreate(
            ['setting_key' => EmailVerificationLimitSettings::KEY_ENABLED],
            ['setting_value' => '0'],
        );

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error');
    }

    public function test_password_update_works_when_enabled_and_sends_notifications_and_audit(): void
    {
        Mail::fake();
        $this->enableEmailVerification();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => 'Old-Password#1']);

        $this->actingAs($user)
            ->patch(route('profile.password.update'), [
                'current_password' => 'Old-Password#1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('N3w-Password#2026', $user->refresh()->password));

        $audit = AuditLog::query()->where('action', 'user.password.changed')->sole();
        $this->assertSame($user->getKey(), $audit->user_id);
        $this->assertSame($user->getKey(), $audit->subject_id);

        Mail::assertQueued(
            PasswordChangedMailable::class,
            fn (PasswordChangedMailable $mail): bool => $mail->hasTo($user->email),
        );

        $this->assertSame(1, $this->workQueuedMailables(PasswordChangedMailable::class));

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
        $this->assertSame(1, UserNotification::query()->where('user_id', $user->getKey())->count());
    }

    public function test_password_update_keeps_current_signed_in_session(): void
    {
        Mail::fake();
        $this->enableEmailVerification();

        $user = $this->makeUser(
            ['Home.php' => Allow::VIEW->value],
            ['password' => 'Old-Password#1'],
        );

        $login = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Old-Password#1',
        ])->assertRedirect(route('view.Home.php'));
        $cookie = $login->getCookie(config('session.cookie'));
        $this->assertNotNull($cookie);

        $this->withCookie(config('session.cookie'), $cookie->getValue())
            ->patch(route('profile.password.update'), [
                'current_password' => 'Old-Password#1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->get(route('profile'))->assertOk();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('N3w-Password#2026', $user->refresh()->password));
    }

    public function test_password_update_validates_current_password_policy_and_confirmation(): void
    {
        Mail::fake();
        $this->enableEmailVerification();

        $user = $this->makeUser(['Home.php' => Allow::VIEW->value], ['password' => 'Old-Password#1']);

        $this->actingAs($user)
            ->from(route('profile'))
            ->patch(route('profile.password.update'), [
                'current_password' => 'Wrong-Password#1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'N3w-Password#2026',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->from(route('profile'))
            ->patch(route('profile.password.update'), [
                'current_password' => 'Old-Password#1',
                'password' => 'short1!',
                'password_confirmation' => 'short1!',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->from(route('profile'))
            ->patch(route('profile.password.update'), [
                'current_password' => 'Old-Password#1',
                'password' => 'N3w-Password#2026',
                'password_confirmation' => 'Different-Password#2026',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Old-Password#1', $user->refresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('notification_deliveries', 0);
        $this->assertDatabaseCount('user_notifications', 0);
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
