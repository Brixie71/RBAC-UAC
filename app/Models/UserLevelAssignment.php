<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLevelAssignment extends Model
{
    protected $table = 'user_level_assignments';

    protected $primaryKey = 'assignment_id';

    protected $fillable = [
        'system_id',
        'user_id',
        'user_level_id',
        'assigned_by',
    ];

    /**
     * @return BelongsTo<System, $this>
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(System::class, 'system_id', 'system_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * @return BelongsTo<UserLevel, $this>
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(UserLevel::class, 'user_level_id', 'user_level_id');
    }
}
