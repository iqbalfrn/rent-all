<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Region;
use App\Models\RentalRecord;
use App\Models\User;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use CreatesOwnerListingSchema;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_owners_cannot_access_the_admin_dashboard(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_inactive_admins_cannot_access_the_admin_dashboard(): void
    {
        $inactive = User::factory()->admin()->inactive()->create();

        $this->actingAs($inactive)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_statistics_reflect_actual_database_records(): void
    {
        $activeOwners = User::factory()->count(2)->create();
        User::factory()->inactive()->create();
        $category = Category::factory()->create();
        $region = Region::factory()->create();

        $firstListing = null;
        foreach (['published', 'published', 'unavailable', 'archived', 'suspended'] as $status) {
            $listing = Listing::factory()->for($activeOwners->first(), 'owner')->create([
                'category_id' => $category->id,
                'region_id' => $region->id,
                'status' => $status,
            ]);
            $firstListing ??= $listing;
        }

        RentalRecord::factory()->count(3)->for($activeOwners->first(), 'owner')->for($firstListing, 'listing')->create();

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('totalOwners', 3);
        $response->assertViewHas('activeOwners', 2);
        $response->assertViewHas('inactiveOwners', 1);
        $response->assertViewHas('totalListings', 5);
        $response->assertViewHas('totalRentals', 3);
        $response->assertViewHas('listingCounts', [
            'published' => 2,
            'unavailable' => 1,
            'archived' => 1,
            'suspended' => 1,
        ]);
        $response->assertSee('Total owners');
        $response->assertSee('Active owners');
        $response->assertSee('Inactive owners');
        $response->assertSee('Total listings');
        $response->assertSee('Total rental records');
        $response->assertSee('Listings by status');
    }

    public function test_statistics_are_zero_when_the_platform_is_empty(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('totalOwners', 0);
        $response->assertViewHas('activeOwners', 0);
        $response->assertViewHas('inactiveOwners', 0);
        $response->assertViewHas('totalListings', 0);
        $response->assertViewHas('totalRentals', 0);
        $response->assertViewHas('listingCounts', [
            'published' => 0,
            'unavailable' => 0,
            'archived' => 0,
            'suspended' => 0,
        ]);
        $response->assertSee('No audit activities yet');
    }

    public function test_recent_activities_are_displayed_latest_first(): void
    {
        $oldest = AuditLog::factory()->create([
            'action' => 'listing.created',
            'actor_username' => 'oldest_actor_1',
            'created_at' => now()->subMinutes(10),
        ]);
        $middle = AuditLog::factory()->create([
            'action' => 'rental_record.created',
            'actor_username' => 'middle_actor_2',
            'created_at' => now()->subMinutes(5),
        ]);
        $newest = AuditLog::factory()->create([
            'action' => 'user.deactivated',
            'actor_username' => 'newest_actor_3',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('recentActivities', fn ($activities) => $activities->pluck('id')->all() === [$newest->id, $middle->id, $oldest->id]);
        $response->assertSee('User deactivated');
        $response->assertSee('newest_actor_3');
        $response->assertSee('Rental record created');
        $response->assertSee('Listing created');
    }

    public function test_recent_activities_are_limited_to_the_latest_eight(): void
    {
        AuditLog::factory()->count(10)->create();

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('recentActivities', fn ($activities) => $activities->count() === 8);
    }

    public function test_dashboard_does_not_expose_sensitive_user_data(): void
    {
        $owner = User::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertDontSee($owner->password);
        $response->assertDontSee($owner->remember_token);
    }
}
