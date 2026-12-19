<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserInvitation extends Model
{
    public const METHOD_INVITATION_LINK = 'invitation_link';

    public const METHOD_DIRECT_ACCOUNT_SETUP = 'direct_account_setup';

    public const ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY = 'password_setup_only';

    public const ACCEPTANCE_FLOW_REVIEW_THEN_PASSWORD = 'review_then_password';

    protected $table = 'user_invitations';

    protected $fillable = [
        'user_id',
        'invited_email',
        'token_hash',
        'expires_at',
        'accepted_at',
        'revoked_at',
        'created_by',
        'method',
        'acceptance_flow',
        'credential_generation',
        'recovery_code_hash',
        'recovery_code_expires_at',
        'recovery_attempts',
        'recovery_locked_until',
        'sent_count',
        'last_sent_at',
        'cancelled_reason',
        'cancelled_by',
        'expired_notified_at',
    ];

    protected $hidden = [
        'token_hash',
        'recovery_code_hash',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * @return HasMany<InvitationLinkRequest, $this>
     */
    public function linkRequests(): HasMany
    {
        return $this->hasMany(InvitationLinkRequest::class, 'user_invitation_id');
    }

    public function isCancelled(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function state(): string
    {
        return match (true) {
            $this->isCancelled() => 'cancelled',
            $this->isAccepted() => 'accepted',
            default => $this->isExpired() ? 'expired' : 'pending',
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
            'recovery_code_expires_at' => 'datetime',
            'recovery_locked_until' => 'datetime',
            'last_sent_at' => 'datetime',
            'expired_notified_at' => 'datetime',
            'credential_generation' => 'integer',
            'recovery_attempts' => 'integer',
            'sent_count' => 'integer',
        ];
    }
}
