<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\Region;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class PublicEquipmentCatalogTest extends TestCase
{
    use CreatesOwnerListingSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();
    }

    public function test_catalog_shows_only_published_listings_from_active_owners(): void
    {
        Listing::factory()->create(['equipment_name' => 'Visible cordless drill']);
        Listing::factory()->unavailable()->create(['equipment_name' => 'Hidden unavailable mixer']);
        Listing::factory()->archived()->create(['equipment_name' => 'Hidden archived sander']);
        Listing::factory()->suspended()->create(['equipment_name' => 'Hidden suspended saw']);
        Listing::factory()->create([
            'equipment_name' => 'Hidden inactive owner pump',
            'owner_id' => User::factory()->inactive(),
        ]);
        Listing::factory()->create([
            'equipment_name' => 'Hidden admin owned generator',
            'owner_id' => User::factory()->admin(),
        ]);

        $response = $this->get('/equipment');

        $response->assertOk()
            ->assertViewIs('catalog.index')
            ->assertSee('Visible cordless drill')
            ->assertDontSee('Hidden unavailable mixer')
            ->assertDontSee('Hidden archived sander')
            ->assertDontSee('Hidden suspended saw')
            ->assertDontSee('Hidden inactive owner pump')
            ->assertDontSee('Hidden admin owned generator');
    }

    public function test_catalog_hides_listings_with_inactive_taxonomy(): void
    {
        $inactiveCategory = Category::factory()->inactive()->create();
        $inactiveParentCategory = Category::factory()->inactive()->create();
        $activeChildCategory = Category::factory()->create(['parent_id' => $inactiveParentCategory->id]);
        $inactiveRegion = Region::factory()->inactive()->create();
        $inactiveParentRegion = Region::factory()->inactive()->create();
        $activeChildRegion = Region::factory()->create(['parent_id' => $inactiveParentRegion->id]);

        Listing::factory()->create(['equipment_name' => 'Visible baseline tool']);
        Listing::factory()->create(['equipment_name' => 'Hidden category tool', 'category_id' => $inactiveCategory->id]);
        Listing::factory()->create(['equipment_name' => 'Hidden category child tool', 'category_id' => $activeChildCategory->id]);
        Listing::factory()->create(['equipment_name' => 'Hidden region tool', 'region_id' => $inactiveRegion->id]);
        Listing::factory()->create(['equipment_name' => 'Hidden region child tool', 'region_id' => $activeChildRegion->id]);

        $response = $this->get('/equipment');

        $response->assertOk()
            ->assertSee('Visible baseline tool')
            ->assertDontSee('Hidden category tool')
            ->assertDontSee('Hidden category child tool')
            ->assertDontSee('Hidden region tool')
            ->assertDontSee('Hidden region child tool');
    }

    public function test_search_matches_equipment_name_description_and_area_detail(): void
    {
        Listing::factory()->create([
            'equipment_name' => 'Cordless drill',
            'description' => 'A compact driver for household projects.',
            'area_detail' => 'Central workshop',
        ]);
        Listing::factory()->create([
            'equipment_name' => 'Lawn mower',
            'description' => 'Cuts grass with a rotary blade.',
            'area_detail' => 'Green Valley Street',
        ]);
        Listing::factory()->create([
            'equipment_name' => 'Angle grinder',
            'description' => 'Handles concrete surface prep.',
            'area_detail' => 'North yard',
        ]);

        $this->get('/equipment?search=Cordless')
            ->assertOk()
            ->assertSee('Cordless drill')
            ->assertDontSee('Lawn mower')
            ->assertDontSee('Angle grinder');

        $this->get('/equipment?search=concrete')
            ->assertOk()
            ->assertSee('Angle grinder')
            ->assertDontSee('Cordless drill')
            ->assertDontSee('Lawn mower');

        $this->get('/equipment?search=Green+Valley')
            ->assertOk()
            ->assertSee('Lawn mower')
            ->assertDontSee('Cordless drill')
            ->assertDontSee('Angle grinder');
    }

    public function test_category_filter_includes_direct_children(): void
    {
        $parent = Category::factory()->create(['name' => 'Power tools']);
        $child = Category::factory()->create(['name' => 'Drills', 'parent_id' => $parent->id]);
        $other = Category::factory()->create(['name' => 'Garden equipment']);

        Listing::factory()->create(['equipment_name' => 'Child category drill', 'category_id' => $child->id]);
        Listing::factory()->create(['equipment_name' => 'Other category mower', 'category_id' => $other->id]);

        $this->get('/equipment?category='.$parent->id)
            ->assertOk()
            ->assertSee('Child category drill')
            ->assertDontSee('Other category mower');

        $this->get('/equipment?category='.$child->id)
            ->assertOk()
            ->assertSee('Child category drill')
            ->assertDontSee('Other category mower');
    }

    public function test_region_filter_includes_direct_children(): void
    {
        $parent = Region::factory()->create(['name' => 'West Province']);
        $child = Region::factory()->create(['name' => 'Harbor District', 'parent_id' => $parent->id]);
        $other = Region::factory()->create(['name' => 'East Province']);

        Listing::factory()->create(['equipment_name' => 'Child region crane', 'region_id' => $child->id]);
        Listing::factory()->create(['equipment_name' => 'Other region lift', 'region_id' => $other->id]);

        $this->get('/equipment?region='.$parent->id)
            ->assertOk()
            ->assertSee('Child region crane')
            ->assertDontSee('Other region lift');

        $this->get('/equipment?region='.$child->id)
            ->assertOk()
            ->assertSee('Child region crane')
            ->assertDontSee('Other region lift');
    }

    public function test_catalog_sorts_by_price_and_newest(): void
    {
        Listing::factory()->create([
            'equipment_name' => 'Budget compressor',
            'rental_price' => 100000,
            'created_at' => now()->subDays(3),
        ]);
        Listing::factory()->create([
            'equipment_name' => 'Premium welder',
            'rental_price' => 300000,
            'created_at' => now()->subDay(),
        ]);
        Listing::factory()->create([
            'equipment_name' => 'Standard mixer',
            'rental_price' => 200000,
            'created_at' => now()->subDays(2),
        ]);

        $this->get('/equipment?sort=price_asc')
            ->assertOk()
            ->assertSeeInOrder(['Budget compressor', 'Standard mixer', 'Premium welder']);

        $this->get('/equipment?sort=price_desc')
            ->assertOk()
            ->assertSeeInOrder(['Premium welder', 'Standard mixer', 'Budget compressor']);

        $this->get('/equipment')
            ->assertOk()
            ->assertSeeInOrder(['Premium welder', 'Standard mixer', 'Budget compressor']);
    }

    public function test_catalog_paginates_twelve_per_page_and_preserves_query_string(): void
    {
        Listing::factory()->count(13)->create(['description' => 'Shared pagination token']);

        $response = $this->get('/equipment?search=pagination+token');

        $response->assertOk()
            ->assertViewHas('listings', fn (LengthAwarePaginator $listings): bool => $listings->count() === 12 && $listings->total() === 13)
            ->assertSee('page=2', false)
            ->assertSee('search=pagination%20token&amp;page=2', false);

        $this->get('/equipment?search=pagination+token&page=2')
            ->assertOk()
            ->assertViewHas('listings', fn (LengthAwarePaginator $listings): bool => $listings->count() === 1);
    }

    public function test_detail_shows_offer_information_without_private_owner_fields(): void
    {
        $owner = User::factory()->create([
            'full_name' => 'Budi Santoso',
            'username' => 'budi_123',
            'email' => 'private.owner@example.com',
        ]);
        $category = Category::factory()->create(['name' => 'Drilling']);
        $region = Region::factory()->create(['name' => 'Harbor City']);
        $listing = Listing::factory()->create([
            'owner_id' => $owner->id,
            'category_id' => $category->id,
            'region_id' => $region->id,
            'equipment_name' => 'Hammer drill kit',
            'description' => 'A complete drilling kit for masonry.',
            'rental_price' => 150000,
            'rental_price_unit' => 'day',
            'rental_terms' => 'Deposit required at pickup.',
            'area_detail' => 'Old Town',
        ]);
        ListingImage::factory()->for($listing)->create();

        $response = $this->get('/equipment/'.$listing->id);

        $response->assertOk()
            ->assertViewIs('catalog.show')
            ->assertSee('Hammer drill kit')
            ->assertSee('A complete drilling kit for masonry.')
            ->assertSee('Drilling')
            ->assertSee('Harbor City')
            ->assertSee('Old Town')
            ->assertSee('Rp 150.000')
            ->assertSee('Deposit required at pickup.')
            ->assertSee('Budi Santoso')
            ->assertSee('Member since')
            ->assertSee('advertised offer', false)
            ->assertDontSee('private.owner@example.com')
            ->assertDontSee('budi_123');
    }

    public function test_detail_falls_back_to_username_when_full_name_is_missing(): void
    {
        $owner = User::factory()->create(['full_name' => null, 'username' => 'rental_pro_88']);
        $listing = Listing::factory()->create(['owner_id' => $owner->id]);

        $this->get('/equipment/'.$listing->id)
            ->assertOk()
            ->assertSee('rental_pro_88');
    }

    public function test_detail_returns_not_found_for_ineligible_or_unknown_listings(): void
    {
        $unavailable = Listing::factory()->unavailable()->create();
        $archived = Listing::factory()->archived()->create();
        $suspended = Listing::factory()->suspended()->create();
        $inactiveOwner = Listing::factory()->create(['owner_id' => User::factory()->inactive()]);
        $inactiveCategory = Listing::factory()->create(['category_id' => Category::factory()->inactive()]);
        $inactiveRegion = Listing::factory()->create(['region_id' => Region::factory()->inactive()]);

        foreach ([$unavailable, $archived, $suspended, $inactiveOwner, $inactiveCategory, $inactiveRegion] as $listing) {
            $this->get('/equipment/'.$listing->id)->assertNotFound();
        }

        $this->get('/equipment/999999')->assertNotFound();
    }

    public function test_landing_page_shows_live_categories_and_recent_published_listings(): void
    {
        $root = Category::factory()->create(['name' => 'Power tools']);
        Category::factory()->create(['name' => 'Hidden subcategory', 'parent_id' => $root->id]);
        Category::factory()->inactive()->create(['name' => 'Hidden inactive category']);

        Listing::factory()->count(6)
            ->sequence(fn ($sequence) => ['equipment_name' => 'Featured tool '.($sequence->index + 1), 'category_id' => $root->id])
            ->create();
        Listing::factory()->create([
            'equipment_name' => 'Oldest excluded tool',
            'category_id' => $root->id,
            'created_at' => now()->subYear(),
        ]);
        Listing::factory()->unavailable()->create(['equipment_name' => 'Unavailable excluded tool']);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Recently added equipment')
            ->assertSee('Power tools')
            ->assertSee(route('catalog.index', ['category' => $root->id]), false)
            ->assertSee('Featured tool 1')
            ->assertSee('Featured tool 6')
            ->assertDontSee('Hidden subcategory')
            ->assertDontSee('Hidden inactive category')
            ->assertDontSee('Oldest excluded tool')
            ->assertDontSee('Unavailable excluded tool')
            ->assertDontSee('Mock examples only')
            ->assertDontSee('Search preview');
    }

    public function test_navigation_marks_the_active_page(): void
    {
        Listing::factory()->create();

        $this->get('/equipment')
            ->assertOk()
            ->assertSee('aria-current="page" >Equipment Catalog', false)
            ->assertDontSee('aria-current="page" >Home', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('aria-current="page" >Home', false)
            ->assertDontSee('aria-current="page" >Equipment Catalog', false);
    }

    public function test_catalog_filters_render_cascading_root_and_child_selects(): void
    {
        $parent = Category::factory()->create(['name' => 'Power tools']);
        Category::factory()->create(['name' => 'Drills', 'parent_id' => $parent->id]);
        $region = Region::factory()->create(['name' => 'West Province']);
        Region::factory()->create(['name' => 'Harbor District', 'parent_id' => $region->id]);

        $this->get('/equipment')
            ->assertOk()
            ->assertSee('id="category-root"', false)
            ->assertSee('id="category-child"', false)
            ->assertSee('id="region-root"', false)
            ->assertSee('id="region-child"', false)
            ->assertSee('name="category"', false)
            ->assertSee('name="region"', false)
            ->assertSee('Power tools')
            ->assertSee('Drills')
            ->assertSee('West Province')
            ->assertSee('Harbor District')
            ->assertDontSee('Power tools — Drills')
            ->assertDontSee('West Province — Harbor District');
    }

    public function test_child_filter_preselects_its_root_in_cascading_selects(): void
    {
        $parent = Category::factory()->create(['name' => 'Power tools']);
        $child = Category::factory()->create(['name' => 'Drills', 'parent_id' => $parent->id]);
        $region = Region::factory()->create(['name' => 'West Province']);
        $subregion = Region::factory()->create(['name' => 'Harbor District', 'parent_id' => $region->id]);

        $this->get('/equipment?category='.$child->id.'&region='.$subregion->id)
            ->assertOk()
            ->assertSee("catRoot: '".$parent->id."'", false)
            ->assertSee("catChild: '".$child->id."'", false)
            ->assertSee("regRoot: '".$region->id."'", false)
            ->assertSee("regChild: '".$subregion->id."'", false);

        $this->get('/equipment?category='.$parent->id.'&region='.$region->id)
            ->assertOk()
            ->assertSee("catRoot: '".$parent->id."'", false)
            ->assertSee("catChild: ''", false)
            ->assertSee("regRoot: '".$region->id."'", false)
            ->assertSee("regChild: ''", false);
    }

    public function test_cascading_filter_groups_exclude_inactive_taxonomy(): void
    {
        $inactiveRoot = Category::factory()->create(['name' => 'Hidden root', 'status' => 'inactive']);
        Category::factory()->create(['name' => 'Hidden child', 'parent_id' => $inactiveRoot->id]);
        $inactiveRegion = Region::factory()->create(['name' => 'Hidden province', 'status' => 'inactive']);
        Region::factory()->create(['name' => 'Hidden district', 'parent_id' => $inactiveRegion->id]);

        $this->get('/equipment')
            ->assertOk()
            ->assertDontSee('Hidden root')
            ->assertDontSee('Hidden child')
            ->assertDontSee('Hidden province')
            ->assertDontSee('Hidden district');
    }
}
