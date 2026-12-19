<?php

namespace App\Models;

use Database\Factories\UserNotificationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One notification history entry for a recipient.
 *
 * Received rows belong to the recipient (`user_id`) and may name the actor who
 * triggered them (`sender_id`). A sender's own announcement is recorded with
 * `sender_id` equal to `user_id`; it is shown as Delivered history but excluded
 * from the recipient inbox, unread badge, and pop-ups. `read_at` marks when the
 * recipient opened a received notification.
 */
class UserNotification extends Model
{
    /** @use HasFactory<UserNotificationFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'user_notifications';

    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id',
        'sender_id',
        'type',
        'title',
        'body',
        'url',
        'data',
        'read_at',
        'is_starred',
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
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    public function scopeRead(Builder $query): void
    {
        $query->whereNotNull('read_at');
    }

    public function scopeStarred(Builder $query): void
    {
        $query->where('is_starred', true);
    }

    /**
     * Received notifications only: system/security rows and notifications sent
     * by another account. Sender-owned delivered copies are excluded.
     */
    public function scopeReceived(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->whereNull('sender_id')
                ->orWhereColumn('sender_id', '!=', 'user_id');
        });
    }

    /**
     * Mark this notification as read. Repeated calls keep the first timestamp.
     */
    public function markAsRead(): void
    {
        if ($this->read_at !== null) {
            return;
        }

        $this->forceFill(['read_at' => now()])->save();
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    public function isStarred(): bool
    {
        return (bool) $this->is_starred;
    }

    public function toggleStar(): void
    {
        $this->forceFill(['is_starred' => ! $this->isStarred()])->save();
    }

    public function isSentBy(User $user): bool
    {
        return $this->sender_id !== null && (int) $this->sender_id === (int) $user->getKey();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sender_id' => 'integer',
            'data' => 'array',
            'read_at' => 'datetime',
            'is_starred' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}
