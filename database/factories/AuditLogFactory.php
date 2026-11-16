<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor_id' => User::factory(),
            'actor_username' => fake()->regexify('[a-z]{4,8}_[0-9]{3,4}'),
            'actor_role' => 'owner',
            'action' => 'listing.created',
            'target_type' => 'App\Models\Listing',
            'target_id' => fake()->randomNumber(5),
            'old_values' => null,
            'new_values' => ['equipment_name' => fake()->words(3, true)],
            'metadata' => ['ip' => fake()->ipv4()],
            'created_at' => now(),
        ];
    }
}
