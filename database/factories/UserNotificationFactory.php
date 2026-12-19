<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserNotification>
 */
class UserNotificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'sender_id' => null,
            'type' => 'system_announcement',
            'title' => fake()->sentence(4),
            'body' => fake()->sentence(12),
            'url' => null,
            'data' => null,
            'read_at' => null,
            'is_starred' => false,
        ];
    }

    public function read(): static
    {
        return $this->state(fn (array $attributes): array => [
            'read_at' => now(),
        ]);
    }

    public function starred(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_starred' => true,
        ]);
    }
}
