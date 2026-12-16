<?php

namespace App\Models;

use Database\Factories\UserLevelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserLevel extends Model
{
    /** @use HasFactory<UserLevelFactory> */
    use HasFactory;

    public const DEFAULT_ID = -2;

    public const ADMIN_ID = -1;

    protected $table = 'user_levels';

    protected $primaryKey = 'user_level_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'user_level_id',
        'level_name',
        'description',
        'system_id',
        'module_id',
    ];

    /**
     * @return BelongsTo<System, $this>
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(System::class, 'system_id', 'system_id');
    }

    /**
     * @return BelongsTo<UserLevelModule, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(UserLevelModule::class, 'module_id', 'module_id');
    }

    /**
     * @return HasMany<UserLevelPermission, $this>
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(UserLevelPermission::class, 'user_level_id', 'user_level_id');
    }

    /**
     * @return HasMany<UserLevelAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(UserLevelAssignment::class, 'user_level_id', 'user_level_id');
    }

    /**
     * @return BelongsToMany<UserRole, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(UserRole::class, 'user_role_levels', 'user_level_id', 'role_id');
    }
}
