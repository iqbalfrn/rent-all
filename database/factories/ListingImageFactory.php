<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\ListingImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ListingImage>
 */
class ListingImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'image_path' => 'listings/' . fake()->uuid() . '.webp',
            'mime_type' => 'image/webp',
            'file_size' => fake()->numberBetween(50000, 2000000),
            'sort_order' => 1,
        ];
    }
}
