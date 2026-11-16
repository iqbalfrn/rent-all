<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Region;
use App\Models\RentalRecord;
use App\Models\User;
use App\Services\Admin\AdminCategoryService;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class AdminCategoryManagementTest extends TestCase
{
    use CreatesOwnerListingSchema;

    private User $admin;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();

        $this->admin = User::factory()->admin()->create();
        $this->owner = User::factory()->create();
    }

    public function test_guests_are_redirected_to_login_from_all_admin_category_routes(): void
    {
        $category = Category::factory()->create();

        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
        $this->get(route('admin.categories.create'))->assertRedirect(route('login'));
        $this->post(route('admin.categories.store'), $this->payload())->assertRedirect(route('login'));
        $this->get(route('admin.categories.show', $category))->assertRedirect(route('login'));
        $this->get(route('admin.categories.edit', $category))->assertRedirect(route('login'));
        $this->patch(route('admin.categories.update', $category), $this->payload())->assertRedirect(route('login'));
        $this->patch(route('admin.categories.activate', $category))->assertRedirect(route('login'));
        $this->patch(route('admin.categories.deactivate', $category))->assertRedirect(route('login'));
    }

    public function test_owners_receive_403_on_all_admin_category_routes(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->owner)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.categories.create'))->assertForbidden();
        $this->actingAs($this->owner)->post(route('admin.categories.store'), $this->payload())->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.categories.show', $category))->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.categories.edit', $category))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('admin.categories.update', $category), ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($this->owner)->patch(route('admin.categories.activate', $category))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('admin.categories.deactivate', $category))->assertForbidden();

        $this->assertSame(1, Category::count());
        $this->assertSame($category->name, $category->refresh()->name);
        $this->assertSame('active', $category->status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_inactive_admins_receive_403_on_admin_category_routes(): void
    {
        $inactive = User::factory()->admin()->inactive()->create();
        $category = Category::factory()->create();

        $this->actingAs($inactive)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($inactive)->post(route('admin.categories.store'), $this->payload())->assertForbidden();
        $this->actingAs($inactive)->patch(route('admin.categories.update', $category), ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($inactive)->patch(route('admin.categories.deactivate', $category))->assertForbidden();

        $this->assertSame(1, Category::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_category_index_is_paginated(): void
    {
        Category::factory()->count(12)->create();

        $response = $this->actingAs($this->admin)->get(route('admin.categories.index'));

        $response->assertOk();
        $response->assertViewHas('categories', fn ($categories) => $categories->total() === 12 && $categories->count() === 10);

        $pageTwo = $this->actingAs($this->admin)->get(route('admin.categories.index', ['page' => 2]));
        $pageTwo->assertViewHas('categories', fn ($categories) => $categories->count() === 2);
    }

    public function test_search_matches_name_and_slug(): void
    {
        $tools = Category::factory()->create(['name' => 'Power Tools', 'slug' => 'power-tools']);
        $garden = Category::factory()->create(['name' => 'Garden Equipment', 'slug' => 'garden-equipment']);

        foreach ([['Power', $tools], ['garden-eq', $garden]] as [$term, $expected]) {
            $response = $this->actingAs($this->admin)->get(route('admin.categories.index', ['search' => $term]));

            $response->assertOk();
            $response->assertViewHas('categories', fn ($categories) => $categories->total() === 1 && $categories->first()->is($expected));
            $response->assertSee($expected->name);
        }
    }

    public function test_status_filter_returns_only_matching_categories(): void
    {
        $active = Category::factory()->create();
        $inactive = Category::factory()->inactive()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.categories.index', ['status' => 'inactive']));

        $response->assertOk();
        $response->assertViewHas('categories', fn ($categories) => $categories->total() === 1 && $categories->first()->is($inactive));

        $response = $this->actingAs($this->admin)->get(route('admin.categories.index', ['status' => 'active']));
        $response->assertViewHas('categories', fn ($categories) => $categories->total() === 1 && $categories->first()->is($active));
    }

    public function test_hierarchy_filter_separates_parents_and_children(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $root->id]);

        $response = $this->actingAs($this->admin)->get(route('admin.categories.index', ['hierarchy' => 'parent']));

        $response->assertOk();
        $response->assertViewHas('categories', fn ($categories) => $categories->total() === 1 && $categories->first()->is($root));

        $response = $this->actingAs($this->admin)->get(route('admin.categories.index', ['hierarchy' => 'child']));
        $response->assertViewHas('categories', fn ($categories) => $categories->total() === 1 && $categories->first()->is($child));
    }

    public function test_invalid_filter_values_are_ignored(): void
    {
        Category::factory()->count(2)->create();

        $response = $this->actingAs($this->admin)->get(route('admin.categories.index', ['status' => 'bogus', 'hierarchy' => 'bogus']));

        $response->assertOk();
        $response->assertViewHas('categories', fn ($categories) => $categories->total() === 2);
    }

    public function test_admin_can_create_a_root_category_with_audit(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.categories.store'), $this->payload());

        $category = Category::where('slug', 'power-tools')->first();

        $this->assertNotNull($category);
        $response->assertRedirect(route('admin.categories.show', $category));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'parent_id' => null,
            'name' => 'Power Tools',
            'slug' => 'power-tools',
            'icon' => 'wrench',
            'status' => 'active',
        ]);

        $audit = AuditLog::where('action', 'category.created')->first();
        $this->assertNotNull($audit);
        $this->assertSame($this->admin->id, $audit->actor_id);
        $this->assertSame($this->admin->username, $audit->actor_username);
        $this->assertSame('admin', $audit->actor_role);
        $this->assertSame(Category::class, $audit->target_type);
        $this->assertSame($category->id, $audit->target_id);
        $this->assertNull($audit->old_values);
        $this->assertSame([
            'parent_id' => null,
            'name' => 'Power Tools',
            'slug' => 'power-tools',
            'description' => 'Power tools for rent.',
            'icon' => 'wrench',
            'status' => 'active',
        ], $audit->new_values);
    }

    public function test_admin_can_create_a_child_category(): void
    {
        $root = Category::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.categories.store'), $this->payload([
            'name' => 'Drills',
            'slug' => 'drills',
            'parent_id' => $root->id,
        ]))->assertSessionHas('success');

        $child = Category::where('slug', 'drills')->first();
        $this->assertSame($root->id, $child->parent_id);

        $audit = AuditLog::where('action', 'category.created')->first();
        $this->assertSame($root->id, $audit->new_values['parent_id']);
    }

    public function test_create_requires_valid_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.categories.store'), []);

        $response->assertSessionHasErrors(['name', 'slug', 'description', 'icon', 'status']);
        $this->assertSame(0, Category::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_create_rejects_overlong_name_and_slug(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.categories.store'), $this->payload([
            'name' => str_repeat('a', 101),
            'slug' => str_repeat('b', 121),
        ]));

        $response->assertSessionHasErrors(['name', 'slug']);
        $this->assertSame(0, Category::count());
    }

    public function test_create_rejects_unsupported_icon_and_invalid_status(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.categories.store'), $this->payload([
            'icon' => 'not-a-real-icon',
            'status' => 'bogus',
        ]));

        $response->assertSessionHasErrors(['icon', 'status']);
        $this->assertSame(0, Category::count());
    }

    public function test_create_rejects_unknown_parent(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.categories.store'), $this->payload([
            'parent_id' => 99999,
        ]));

        $response->assertSessionHasErrors('parent_id');
        $this->assertSame(0, Category::count());
    }

    public function test_duplicate_slug_is_rejected_including_case_equivalents(): void
    {
        Category::factory()->create(['slug' => 'tools']);

        foreach (['tools', 'TOOLS'] as $slug) {
            $response = $this->actingAs($this->admin)->post(route('admin.categories.store'), $this->payload(['slug' => $slug]));

            $response->assertSessionHasErrors('slug');
        }

        $this->assertSame(1, Category::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_slug_is_normalized_to_lowercase(): void
    {
        $this->actingAs($this->admin)->post(route('admin.categories.store'), $this->payload([
            'slug' => 'Power-Tools',
        ]))->assertSessionHas('success');

        $this->assertDatabaseHas('categories', ['slug' => 'power-tools']);
    }

    public function test_admin_can_edit_category_with_changed_only_audit(): void
    {
        $category = Category::factory()->create([
            'name' => 'Old Name',
            'slug' => 'old-name',
            'description' => 'Old description.',
            'icon' => 'wrench',
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.categories.update', $category), [
            'name' => 'New Name',
            'slug' => $category->slug,
            'description' => $category->description,
            'icon' => $category->icon,
            'parent_id' => '',
        ]);

        $response->assertRedirect(route('admin.categories.show', $category));
        $response->assertSessionHas('success');
        $this->assertSame('New Name', $category->refresh()->name);

        $audit = AuditLog::where('action', 'category.updated')->first();
        $this->assertNotNull($audit);
        $this->assertSame($this->admin->id, $audit->actor_id);
        $this->assertSame(Category::class, $audit->target_type);
        $this->assertSame($category->id, $audit->target_id);
        $this->assertSame(['name' => 'Old Name'], $audit->old_values);
        $this->assertSame(['name' => 'New Name'], $audit->new_values);
    }

    public function test_noop_update_does_not_write_an_audit_record(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.categories.update', $category), [
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'icon' => $category->icon,
            'parent_id' => '',
        ]);

        $response->assertRedirect(route('admin.categories.show', $category));
        $this->assertSame(0, AuditLog::count());
    }

    public function test_update_rejects_duplicate_slug(): void
    {
        Category::factory()->create(['slug' => 'taken']);
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.categories.update', $category), [
            'name' => $category->name,
            'slug' => 'taken',
            'description' => $category->description,
            'icon' => $category->icon,
            'parent_id' => '',
        ]);

        $response->assertSessionHasErrors('slug');
        $this->assertSame(0, AuditLog::count());
    }

    public function test_child_category_cannot_be_used_as_a_parent(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $root->id]);
        $otherRoot = Category::factory()->create();

        $response = $this->actingAs($this->admin)->post(route('admin.categories.store'), $this->payload([
            'parent_id' => $child->id,
        ]));
        $response->assertSessionHasErrors('parent_id');

        $response = $this->actingAs($this->admin)->patch(route('admin.categories.update', $otherRoot), [
            'name' => $otherRoot->name,
            'slug' => $otherRoot->slug,
            'description' => $otherRoot->description,
            'icon' => $otherRoot->icon,
            'parent_id' => $child->id,
        ]);
        $response->assertSessionHasErrors('parent_id');

        $this->assertSame(3, Category::count());
        $this->assertNull($otherRoot->refresh()->parent_id);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_self_parent_is_prevented(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.categories.update', $category), [
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'icon' => $category->icon,
            'parent_id' => $category->id,
        ]);

        $response->assertSessionHasErrors('parent_id');
        $this->assertNull($category->refresh()->parent_id);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_circular_relationship_is_prevented(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $root->id]);

        $response = $this->actingAs($this->admin)->patch(route('admin.categories.update', $root), [
            'name' => $root->name,
            'slug' => $root->slug,
            'description' => $root->description,
            'icon' => $root->icon,
            'parent_id' => $child->id,
        ]);

        $response->assertSessionHasErrors('parent_id');
        $this->assertNull($root->refresh()->parent_id);
        $this->assertSame($root->id, $child->refresh()->parent_id);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_category_with_children_cannot_be_moved(): void
    {
        $root = Category::factory()->create();
        Category::factory()->create(['parent_id' => $root->id]);
        $otherRoot = Category::factory()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.categories.update', $root), [
            'name' => $root->name,
            'slug' => $root->slug,
            'description' => $root->description,
            'icon' => $root->icon,
            'parent_id' => $otherRoot->id,
        ]);

        $response->assertSessionHasErrors('parent_id');
        $this->assertNull($root->refresh()->parent_id);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_category_used_by_listings_cannot_be_moved(): void
    {
        $category = Category::factory()->create();
        $otherRoot = Category::factory()->create();
        Listing::factory()->for($this->owner, 'owner')->create(['category_id' => $category->id]);

        $response = $this->actingAs($this->admin)->patch(route('admin.categories.update', $category), [
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'icon' => $category->icon,
            'parent_id' => $otherRoot->id,
        ]);

        $response->assertSessionHasErrors('parent_id');
        $this->assertNull($category->refresh()->parent_id);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_unused_childless_category_can_be_moved_and_promoted(): void
    {
        $root = Category::factory()->create();
        $otherRoot = Category::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.categories.update', $root), [
            'name' => $root->name,
            'slug' => $root->slug,
            'description' => $root->description,
            'icon' => $root->icon,
            'parent_id' => $otherRoot->id,
        ])->assertSessionHas('success');

        $this->assertSame($otherRoot->id, $root->refresh()->parent_id);

        $audit = AuditLog::where('action', 'category.updated')->first();
        $this->assertSame(['parent_id' => null], $audit->old_values);
        $this->assertSame(['parent_id' => $otherRoot->id], $audit->new_values);

        $this->actingAs($this->admin)->patch(route('admin.categories.update', $root), [
            'name' => $root->name,
            'slug' => $root->slug,
            'description' => $root->description,
            'icon' => $root->icon,
            'parent_id' => '',
        ])->assertSessionHas('success');

        $this->assertNull($root->refresh()->parent_id);
        $this->assertSame(2, AuditLog::count());
    }

    public function test_deactivating_a_parent_makes_children_effectively_unavailable(): void
    {
        $parent = Category::factory()->create(['name' => 'Power Tools']);
        $child = Category::factory()->create(['parent_id' => $parent->id, 'name' => 'Drills']);
        $region = Region::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.categories.deactivate', $parent))->assertSessionHas('success');

        $this->assertSame('inactive', $parent->refresh()->status);
        $this->assertSame('active', $child->refresh()->status);
        $this->assertFalse($child->isEffectivelyActive());

        $options = $this->actingAs($this->owner)->get(route('owner.listings.create'));
        $options->assertOk();
        $options->assertDontSee('Power Tools — Drills');
        $options->assertDontSee('Power Tools');

        $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->listingPayload([
            'category_id' => $child->id,
            'region_id' => $region->id,
        ]))->assertSessionHasErrors('category_id');

        $this->assertSame(0, Listing::count());
    }

    public function test_deactivating_a_child_keeps_it_out_of_owner_options(): void
    {
        $parent = Category::factory()->create(['name' => 'Power Tools']);
        $child = Category::factory()->create(['parent_id' => $parent->id, 'name' => 'Drills']);
        $leaf = Category::factory()->create(['name' => 'Cameras']);

        $this->actingAs($this->admin)->patch(route('admin.categories.deactivate', $child))->assertSessionHas('success');

        $this->assertSame('active', $parent->refresh()->status);

        $options = $this->actingAs($this->owner)->get(route('owner.listings.create'));
        $options->assertDontSee('Power Tools — Drills');
        $options->assertSee('Cameras');
    }

    public function test_admin_can_activate_an_inactive_category_with_audit(): void
    {
        $category = Category::factory()->inactive()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.categories.activate', $category));

        $response->assertRedirect(route('admin.categories.show', $category));
        $response->assertSessionHas('success');
        $this->assertSame('active', $category->refresh()->status);

        $audit = AuditLog::where('action', 'category.activated')->first();
        $this->assertSame(['status' => 'inactive'], $audit->old_values);
        $this->assertSame(['status' => 'active'], $audit->new_values);
        $this->assertSame($this->admin->id, $audit->actor_id);
        $this->assertSame(Category::class, $audit->target_type);
        $this->assertSame($category->id, $audit->target_id);
    }

    public function test_deactivate_writes_status_audit(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.categories.deactivate', $category))->assertSessionHas('success');

        $audit = AuditLog::where('action', 'category.deactivated')->first();
        $this->assertSame(['status' => 'active'], $audit->old_values);
        $this->assertSame(['status' => 'inactive'], $audit->new_values);
    }

    public function test_noop_activate_and_deactivate_are_rejected_without_audit(): void
    {
        $active = Category::factory()->create();
        $inactive = Category::factory()->inactive()->create();

        $this->actingAs($this->admin)->patch(route('admin.categories.activate', $active))->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->patch(route('admin.categories.deactivate', $inactive))->assertSessionHasErrors('status');

        $this->assertSame('active', $active->refresh()->status);
        $this->assertSame('inactive', $inactive->refresh()->status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_deactivation_preserves_listings_and_rental_history(): void
    {
        $category = Category::factory()->create();
        $listing = Listing::factory()->for($this->owner, 'owner')->create(['category_id' => $category->id]);
        $rental = RentalRecord::factory()->for($this->owner, 'owner')->for($listing, 'listing')->create();

        $this->actingAs($this->admin)->patch(route('admin.categories.deactivate', $category))->assertSessionHas('success');

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'category_id' => $category->id]);
        $this->assertDatabaseHas('rental_records', ['id' => $rental->id, 'listing_id' => $listing->id]);
        $this->assertSame(1, AuditLog::count());
    }

    public function test_no_permanent_delete_operation_is_exposed(): void
    {
        $category = Category::factory()->create();

        $this->assertFalse(Route::has('admin.categories.destroy'));
        $this->actingAs($this->admin)->delete(route('admin.categories.show', $category))->assertStatus(405);
        $this->assertSame(1, Category::count());
    }

    public function test_database_unique_constraint_is_the_final_slug_authority(): void
    {
        Category::factory()->create(['slug' => 'tools']);

        try {
            app(AdminCategoryService::class)->create($this->admin, $this->payload(['slug' => 'tools', 'parent_id' => null]));
            $this->fail('Expected a validation exception for the duplicate slug.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('slug', $e->errors());
        }

        $this->assertSame(1, Category::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_category_detail_displays_hierarchy_and_information(): void
    {
        $parent = Category::factory()->create(['name' => 'Power Tools', 'slug' => 'power-tools']);
        $child = Category::factory()->create(['parent_id' => $parent->id, 'name' => 'Drills', 'slug' => 'drills']);

        $response = $this->actingAs($this->admin)->get(route('admin.categories.show', $parent));

        $response->assertOk();
        $response->assertSee('Power Tools');
        $response->assertSee('power-tools');
        $response->assertSee('Drills');
        $response->assertSee('Subcategories');
        $response->assertSee('None (root category)');

        $response = $this->actingAs($this->admin)->get(route('admin.categories.show', $child));
        $response->assertSee('Parent category')->assertSee('Power Tools');
    }

    public function test_edit_form_displays_current_values(): void
    {
        $category = Category::factory()->create([
            'name' => 'Power Tools',
            'slug' => 'power-tools',
            'description' => 'Power tools for rent.',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.categories.edit', $category));

        $response->assertOk();
        $response->assertSee('Power Tools');
        $response->assertSee('power-tools');
        $response->assertSee('Power tools for rent.');
    }

    public function test_owner_listing_options_follow_effective_availability_rules(): void
    {
        $parentWithChild = Category::factory()->create(['name' => 'Power Tools']);
        $eligibleChild = Category::factory()->create(['parent_id' => $parentWithChild->id, 'name' => 'Drills']);
        $eligibleRoot = Category::factory()->create(['name' => 'Cameras']);
        $inactiveRoot = Category::factory()->inactive()->create(['name' => 'Old Machines']);
        $inactiveParent = Category::factory()->inactive()->create(['name' => 'Retired']);
        Category::factory()->create(['parent_id' => $inactiveParent->id, 'name' => 'Hidden Child']);

        $response = $this->actingAs($this->owner)->get(route('owner.listings.create'));

        $response->assertOk();
        $response->assertSee('Power Tools — Drills');
        $response->assertSee('Cameras');
        $response->assertDontSee('Old Machines');
        $response->assertDontSee('Retired — Hidden Child');
        $response->assertDontSee('value="'.$parentWithChild->id.'"', false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Power Tools',
            'slug' => 'power-tools',
            'description' => 'Power tools for rent.',
            'icon' => 'wrench',
            'status' => 'active',
            'parent_id' => '',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function listingPayload(array $overrides = []): array
    {
        return array_merge([
            'equipment_name' => 'Cordless Drill',
            'description' => 'A cordless drill.',
            'condition' => 'good',
            'rental_price' => '150000',
            'rental_price_unit' => 'day',
            'area_detail' => 'Jl. Merdeka No. 1',
            'status' => 'unavailable',
        ], $overrides);
    }
}
