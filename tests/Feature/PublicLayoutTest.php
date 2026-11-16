<?php

namespace Tests\Feature;

use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class PublicLayoutTest extends TestCase
{
    use CreatesOwnerListingSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();
    }

    public function test_home_page_uses_the_light_public_shell(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('RENT-ALL')
            ->assertSee('Primary navigation')
            ->assertSee('Equipment Catalog')
            ->assertSee('Login')
            ->assertSee('Register')
            ->assertSee('Footer navigation')
            ->assertSee('A platform that brings equipment owners and renters together.')
            ->assertSee('color-scheme" content="light', false)
            ->assertSee('sticky top-0', false)
            ->assertSee('x-on:keydown.escape.window', false)
            ->assertSee('aria-label="Toggle navigation"', false)
            ->assertSee('aria-controls="primary-mobile-navigation"', false)
            ->assertSee('x-cloak', false)
            ->assertSee('md:hidden', false)
            ->assertSee('md:flex', false)
            ->assertDontSee('dark:');
    }
}
