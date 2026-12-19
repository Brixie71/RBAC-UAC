<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailVerificationRequest extends Model
{
    public const STATE_ISSUED = 'issued';

    public const STATE_CONSUMED = 'consumed';

    public const STATE_EXPIRED = 'expired';

    public const STATE_INVALIDATED = 'invalidated';

    public const PURPOSE_ACCOUNT_ACTIVATION = 'account_activation';

    public const PURPOSE_EMAIL_CHANGE = 'email_change';

    protected $table = 'email_verification_requests';

    protected $fillable = [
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
    ];

    protected $hidden = [
        'token_hash',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOutstanding(): bool
    {
        return $this->state === self::STATE_ISSUED;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'issued_at' => 'datetime',
            'failed_attempts' => 'integer',
            'consumed_at' => 'datetime',
            'expired_at' => 'datetime',
            'invalidated_at' => 'datetime',
        ];
    }
}
