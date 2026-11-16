<?php

namespace Tests\Feature\Owner;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Region;
use App\Models\User;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class OwnerListingPriceTest extends TestCase
{
    use CreatesOwnerListingSchema;

    private User $owner;

    private Category $category;

    private Region $region;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();

        $this->owner = User::factory()->owner()->create();
        $this->category = Category::factory()->create();
        $this->region = Region::factory()->create();
    }

    public function test_rental_price_and_unit_are_required(): void
    {
        $payload = $this->payload();
        unset($payload['rental_price'], $payload['rental_price_unit']);

        $response = $this->actingAs($this->owner)->post(route('owner.listings.store'), $payload);

        $response->assertSessionHasErrors(['rental_price', 'rental_price_unit']);
        $this->assertSame(0, Listing::count());
    }

    public function test_valid_integer_price_is_accepted(): void
    {
        $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
            'rental_price' => '250000',
        ]))->assertSessionHasNoErrors();

        $listing = Listing::firstOrFail();
        $this->assertSame('250000.00', $listing->rental_price);
        $this->assertSame('day', $listing->rental_price_unit);
    }

    public function test_zero_price_is_accepted(): void
    {
        $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
            'rental_price' => '0',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('0.00', Listing::firstOrFail()->rental_price);
    }

    public function test_maximum_safe_integer_price_is_accepted(): void
    {
        $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
            'rental_price' => '9999999999',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('9999999999.00', Listing::firstOrFail()->rental_price);
    }

    public function test_letters_are_rejected(): void
    {
        $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
            'rental_price' => 'abc',
        ]))->assertSessionHasErrors('rental_price');

        $this->assertSame(0, Listing::count());
    }

    public function test_decimals_are_rejected(): void
    {
        foreach (['150000.50', '150000.00', '150000,5'] as $decimal) {
            $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
                'rental_price' => $decimal,
            ]))->assertSessionHasErrors('rental_price');
        }

        $this->assertSame(0, Listing::count());
    }

    public function test_negative_price_is_rejected(): void
    {
        $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
            'rental_price' => '-5',
        ]))->assertSessionHasErrors('rental_price');

        $this->assertSame(0, Listing::count());
    }

    public function test_overflow_prices_are_rejected(): void
    {
        foreach (['10000000000', '99999999999999999999'] as $overflow) {
            $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
                'rental_price' => $overflow,
            ]))->assertSessionHasErrors('rental_price');
        }

        $this->assertSame(0, Listing::count());
    }

    public function test_edit_form_shows_existing_integer_price_without_decimals(): void
    {
        $listing = Listing::factory()->create([
            'owner_id' => $this->owner->id,
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
            'rental_price' => 150000,
            'rental_price_unit' => 'day',
            'status' => 'unavailable',
        ]);

        $this->actingAs($this->owner)->get(route('owner.listings.edit', $listing))
            ->assertOk()
            ->assertSee('name="rental_price"', false)
            ->assertSee('value="150000"', false)
            ->assertSee('type="number"', false)
            ->assertSee('step="1"', false)
            ->assertSee('min="0"', false);
    }

    public function test_update_keeps_existing_price_when_resubmitted_unchanged(): void
    {
        $listing = Listing::factory()->create([
            'owner_id' => $this->owner->id,
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
            'rental_price' => 150000,
            'rental_price_unit' => 'day',
            'status' => 'unavailable',
        ]);

        $this->actingAs($this->owner)->put(route('owner.listings.update', $listing), $this->payload([
            'rental_price' => '150000',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('150000.00', $listing->fresh()->rental_price);

        $this->actingAs($this->owner)->put(route('owner.listings.update', $listing), $this->payload([
            'rental_price' => '175000',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('175000.00', $listing->fresh()->rental_price);
    }

    public function test_validation_error_returns_the_submitted_value(): void
    {
        $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
            'rental_price' => '12abc',
        ]))->assertSessionHasErrors('rental_price');

        $this->actingAs($this->owner)->get(route('owner.listings.create'))
            ->assertOk()
            ->assertSee('value="12abc"', false);
    }

    public function test_price_unit_still_works_as_before(): void
    {
        $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
            'rental_price' => '500000',
            'rental_price_unit' => 'week',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('week', Listing::firstOrFail()->rental_price_unit);

        $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
            'rental_price' => '500000',
            'rental_price_unit' => str_repeat('x', 21),
        ]))->assertSessionHasErrors('rental_price_unit');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'equipment_name' => 'Price Excavator',
            'description' => 'An excavator with a price.',
            'condition' => 'good',
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
            'rental_price' => '150000',
            'rental_price_unit' => 'day',
            'area_detail' => 'Jl. Merdeka No. 1',
            'status' => 'unavailable',
        ], $overrides);
    }
}
