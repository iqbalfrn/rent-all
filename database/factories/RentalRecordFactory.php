<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\RentalRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalRecord>
 */
class RentalRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * IMPORTANT: Rental records must never store rental prices or transaction amounts.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-1 month', '+1 month');
        $endDate = (clone $startDate)->modify('+' . fake()->numberBetween(1, 14) . ' days');

        return [
            'owner_id' => User::factory(),
            'listing_id' => Listing::factory(),
            'equipment_name_snapshot' => fake()->words(3, true),
            'renter_name' => fake()->name(),
            'renter_whatsapp' => '08' . fake()->numerify('##########'),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'status' => 'planned',
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that the rental is ongoing.
     */
    public function ongoing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'ongoing',
        ]);
    }

    /**
     * Indicate that the rental is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
        ]);
    }

    /**
     * Indicate that the rental is cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }
}
