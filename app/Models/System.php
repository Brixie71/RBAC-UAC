<?php

namespace App\Models;

use Database\Factories\SystemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class System extends Model
{
    /** @use HasFactory<SystemFactory> */
    use HasFactory;

    protected $table = 'systems';

    protected $primaryKey = 'system_id';

    protected $fillable = [
        'system_name',
        'system_code',
        'description',
        'level_permissions',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level_permissions' => 'array',
        ];
    }

    /**
     * @return HasMany<UserLevelModule, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(UserLevelModule::class, 'system_id', 'system_id')
            ->orderBy('display_order')
            ->orderBy('module_name');
    }

    /**
     * @return HasMany<UserLevel, $this>
     */
    public function levels(): HasMany
    {
        return $this->hasMany(UserLevel::class, 'system_id', 'system_id');
    }

    /**
     * @return HasMany<UserLevelAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(UserLevelAssignment::class, 'system_id', 'system_id');
    }
}
