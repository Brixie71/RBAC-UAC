<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /**
     * Keys that must never be persisted in audit snapshots.
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'token_hash',
        'access_token',
        'refresh_token',
        'verification_token',
        'reset_token',
        'secret',
        'client_secret',
        'authorization',
        'remember_token',
        'credential',
        'credentials',
        'recovery_code',
        'recovery_code_hash',
    ];

    /**
     * Record an audit event for a subject with sanitized value snapshots.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function log(
        ?User $actor,
        Model $subject,
        string $action,
        array $oldValues = [],
        array $newValues = [],
        ?string $description = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'description' => $description,
            'old_values' => $this->sanitize($oldValues),
            'new_values' => $this->sanitize($newValues),
        ]);
    }

    /**
     * Remove sensitive fields recursively from audit snapshot values.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitize(array $values): array
    {
        $safeValues = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $value = $this->sanitize($value);
            }

            $safeValues[$key] = $value;
        }

        return $safeValues;
    }
}
