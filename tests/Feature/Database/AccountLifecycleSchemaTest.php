<?php

namespace Tests\Feature\Database;

use App\Models\SystemSetting;
use App\Models\UserEmailAddress;
use App\Models\UserInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountLifecycleSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_lifecycle_tables_exist(): void
    {
        foreach ([
            'system_settings',
            'user_email_addresses',
            'user_invitations',
            'invitation_link_requests',
            'email_verification_requests',
            'email_verification_attempt_counters',
            'password_reset_requests',
            'service_client_permissions',
            'oauth_auth_codes',
            'oauth_access_tokens',
            'oauth_refresh_tokens',
            'oauth_clients',
            'oauth_device_codes',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
    }

    public function test_users_table_has_account_lifecycle_columns_and_nullable_name(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'account_status',
            'password_reset_required',
            'added_by',
        ]));
        $this->assertTrue(Schema::hasForeignKey('users', ['added_by']));

        $name = collect(Schema::getColumns('users'))->firstWhere('name', 'name');

        $this->assertNotNull($name);
        $this->assertTrue((bool) $name['nullable']);
    }

    public function test_system_settings_has_unique_key_and_nullable_value(): void
    {
        $this->assertTrue(Schema::hasIndex('system_settings', ['setting_key'], 'unique'));

        $value = collect(Schema::getColumns('system_settings'))->firstWhere('name', 'setting_value');

        $this->assertNotNull($value);
        $this->assertTrue((bool) $value['nullable']);
    }

    public function test_user_email_addresses_has_unique_email_and_status_index(): void
    {
        $this->assertTrue(Schema::hasIndex('user_email_addresses', ['email'], 'unique'));
        $this->assertTrue(Schema::hasIndex('user_email_addresses', ['user_id', 'status']));
    }

    public function test_user_invitations_has_expected_columns_and_indexes(): void
    {
        $this->assertTrue(Schema::hasColumns('user_invitations', [
            'user_id',
            'invited_email',
            'token_hash',
            'expires_at',
            'accepted_at',
            'revoked_at',
            'created_by',
            'method',
            'acceptance_flow',
            'credential_generation',
            'recovery_code_hash',
            'recovery_code_expires_at',
            'recovery_attempts',
            'recovery_locked_until',
            'sent_count',
            'last_sent_at',
            'cancelled_reason',
            'cancelled_by',
            'expired_notified_at',
        ]));

        $this->assertTrue(Schema::hasIndex('user_invitations', ['token_hash'], 'unique'));
        $this->assertTrue(Schema::hasIndex('user_invitations', ['invited_email', 'cancelled_reason']));
    }

    public function test_invitation_link_requests_has_unique_token_and_delivery_foreign_key(): void
    {
        $this->assertTrue(Schema::hasColumns('invitation_link_requests', [
            'user_invitation_id',
            'recipient_email',
            'credential_generation',
            'method',
            'token_hash',
            'expires_at',
            'consumed_at',
            'requested_by',
            'ip_address',
            'delivery_id',
        ]));

        $this->assertTrue(Schema::hasIndex('invitation_link_requests', ['token_hash'], 'unique'));
        $this->assertTrue(Schema::hasForeignKey('invitation_link_requests', ['delivery_id']));
    }

    public function test_email_verification_requests_has_partial_outstanding_unique_index(): void
    {
        $this->assertTrue(Schema::hasColumns('email_verification_requests', [
            'user_id',
            'purpose',
            'email',
            'token_hash',
            'state',
            'expires_at',
            'issued_at',
            'requested_ip',
            'failed_attempts',
            'consumed_at',
            'expired_at',
            'invalidated_at',
        ]));

        $this->assertTrue(Schema::hasIndex(
            'email_verification_requests',
            'email_verification_requests_outstanding_unique',
            'unique',
        ));
        $this->assertTrue(Schema::hasIndex('email_verification_requests', ['user_id', 'issued_at']));
        $this->assertTrue(Schema::hasIndex('email_verification_requests', ['requested_ip', 'issued_at']));
    }

    public function test_email_verification_attempt_counters_has_unique_user_purpose_index(): void
    {
        $this->assertTrue(Schema::hasColumns('email_verification_attempt_counters', [
            'user_id',
            'purpose',
            'failed_attempts',
            'locked_until',
        ]));

        $this->assertTrue(Schema::hasIndex(
            'email_verification_attempt_counters',
            ['user_id', 'purpose'],
            'unique',
        ));
    }

    public function test_password_reset_requests_has_partial_outstanding_unique_index(): void
    {
        $this->assertTrue(Schema::hasColumns('password_reset_requests', [
            'user_id',
            'token_hash',
            'state',
            'failed_attempts',
            'expires_at',
            'consumed_at',
            'expired_at',
            'invalidated_at',
        ]));

        $this->assertTrue(Schema::hasIndex(
            'password_reset_requests',
            'password_reset_requests_outstanding_unique',
            'unique',
        ));
    }

    public function test_service_client_permissions_has_unique_client_permission_index(): void
    {
        $this->assertTrue(Schema::hasColumns('service_client_permissions', [
            'oauth_client_id',
            'permission',
        ]));

        $this->assertTrue(Schema::hasIndex(
            'service_client_permissions',
            ['oauth_client_id', 'permission'],
            'unique',
        ));
    }

    public function test_account_lifecycle_model_constants_are_stable(): void
    {
        $this->assertSame('reserved', UserEmailAddress::STATUS_RESERVED);
        $this->assertSame('current', UserEmailAddress::STATUS_CURRENT);
        $this->assertSame('pending', UserEmailAddress::STATUS_PENDING);
        $this->assertSame('previous', UserEmailAddress::STATUS_PREVIOUS);

        $this->assertSame('invitation_link', UserInvitation::METHOD_INVITATION_LINK);
        $this->assertSame('direct_account_setup', UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP);
        $this->assertSame('password_setup_only', UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY);
        $this->assertSame('review_then_password', UserInvitation::ACCEPTANCE_FLOW_REVIEW_THEN_PASSWORD);

        $this->assertTrue((new SystemSetting)->getTable() === 'system_settings');
    }
}
