<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'category_id' => Category::factory(),
            'region_id' => Region::factory(),
            'equipment_name' => fake()->words(3, true),
            'description' => fake()->paragraph(),
            'condition' => 'good',
            'rental_price' => fake()->randomFloat(2, 50000, 500000),
            'rental_price_unit' => 'day',
            'rental_terms' => fake()->sentence(),
            'area_detail' => fake()->streetAddress(),
            'status' => 'published',
            'suspended_from_status' => null,
            'suspend_reason_category' => null,
            'suspend_reason_details' => null,
        ];
    }

    /**
     * Indicate that the listing is unavailable.
     */
    public function unavailable(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'unavailable',
        ]);
    }

    /**
     * Indicate that the listing is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'archived',
        ]);
    }

    /**
     * Indicate that the listing is suspended.
     */
    public function suspended(string $fromStatus = 'published', string $reasonCategory = 'policy_violation'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'suspended',
            'suspended_from_status' => $fromStatus,
            'suspend_reason_category' => $reasonCategory,
            'suspend_reason_details' => 'Administrative suspension',
        ]);
    }
}
