<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleThemePolicy extends Model
{
    protected $table = 'role_theme_policies';

    protected $fillable = [
        'role_id',
        'allow_customization',
        'forced_theme',
        'allowed_accents',
        'font_size_min',
        'font_size_max',
        'default_theme',
        'menu_items',
        'dashboard_widgets',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allow_customization' => 'boolean',
            'allowed_accents' => 'array',
            'font_size_min' => 'integer',
            'font_size_max' => 'integer',
            'menu_items' => 'array',
            'dashboard_widgets' => 'array',
        ];
    }

    /**
     * @return BelongsTo<UserRole, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(UserRole::class, 'role_id', 'role_id');
    }
}
