<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserEmailAddress;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'account_status' => 'active',
            'password_reset_required' => false,
        ];
    }

    /**
     * Keep the current email registry aligned for active factory accounts.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            if ($user->account_status !== 'active') {
                return;
            }

            UserEmailAddress::query()->firstOrCreate(
                [
                    'user_id' => $user->getKey(),
                    'email' => $user->email,
                ],
                [
                    'status' => UserEmailAddress::STATUS_CURRENT,
                    'verified_at' => $user->email_verified_at,
                ],
            );
        });
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
