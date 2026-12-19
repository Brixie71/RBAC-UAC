<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserEmailAddress extends Model
{
    public const STATUS_CURRENT = 'current';

    public const STATUS_RESERVED = 'reserved';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PREVIOUS = 'previous';

    protected $table = 'user_email_addresses';

    protected $fillable = [
        'user_id',
        'email',
        'status',
        'verified_at',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }
}
