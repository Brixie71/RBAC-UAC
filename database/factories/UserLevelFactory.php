<?php

namespace Database\Factories;

use App\Models\System;
use App\Models\UserLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserLevel>
 */
class UserLevelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_level_id' => fake()->unique()->numberBetween(100, 1499),
            'level_name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'system_id' => System::factory(),
            'module_id' => null,
        ];
    }

    public function defaultLevel(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_level_id' => UserLevel::DEFAULT_ID,
            'level_name' => 'Default',
            'description' => 'Anonymous / no grants',
        ]);
    }

    public function administrator(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_level_id' => UserLevel::ADMIN_ID,
            'level_name' => 'Administrator',
            'description' => 'Global bypass',
        ]);
    }
}
