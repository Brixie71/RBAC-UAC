<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany<UserLevelAssignment, $this>
     */
    public function levelAssignments(): HasMany
    {
        return $this->hasMany(UserLevelAssignment::class, 'user_id');
    }

    /**
     * @return BelongsToMany<UserLevel, $this>
     */
    public function levels(): BelongsToMany
    {
        return $this->belongsToMany(UserLevel::class, 'user_level_assignments', 'user_id', 'user_level_id')
            ->withPivot(['system_id', 'assigned_by', 'created_at', 'updated_at']);
    }

    /**
     * @return HasOne<UserRoleAssignment, $this>
     */
    public function roleAssignment(): HasOne
    {
        return $this->hasOne(UserRoleAssignment::class, 'user_id');
    }

    /**
     * @return HasOne<UserTwoFactorAuthentication, $this>
     */
    public function twoFactorAuthentication(): HasOne
    {
        return $this->hasOne(UserTwoFactorAuthentication::class, 'user_id');
    }

    /**
     * @return HasMany<UserNotification, $this>
     */
    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class, 'user_id');
    }

    /**
     * @return HasMany<NotificationDelivery, $this>
     */
    public function notificationDeliveries(): HasMany
    {
        return $this->hasMany(NotificationDelivery::class, 'user_id');
    }

    /**
     * @return HasOne<UserNotificationPreference, $this>
     */
    public function notificationPreference(): HasOne
    {
        return $this->hasOne(UserNotificationPreference::class, 'user_id');
    }
}
