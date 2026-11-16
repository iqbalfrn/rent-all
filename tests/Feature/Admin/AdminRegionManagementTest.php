<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Region;
use App\Models\User;
use App\Services\Admin\AdminRegionService;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class AdminRegionManagementTest extends TestCase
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

    public function test_guests_are_redirected_to_login_from_all_admin_region_routes(): void
    {
        $region = Region::factory()->create();

        $this->get(route('admin.regions.index'))->assertRedirect(route('login'));
        $this->get(route('admin.regions.create'))->assertRedirect(route('login'));
        $this->post(route('admin.regions.store'), $this->payload())->assertRedirect(route('login'));
        $this->get(route('admin.regions.show', $region))->assertRedirect(route('login'));
        $this->get(route('admin.regions.edit', $region))->assertRedirect(route('login'));
        $this->patch(route('admin.regions.update', $region), $this->payload())->assertRedirect(route('login'));
        $this->patch(route('admin.regions.activate', $region))->assertRedirect(route('login'));
        $this->patch(route('admin.regions.deactivate', $region))->assertRedirect(route('login'));
    }

    public function test_owners_receive_403_on_all_admin_region_routes(): void
    {
        $region = Region::factory()->create();

        $this->actingAs($this->owner)->get(route('admin.regions.index'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.regions.create'))->assertForbidden();
        $this->actingAs($this->owner)->post(route('admin.regions.store'), $this->payload())->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.regions.show', $region))->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.regions.edit', $region))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('admin.regions.update', $region), ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($this->owner)->patch(route('admin.regions.activate', $region))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('admin.regions.deactivate', $region))->assertForbidden();

        $this->assertSame(1, Region::count());
        $this->assertSame($region->name, $region->refresh()->name);
        $this->assertSame('active', $region->status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_inactive_admins_receive_403_on_admin_region_routes(): void
    {
        $inactive = User::factory()->admin()->inactive()->create();
        $region = Region::factory()->create();

        $this->actingAs($inactive)->get(route('admin.regions.index'))->assertForbidden();
        $this->actingAs($inactive)->post(route('admin.regions.store'), $this->payload())->assertForbidden();
        $this->actingAs($inactive)->patch(route('admin.regions.update', $region), ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($inactive)->patch(route('admin.regions.deactivate', $region))->assertForbidden();

        $this->assertSame(1, Region::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_region_index_is_paginated(): void
    {
        Region::factory()->count(12)->create();

        $response = $this->actingAs($this->admin)->get(route('admin.regions.index'));

        $response->assertOk();
        $response->assertViewHas('regions', fn ($regions) => $regions->total() === 12 && $regions->count() === 10);

        $pageTwo = $this->actingAs($this->admin)->get(route('admin.regions.index', ['page' => 2]));
        $pageTwo->assertViewHas('regions', fn ($regions) => $regions->count() === 2);
    }

    public function test_search_matches_name_and_slug(): void
    {
        $jakarta = Region::factory()->create(['name' => 'Jakarta', 'slug' => 'jakarta']);
        $bandung = Region::factory()->create(['name' => 'Bandung', 'slug' => 'bandung']);

        foreach ([['Jakar', $jakarta], ['bandung', $bandung]] as [$term, $expected]) {
            $response = $this->actingAs($this->admin)->get(route('admin.regions.index', ['search' => $term]));

            $response->assertOk();
            $response->assertViewHas('regions', fn ($regions) => $regions->total() === 1 && $regions->first()->is($expected));
            $response->assertSee($expected->name);
        }
    }

    public function test_status_and_hierarchy_filters(): void
    {
        $root = Region::factory()->create();
        $child = Region::factory()->create(['parent_id' => $root->id]);
        $inactive = Region::factory()->inactive()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.regions.index', ['status' => 'inactive']));
        $response->assertOk();
        $response->assertViewHas('regions', fn ($regions) => $regions->total() === 1 && $regions->first()->is($inactive));

        $response = $this->actingAs($this->admin)->get(route('admin.regions.index', ['hierarchy' => 'parent']));
        $response->assertViewHas('regions', fn ($regions) => $regions->total() === 2);

        $response = $this->actingAs($this->admin)->get(route('admin.regions.index', ['hierarchy' => 'child']));
        $response->assertViewHas('regions', fn ($regions) => $regions->total() === 1 && $regions->first()->is($child));

        $response = $this->actingAs($this->admin)->get(route('admin.regions.index', ['status' => 'bogus', 'hierarchy' => 'bogus']));
        $response->assertViewHas('regions', fn ($regions) => $regions->total() === 3);
    }

    public function test_admin_can_create_a_root_region_with_audit(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.regions.store'), $this->payload());

        $region = Region::where('slug', 'jakarta')->first();

        $this->assertNotNull($region);
        $response->assertRedirect(route('admin.regions.show', $region));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('regions', [
            'id' => $region->id,
            'parent_id' => null,
            'name' => 'Jakarta',
            'slug' => 'jakarta',
            'status' => 'active',
        ]);

        $audit = AuditLog::where('action', 'region.created')->first();
        $this->assertNotNull($audit);
        $this->assertSame($this->admin->id, $audit->actor_id);
        $this->assertSame($this->admin->username, $audit->actor_username);
        $this->assertSame('admin', $audit->actor_role);
        $this->assertSame(Region::class, $audit->target_type);
        $this->assertSame($region->id, $audit->target_id);
        $this->assertNull($audit->old_values);
        $this->assertSame([
            'parent_id' => null,
            'name' => 'Jakarta',
            'slug' => 'jakarta',
            'status' => 'active',
        ], $audit->new_values);
    }

    public function test_admin_can_create_a_child_region(): void
    {
        $root = Region::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.regions.store'), $this->payload([
            'name' => 'Central Jakarta',
            'slug' => 'central-jakarta',
            'parent_id' => $root->id,
        ]))->assertSessionHas('success');

        $child = Region::where('slug', 'central-jakarta')->first();
        $this->assertSame($root->id, $child->parent_id);

        $audit = AuditLog::where('action', 'region.created')->first();
        $this->assertSame($root->id, $audit->new_values['parent_id']);
    }

    public function test_create_requires_valid_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.regions.store'), []);

        $response->assertSessionHasErrors(['name', 'slug', 'status']);
        $this->assertSame(0, Region::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_create_rejects_overlong_name_and_slug_and_invalid_status(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.regions.store'), $this->payload([
            'name' => str_repeat('a', 101),
            'slug' => str_repeat('b', 121),
            'status' => 'bogus',
        ]));

        $response->assertSessionHasErrors(['name', 'slug', 'status']);
        $this->assertSame(0, Region::count());
    }

    public function test_create_rejects_unknown_parent(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.regions.store'), $this->payload([
            'parent_id' => 99999,
        ]));

        $response->assertSessionHasErrors('parent_id');
        $this->assertSame(0, Region::count());
    }

    public function test_slug_is_globally_unique_across_parents(): void
    {
        $root = Region::factory()->create(['slug' => 'jakarta']);
        $otherRoot = Region::factory()->create();

        $response = $this->actingAs($this->admin)->post(route('admin.regions.store'), $this->payload([
            'slug' => 'jakarta',
            'parent_id' => $otherRoot->id,
        ]));
        $response->assertSessionHasErrors('slug');

        $response = $this->actingAs($this->admin)->post(route('admin.regions.store'), $this->payload([
            'slug' => 'jakarta',
            'parent_id' => '',
        ]));
        $response->assertSessionHasErrors('slug');

        $this->assertSame(2, Region::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_duplicate_slug_is_rejected_under_the_same_parent_and_case_equivalents(): void
    {
        $root = Region::factory()->create();
        Region::factory()->create(['parent_id' => $root->id, 'slug' => 'central-jakarta']);

        foreach (['central-jakarta', 'CENTRAL-JAKARTA'] as $slug) {
            $response = $this->actingAs($this->admin)->post(route('admin.regions.store'), $this->payload([
                'slug' => $slug,
                'parent_id' => $root->id,
            ]));

            $response->assertSessionHasErrors('slug');
        }

        $this->assertSame(2, Region::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_slug_is_normalized_to_lowercase(): void
    {
        $this->actingAs($this->admin)->post(route('admin.regions.store'), $this->payload([
            'slug' => 'New-Jakarta',
        ]))->assertSessionHas('success');

        $this->assertDatabaseHas('regions', ['slug' => 'new-jakarta']);
    }

    public function test_admin_can_edit_region_with_changed_only_audit(): void
    {
        $region = Region::factory()->create(['name' => 'Old Name', 'slug' => 'old-name']);

        $response = $this->actingAs($this->admin)->patch(route('admin.regions.update', $region), [
            'name' => 'New Name',
            'slug' => $region->slug,
            'parent_id' => '',
        ]);

        $response->assertRedirect(route('admin.regions.show', $region));
        $response->assertSessionHas('success');
        $this->assertSame('New Name', $region->refresh()->name);

        $audit = AuditLog::where('action', 'region.updated')->first();
        $this->assertNotNull($audit);
        $this->assertSame($this->admin->id, $audit->actor_id);
        $this->assertSame(Region::class, $audit->target_type);
        $this->assertSame($region->id, $audit->target_id);
        $this->assertSame(['name' => 'Old Name'], $audit->old_values);
        $this->assertSame(['name' => 'New Name'], $audit->new_values);
    }

    public function test_noop_update_does_not_write_an_audit_record(): void
    {
        $region = Region::factory()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.regions.update', $region), [
            'name' => $region->name,
            'slug' => $region->slug,
            'parent_id' => '',
        ]);

        $response->assertRedirect(route('admin.regions.show', $region));
        $this->assertSame(0, AuditLog::count());
    }

    public function test_update_rejects_duplicate_slug(): void
    {
        Region::factory()->create(['slug' => 'taken']);
        $region = Region::factory()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.regions.update', $region), [
            'name' => $region->name,
            'slug' => 'taken',
            'parent_id' => '',
        ]);

        $response->assertSessionHasErrors('slug');
        $this->assertSame(0, AuditLog::count());
    }

    public function test_child_region_cannot_be_used_as_a_parent(): void
    {
        $root = Region::factory()->create();
        $child = Region::factory()->create(['parent_id' => $root->id]);
        $otherRoot = Region::factory()->create();

        $response = $this->actingAs($this->admin)->post(route('admin.regions.store'), $this->payload([
            'parent_id' => $child->id,
        ]));
        $response->assertSessionHasErrors('parent_id');

        $response = $this->actingAs($this->admin)->patch(route('admin.regions.update', $otherRoot), [
            'name' => $otherRoot->name,
            'slug' => $otherRoot->slug,
            'parent_id' => $child->id,
        ]);
        $response->assertSessionHasErrors('parent_id');

        $this->assertSame(3, Region::count());
        $this->assertNull($otherRoot->refresh()->parent_id);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_self_parent_is_prevented(): void
    {
        $region = Region::factory()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.regions.update', $region), [
            'name' => $region->name,
            'slug' => $region->slug,
            'parent_id' => $region->id,
        ]);

        $response->assertSessionHasErrors('parent_id');
        $this->assertNull($region->refresh()->parent_id);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_circular_relationship_is_prevented(): void
    {
        $root = Region::factory()->create();
        $child = Region::factory()->create(['parent_id' => $root->id]);

        $response = $this->actingAs($this->admin)->patch(route('admin.regions.update', $root), [
            'name' => $root->name,
            'slug' => $root->slug,
            'parent_id' => $child->id,
        ]);

        $response->assertSessionHasErrors('parent_id');
        $this->assertNull($root->refresh()->parent_id);
        $this->assertSame($root->id, $child->refresh()->parent_id);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_region_with_children_cannot_be_moved(): void
    {
        $root = Region::factory()->create();
        Region::factory()->create(['parent_id' => $root->id]);
        $otherRoot = Region::factory()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.regions.update', $root), [
            'name' => $root->name,
            'slug' => $root->slug,
            'parent_id' => $otherRoot->id,
        ]);

        $response->assertSessionHasErrors('parent_id');
        $this->assertNull($root->refresh()->parent_id);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_region_used_by_listings_cannot_be_moved(): void
    {
        $region = Region::factory()->create();
        $otherRoot = Region::factory()->create();
        Listing::factory()->for($this->owner, 'owner')->create(['region_id' => $region->id]);

        $response = $this->actingAs($this->admin)->patch(route('admin.regions.update', $region), [
            'name' => $region->name,
            'slug' => $region->slug,
            'parent_id' => $otherRoot->id,
        ]);

        $response->assertSessionHasErrors('parent_id');
        $this->assertNull($region->refresh()->parent_id);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_used_child_region_cannot_be_promoted_to_root(): void
    {
        $root = Region::factory()->create();
        $child = Region::factory()->create(['parent_id' => $root->id]);
        Listing::factory()->for($this->owner, 'owner')->create(['region_id' => $child->id]);

        $response = $this->actingAs($this->admin)->patch(route('admin.regions.update', $child), [
            'name' => $child->name,
            'slug' => $child->slug,
            'parent_id' => '',
        ]);

        $response->assertSessionHasErrors('parent_id');
        $this->assertSame($root->id, $child->refresh()->parent_id);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_unused_childless_region_can_be_moved_and_promoted(): void
    {
        $root = Region::factory()->create();
        $otherRoot = Region::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.regions.update', $root), [
            'name' => $root->name,
            'slug' => $root->slug,
            'parent_id' => $otherRoot->id,
        ])->assertSessionHas('success');

        $this->assertSame($otherRoot->id, $root->refresh()->parent_id);

        $audit = AuditLog::where('action', 'region.updated')->first();
        $this->assertSame(['parent_id' => null], $audit->old_values);
        $this->assertSame(['parent_id' => $otherRoot->id], $audit->new_values);

        $this->actingAs($this->admin)->patch(route('admin.regions.update', $root), [
            'name' => $root->name,
            'slug' => $root->slug,
            'parent_id' => '',
        ])->assertSessionHas('success');

        $this->assertNull($root->refresh()->parent_id);
        $this->assertSame(2, AuditLog::count());
    }

    public function test_deactivating_a_parent_makes_descendants_effectively_unavailable(): void
    {
        $parent = Region::factory()->create(['name' => 'Jakarta']);
        $child = Region::factory()->create(['parent_id' => $parent->id, 'name' => 'Central Jakarta']);
        $category = Category::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.regions.deactivate', $parent))->assertSessionHas('success');

        $this->assertSame('inactive', $parent->refresh()->status);
        $this->assertSame('active', $child->refresh()->status);
        $this->assertFalse($child->isEffectivelyActive());

        $options = $this->actingAs($this->owner)->get(route('owner.listings.create'));
        $options->assertOk();
        $options->assertDontSee('Jakarta — Central Jakarta');
        $options->assertDontSee('Jakarta');

        $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->listingPayload([
            'category_id' => $category->id,
            'region_id' => $child->id,
        ]))->assertSessionHasErrors('region_id');

        $this->assertSame(0, Listing::count());
    }

    public function test_deactivating_a_child_region_keeps_parent_available(): void
    {
        $parent = Region::factory()->create(['name' => 'Jakarta']);
        $child = Region::factory()->create(['parent_id' => $parent->id, 'name' => 'Central Jakarta']);

        $this->actingAs($this->admin)->patch(route('admin.regions.deactivate', $child))->assertSessionHas('success');

        $this->assertSame('active', $parent->refresh()->status);

        $options = $this->actingAs($this->owner)->get(route('owner.listings.create'));
        $options->assertDontSee('Jakarta — Central Jakarta');
        $options->assertSee('Jakarta');
    }

    public function test_admin_can_activate_an_inactive_region_with_audit(): void
    {
        $region = Region::factory()->inactive()->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.regions.activate', $region));

        $response->assertRedirect(route('admin.regions.show', $region));
        $response->assertSessionHas('success');
        $this->assertSame('active', $region->refresh()->status);

        $audit = AuditLog::where('action', 'region.activated')->first();
        $this->assertSame(['status' => 'inactive'], $audit->old_values);
        $this->assertSame(['status' => 'active'], $audit->new_values);
        $this->assertSame($this->admin->id, $audit->actor_id);
        $this->assertSame(Region::class, $audit->target_type);
        $this->assertSame($region->id, $audit->target_id);
    }

    public function test_deactivate_writes_status_audit(): void
    {
        $region = Region::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.regions.deactivate', $region))->assertSessionHas('success');

        $audit = AuditLog::where('action', 'region.deactivated')->first();
        $this->assertSame(['status' => 'active'], $audit->old_values);
        $this->assertSame(['status' => 'inactive'], $audit->new_values);
    }

    public function test_noop_activate_and_deactivate_are_rejected_without_audit(): void
    {
        $active = Region::factory()->create();
        $inactive = Region::factory()->inactive()->create();

        $this->actingAs($this->admin)->patch(route('admin.regions.activate', $active))->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->patch(route('admin.regions.deactivate', $inactive))->assertSessionHasErrors('status');

        $this->assertSame('active', $active->refresh()->status);
        $this->assertSame('inactive', $inactive->refresh()->status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_deactivation_preserves_listing_references_and_history(): void
    {
        $region = Region::factory()->create();
        $listing = Listing::factory()->for($this->owner, 'owner')->create(['region_id' => $region->id]);

        $this->actingAs($this->admin)->patch(route('admin.regions.deactivate', $region))->assertSessionHas('success');

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'region_id' => $region->id]);
        $this->assertSame(1, AuditLog::count());
    }

    public function test_no_permanent_delete_operation_is_exposed(): void
    {
        $region = Region::factory()->create();

        $this->assertFalse(Route::has('admin.regions.destroy'));
        $this->actingAs($this->admin)->delete(route('admin.regions.show', $region))->assertStatus(405);
        $this->assertSame(1, Region::count());
    }

    public function test_database_unique_constraint_is_the_final_slug_authority(): void
    {
        Region::factory()->create(['slug' => 'jakarta']);

        try {
            app(AdminRegionService::class)->create($this->admin, $this->payload(['slug' => 'jakarta', 'parent_id' => null]));
            $this->fail('Expected a validation exception for the duplicate slug.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('slug', $e->errors());
        }

        $this->assertSame(1, Region::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_region_detail_displays_hierarchy_and_information(): void
    {
        $parent = Region::factory()->create(['name' => 'Jakarta', 'slug' => 'jakarta']);
        $child = Region::factory()->create(['parent_id' => $parent->id, 'name' => 'Central Jakarta', 'slug' => 'central-jakarta']);

        $response = $this->actingAs($this->admin)->get(route('admin.regions.show', $parent));

        $response->assertOk();
        $response->assertSee('Jakarta');
        $response->assertSee('jakarta');
        $response->assertSee('Central Jakarta');
        $response->assertSee('Sub-regions');
        $response->assertSee('None (root region)');

        $response = $this->actingAs($this->admin)->get(route('admin.regions.show', $child));
        $response->assertSee('Parent region')->assertSee('Jakarta');
    }

    public function test_edit_form_displays_current_values(): void
    {
        $region = Region::factory()->create(['name' => 'Jakarta', 'slug' => 'jakarta']);

        $response = $this->actingAs($this->admin)->get(route('admin.regions.edit', $region));

        $response->assertOk();
        $response->assertSee('Jakarta');
        $response->assertSee('jakarta');
    }

    public function test_owner_listing_options_follow_effective_availability_rules(): void
    {
        $parent = Region::factory()->create(['name' => 'Jakarta']);
        Region::factory()->create(['parent_id' => $parent->id, 'name' => 'Central Jakarta']);
        $leaf = Region::factory()->create(['name' => 'Bandung']);
        Region::factory()->inactive()->create(['name' => 'Old Town']);
        $inactiveParent = Region::factory()->inactive()->create(['name' => 'Retired Area']);
        Region::factory()->create(['parent_id' => $inactiveParent->id, 'name' => 'Hidden District']);

        $response = $this->actingAs($this->owner)->get(route('owner.listings.create'));

        $response->assertOk();
        $response->assertSee('Jakarta — Central Jakarta');
        $response->assertSee('Bandung');
        $response->assertDontSee('Old Town');
        $response->assertDontSee('Retired Area — Hidden District');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jakarta',
            'slug' => 'jakarta',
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
