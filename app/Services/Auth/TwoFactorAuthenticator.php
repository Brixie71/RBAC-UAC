<?php

namespace App\Services\Auth;

use InvalidArgumentException;

class TwoFactorAuthenticator
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const BACKUP_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function generateSecret(int $length = 32): string
    {
        $secret = '';

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, strlen(self::BASE32_ALPHABET) - 1)];
        }

        return $secret;
    }

    public function currentCode(string $secret, ?int $timestamp = null, int $digits = 6, int $period = 30): string
    {
        $counter = intdiv($timestamp ?? time(), $period);
        $high = intdiv($counter, 0x100000000);
        $low = $counter % 0x100000000;
        $binaryCounter = pack('N', $high).pack('N', $low);

        $hash = hash_hmac('sha1', $binaryCounter, $this->base32Decode($secret), true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;

        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        $modulus = 10 ** $digits;

        return str_pad((string) ($value % $modulus), $digits, '0', STR_PAD_LEFT);
    }

    public function verifyCode(
        string $secret,
        string $code,
        ?int $timestamp = null,
        int $window = 1,
        int $digits = 6,
        int $period = 30,
    ): ?int {
        $normalized = trim($code);

        if (strlen($normalized) !== $digits || ! ctype_digit($normalized)) {
            return null;
        }

        $currentStep = intdiv($timestamp ?? time(), $period);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $step = $currentStep + $offset;

            if ($step < 0) {
                continue;
            }

            $expected = $this->currentCode($secret, $step * $period, $digits, $period);

            if (hash_equals($expected, $normalized)) {
                return $step;
            }
        }

        return null;
    }

    public function otpauthUri(
        string $issuer,
        string $accountName,
        string $secret,
        int $digits = 6,
        int $period = 30,
    ): string {
        $label = rawurlencode($issuer).':'.rawurlencode($accountName);
        $query = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => $digits,
            'period' => $period,
        ], '', '&', PHP_QUERY_RFC3986);

        return "otpauth://totp/{$label}?{$query}";
    }

    /**
     * @return array<int, string>
     */
    public function generateBackupCodes(int $count = 10, int $length = 8): array
    {
        $codes = [];

        while (count($codes) < $count) {
            $code = '';

            for ($i = 0; $i < $length; $i++) {
                $code .= self::BACKUP_CODE_ALPHABET[random_int(0, strlen(self::BACKUP_CODE_ALPHABET) - 1)];
            }

            $codes[$code] = $code;
        }

        return array_values($codes);
    }

    private function base32Decode(string $secret): string
    {
        $normalized = strtoupper(preg_replace('/\s+/', '', $secret) ?? '');
        $buffer = 0;
        $bitsLeft = 0;
        $result = '';

        for ($i = 0, $length = strlen($normalized); $i < $length; $i++) {
            $value = strpos(self::BASE32_ALPHABET, $normalized[$i]);

            if ($value === false) {
                throw new InvalidArgumentException('The two-factor secret contains invalid Base32 characters.');
            }

            $buffer = ($buffer << 5) | $value;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $result .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $result;
    }
}
