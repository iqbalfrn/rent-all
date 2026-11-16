<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\Region;
use App\Models\RentalRecord;
use App\Models\User;
use App\Services\Admin\AdminListingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class AdminListingManagementTest extends TestCase
{
    use CreatesOwnerListingSchema;

    private User $admin;

    private User $owner;

    private Category $category;

    private Region $region;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();

        $this->admin = User::factory()->admin()->create();
        $this->owner = User::factory()->create();
        $this->category = Category::factory()->create();
        $this->region = Region::factory()->create();
    }

    public function test_guests_are_redirected_to_login_from_all_admin_listing_routes(): void
    {
        $listing = $this->listing();

        $this->get(route('admin.listings.index'))->assertRedirect(route('login'));
        $this->get(route('admin.listings.show', $listing))->assertRedirect(route('login'));
        $this->patch(route('admin.listings.suspend', $listing), $this->suspendPayload())->assertRedirect(route('login'));
        $this->patch(route('admin.listings.restore', $listing))->assertRedirect(route('login'));
        $this->delete(route('admin.listings.destroy', $listing))->assertRedirect(route('login'));
    }

    public function test_owners_receive_403_on_all_admin_listing_routes(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->owner)->get(route('admin.listings.index'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.listings.show', $listing))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('admin.listings.suspend', $listing), $this->suspendPayload())->assertForbidden();
        $this->actingAs($this->owner)->patch(route('admin.listings.restore', $listing))->assertForbidden();
        $this->actingAs($this->owner)->delete(route('admin.listings.destroy', $listing))->assertForbidden();

        $this->assertSame(1, Listing::count());
        $this->assertSame('published', $listing->refresh()->status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_inactive_admins_receive_403_on_admin_listing_routes(): void
    {
        $inactive = User::factory()->admin()->inactive()->create();
        $listing = $this->listing();

        $this->actingAs($inactive)->get(route('admin.listings.index'))->assertForbidden();
        $this->actingAs($inactive)->get(route('admin.listings.show', $listing))->assertForbidden();
        $this->actingAs($inactive)->patch(route('admin.listings.suspend', $listing), $this->suspendPayload())->assertForbidden();
        $this->actingAs($inactive)->delete(route('admin.listings.destroy', $listing))->assertForbidden();

        $this->assertSame(1, Listing::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_active_admin_can_access_index_and_detail(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->admin)->get(route('admin.listings.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.listings.show', $listing))->assertOk();
    }

    public function test_index_shows_listings_from_all_owners(): void
    {
        $other = User::factory()->create();
        $mine = $this->listing(['equipment_name' => 'Mine Excavator']);
        $theirs = Listing::factory()->for($other, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
            'equipment_name' => 'Theirs Crane',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.listings.index'));

        $response->assertOk();
        $response->assertViewHas('listings', fn ($listings) => $listings->total() === 2);
        $response->assertSee('Mine Excavator');
        $response->assertSee('Theirs Crane');
    }

    public function test_index_is_paginated(): void
    {
        Listing::factory()->count(12)->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.listings.index'));

        $response->assertOk();
        $response->assertViewHas('listings', fn ($listings) => $listings->total() === 12 && $listings->count() === 10);

        $pageTwo = $this->actingAs($this->admin)->get(route('admin.listings.index', ['page' => 2]));
        $pageTwo->assertViewHas('listings', fn ($listings) => $listings->count() === 2);
    }

    public function test_search_matches_equipment_name(): void
    {
        $drill = $this->listing(['equipment_name' => 'Cordless Drill']);
        $this->listing(['equipment_name' => 'Heavy Excavator']);

        $response = $this->actingAs($this->admin)->get(route('admin.listings.index', ['search' => 'Drill']));

        $response->assertOk();
        $response->assertViewHas('listings', fn ($listings) => $listings->total() === 1 && $listings->first()->is($drill));
    }

    public function test_search_matches_owner_username_and_full_name(): void
    {
        $owner = User::factory()->create(['username' => 'john_doe', 'full_name' => 'John Doe', 'name' => 'John Doe']);
        $listing = Listing::factory()->for($owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);
        $this->listing();

        foreach (['john_doe', 'John Doe'] as $term) {
            $response = $this->actingAs($this->admin)->get(route('admin.listings.index', ['search' => $term]));

            $response->assertOk();
            $response->assertViewHas('listings', fn ($listings) => $listings->total() === 1 && $listings->first()->is($listing));
        }
    }

    public function test_status_filter_returns_only_matching_listings(): void
    {
        $published = $this->listing(['status' => 'published']);
        $unavailable = $this->listing(['status' => 'unavailable']);
        $archived = $this->listing(['status' => 'archived']);
        $suspended = Listing::factory()->suspended()->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);

        foreach ([
            ['published', $published],
            ['unavailable', $unavailable],
            ['archived', $archived],
            ['suspended', $suspended],
        ] as [$status, $expected]) {
            $response = $this->actingAs($this->admin)->get(route('admin.listings.index', ['status' => $status]));

            $response->assertOk();
            $response->assertViewHas('listings', fn ($listings) => $listings->total() === 1 && $listings->first()->is($expected));
        }
    }

    public function test_category_filter_returns_only_matching_listings(): void
    {
        $other = Category::factory()->create();
        $mine = $this->listing();
        $this->listing(['category_id' => $other->id]);

        $response = $this->actingAs($this->admin)->get(route('admin.listings.index', ['category' => $this->category->id]));

        $response->assertOk();
        $response->assertViewHas('listings', fn ($listings) => $listings->total() === 1 && $listings->first()->is($mine));
    }

    public function test_region_filter_returns_only_matching_listings(): void
    {
        $other = Region::factory()->create();
        $mine = $this->listing();
        $this->listing(['region_id' => $other->id]);

        $response = $this->actingAs($this->admin)->get(route('admin.listings.index', ['region' => $this->region->id]));

        $response->assertOk();
        $response->assertViewHas('listings', fn ($listings) => $listings->total() === 1 && $listings->first()->is($mine));
    }

    public function test_index_sorts_newest_first(): void
    {
        $older = $this->listing(['equipment_name' => 'Older', 'created_at' => now()->subDays(2)]);
        $newer = $this->listing(['equipment_name' => 'Newer', 'created_at' => now()]);

        $response = $this->actingAs($this->admin)->get(route('admin.listings.index'));

        $response->assertViewHas('listings', fn ($listings) => $listings->first()->is($newer) && $listings->last()->is($older));
    }

    public function test_index_preserves_query_parameters_during_pagination(): void
    {
        Listing::factory()->count(12)->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
            'status' => 'published',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.listings.index', ['status' => 'published']));

        $response->assertOk();
        $response->assertSee('status=published', false);
    }

    public function test_index_eager_loads_relationships(): void
    {
        $this->listing();

        $response = $this->actingAs($this->admin)->get(route('admin.listings.index'));

        $response->assertViewHas('listings', function ($listings): bool {
            $listing = $listings->first();

            return $listing->relationLoaded('owner')
                && $listing->relationLoaded('category')
                && $listing->relationLoaded('region')
                && $listing->relationLoaded('images');
        });
    }

    public function test_invalid_filter_values_are_ignored(): void
    {
        $this->listing();
        $this->listing();

        $response = $this->actingAs($this->admin)->get(route('admin.listings.index', ['status' => 'bogus']));

        $response->assertOk();
        $response->assertViewHas('listings', fn ($listings) => $listings->total() === 2);
    }

    public function test_index_displays_all_four_statuses(): void
    {
        $this->listing(['status' => 'published']);
        $this->listing(['status' => 'unavailable']);
        $this->listing(['status' => 'archived']);
        Listing::factory()->suspended()->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.listings.index'));

        $response->assertOk();
        foreach (['Published', 'Unavailable', 'Archived', 'Suspended'] as $label) {
            $response->assertSee($label);
        }
    }

    public function test_detail_shows_listing_information(): void
    {
        $listing = $this->listing([
            'equipment_name' => 'Cordless Drill',
            'description' => 'A powerful cordless drill.',
            'condition' => 'minor_defect',
            'rental_price' => '150000',
            'rental_price_unit' => 'day',
            'rental_terms' => 'Deposit required.',
            'area_detail' => 'Jl. Merdeka No. 1',
        ]);
        RentalRecord::factory()->count(2)->for($listing, 'listing')->for($this->owner, 'owner')->create();

        $response = $this->actingAs($this->admin)->get(route('admin.listings.show', $listing));

        $response->assertOk();
        $response->assertSee('Cordless Drill');
        $response->assertSee('A powerful cordless drill.');
        $response->assertSee('Minor defect');
        $response->assertSee('150.000');
        $response->assertSee('Deposit required.');
        $response->assertSee('Jl. Merdeka No. 1');
        $response->assertViewHas('listing', fn ($loaded) => $loaded->rental_records_count === 2);
    }

    public function test_detail_shows_category_and_region_hierarchy(): void
    {
        $childCategory = Category::factory()->create(['parent_id' => $this->category->id, 'name' => 'Drills']);
        $childRegion = Region::factory()->create(['parent_id' => $this->region->id, 'name' => 'Central Jakarta']);
        $listing = $this->listing(['category_id' => $childCategory->id, 'region_id' => $childRegion->id]);

        $response = $this->actingAs($this->admin)->get(route('admin.listings.show', $listing));

        $response->assertOk();
        $response->assertSee($this->category->name);
        $response->assertSee('Drills');
        $response->assertSee($this->region->name);
        $response->assertSee('Central Jakarta');
    }

    public function test_detail_shows_images(): void
    {
        Storage::fake('public');
        $listing = $this->listing();
        $this->attachImage($listing, 'listings/one.webp', 1);
        $this->attachImage($listing, 'listings/two.webp', 2);

        $response = $this->actingAs($this->admin)->get(route('admin.listings.show', $listing));

        $response->assertOk();
        $response->assertSee('listings/one.webp', false);
        $response->assertSee('listings/two.webp', false);
    }

    public function test_detail_shows_owner_information_without_sensitive_data(): void
    {
        $listing = $this->listing();

        $response = $this->actingAs($this->admin)->get(route('admin.listings.show', $listing));

        $response->assertOk();
        $response->assertSee($this->owner->full_name ?? $this->owner->name);
        $response->assertSee('@'.$this->owner->username);
        $response->assertDontSee($this->owner->password);
        $response->assertDontSee($this->owner->remember_token);
    }

    public function test_detail_shows_suspension_metadata(): void
    {
        $listing = Listing::factory()->suspended('published', 'prohibited_item')->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
            'suspend_reason_details' => 'This item is not allowed.',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.listings.show', $listing));

        $response->assertOk();
        $response->assertSee('This listing is suspended.');
        $response->assertSee('Previous status:');
        $response->assertSee('Published');
        $response->assertSee('Prohibited item');
        $response->assertSee('This item is not allowed.');
    }

    public function test_admin_can_suspend_published_listing_with_audit(): void
    {
        $listing = $this->listing(['status' => 'published']);

        $response = $this->actingAs($this->admin)->patch(route('admin.listings.suspend', $listing), $this->suspendPayload());

        $response->assertRedirect(route('admin.listings.show', $listing));
        $response->assertSessionHas('success');

        $listing->refresh();
        $this->assertSame('suspended', $listing->status);
        $this->assertSame('published', $listing->suspended_from_status);
        $this->assertSame('policy_violation', $listing->suspend_reason_category);
        $this->assertSame('Violates platform policy.', $listing->suspend_reason_details);

        $audit = AuditLog::where('action', 'listing.suspended')->first();
        $this->assertNotNull($audit);
        $this->assertSame($this->admin->id, $audit->actor_id);
        $this->assertSame($this->admin->username, $audit->actor_username);
        $this->assertSame('admin', $audit->actor_role);
        $this->assertSame(Listing::class, $audit->target_type);
        $this->assertSame($listing->id, $audit->target_id);
        $this->assertSame('published', $audit->old_values['status']);
        $this->assertSame('suspended', $audit->new_values['status']);
        $this->assertSame('published', $audit->new_values['suspended_from_status']);
        $this->assertSame('policy_violation', $audit->new_values['suspend_reason_category']);
    }

    public function test_admin_can_suspend_unavailable_listing(): void
    {
        $listing = $this->listing(['status' => 'unavailable']);

        $this->actingAs($this->admin)->patch(route('admin.listings.suspend', $listing), $this->suspendPayload());

        $listing->refresh();
        $this->assertSame('suspended', $listing->status);
        $this->assertSame('unavailable', $listing->suspended_from_status);
    }

    public function test_suspension_reason_details_are_optional(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->admin)->patch(route('admin.listings.suspend', $listing), [
            'reason_category' => 'other',
        ]);

        $listing->refresh();
        $this->assertSame('suspended', $listing->status);
        $this->assertSame('other', $listing->suspend_reason_category);
        $this->assertNull($listing->suspend_reason_details);
    }

    public function test_suspension_requires_reason_category(): void
    {
        $listing = $this->listing();

        $response = $this->actingAs($this->admin)->patch(route('admin.listings.suspend', $listing), [
            'reason_details' => 'No category provided.',
        ]);

        $response->assertSessionHasErrors('reason_category');
        $this->assertSame('published', $listing->refresh()->status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_suspension_rejects_invalid_reason_category(): void
    {
        $listing = $this->listing();

        $response = $this->actingAs($this->admin)->patch(route('admin.listings.suspend', $listing), [
            'reason_category' => 'bogus_category',
        ]);

        $response->assertSessionHasErrors('reason_category');
        $this->assertSame('published', $listing->refresh()->status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_suspension_reason_details_respect_maximum_length(): void
    {
        $listing = $this->listing();

        $response = $this->actingAs($this->admin)->patch(route('admin.listings.suspend', $listing), [
            'reason_category' => 'other',
            'reason_details' => str_repeat('a', config('listing_moderation.reason_details_max') + 1),
        ]);

        $response->assertSessionHasErrors('reason_details');
        $this->assertSame('published', $listing->refresh()->status);
    }

    public function test_archived_listing_cannot_be_suspended(): void
    {
        $listing = $this->listing(['status' => 'archived']);

        $this->actingAs($this->admin)->patch(route('admin.listings.suspend', $listing), $this->suspendPayload())
            ->assertForbidden();

        $this->assertSame('archived', $listing->refresh()->status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_already_suspended_listing_cannot_be_suspended_again(): void
    {
        $listing = Listing::factory()->suspended()->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);

        $this->actingAs($this->admin)->patch(route('admin.listings.suspend', $listing), $this->suspendPayload())
            ->assertForbidden();

        $this->assertSame('suspended', $listing->refresh()->status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_suspension_ignores_forged_status_and_owner_id(): void
    {
        $listing = $this->listing(['status' => 'published']);

        $this->actingAs($this->admin)->patch(route('admin.listings.suspend', $listing), $this->suspendPayload([
            'status' => 'archived',
            'owner_id' => $this->admin->id,
            'suspended_from_status' => 'unavailable',
        ]));

        $listing->refresh();
        $this->assertSame('suspended', $listing->status);
        $this->assertSame('published', $listing->suspended_from_status);
        $this->assertSame($this->owner->id, $listing->owner_id);
    }

    public function test_service_rejects_suspending_archived_listing(): void
    {
        $listing = $this->listing(['status' => 'archived']);

        $this->expectException(ValidationException::class);

        app(AdminListingService::class)->suspend($this->admin, $listing, $this->suspendPayload());
    }

    public function test_service_rejects_invalid_reason_category(): void
    {
        $listing = $this->listing();

        $this->expectException(ValidationException::class);

        app(AdminListingService::class)->suspend($this->admin, $listing, ['reason_category' => 'bogus']);
    }

    public function test_admin_can_restore_suspended_published_listing(): void
    {
        $listing = Listing::factory()->suspended('published')->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.listings.restore', $listing));

        $response->assertRedirect(route('admin.listings.show', $listing));
        $response->assertSessionHas('success');

        $listing->refresh();
        $this->assertSame('published', $listing->status);
        $this->assertNull($listing->suspended_from_status);
        $this->assertNull($listing->suspend_reason_category);
        $this->assertNull($listing->suspend_reason_details);

        $audit = AuditLog::where('action', 'listing.restored')->first();
        $this->assertNotNull($audit);
        $this->assertSame($this->admin->id, $audit->actor_id);
        $this->assertSame('admin', $audit->actor_role);
        $this->assertSame($listing->id, $audit->target_id);
        $this->assertSame('suspended', $audit->old_values['status']);
        $this->assertSame('published', $audit->new_values['status']);
        $this->assertNull($audit->new_values['suspended_from_status']);
    }

    public function test_admin_can_restore_suspended_unavailable_listing(): void
    {
        $listing = Listing::factory()->suspended('unavailable')->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);

        $this->actingAs($this->admin)->patch(route('admin.listings.restore', $listing));

        $listing->refresh();
        $this->assertSame('unavailable', $listing->status);
        $this->assertNull($listing->suspended_from_status);
    }

    public function test_restoration_uses_stored_previous_status_not_browser_value(): void
    {
        $listing = Listing::factory()->suspended('published')->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);

        $this->actingAs($this->admin)->patch(route('admin.listings.restore', $listing), [
            'status' => 'archived',
        ]);

        $this->assertSame('published', $listing->refresh()->status);
    }

    public function test_non_suspended_listing_cannot_be_restored(): void
    {
        $listing = $this->listing(['status' => 'published']);

        $this->actingAs($this->admin)->patch(route('admin.listings.restore', $listing))->assertForbidden();

        $this->assertSame('published', $listing->refresh()->status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_restoration_rejects_invalid_stored_previous_status(): void
    {
        $listing = Listing::factory()->suspended('published')->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);
        DB::table('listings')->where('id', $listing->id)->update(['suspended_from_status' => 'archived']);

        $response = $this->actingAs($this->admin)->patch(route('admin.listings.restore', $listing->refresh()));

        $response->assertSessionHasErrors('suspended_from_status');
        $this->assertSame('suspended', $listing->refresh()->status);
        $this->assertSame(0, AuditLog::where('action', 'listing.restored')->count());
    }

    public function test_admin_can_permanently_delete_listing(): void
    {
        $listing = $this->listing();

        $response = $this->actingAs($this->admin)->delete(route('admin.listings.destroy', $listing));

        $response->assertRedirect(route('admin.listings.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('listings', ['id' => $listing->id]);
    }

    public function test_deletion_removes_image_records_and_files(): void
    {
        Storage::fake('public');
        $listing = $this->listing();
        $image = $this->attachImage($listing, 'listings/delete-me.webp', 1);

        $this->actingAs($this->admin)->delete(route('admin.listings.destroy', $listing));

        $this->assertDatabaseMissing('listing_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing('listings/delete-me.webp');
    }

    public function test_deletion_preserves_rental_records_and_nulls_listing_id(): void
    {
        $listing = $this->listing(['equipment_name' => 'Snapshot Excavator']);
        $rental = RentalRecord::factory()->for($listing, 'listing')->for($this->owner, 'owner')->create([
            'equipment_name_snapshot' => 'Snapshot Excavator',
        ]);

        $this->actingAs($this->admin)->delete(route('admin.listings.destroy', $listing));

        $this->assertDatabaseHas('rental_records', [
            'id' => $rental->id,
            'listing_id' => null,
            'equipment_name_snapshot' => 'Snapshot Excavator',
        ]);
    }

    public function test_deletion_audit_contains_snapshot_and_target_id(): void
    {
        $listing = $this->listing(['equipment_name' => 'Audit Excavator']);
        $id = $listing->id;

        $this->actingAs($this->admin)->delete(route('admin.listings.destroy', $listing));

        $audit = AuditLog::where('action', 'listing.deleted')->first();
        $this->assertNotNull($audit);
        $this->assertSame($this->admin->id, $audit->actor_id);
        $this->assertSame($this->admin->username, $audit->actor_username);
        $this->assertSame('admin', $audit->actor_role);
        $this->assertSame(Listing::class, $audit->target_type);
        $this->assertSame($id, $audit->target_id);
        $this->assertSame('Audit Excavator', $audit->old_values['equipment_name']);
        $this->assertNull($audit->new_values);
    }

    public function test_owner_cannot_delete_listing_through_admin_route(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->owner)->delete(route('admin.listings.destroy', $listing))->assertForbidden();

        $this->assertDatabaseHas('listings', ['id' => $listing->id]);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_no_duplicate_audit_for_noop_moderation_operations(): void
    {
        $suspended = Listing::factory()->suspended()->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);
        $published = $this->listing(['status' => 'published']);

        $this->actingAs($this->admin)->patch(route('admin.listings.suspend', $suspended), $this->suspendPayload())->assertForbidden();
        $this->actingAs($this->admin)->patch(route('admin.listings.restore', $published))->assertForbidden();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_moderation_policy_coexists_with_owner_listing_policy(): void
    {
        $listing = $this->listing();

        $this->assertTrue(Gate::forUser($this->owner)->allows('view', $listing));
        $this->assertFalse(Gate::forUser($this->owner)->allows('listings.suspend', $listing));
        $this->assertTrue(Gate::forUser($this->admin)->allows('listings.suspend', $listing));
        $this->assertFalse(Gate::forUser($this->admin)->allows('view', $listing));
    }

    public function test_category_and_region_management_remain_accessible(): void
    {
        $this->actingAs($this->admin)->get(route('admin.categories.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.regions.index'))->assertOk();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function suspendPayload(array $overrides = []): array
    {
        return array_merge([
            'reason_category' => 'policy_violation',
            'reason_details' => 'Violates platform policy.',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function listing(array $overrides = []): Listing
    {
        return Listing::factory()->for($this->owner, 'owner')->create(array_merge([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
            'status' => 'published',
        ], $overrides));
    }

    private function attachImage(Listing $listing, string $path, int $order): ListingImage
    {
        Storage::disk('public')->put($path, 'image-bytes');

        return ListingImage::factory()->for($listing, 'listing')->create([
            'image_path' => $path,
            'mime_type' => 'image/webp',
            'file_size' => 11,
            'sort_order' => $order,
        ]);
    }
}
