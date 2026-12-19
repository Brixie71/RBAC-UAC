<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationLinkRequest extends Model
{
    public const METHOD_INVITATION_LINK = 'invitation_link';

    public const METHOD_DIRECT_ACCOUNT_SETUP = 'direct_account_setup';

    protected $table = 'invitation_link_requests';

    protected $fillable = [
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
    ];

    protected $hidden = [
        'token_hash',
    ];

    /**
     * @return BelongsTo<UserInvitation, $this>
     */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(UserInvitation::class, 'user_invitation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<NotificationDelivery, $this>
     */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(NotificationDelivery::class, 'delivery_id');
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'credential_generation' => 'integer',
        ];
    }
}
