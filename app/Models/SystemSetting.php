<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $table = 'system_settings';

    protected $fillable = [
        'setting_key',
        'setting_value',
    ];

    /**
     * Read a boolean setting, falling back when the key is absent.
     */
    public static function boolean(string $key, bool $default = false): bool
    {
        $value = static::query()
            ->where('setting_key', $key)
            ->value('setting_value');

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
