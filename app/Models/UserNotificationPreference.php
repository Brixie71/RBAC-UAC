<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The optional notification categories a user can switch off.
 *
 * Security and account activity notifications are mandatory and have no
 * stored preference. A user without a preference row receives system
 * announcements, matching the column default for new accounts.
 */
class UserNotificationPreference extends Model
{
    public const CATEGORY_SYSTEM_ANNOUNCEMENTS = 'system_announcements';

    /**
     * The categories that consult a stored preference. Security notifications
     * are mandatory and never appear here.
     *
     * @var list<string>
     */
    public const OPTIONAL_CATEGORIES = [
        self::CATEGORY_SYSTEM_ANNOUNCEMENTS,
    ];

    protected $table = 'user_notification_preferences';

    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id',
        'system_announcements_enabled',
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
            'system_announcements_enabled' => 'boolean',
        ];
    }
}
