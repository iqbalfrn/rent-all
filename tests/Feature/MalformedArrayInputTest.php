<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Region;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class MalformedArrayInputTest extends TestCase
{
    use CreatesOwnerListingSchema;

    private User $admin;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();
        Storage::fake('public');

        $this->admin = User::factory()->admin()->create();
        $this->owner = User::factory()->create();
    }

    public function test_public_catalog_ignores_array_search_and_sort_parameters(): void
    {
        Listing::factory()->create(['equipment_name' => 'Visible cordless drill']);

        $this->get('/equipment?search[]=drill&sort[]=price_asc')
            ->assertOk()
            ->assertSee('Visible cordless drill')
            ->assertViewHas('current', fn (array $current): bool => $current['search'] === '' && $current['sort'] === 'newest');
    }

    public function test_owner_rental_index_ignores_array_filter_parameters(): void
    {
        $this->actingAs($this->owner)
            ->get('/owner/rentals?search[]=x&status[]=planned')
            ->assertOk();
    }

    public function test_admin_index_pages_ignore_array_filter_parameters(): void
    {
        $urls = [
            '/admin/listings?search[]=x&status[]=x&category[]=1&region[]=1',
            '/admin/categories?search[]=x&status[]=x&hierarchy[]=x',
            '/admin/regions?search[]=x&status[]=x&hierarchy[]=x',
            '/admin/rentals?search[]=x&status[]=x&owner[]=1',
            '/admin/users?search[]=x&role[]=x&status[]=x',
        ];

        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_array_filter_falls_back_to_unfiltered_results(): void
    {
        Category::factory()->count(2)->create();

        $this->actingAs($this->admin)
            ->get('/admin/categories?search[]=nothing-matches')
            ->assertOk()
            ->assertViewHas('categories', fn ($categories): bool => $categories->total() === 2);
    }

    public function test_category_slug_array_is_rejected_by_validation(): void
    {
        $category = Category::factory()->create(['slug' => 'original-slug']);

        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Power Tools',
                'slug' => ['power-tools'],
                'description' => 'Power tools for rent.',
                'icon' => 'wrench',
                'parent_id' => '',
            ])
            ->assertSessionHasErrors('slug');

        $this->actingAs($this->admin)
            ->patch(route('admin.categories.update', $category), [
                'name' => 'Power Tools',
                'slug' => ['power-tools'],
                'description' => 'Power tools for rent.',
                'icon' => 'wrench',
                'parent_id' => '',
            ])
            ->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('categories', 1);
        $this->assertSame('original-slug', $category->fresh()->slug);
    }

    public function test_region_slug_array_is_rejected_by_validation(): void
    {
        $region = Region::factory()->create(['slug' => 'original-slug']);

        $this->actingAs($this->admin)
            ->post(route('admin.regions.store'), ['name' => 'Jakarta', 'slug' => ['jakarta'], 'parent_id' => ''])
            ->assertSessionHasErrors('slug');

        $this->actingAs($this->admin)
            ->patch(route('admin.regions.update', $region), ['name' => 'Jakarta', 'slug' => ['jakarta'], 'parent_id' => ''])
            ->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('regions', 1);
        $this->assertSame('original-slug', $region->fresh()->slug);
    }

    public function test_listing_price_unit_array_is_rejected_by_validation(): void
    {
        $this->actingAs($this->owner)
            ->post(route('owner.listings.store'), [
                'equipment_name' => 'Test Excavator',
                'description' => 'A well-maintained excavator for rent.',
                'condition' => 'good',
                'category_id' => Category::factory()->create()->id,
                'region_id' => Region::factory()->create()->id,
                'rental_price' => '150000',
                'rental_price_unit' => ['day'],
                'area_detail' => 'Jl. Merdeka No. 1',
                'status' => 'unavailable',
            ])
            ->assertSessionHasErrors('rental_price_unit');

        $this->assertDatabaseCount('listings', 0);
    }
}
