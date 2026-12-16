<?php

namespace Database\Factories;

use App\Models\UserLevel;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserLevelPermission>
 */
class UserLevelPermissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_level_id' => UserLevel::factory(),
            'table_name' => '{UAC}users',
            'permission' => Allow::VIEW->value,
        ];
    }

    public function forTable(string $tableName, int $permission): static
    {
        return $this->state(fn (array $attributes) => [
            'table_name' => $tableName,
            'permission' => $permission,
        ]);
    }
}
