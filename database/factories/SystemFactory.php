<?php

namespace Database\Factories;

use App\Models\System;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<System>
 */
class SystemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'system_name' => fake()->words(2, true),
            'system_code' => strtoupper(fake()->unique()->lexify('S??')),
            'description' => fake()->sentence(),
            'level_permissions' => null,
        ];
    }
}
