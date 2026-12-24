<?php

namespace App\Models;

use Database\Factories\UserRoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UserRole extends Model
{
    /** @use HasFactory<UserRoleFactory> */
    use HasFactory;

    protected $table = 'user_roles';

    protected $primaryKey = 'role_id';

    protected $fillable = [
        'role_name',
        'role_description',
    ];

    /**
     * @return BelongsToMany<UserLevel, $this>
     */
    public function levels(): BelongsToMany
    {
        return $this->belongsToMany(UserLevel::class, 'user_role_levels', 'role_id', 'user_level_id');
    }

    /**
     * @return HasOne<RoleThemePolicy, $this>
     */
    public function themePolicy(): HasOne
    {
        return $this->hasOne(RoleThemePolicy::class, 'role_id', 'role_id');
    }

    /**
     * @return HasMany<UserRoleAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class, 'role_id', 'role_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_role_assignments', 'role_id', 'user_id')
            ->withTimestamps();
    }
}
