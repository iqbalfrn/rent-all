<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class PublicLandingPageTest extends TestCase
{
    use CreatesOwnerListingSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();
    }

    public function test_landing_page_uses_public_layout_and_renders_all_sections(): void
    {
        Category::factory()->create([
            'name' => 'Power tools',
            'description' => 'Drills and drivers for every project.',
        ]);
        $listing = Listing::factory()->create(['equipment_name' => 'Cordless drill']);
        ListingImage::factory()->for($listing)->create();

        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('welcome')
            ->assertSee('Professional equipment to run your business.')
            ->assertSee('images/hero-espresso-machine-1200.webp', false)
            ->assertDontSee('images.unsplash.com', false)
            ->assertSee('Explore Equipment')
            ->assertSee('Register Equipment')
            ->assertSee('What are you working on?')
            ->assertSee('Search by tool or task')
            ->assertSee('action="'.route('catalog.index').'"', false)
            ->assertSee('Power tools')
            ->assertSee('Recently added equipment')
            ->assertSee('Cordless drill')
            ->assertSee('How equipment rental works')
            ->assertSee('Find what you need')
            ->assertSee('Connect with an owner')
            ->assertSee('Get to your project')
            ->assertSee('Footer navigation')
            ->assertSee('loading="lazy"', false)
            ->assertSee('width="720"', false)
            ->assertSee('height="540"', false)
            ->assertDontSee('Search preview')
            ->assertDontSee('Temporary category examples')
            ->assertDontSee('Illustrative equipment')
            ->assertDontSee('Mock examples only')
            ->assertDontSee('dark:');
    }
}
