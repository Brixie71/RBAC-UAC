<?php

namespace Database\Seeders;

use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the UAC foundation and a local administrator account.
     */
    public function run(): void
    {
        $this->call(UacFoundationSeeder::class);

        $system = System::query()
            ->where('system_code', config('uac.system_code', 'UAC'))
            ->firstOrFail();

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'UAC Administrator',
                'password' => Hash::make('password'),
            ],
        );

        foreach ([UserLevel::ADMIN_ID, UserLevel::DEFAULT_ID] as $levelId) {
            UserLevelAssignment::query()->firstOrCreate(
                [
                    'user_id' => $admin->id,
                    'user_level_id' => $levelId,
                ],
                [
                    'system_id' => $system->system_id,
                    'assigned_by' => $admin->id,
                ],
            );
        }
    }
}
