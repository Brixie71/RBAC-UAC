<?php

namespace Tests\Feature\Http;

use App\Models\AuditLog;
use App\Models\ServiceClientPermission;
use App\Models\System;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use App\Services\Authorization\OAuthScopes;
use App\Services\Authorization\ServiceClientAuthorizer;
use App\Services\Settings\EmailVerificationLimitSettings;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;
use RuntimeException;
use Tests\TestCase;

class SystemSettingApiTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT_ENDPOINT = '/api/v1/system-settings/account-link-expirations';

    private const EMAIL_ENDPOINT = '/api/v1/system-settings/email-verification-limits';

    private int $levelSequence = 5000;

    private string $passportKeyDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
        $this->configureTemporaryPassportKeys();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->passportKeyDirectory.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->passportKeyDirectory);

        Passport::loadKeysFrom(storage_path());

        parent::tearDown();
    }

    public function test_human_with_list_permission_can_read_account_link_expirations(): void
    {
        Passport::actingAs($this->makeUser(['EmailVerification.php' => Allow::LIST->value]));

        $this->getJson(self::ACCOUNT_ENDPOINT)
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'invitation_link_expiration_minutes' => 15,
                    'recovery_code_expiration_minutes' => 15,
                    'email_verification_expiration_minutes' => 5,
                ],
                'meta' => [],
                'links' => [],
            ]);
    }

    public function test_human_without_list_permission_cannot_read_account_link_expirations(): void
    {
        Passport::actingAs($this->makeUser(['EmailVerification.php' => Allow::EDIT->value]));

        $this->getJson(self::ACCOUNT_ENDPOINT)->assertForbidden();
    }

    public function test_human_with_edit_permission_can_update_account_link_expirations(): void
    {
        $actor = $this->makeUser(['EmailVerification.php' => Allow::EDIT->value]);
        Passport::actingAs($actor);

        $this->putJson(self::ACCOUNT_ENDPOINT, ['recovery_code_expiration_minutes' => 30])
            ->assertOk()
            ->assertJson([
                'data' => [
                    'invitation_link_expiration_minutes' => 15,
                    'recovery_code_expiration_minutes' => 30,
                    'email_verification_expiration_minutes' => 5,
                ],
            ]);

        $this->assertDatabaseHas('system_settings', [
            'setting_key' => 'accounts.recovery_code_expiration_minutes',
            'setting_value' => '30',
        ]);

        $audit = AuditLog::query()->where('action', 'settings.changed')->sole();
        $this->assertSame($actor->getKey(), $audit->user_id);
        $this->assertSame([
            'setting_key' => 'accounts.recovery_code_expiration_minutes',
            'setting_value' => '15',
        ], $audit->old_values);
        $this->assertSame([
            'setting_key' => 'accounts.recovery_code_expiration_minutes',
            'setting_value' => '30',
        ], $audit->new_values);
    }

    public function test_human_with_list_permission_cannot_update_account_link_expirations(): void
    {
        Passport::actingAs($this->makeUser(['EmailVerification.php' => Allow::LIST->value]));

        $this->putJson(self::ACCOUNT_ENDPOINT, ['invitation_link_expiration_minutes' => 30])
            ->assertForbidden();

        $this->assertDatabaseCount('system_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_administrator_level_bypasses_email_verification_table_bits(): void
    {
        Passport::actingAs($this->makeUser([], UserLevel::ADMIN_ID));

        $this->getJson(self::ACCOUNT_ENDPOINT)->assertOk();
        $this->putJson(self::ACCOUNT_ENDPOINT, ['invitation_link_expiration_minutes' => 30])->assertOk();
    }

    public function test_account_link_expiration_bounds_are_enforced_without_writes(): void
    {
        Passport::actingAs($this->makeUser(['EmailVerification.php' => Allow::EDIT->value]));

        $this->putJson(self::ACCOUNT_ENDPOINT, ['invitation_link_expiration_minutes' => 61])
            ->assertUnprocessable();
        $this->putJson(self::ACCOUNT_ENDPOINT, ['recovery_code_expiration_minutes' => 31])
            ->assertUnprocessable();
        $this->putJson(self::ACCOUNT_ENDPOINT, ['email_verification_expiration_minutes' => 61])
            ->assertUnprocessable();

        $this->assertDatabaseCount('system_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_account_link_expiration_unchanged_or_empty_updates_write_and_audit_nothing(): void
    {
        Passport::actingAs($this->makeUser(['EmailVerification.php' => Allow::EDIT->value]));

        $this->putJson(self::ACCOUNT_ENDPOINT, [])
            ->assertOk()
            ->assertJsonPath('data.invitation_link_expiration_minutes', 15);
        $this->putJson(self::ACCOUNT_ENDPOINT, ['invitation_link_expiration_minutes' => 15])
            ->assertOk();

        $this->assertDatabaseCount('system_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_email_verification_limits_report_runtime_and_effective_state(): void
    {
        Passport::actingAs($this->makeUser(['EmailVerification.php' => Allow::LIST->value]));

        $this->getJson(self::EMAIL_ENDPOINT)
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'email_verification_ip_hourly_limit' => 10,
                    'email_verification_enabled' => false,
                    'effective_enabled' => false,
                ],
                'meta' => [],
                'links' => [],
            ]);

        config(['uac.email_verification.enabled' => true]);

        $this->getJson(self::EMAIL_ENDPOINT)
            ->assertOk()
            ->assertJsonPath('data.effective_enabled', false);

        SystemSetting::query()->updateOrCreate(
            ['setting_key' => EmailVerificationLimitSettings::KEY_ENABLED],
            ['setting_value' => '1'],
        );

        $this->getJson(self::EMAIL_ENDPOINT)
            ->assertOk()
            ->assertJsonPath('data.email_verification_enabled', true)
            ->assertJsonPath('data.effective_enabled', true);

        config(['uac.email_verification.enabled' => false]);

        $this->getJson(self::EMAIL_ENDPOINT)
            ->assertOk()
            ->assertJsonPath('data.email_verification_enabled', true)
            ->assertJsonPath('data.effective_enabled', false);
    }

    public function test_human_with_edit_permission_updates_email_verification_limits_and_audits(): void
    {
        $actor = $this->makeUser(['EmailVerification.php' => Allow::EDIT->value]);
        Passport::actingAs($actor);

        $this->putJson(self::EMAIL_ENDPOINT, [
            'email_verification_ip_hourly_limit' => 25,
            'email_verification_enabled' => true,
            'unexpected_key' => 'ignored',
        ])
            ->assertOk()
            ->assertJsonPath('data.email_verification_ip_hourly_limit', 25)
            ->assertJsonPath('data.email_verification_enabled', true)
            ->assertJsonPath('data.effective_enabled', false)
            ->assertJsonMissingPath('data.unexpected_key');

        $this->assertDatabaseHas('system_settings', [
            'setting_key' => 'accounts.email_verification_ip_hourly_limit',
            'setting_value' => '25',
        ]);
        $this->assertDatabaseHas('system_settings', [
            'setting_key' => 'accounts.email_verification_enabled',
            'setting_value' => '1',
        ]);

        $audits = AuditLog::query()
            ->where('action', 'settings.changed')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $audits);
        $this->assertTrue($audits->every(fn (AuditLog $audit): bool => $audit->user_id === $actor->getKey()));
        $this->assertSame(
            ['setting_key' => 'accounts.email_verification_ip_hourly_limit', 'setting_value' => '10'],
            $audits[0]->old_values,
        );
        $this->assertSame(
            ['setting_key' => 'accounts.email_verification_ip_hourly_limit', 'setting_value' => '25'],
            $audits[0]->new_values,
        );
    }

    public function test_email_verification_limits_reject_invalid_values_and_unchanged_values_audit_nothing(): void
    {
        Passport::actingAs($this->makeUser(['EmailVerification.php' => Allow::EDIT->value]));

        $this->putJson(self::EMAIL_ENDPOINT, ['email_verification_ip_hourly_limit' => 0])
            ->assertUnprocessable();
        $this->putJson(self::EMAIL_ENDPOINT, ['email_verification_ip_hourly_limit' => 101])
            ->assertUnprocessable();
        $this->putJson(self::EMAIL_ENDPOINT, ['email_verification_ip_hourly_limit' => 'not-a-number'])
            ->assertUnprocessable();
        $this->putJson(self::EMAIL_ENDPOINT, ['email_verification_enabled' => 'not-a-boolean'])
            ->assertUnprocessable();

        $this->assertDatabaseCount('system_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->putJson(self::EMAIL_ENDPOINT, ['email_verification_ip_hourly_limit' => 10])
            ->assertOk()
            ->assertJsonPath('data.email_verification_ip_hourly_limit', 10);

        $this->assertDatabaseCount('system_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_human_with_list_permission_cannot_update_email_verification_limits(): void
    {
        Passport::actingAs($this->makeUser(['EmailVerification.php' => Allow::LIST->value]));

        $this->putJson(self::EMAIL_ENDPOINT, ['email_verification_ip_hourly_limit' => 20])
            ->assertForbidden();
        $this->putJson(self::EMAIL_ENDPOINT, ['email_verification_enabled' => true])
            ->assertForbidden();

        $this->assertDatabaseCount('system_settings', 0);
    }

    public function test_machine_client_with_scope_and_permission_can_read_both_setting_families(): void
    {
        $client = $this->grantServicePermission(
            Client::factory()->asClientCredentials()->create(),
        );
        $token = $this->issueClientCredentialsToken($client, OAuthScopes::SYSTEM_SETTINGS_READ);

        $accountResponse = $this->withToken($token)->getJson(self::ACCOUNT_ENDPOINT);
        $accountResponse
            ->assertOk()
            ->assertJson([
                'data' => [
                    'invitation_link_expiration_minutes' => 15,
                    'recovery_code_expiration_minutes' => 15,
                    'email_verification_expiration_minutes' => 5,
                ],
                'meta' => [],
                'links' => [],
            ]);

        $emailResponse = $this->withToken($token)->getJson(self::EMAIL_ENDPOINT);
        $emailResponse
            ->assertOk()
            ->assertJson([
                'data' => [
                    'email_verification_ip_hourly_limit' => 10,
                    'email_verification_enabled' => false,
                    'effective_enabled' => false,
                ],
                'meta' => [],
                'links' => [],
            ]);

        $this->assertStringNotContainsString($client->plainSecret, $accountResponse->getContent());
        $this->assertStringNotContainsString($client->plainSecret, $emailResponse->getContent());
        $this->assertStringNotContainsString($token, $accountResponse->getContent());
        $this->assertStringNotContainsString($token, $emailResponse->getContent());
    }

    public function test_machine_client_without_scope_or_permission_is_forbidden(): void
    {
        $clientWithoutPermission = Client::factory()->asClientCredentials()->create();
        $tokenWithoutPermission = $this->issueClientCredentialsToken(
            $clientWithoutPermission,
            OAuthScopes::SYSTEM_SETTINGS_READ,
        );

        $this->withToken($tokenWithoutPermission)
            ->getJson(self::ACCOUNT_ENDPOINT)
            ->assertForbidden();

        $clientWithPermission = $this->grantServicePermission(
            Client::factory()->asClientCredentials()->create(),
        );
        $tokenWithoutScope = $this->issueClientCredentialsToken($clientWithPermission, '');

        $this->withToken($tokenWithoutScope)
            ->getJson(self::ACCOUNT_ENDPOINT)
            ->assertForbidden();
    }

    public function test_machine_client_scope_allowlist_strips_write_scope_and_write_access_is_always_forbidden(): void
    {
        $client = $this->grantServicePermission(
            Client::factory()->asClientCredentials()->create(),
        );

        $token = $this->issueClientCredentialsToken(
            $client,
            OAuthScopes::SYSTEM_SETTINGS_READ.' '.OAuthScopes::SYSTEM_SETTINGS_WRITE,
        );

        $issuedToken = Token::query()->where('client_id', $client->getKey())->sole();
        $this->assertSame([OAuthScopes::SYSTEM_SETTINGS_READ], $issuedToken->scopes);

        $this->withToken($token)->getJson(self::ACCOUNT_ENDPOINT)->assertOk();

        $this->withToken($token)
            ->putJson(self::ACCOUNT_ENDPOINT, ['invitation_link_expiration_minutes' => 30])
            ->assertForbidden()
            ->assertJson(['message' => 'Machine clients cannot update system settings.']);

        $this->withToken($token)
            ->putJson(self::EMAIL_ENDPOINT, ['email_verification_ip_hourly_limit' => 20])
            ->assertForbidden()
            ->assertJson(['message' => 'Machine clients cannot update system settings.']);

        $this->assertDatabaseCount('system_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_machine_client_without_client_credentials_grant_cannot_read(): void
    {
        $client = $this->grantServicePermission(Client::factory()->create());

        Passport::actingAsClient($client, [OAuthScopes::SYSTEM_SETTINGS_READ]);

        $this->withToken('not-a-real-jwt')
            ->getJson(self::ACCOUNT_ENDPOINT)
            ->assertForbidden();
    }

    public function test_revoked_machine_client_and_revoked_token_are_unauthenticated(): void
    {
        $revokedClient = $this->grantServicePermission(
            Client::factory()->asClientCredentials()->create(),
        );
        $revokedClientToken = $this->issueClientCredentialsToken(
            $revokedClient,
            OAuthScopes::SYSTEM_SETTINGS_READ,
        );

        Client::query()->whereKey($revokedClient->getKey())->update(['revoked' => true]);

        $this->withToken($revokedClientToken)
            ->getJson(self::ACCOUNT_ENDPOINT)
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);

        $activeClient = $this->grantServicePermission(
            Client::factory()->asClientCredentials()->create(),
        );
        $revokedToken = $this->issueClientCredentialsToken(
            $activeClient,
            OAuthScopes::SYSTEM_SETTINGS_READ,
        );
        $tokenId = Token::query()->where('client_id', $activeClient->getKey())->value('id');

        Token::query()->whereKey($tokenId)->update(['revoked' => true]);

        $this->withToken($revokedToken)
            ->getJson(self::ACCOUNT_ENDPOINT)
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_requests_without_tokens_are_unauthenticated(): void
    {
        $this->getJson(self::ACCOUNT_ENDPOINT)
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
        $this->putJson(self::ACCOUNT_ENDPOINT, ['invitation_link_expiration_minutes' => 30])
            ->assertUnauthorized();
        $this->getJson(self::EMAIL_ENDPOINT)
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
        $this->putJson(self::EMAIL_ENDPOINT, ['email_verification_ip_hourly_limit' => 20])
            ->assertUnauthorized();
    }

    private function configureTemporaryPassportKeys(): void
    {
        $this->passportKeyDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'uac-passport-'.bin2hex(random_bytes(8));

        if (! mkdir($this->passportKeyDirectory, 0700, true) && ! is_dir($this->passportKeyDirectory)) {
            throw new RuntimeException('Unable to create the temporary Passport key directory.');
        }

        $options = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        $bundledConfig = dirname(PHP_BINARY)
            .DIRECTORY_SEPARATOR.'extras'
            .DIRECTORY_SEPARATOR.'ssl'
            .DIRECTORY_SEPARATOR.'openssl.cnf';

        if (is_file($bundledConfig)) {
            $options['config'] = $bundledConfig;
        }

        $key = openssl_pkey_new($options);

        if ($key === false) {
            throw new RuntimeException('Unable to generate temporary Passport keys: '.(openssl_error_string() ?: 'unknown error'));
        }

        if (! openssl_pkey_export($key, $privateKey, null, $options)) {
            throw new RuntimeException('Unable to export the temporary Passport private key: '.(openssl_error_string() ?: 'unknown error'));
        }

        $details = openssl_pkey_get_details($key);

        if ($details === false || ! isset($details['key'])) {
            throw new RuntimeException('Unable to derive the temporary Passport public key.');
        }

        file_put_contents($this->passportKeyDirectory.DIRECTORY_SEPARATOR.'oauth-private.key', $privateKey);
        file_put_contents($this->passportKeyDirectory.DIRECTORY_SEPARATOR.'oauth-public.key', $details['key']);

        Passport::loadKeysFrom($this->passportKeyDirectory);
    }

    private function grantServicePermission(Client $client): Client
    {
        ServiceClientPermission::query()->create([
            'oauth_client_id' => $client->getKey(),
            'permission' => ServiceClientAuthorizer::SYSTEM_SETTINGS_READ,
        ]);

        return $client;
    }

    private function issueClientCredentialsToken(Client $client, string $scope): string
    {
        $response = $this->post('/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $client->getKey(),
            'client_secret' => $client->plainSecret,
            'scope' => $scope,
        ]);

        $this->assertSame(
            200,
            $response->getStatusCode(),
            'Expected a client-credentials token to be issued: '.$response->json('error'),
        );

        return (string) $response->json('access_token');
    }

    /**
     * @param  array<string, int>  $permissions
     */
    private function makeUser(array $permissions = [], ?int $levelId = null): User
    {
        $user = User::factory()->create();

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
            'user_level_id' => $levelId,
            'assigned_by' => $user->getKey(),
        ]);

        return $user;
    }
}
