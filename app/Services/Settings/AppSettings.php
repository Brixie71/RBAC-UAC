<?php

namespace App\Services\Settings;

use App\Models\AppSetting;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cached key/value application settings with audited writes.
 *
 * All values are read from one cache entry and every write clears that entry.
 * Each changed key writes a settings.changed audit row containing the key,
 * old value, new value and request IP (never uploaded file contents).
 */
class AppSettings
{
    public const CACHE_KEY = 'uac.app_settings.all';

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return (array) config('theme.settings', []);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, function (): array {
            return AppSetting::query()
                ->get(['key', 'value'])
                ->mapWithKeys(static fn (AppSetting $setting): array => [
                    $setting->key => $setting->value,
                ])
                ->all();
        });

        if (! is_array($stored)) {
            $stored = [];
        }

        return array_replace($this->defaults(), $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }

        return $default ?? ($all[$key] ?? null);
    }

    public function boolean(string $key, bool $default = false): bool
    {
        $value = $this->get($key, $default);

        if (is_bool($value)) {
            return $value;
        }

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Persist several keys, auditing each key whose value changed.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed> Changed values keyed by setting key.
     */
    public function putMany(array $values, ?User $actor = null, ?string $ip = null): array
    {
        $known = array_keys($this->defaults());

        foreach (array_keys($values) as $key) {
            if (! in_array($key, $known, true)) {
                throw new InvalidArgumentException("Unknown application setting key [{$key}].");
            }
        }

        $current = $this->all();
        $changed = [];
        $ipAddress = $ip ?? (app()->bound('request') ? request()->ip() : null);

        DB::transaction(function () use ($values, $current, $actor, $ipAddress, &$changed): void {
            foreach ($values as $key => $value) {
                $old = $current[$key] ?? null;

                if ($this->sameValue($old, $value)) {
                    continue;
                }

                $setting = AppSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $value,
                        'updated_by' => $actor?->getKey(),
                    ],
                );

                $this->auditLogger->log(
                    $actor,
                    $setting,
                    'settings.changed',
                    ['key' => $key, 'old' => $old, 'ip' => $ipAddress],
                    ['key' => $key, 'new' => $value, 'ip' => $ipAddress],
                    'Setting changed: '.$key,
                );

                $changed[$key] = $value;
            }
        });

        if ($changed !== []) {
            Cache::forget(self::CACHE_KEY);
        }

        return $changed;
    }

    public function put(string $key, mixed $value, ?User $actor = null, ?string $ip = null): mixed
    {
        $this->putMany([$key => $value], $actor, $ip);

        return $this->get($key);
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function sameValue(mixed $left, mixed $right): bool
    {
        return json_encode($left) === json_encode($right);
    }
}
