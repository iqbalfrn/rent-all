<?php

namespace Tests\Feature\Seeders;

use App\Models\Category;
use Database\Seeders\CategorySeeder;
use Tests\Concerns\CreatesOwnerDashboardSchema;
use Tests\TestCase;

class CategorySeederTest extends TestCase
{
    use CreatesOwnerDashboardSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerDashboardSchema();
    }

    public function test_seeds_five_root_categories_with_approved_attributes(): void
    {
        $this->seed(CategorySeeder::class);

        $roots = Category::whereNull('parent_id')->get();

        $this->assertSame(5, $roots->count());
        $this->assertEqualsCanonicalizing([
            'peralatan-memasak',
            'peralatan-persiapan',
            'sistem-pendingin',
            'peralatan-minuman-dan-makanan',
            'peralatan-berjualan',
        ], $roots->pluck('slug')->all());

        foreach ($roots as $root) {
            $this->assertSame('active', $root->status);
            $this->assertNotSame('', $root->name);
            $this->assertNotSame('', $root->description);
            $this->assertNotSame('', $root->icon);
        }
    }

    public function test_seeds_sixteen_subcategories_with_correct_parents(): void
    {
        $this->seed(CategorySeeder::class);

        $expected = [
            'peralatan-memasak' => ['kompor', 'oven', 'fryer', 'grill'],
            'peralatan-persiapan' => ['mixer', 'blender', 'food-processor'],
            'sistem-pendingin' => ['freezer', 'chiller', 'showcase-pendingin'],
            'peralatan-minuman-dan-makanan' => ['mesin-kopi', 'dispenser', 'mesin-es'],
            'peralatan-berjualan' => ['etalase', 'meja-display', 'gerobak'],
        ];

        $this->assertSame(16, Category::whereNotNull('parent_id')->count());

        foreach ($expected as $parentSlug => $childSlugs) {
            $parent = Category::where('slug', $parentSlug)->firstOrFail();

            $this->assertEqualsCanonicalizing(
                $childSlugs,
                $parent->children()->pluck('slug')->all(),
            );

            foreach ($parent->children as $child) {
                $this->assertSame('active', $child->status);
                $this->assertNotSame('', $child->description);
            }
        }
    }

    public function test_all_category_slugs_are_globally_unique_and_valid(): void
    {
        $this->seed(CategorySeeder::class);

        $slugs = Category::pluck('slug');

        $this->assertSame(21, $slugs->count());
        $this->assertSame(21, $slugs->unique()->count());

        foreach ($slugs as $slug) {
            $this->assertMatchesRegularExpression('/^[a-z0-9_-]+$/', $slug);
            $this->assertLessThanOrEqual(120, strlen($slug));
        }
    }

    public function test_seeded_icons_are_within_the_approved_allowlist(): void
    {
        $this->seed(CategorySeeder::class);

        foreach (Category::pluck('icon') as $icon) {
            $this->assertContains($icon, config('taxonomy.icons'));
        }
    }

    public function test_repeated_execution_does_not_create_duplicates(): void
    {
        $this->seed(CategorySeeder::class);
        $ids = Category::orderBy('id')->pluck('id')->all();

        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $this->assertSame(21, Category::count());
        $this->assertSame($ids, Category::orderBy('id')->pluck('id')->all());
    }

    public function test_existing_admin_customizations_are_preserved(): void
    {
        $this->seed(CategorySeeder::class);

        $category = Category::where('slug', 'kompor')->firstOrFail();
        $category->update([
            'name' => 'Kompor Industri',
            'description' => 'Deskripsi khusus dari Admin.',
            'icon' => 'zap',
        ]);

        $this->seed(CategorySeeder::class);

        $category->refresh();
        $this->assertSame('Kompor Industri', $category->name);
        $this->assertSame('Deskripsi khusus dari Admin.', $category->description);
        $this->assertSame('zap', $category->icon);
    }

    public function test_existing_inactive_statuses_are_preserved(): void
    {
        $this->seed(CategorySeeder::class);

        Category::where('slug', 'sistem-pendingin')->update(['status' => 'inactive']);
        Category::where('slug', 'freezer')->update(['status' => 'inactive']);

        $this->seed(CategorySeeder::class);

        $this->assertSame('inactive', Category::where('slug', 'sistem-pendingin')->value('status'));
        $this->assertSame('inactive', Category::where('slug', 'freezer')->value('status'));
    }

    public function test_parent_resolution_does_not_depend_on_auto_increment_ids(): void
    {
        Category::factory()->create(['slug' => 'kategori-lama']);

        $this->seed(CategorySeeder::class);

        $parent = Category::where('slug', 'peralatan-memasak')->firstOrFail();
        $this->assertNotSame(1, $parent->id);

        foreach ($parent->children as $child) {
            $this->assertSame($parent->id, $child->parent_id);
        }
    }

    public function test_unrelated_existing_categories_are_untouched(): void
    {
        $custom = Category::factory()->create([
            'slug' => 'kategori-lama',
            'name' => 'Kategori Lama',
            'status' => 'inactive',
        ]);
        $original = $custom->only(['name', 'slug', 'description', 'icon', 'status', 'parent_id']);

        $this->seed(CategorySeeder::class);

        $this->assertSame($original, $custom->refresh()->only(['name', 'slug', 'description', 'icon', 'status', 'parent_id']));
        $this->assertSame(22, Category::count());
    }
}
