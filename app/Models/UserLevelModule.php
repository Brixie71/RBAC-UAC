<?php

namespace App\Models;

use Database\Factories\UserLevelModuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserLevelModule extends Model
{
    /** @use HasFactory<UserLevelModuleFactory> */
    use HasFactory;

    protected $table = 'user_level_module';

    protected $primaryKey = 'module_id';

    protected $fillable = [
        'module_name',
        'system_id',
        'display_order',
    ];

    /**
     * @return BelongsTo<System, $this>
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(System::class, 'system_id', 'system_id');
    }

    /**
     * @return HasMany<UserLevel, $this>
     */
    public function levels(): HasMany
    {
        return $this->hasMany(UserLevel::class, 'module_id', 'module_id');
    }
}
