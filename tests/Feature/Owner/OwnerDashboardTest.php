<?php

namespace Tests\Feature\Owner;

use App\Models\Listing;
use App\Models\RentalRecord;
use App\Models\User;
use Tests\Concerns\CreatesOwnerDashboardSchema;
use Tests\TestCase;

class OwnerDashboardTest extends TestCase
{
    use CreatesOwnerDashboardSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerDashboardSchema();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $response = $this->get('/owner/dashboard');

        $response->assertRedirect(route('login'));
    }

    public function test_active_owner_can_view_the_dashboard(): void
    {
        $owner = User::factory()->create();

        $response = $this->actingAs($owner)->get('/owner/dashboard');

        $response->assertOk();
        $response->assertSee('Dashboard');
        $response->assertSee($owner->email);
    }

    public function test_admin_cannot_access_the_owner_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/owner/dashboard');

        $response->assertForbidden();
    }

    public function test_inactive_owner_cannot_access_the_owner_dashboard(): void
    {
        $owner = User::factory()->inactive()->create();

        $response = $this->actingAs($owner)->get('/owner/dashboard');

        $response->assertForbidden();
    }

    public function test_dashboard_data_is_scoped_to_the_authenticated_owner(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();

        Listing::factory()->for($owner, 'owner')->archived()->create([
            'equipment_name' => 'Owner Archived Excavator',
            'created_at' => now()->subDays(10),
        ]);
        Listing::factory()->for($owner, 'owner')->count(4)->create();
        Listing::factory()->for($owner, 'owner')->create([
            'equipment_name' => 'Owner Newest Drill',
        ]);

        Listing::factory()->for($otherOwner, 'owner')->create([
            'equipment_name' => 'Other Owner Hidden Drill',
        ]);

        RentalRecord::factory()->for($owner, 'owner')->count(2)->create();
        RentalRecord::factory()->for($owner, 'owner')->ongoing()->count(2)->create();
        RentalRecord::factory()->for($owner, 'owner')->completed()->create();
        RentalRecord::factory()->for($owner, 'owner')->cancelled()->create([
            'listing_id' => null,
            'equipment_name_snapshot' => 'Owner Removed Mixer',
            'renter_name' => 'Owner Renter Cancelled',
        ]);

        RentalRecord::factory()->for($otherOwner, 'owner')->create([
            'equipment_name_snapshot' => 'Other Owner Hidden Mixer',
            'renter_name' => 'Other Renter',
        ]);

        $response = $this->actingAs($owner)->get('/owner/dashboard');

        $response->assertOk();
        $response->assertViewHas('listingCounts', [
            'published' => 5,
            'unavailable' => 0,
            'archived' => 1,
            'suspended' => 0,
        ]);
        $response->assertViewHas('rentalCounts', [
            'planned' => 2,
            'ongoing' => 2,
            'completed' => 1,
            'cancelled' => 1,
        ]);
        $response->assertViewHas(
            'recentListings',
            fn ($listings) => $listings->count() === 5
                && $listings->first()->equipment_name === 'Owner Newest Drill'
        );
        $response->assertViewHas(
            'recentRentals',
            fn ($rentals) => $rentals->count() === 5
                && $rentals->first()->equipment_name_snapshot === 'Owner Removed Mixer'
        );

        $response->assertSee('Owner Newest Drill');
        $response->assertSee('Owner Removed Mixer');
        $response->assertSee('Owner Renter Cancelled');
        $response->assertDontSee('Owner Archived Excavator');
        $response->assertDontSee('Other Owner Hidden Drill');
        $response->assertDontSee('Other Owner Hidden Mixer');
        $response->assertDontSee('Other Renter');
    }

    public function test_empty_states_render_when_the_owner_has_no_records(): void
    {
        $owner = User::factory()->create();

        $response = $this->actingAs($owner)->get('/owner/dashboard');

        $response->assertOk();
        $response->assertSee('No listings yet');
        $response->assertSee('No rental records yet');
        $response->assertViewHas('listingCounts', [
            'published' => 0,
            'unavailable' => 0,
            'archived' => 0,
            'suspended' => 0,
        ]);
        $response->assertViewHas('rentalCounts', [
            'planned' => 0,
            'ongoing' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ]);
    }
}
