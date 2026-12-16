<?php

namespace Database\Seeders;

use App\Models\System;
use App\Models\UserLevel;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use Illuminate\Database\Seeder;

class UacFoundationSeeder extends Seeder
{
    /**
     * Seed the UAC system, its reserved levels, and the anonymous home grant.
     */
    public function run(): void
    {
        $systemCode = (string) config('uac.system_code', 'UAC');

        $system = System::query()->updateOrCreate(
            ['system_code' => $systemCode],
            [
                'system_name' => 'User Access Control System',
                'description' => 'Users, permissions and roles',
            ],
        );

        $default = UserLevel::query()->updateOrCreate(
            ['user_level_id' => UserLevel::DEFAULT_ID],
            [
                'level_name' => 'Default',
                'description' => 'Anonymous / no grants',
                'system_id' => $system->system_id,
                'module_id' => null,
            ],
        );

        UserLevel::query()->updateOrCreate(
            ['user_level_id' => UserLevel::ADMIN_ID],
            [
                'level_name' => 'Administrator',
                'description' => 'Global bypass',
                'system_id' => $system->system_id,
                'module_id' => null,
            ],
        );

        UserLevelPermission::query()->updateOrCreate(
            [
                'user_level_id' => $default->user_level_id,
                'table_name' => '{'.$systemCode.'}Home.php',
            ],
            [
                'permission' => Allow::ALL->value & ~Allow::PUSH->value & ~Allow::IMPORT->value,
            ],
        );
    }
}
