<?php

namespace Tests\Feature\Seeders;

use App\Models\Region;
use Database\Seeders\RegionSeeder;
use Tests\Concerns\CreatesOwnerDashboardSchema;
use Tests\TestCase;

class RegionSeederTest extends TestCase
{
    use CreatesOwnerDashboardSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerDashboardSchema();
    }

    public function test_seeds_jawa_timur_province_as_root(): void
    {
        $this->seed(RegionSeeder::class);

        $roots = Region::whereNull('parent_id')->get();

        $this->assertSame(1, $roots->count());
        $this->assertSame('jawa-timur', $roots->first()->slug);
        $this->assertSame('Jawa Timur', $roots->first()->name);
        $this->assertSame('active', $roots->first()->status);
    }

    public function test_seeds_thirty_eight_regencies_and_cities_under_the_province(): void
    {
        $this->seed(RegionSeeder::class);

        $province = Region::where('slug', 'jawa-timur')->firstOrFail();
        $children = $province->children()->get();

        $this->assertSame(38, $children->count());
        $this->assertSame(29, $children->filter(fn (Region $r): bool => str_starts_with($r->slug, 'kabupaten-'))->count());
        $this->assertSame(9, $children->filter(fn (Region $r): bool => str_starts_with($r->slug, 'kota-'))->count());

        foreach ($children as $child) {
            $this->assertSame($province->id, $child->parent_id);
            $this->assertSame('active', $child->status);
        }
    }

    public function test_includes_spec_examples_malang_and_surabaya(): void
    {
        $this->seed(RegionSeeder::class);

        $province = Region::where('slug', 'jawa-timur')->firstOrFail();

        foreach (['kabupaten-malang', 'kota-malang', 'kota-surabaya'] as $slug) {
            $region = Region::where('slug', $slug)->firstOrFail();
            $this->assertSame($province->id, $region->parent_id);
        }

        $this->assertSame('Kabupaten Malang', Region::where('slug', 'kabupaten-malang')->value('name'));
        $this->assertSame('Kota Malang', Region::where('slug', 'kota-malang')->value('name'));
        $this->assertSame('Kota Surabaya', Region::where('slug', 'kota-surabaya')->value('name'));
    }

    public function test_all_region_slugs_are_globally_unique_and_valid(): void
    {
        $this->seed(RegionSeeder::class);

        $slugs = Region::pluck('slug');

        $this->assertSame(39, $slugs->count());
        $this->assertSame(39, $slugs->unique()->count());
        $this->assertTrue($slugs->contains('kabupaten-kediri'));
        $this->assertTrue($slugs->contains('kota-kediri'));

        foreach ($slugs as $slug) {
            $this->assertMatchesRegularExpression('/^[a-z0-9_-]+$/', $slug);
            $this->assertLessThanOrEqual(120, strlen($slug));
        }
    }

    public function test_repeated_execution_does_not_create_duplicates(): void
    {
        $this->seed(RegionSeeder::class);
        $ids = Region::orderBy('id')->pluck('id')->all();

        $this->seed(RegionSeeder::class);
        $this->seed(RegionSeeder::class);

        $this->assertSame(39, Region::count());
        $this->assertSame($ids, Region::orderBy('id')->pluck('id')->all());
    }

    public function test_existing_admin_customizations_are_preserved(): void
    {
        $this->seed(RegionSeeder::class);

        $region = Region::where('slug', 'kota-surabaya')->firstOrFail();
        $region->update(['name' => 'Kota Surabaya Metropolitan']);

        $this->seed(RegionSeeder::class);

        $this->assertSame('Kota Surabaya Metropolitan', $region->refresh()->name);
    }

    public function test_existing_inactive_statuses_are_preserved(): void
    {
        $this->seed(RegionSeeder::class);

        Region::where('slug', 'jawa-timur')->update(['status' => 'inactive']);
        Region::where('slug', 'kabupaten-pacitan')->update(['status' => 'inactive']);

        $this->seed(RegionSeeder::class);

        $this->assertSame('inactive', Region::where('slug', 'jawa-timur')->value('status'));
        $this->assertSame('inactive', Region::where('slug', 'kabupaten-pacitan')->value('status'));
    }

    public function test_parent_resolution_does_not_depend_on_auto_increment_ids(): void
    {
        Region::factory()->create(['slug' => 'wilayah-lama']);

        $this->seed(RegionSeeder::class);

        $province = Region::where('slug', 'jawa-timur')->firstOrFail();
        $this->assertNotSame(1, $province->id);

        foreach ($province->children as $child) {
            $this->assertSame($province->id, $child->parent_id);
        }
    }

    public function test_unrelated_existing_regions_are_untouched(): void
    {
        $custom = Region::factory()->create([
            'slug' => 'wilayah-lama',
            'name' => 'Wilayah Lama',
            'status' => 'inactive',
        ]);
        $original = $custom->only(['name', 'slug', 'status', 'parent_id']);

        $this->seed(RegionSeeder::class);

        $this->assertSame($original, $custom->refresh()->only(['name', 'slug', 'status', 'parent_id']));
        $this->assertSame(40, Region::count());
    }
}
