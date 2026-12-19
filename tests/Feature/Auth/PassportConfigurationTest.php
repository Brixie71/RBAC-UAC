<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\EnforceAuthorizationCodePkce;
use App\Services\Authorization\OAuthScopes;
use DateInterval;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Passport;
use Tests\TestCase;

class PassportConfigurationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(EnforceAuthorizationCodePkce::class)
            ->get('/_test/oauth/authorize', function () {
                return response()->json([
                    'message' => 'Authorization request accepted',
                ]);
            })
            ->name('passport.authorizations.authorize');

        Route::middleware(EnforceAuthorizationCodePkce::class)
            ->post('/_test/oauth/authorize', function () {
                return response()->json([
                    'message' => 'Authorization approval accepted',
                ]);
            })
            ->name('passport.authorizations.approve');

        Route::middleware(EnforceAuthorizationCodePkce::class)
            ->post('/_test/oauth/token', function () {
                return response()->json([
                    'message' => 'Token request accepted',
                ]);
            })
            ->name('passport.token');
    }

    public function test_api_guard_uses_passport_driver(): void
    {
        $this->assertSame('passport', config('auth.guards.api.driver'));
        $this->assertSame('users', config('auth.guards.api.provider'));
    }

    public function test_unsupported_passport_grants_are_disabled(): void
    {
        $this->assertFalse(Passport::$deviceCodeGrantEnabled);
        $this->assertFalse(Passport::$passwordGrantEnabled);
        $this->assertFalse(Passport::$implicitGrantEnabled);
    }

    public function test_passport_config_uses_web_guard_pkce_middleware_and_env_keys(): void
    {
        $this->assertSame('web', config('passport.guard'));
        $this->assertContains(
            EnforceAuthorizationCodePkce::class,
            config('passport.middleware', []),
        );
        $this->assertSame(env('PASSPORT_PRIVATE_KEY'), config('passport.private_key'));
        $this->assertSame(env('PASSPORT_PUBLIC_KEY'), config('passport.public_key'));
        $this->assertSame(env('PASSPORT_CONNECTION'), config('passport.connection'));
    }

    public function test_oauth_scopes_and_machine_client_allowlist_are_defined(): void
    {
        $this->assertSame('system-settings:read', OAuthScopes::SYSTEM_SETTINGS_READ);
        $this->assertSame('system-settings:write', OAuthScopes::SYSTEM_SETTINGS_WRITE);

        $definitions = OAuthScopes::definitions();

        $this->assertArrayHasKey(OAuthScopes::SYSTEM_SETTINGS_READ, $definitions);
        $this->assertArrayHasKey(OAuthScopes::SYSTEM_SETTINGS_WRITE, $definitions);
        $this->assertSame(
            [OAuthScopes::SYSTEM_SETTINGS_READ],
            OAuthScopes::machineClientScopeAllowlist(),
        );
    }

    public function test_passport_token_lifetimes_are_configured(): void
    {
        $this->assertEquals(
            new DateInterval('PT15M'),
            Passport::tokensExpireIn(),
        );
        $this->assertEquals(
            new DateInterval('P7D'),
            Passport::refreshTokensExpireIn(),
        );
        $this->assertEquals(
            new DateInterval('PT15M'),
            Passport::clientCredentialsTokensExpireIn(),
        );
    }

    public function test_authorization_request_without_code_challenge_is_rejected(): void
    {
        $this->getJson('/_test/oauth/authorize')
            ->assertBadRequest()
            ->assertJsonPath('error', 'invalid_request');
    }

    public function test_authorization_request_without_challenge_method_is_rejected(): void
    {
        $this->getJson('/_test/oauth/authorize?code_challenge=ZtNPunH49FD35FWYhT5Tv8I7vRKQJ8uxMaL0_9eHjNA')
            ->assertBadRequest()
            ->assertJsonPath('error', 'invalid_request');
    }

    public function test_authorization_request_with_plain_method_is_rejected(): void
    {
        $this->getJson('/_test/oauth/authorize?code_challenge=ZtNPunH49FD35FWYhT5Tv8I7vRKQJ8uxMaL0_9eHjNA&code_challenge_method=plain')
            ->assertBadRequest()
            ->assertJsonPath('error', 'invalid_request');
    }

    public function test_authorization_request_with_unsupported_method_is_rejected(): void
    {
        $this->getJson('/_test/oauth/authorize?code_challenge=ZtNPunH49FD35FWYhT5Tv8I7vRKQJ8uxMaL0_9eHjNA&code_challenge_method=unsupported')
            ->assertBadRequest()
            ->assertJsonPath('error', 'invalid_request');
    }

    public function test_authorization_request_with_s256_method_passes_middleware(): void
    {
        $this->getJson('/_test/oauth/authorize?code_challenge=ZtNPunH49FD35FWYhT5Tv8I7vRKQJ8uxMaL0_9eHjNA&code_challenge_method=S256')
            ->assertOk()
            ->assertJson([
                'message' => 'Authorization request accepted',
            ]);
    }

    public function test_authorization_approval_route_is_not_subject_to_pkce_parameter_checks(): void
    {
        $this->postJson('/_test/oauth/authorize')
            ->assertOk()
            ->assertJson([
                'message' => 'Authorization approval accepted',
            ]);
    }

    public function test_token_route_is_not_subject_to_pkce_parameter_checks(): void
    {
        $this->postJson('/_test/oauth/token')
            ->assertOk()
            ->assertJson([
                'message' => 'Token request accepted',
            ]);
    }
}
