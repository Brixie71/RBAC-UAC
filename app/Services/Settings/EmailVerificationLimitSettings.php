<?php

namespace App\Services\Settings;

use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The configurable email-verification settings: the per-IP hourly issuance
 * limit and the runtime enable switch.
 *
 * Changes are audited as settings.changed, and unchanged values write and
 * audit nothing.
 */
class EmailVerificationLimitSettings
{
    public const KEY_IP_HOURLY_LIMIT = 'accounts.email_verification_ip_hourly_limit';

    public const KEY_ENABLED = 'accounts.email_verification_enabled';

    private const DEFAULT_IP_HOURLY_LIMIT = 10;

    private const MIN_IP_HOURLY_LIMIT = 1;

    private const MAX_IP_HOURLY_LIMIT = 100;

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Get the effective per-IP hourly issuance limit.
     */
    public function getIpHourlyLimit(): int
    {
        $value = SystemSetting::query()
            ->where('setting_key', self::KEY_IP_HOURLY_LIMIT)
            ->value('setting_value');

        return $value === null ? self::DEFAULT_IP_HOURLY_LIMIT : (int) $value;
    }

    /**
     * Update the per-IP hourly limit, auditing the change.
     *
     * @return int The effective value after the update.
     *
     * @throws ValidationException
     */
    public function updateIpHourlyLimit(int $limit, ?User $actor = null): int
    {
        Validator::make(
            ['limit' => $limit],
            [
                'limit' => [
                    'required',
                    'integer',
                    'min:'.self::MIN_IP_HOURLY_LIMIT,
                    'max:'.self::MAX_IP_HOURLY_LIMIT,
                ],
            ],
        )->validate();

        $currentLimit = $this->getIpHourlyLimit();

        if ($currentLimit === $limit) {
            return $currentLimit;
        }

        $setting = SystemSetting::query()->updateOrCreate(
            ['setting_key' => self::KEY_IP_HOURLY_LIMIT],
            ['setting_value' => (string) $limit],
        );

        $this->auditLogger->log(
            $actor,
            $setting,
            'settings.changed',
            ['setting_key' => self::KEY_IP_HOURLY_LIMIT, 'setting_value' => (string) $currentLimit],
            ['setting_key' => self::KEY_IP_HOURLY_LIMIT, 'setting_value' => (string) $limit],
        );

        return $limit;
    }

    /**
     * Whether the runtime operational toggle is on.
     */
    public function isRuntimeEnabled(): bool
    {
        return SystemSetting::boolean(self::KEY_ENABLED);
    }

    /**
     * Update the runtime operational toggle, auditing the change.
     *
     * @return bool The effective value after the update.
     */
    public function setRuntimeEnabled(bool $enabled, ?User $actor = null): bool
    {
        $current = $this->isRuntimeEnabled();

        if ($current === $enabled) {
            return $current;
        }

        $setting = SystemSetting::query()->updateOrCreate(
            ['setting_key' => self::KEY_ENABLED],
            ['setting_value' => $enabled ? '1' : '0'],
        );

        $this->auditLogger->log(
            $actor,
            $setting,
            'settings.changed',
            ['setting_key' => self::KEY_ENABLED, 'setting_value' => $current ? '1' : '0'],
            ['setting_key' => self::KEY_ENABLED, 'setting_value' => $enabled ? '1' : '0'],
        );

        return $enabled;
    }
}
