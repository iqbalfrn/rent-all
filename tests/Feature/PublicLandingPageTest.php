<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicLandingPageTest extends TestCase
{
    public function test_landing_page_uses_public_layout_and_renders_all_sections(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('welcome')
            ->assertSee('The right equipment for your next project.')
            ->assertSee('Explore Equipment')
            ->assertSee('Register Equipment')
            ->assertSee('Search preview')
            ->assertSee('Search by tool or task')
            ->assertSee('Temporary category examples')
            ->assertSee('Illustrative equipment')
            ->assertSee('Mock examples only. No live listings, owners, or availability are shown.')
            ->assertSee('How equipment rental works')
            ->assertSee('Find what you need')
            ->assertSee('Connect with an owner')
            ->assertSee('Get to your project')
            ->assertSee('Footer navigation')
            ->assertSee('loading="lazy"', false)
            ->assertSee('width="720"', false)
            ->assertSee('height="540"', false)
            ->assertDontSee('dark:');
    }
}