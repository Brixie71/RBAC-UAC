<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailVerificationAttemptCounter extends Model
{
    protected $table = 'email_verification_attempt_counters';

    protected $fillable = [
        'user_id',
        'purpose',
        'failed_attempts',
        'locked_until',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isLocked(?DateTimeInterface $now = null): bool
    {
        return $this->locked_until !== null
            && $this->locked_until->greaterThan($now ?? now());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'failed_attempts' => 'integer',
            'locked_until' => 'datetime',
        ];
    }
}
