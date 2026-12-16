<?php

namespace Database\Factories;

use App\Models\System;
use App\Models\UserLevelModule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserLevelModule>
 */
class UserLevelModuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'module_name' => fake()->unique()->words(2, true),
            'system_id' => System::factory(),
            'display_order' => 0,
        ];
    }
}
