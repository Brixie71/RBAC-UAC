<?php

namespace App\Services\Settings;

use App\Models\User;
use Illuminate\Support\Facades\Validator;

/**
 * Operational settings: session idle timeout, password policy, maintenance note.
 */
class OperationalSettings
{
    public const DEFAULT_SESSION_TIMEOUT_MINUTES = 120;

    public const DEFAULT_IDLE_WARNING_SECONDS = 60;

    public const DEFAULT_PASSWORD_MIN_LENGTH = 12;

    public function __construct(
        private readonly AppSettings $settings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $all = $this->settings->all();

        return [
            'session_timeout_minutes' => $this->intValue($all['operations.session_timeout_minutes'] ?? null, self::DEFAULT_SESSION_TIMEOUT_MINUTES, 5, 480),
            'idle_warning_seconds' => $this->intValue($all['operations.idle_warning_seconds'] ?? null, self::DEFAULT_IDLE_WARNING_SECONDS, 10, 300),
            'password_min_length' => $this->intValue($all['operations.password_min_length'] ?? null, self::DEFAULT_PASSWORD_MIN_LENGTH, 8, 64),
            'password_require_mixed_case' => (bool) ($all['operations.password_require_mixed_case'] ?? true),
            'password_require_number' => (bool) ($all['operations.password_require_number'] ?? true),
            'password_require_symbol' => (bool) ($all['operations.password_require_symbol'] ?? true),
            'maintenance_message' => is_string($all['operations.maintenance_message'] ?? null) ? $all['operations.maintenance_message'] : null,
        ];
    }

    public function sessionTimeoutMinutes(): int
    {
        return $this->all()['session_timeout_minutes'];
    }

    public function idleWarningSeconds(): int
    {
        return $this->all()['idle_warning_seconds'];
    }

    public function passwordMinLength(): int
    {
        return $this->all()['password_min_length'];
    }

    public function passwordRequiresMixedCase(): bool
    {
        return $this->all()['password_require_mixed_case'];
    }

    public function passwordRequiresNumber(): bool
    {
        return $this->all()['password_require_number'];
    }

    public function passwordRequiresSymbol(): bool
    {
        return $this->all()['password_require_symbol'];
    }

    public function maintenanceMessage(): ?string
    {
        $message = $this->all()['maintenance_message'];

        return is_string($message) && trim($message) !== '' ? trim($message) : null;
    }

    /**
     * Human-readable password rule hint for login and password screens.
     */
    public function passwordRulesSummary(): string
    {
        $rules = ['at least '.$this->passwordMinLength().' characters'];
        $chars = [];

        if ($this->passwordRequiresMixedCase()) {
            $chars[] = 'uppercase and lowercase letters';
        }

        if ($this->passwordRequiresNumber()) {
            $chars[] = 'a number';
        }

        if ($this->passwordRequiresSymbol()) {
            $chars[] = 'a symbol';
        }

        if ($chars !== []) {
            $rules[] = 'including '.implode(', ', $chars);
        }

        return 'Use '.implode(' ', $rules).'.';
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function validate(array $input): array
    {
        return Validator::make($input, [
            'session_timeout_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'idle_warning_seconds' => ['required', 'integer', 'min:10', 'max:300'],
            'password_min_length' => ['required', 'integer', 'min:8', 'max:64'],
            'password_require_mixed_case' => ['sometimes', 'boolean'],
            'password_require_number' => ['sometimes', 'boolean'],
            'password_require_symbol' => ['sometimes', 'boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:2000'],
        ])->validate();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function update(array $input, ?User $actor = null): array
    {
        $validated = $this->validate($input);
        $current = $this->all();

        $boolean = static function (string $key) use ($validated, $current): bool {
            if (! array_key_exists($key, $validated)) {
                return (bool) ($current[$key] ?? false);
            }

            return filter_var($validated[$key], FILTER_VALIDATE_BOOLEAN);
        };

        $values = [
            'operations.session_timeout_minutes' => (int) $validated['session_timeout_minutes'],
            'operations.idle_warning_seconds' => (int) $validated['idle_warning_seconds'],
            'operations.password_min_length' => (int) $validated['password_min_length'],
            'operations.password_require_mixed_case' => $boolean('password_require_mixed_case'),
            'operations.password_require_number' => $boolean('password_require_number'),
            'operations.password_require_symbol' => $boolean('password_require_symbol'),
            'operations.maintenance_message' => is_string($validated['maintenance_message'] ?? null) && trim($validated['maintenance_message']) !== ''
                ? trim($validated['maintenance_message'])
                : null,
        ];

        $this->settings->putMany($values, $actor);

        return $this->all();
    }

    private function intValue(mixed $value, int $default, int $min, int $max): int
    {
        if (! is_numeric($value)) {
            return $default;
        }

        return max($min, min($max, (int) $value));
    }
}
