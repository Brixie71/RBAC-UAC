<?php

namespace Tests\Unit\Services\Auth;

use App\Services\Auth\TwoFactorAuthenticator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TwoFactorAuthenticatorTest extends TestCase
{
    private const RFC_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    /**
     * @return array<string, array{int, string}>
     */
    public static function rfc6238Sha1Vectors(): array
    {
        return [
            '59 seconds' => [59, '287082'],
            '1111111109 seconds' => [1111111109, '081804'],
            '1111111111 seconds' => [1111111111, '050471'],
            '1234567890 seconds' => [1234567890, '005924'],
            '2000000000 seconds' => [2000000000, '279037'],
            '20000000000 seconds' => [20000000000, '353130'],
        ];
    }

    #[DataProvider('rfc6238Sha1Vectors')]
    public function test_current_code_matches_rfc6238_sha1_vectors(int $timestamp, string $expected): void
    {
        $authenticator = new TwoFactorAuthenticator;

        $this->assertSame($expected, $authenticator->currentCode(self::RFC_SECRET, $timestamp));
    }

    public function test_verify_code_returns_matched_timestep_within_window(): void
    {
        $authenticator = new TwoFactorAuthenticator;

        $timestep = $authenticator->verifyCode(self::RFC_SECRET, '081804', 1111111109);

        $this->assertSame(intdiv(1111111109, 30), $timestep);
    }

    public function test_verify_code_accepts_previous_step_within_window(): void
    {
        $authenticator = new TwoFactorAuthenticator;

        $timestep = $authenticator->verifyCode(self::RFC_SECRET, '081804', 1111111109 + 30, 1);

        $this->assertSame(intdiv(1111111109, 30), $timestep);
    }

    public function test_verify_code_rejects_code_outside_window(): void
    {
        $authenticator = new TwoFactorAuthenticator;

        $timestep = $authenticator->verifyCode(self::RFC_SECRET, '081804', 1111111109 + 90, 1);

        $this->assertNull($timestep);
    }

    public function test_verify_code_rejects_invalid_code(): void
    {
        $authenticator = new TwoFactorAuthenticator;

        $this->assertNull($authenticator->verifyCode(self::RFC_SECRET, '000000', 1111111109));
        $this->assertNull($authenticator->verifyCode(self::RFC_SECRET, '12345', 1111111109));
        $this->assertNull($authenticator->verifyCode(self::RFC_SECRET, 'abcdef', 1111111109));
    }

    public function test_generate_secret_returns_base32_secret_of_requested_length(): void
    {
        $authenticator = new TwoFactorAuthenticator;

        $first = $authenticator->generateSecret();
        $second = $authenticator->generateSecret();

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $first);
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{16}$/', $authenticator->generateSecret(16));
        $this->assertNotSame($first, $second);
    }

    public function test_otpauth_uri_encodes_label_and_parameters(): void
    {
        $authenticator = new TwoFactorAuthenticator;

        $uri = $authenticator->otpauthUri('ACME Co', 'user+tag@example.com', self::RFC_SECRET);

        $this->assertSame(
            'otpauth://totp/ACME%20Co:user%2Btag%40example.com?secret='.self::RFC_SECRET.'&issuer=ACME%20Co&algorithm=SHA1&digits=6&period=30',
            $uri,
        );
    }

    public function test_generate_backup_codes_returns_unique_codes_of_requested_length(): void
    {
        $authenticator = new TwoFactorAuthenticator;

        $codes = $authenticator->generateBackupCodes(10, 8);

        $this->assertCount(10, $codes);
        $this->assertCount(10, array_unique($codes));

        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/', $code);
        }
    }
}
