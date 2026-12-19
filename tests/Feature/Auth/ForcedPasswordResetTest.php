<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\Auth\CredentialHasher;
use App\Services\Auth\InvitationCredentialGenerator;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ForcedPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_emailed_link_renders_form_without_consuming_and_completes_forced_reset(): void
    {
        $user = User::factory()->create([
            'password' => 'Old-Password#1',
            'password_reset_required' => true,
        ]);

        $rawToken = $this->issueReset($user);

        $this->get(route('password-reset.show', ['token' => $rawToken]))
            ->assertOk()
            ->assertViewIs('auth.password-reset')
            ->assertSee('Choose a new password');

        $request = PasswordResetRequest::query()->where('user_id', $user->getKey())->sole();
        $this->assertSame(PasswordResetRequest::STATE_ISSUED, $request->state);
        $this->assertNull($request->consumed_at);

        $this->post(route('password-reset.store', ['token' => $rawToken]), [
            'password' => 'N3w-Password#2026',
            'password_confirmation' => 'N3w-Password#2026',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('N3w-Password#2026', $user->password));
        $this->assertFalse((bool) $user->password_reset_required);

        $request->refresh();
        $this->assertSame(PasswordResetRequest::STATE_CONSUMED, $request->state);
        $this->assertNotNull($request->consumed_at);

        $audit = AuditLog::query()->where('action', 'user.password.reset_completed')->sole();
        $this->assertSame($user->getKey(), $audit->subject_id);
        $this->assertStringNotContainsString($rawToken, AuditLog::query()->get()->toJson());
        $this->assertStringNotContainsString($rawToken, json_encode($request->toArray(), JSON_THROW_ON_ERROR));
        $this->assertDatabaseMissing('password_reset_requests', ['token_hash' => $rawToken]);
    }

    public function test_sign_in_is_blocked_until_reset_is_completed_and_works_after(): void
    {
        $user = User::factory()->create([
            'password' => 'Old-Password#1',
            'password_reset_required' => true,
        ]);

        $rawToken = $this->issueReset($user);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'Old-Password#1',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull(session('two_factor_login'));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'auth.login']);

        $this->post(route('password-reset.store', ['token' => $rawToken]), [
            'password' => 'N3w-Password#2026',
            'password_confirmation' => 'N3w-Password#2026',
        ])->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'N3w-Password#2026',
        ])->assertRedirect(route('view.Home.php'));

        $this->assertAuthenticatedAs($user->refresh());
    }

    public function test_used_link_cannot_be_reused(): void
    {
        $user = User::factory()->create([
            'password' => 'Old-Password#1',
            'password_reset_required' => true,
        ]);

        $rawToken = $this->issueReset($user);

        $this->post(route('password-reset.store', ['token' => $rawToken]), [
            'password' => 'N3w-Password#2026',
            'password_confirmation' => 'N3w-Password#2026',
        ])->assertRedirect(route('login'));

        $this->get(route('password-reset.show', ['token' => $rawToken]))
            ->assertOk()
            ->assertViewIs('invitations.invalid')
            ->assertSee('no longer valid');

        $this->post(route('password-reset.store', ['token' => $rawToken]), [
            'password' => 'Another#Password9',
            'password_confirmation' => 'Another#Password9',
        ])
            ->assertRedirect(route('password-reset.show', ['token' => $rawToken]))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('N3w-Password#2026', $user->refresh()->password));
        $this->assertSame(1, AuditLog::query()->where('action', 'user.password.reset_completed')->count());
    }

    public function test_expired_link_renders_invalid_page_and_post_reclassifies_without_reset(): void
    {
        $user = User::factory()->create([
            'password' => 'Old-Password#1',
            'password_reset_required' => true,
        ]);

        $rawToken = $this->issueReset($user);
        $this->travel(61)->minutes();

        $this->get(route('password-reset.show', ['token' => $rawToken]))
            ->assertOk()
            ->assertViewIs('invitations.invalid')
            ->assertSee('no longer valid');

        $this->post(route('password-reset.store', ['token' => $rawToken]), [
            'password' => 'N3w-Password#2026',
            'password_confirmation' => 'N3w-Password#2026',
        ])
            ->assertRedirect(route('password-reset.show', ['token' => $rawToken]))
            ->assertSessionHasErrors('password');

        $request = PasswordResetRequest::query()->where('user_id', $user->getKey())->sole();
        $this->assertSame(PasswordResetRequest::STATE_EXPIRED, $request->state);
        $this->assertNotNull($request->expired_at);
        $this->assertSame(1, AuditLog::query()->where('action', 'password_reset.expired')->count());
        $this->assertTrue(Hash::check('Old-Password#1', $user->refresh()->password));
        $this->assertTrue((bool) $user->password_reset_required);
    }

    public function test_unknown_token_renders_invalid_page_and_cannot_be_submitted(): void
    {
        $this->get(route('password-reset.show', ['token' => 'not-a-real-token']))
            ->assertOk()
            ->assertViewIs('invitations.invalid')
            ->assertSee('no longer valid');

        $this->post(route('password-reset.store', ['token' => 'not-a-real-token']), [
            'password' => 'N3w-Password#2026',
            'password_confirmation' => 'N3w-Password#2026',
        ])
            ->assertRedirect(route('password-reset.show', ['token' => 'not-a-real-token']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('password_reset_requests', 0);
    }

    public function test_new_password_must_satisfy_policy_and_confirmation_and_failures_are_recorded(): void
    {
        $user = User::factory()->create([
            'password' => 'Old-Password#1',
            'password_reset_required' => true,
        ]);

        $rawToken = $this->issueReset($user);

        $this->post(route('password-reset.store', ['token' => $rawToken]), [
            'password' => 'weak1!',
            'password_confirmation' => 'weak1!',
        ])
            ->assertRedirect(route('password-reset.show', ['token' => $rawToken]))
            ->assertSessionHasErrors('password');

        $this->post(route('password-reset.store', ['token' => $rawToken]), [
            'password' => 'N3w-Password#2026',
            'password_confirmation' => 'Different-Password#2026',
        ])
            ->assertRedirect(route('password-reset.show', ['token' => $rawToken]))
            ->assertSessionHasErrors('password');

        $request = PasswordResetRequest::query()->where('user_id', $user->getKey())->sole();
        $this->assertSame(PasswordResetRequest::STATE_ISSUED, $request->state);
        $this->assertSame(2, $request->failed_attempts);
        $this->assertTrue(Hash::check('Old-Password#1', $user->refresh()->password));
        $this->assertTrue((bool) $user->password_reset_required);
    }

    public function test_five_failed_attempts_disable_the_link(): void
    {
        $user = User::factory()->create([
            'password' => 'Old-Password#1',
            'password_reset_required' => true,
        ]);

        $rawToken = $this->issueReset($user);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('password-reset.store', ['token' => $rawToken]), [
                'password' => 'weak1!',
                'password_confirmation' => 'weak1!',
            ])
                ->assertRedirect(route('password-reset.show', ['token' => $rawToken]))
                ->assertSessionHasErrors('password');
        }

        $request = PasswordResetRequest::query()->where('user_id', $user->getKey())->sole();
        $this->assertSame(PasswordResetRequest::STATE_INVALIDATED, $request->state);
        $this->assertNotNull($request->invalidated_at);
        $this->assertSame(5, $request->failed_attempts);
        $this->assertSame(1, AuditLog::query()->where('action', 'password_reset.invalidated')->count());

        $this->post(route('password-reset.store', ['token' => $rawToken]), [
            'password' => 'N3w-Password#2026',
            'password_confirmation' => 'N3w-Password#2026',
        ])
            ->assertRedirect(route('password-reset.show', ['token' => $rawToken]))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Old-Password#1', $user->refresh()->password));
        $this->assertTrue((bool) $user->password_reset_required);
    }

    private function issueReset(User $user): string
    {
        $rawToken = app(InvitationCredentialGenerator::class)->generateToken();

        PasswordResetRequest::query()->create([
            'user_id' => $user->getKey(),
            'token_hash' => app(CredentialHasher::class)->hash($rawToken),
            'state' => PasswordResetRequest::STATE_ISSUED,
            'failed_attempts' => 0,
            'expires_at' => now()->addMinutes(60),
        ]);

        return $rawToken;
    }
}
