<?php

namespace App\Models;

use Database\Factories\UserLevelPermissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLevelPermission extends Model
{
    /** @use HasFactory<UserLevelPermissionFactory> */
    use HasFactory;

    protected $table = 'user_level_permissions';

    protected $primaryKey = 'permission_id';

    protected $fillable = [
        'user_level_id',
        'table_name',
        'permission',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'permission' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<UserLevel, $this>
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(UserLevel::class, 'user_level_id', 'user_level_id');
    }
}
