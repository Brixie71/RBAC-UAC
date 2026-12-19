<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The optional notification categories a user can switch off, plus in-app
 * pop-up display preferences.
 *
 * Security and account activity notifications are mandatory and have no
 * stored preference. A user without a preference row receives system
 * announcements, pop-ups, and the default sound, matching the column defaults
 * for new accounts.
 */
class UserNotificationPreference extends Model
{
    public const CATEGORY_SYSTEM_ANNOUNCEMENTS = 'system_announcements';

    public const DEFAULT_POPUP_DURATION_SECONDS = 5;

    public const MIN_POPUP_DURATION_SECONDS = 1;

    public const MAX_POPUP_DURATION_SECONDS = 10;

    public const DEFAULT_POPUP_ENABLED = true;

    public const DEFAULT_POPUP_STACK_SIZE = 3;

    public const MIN_POPUP_STACK_SIZE = 1;

    public const MAX_POPUP_STACK_SIZE = 5;

    public const DEFAULT_POPUP_WIDTH_PX = 448;

    public const MIN_POPUP_WIDTH_PX = 320;

    public const MAX_POPUP_WIDTH_PX = 640;

    public const DEFAULT_NOTIFICATION_SOUND = 'chime';

    public const NOTIFICATION_SOUND_CHIME = 'chime';

    public const NOTIFICATION_SOUND_BELL = 'bell';

    public const NOTIFICATION_SOUND_PING = 'ping';

    public const NOTIFICATION_SOUND_POP = 'pop';

    public const NOTIFICATION_SOUND_NONE = 'none';

    /**
     * @var list<string>
     */
    public const NOTIFICATION_SOUNDS = [
        self::NOTIFICATION_SOUND_CHIME,
        self::NOTIFICATION_SOUND_BELL,
        self::NOTIFICATION_SOUND_PING,
        self::NOTIFICATION_SOUND_POP,
        self::NOTIFICATION_SOUND_NONE,
    ];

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
        'notification_popup_duration_seconds',
        'notification_popup_enabled',
        'notification_popup_stack_size',
        'notification_popup_width_px',
        'notification_sound',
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
            'notification_popup_duration_seconds' => 'integer',
            'notification_popup_enabled' => 'boolean',
            'notification_popup_stack_size' => 'integer',
            'notification_popup_width_px' => 'integer',
        ];
    }
}
