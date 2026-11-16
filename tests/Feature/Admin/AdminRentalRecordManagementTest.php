<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Region;
use App\Models\RentalRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class AdminRentalRecordManagementTest extends TestCase
{
    use CreatesOwnerListingSchema;

    private User $admin;

    private User $owner;

    private Category $category;

    private Region $region;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();

        $this->admin = User::factory()->admin()->create();
        $this->owner = User::factory()->create([
            'username' => 'owner_main',
            'full_name' => 'Main Owner',
            'name' => 'Main Owner',
        ]);
        $this->category = Category::factory()->create();
        $this->region = Region::factory()->create();
        $this->listing = Listing::factory()->for($this->owner, 'owner')->create([
            'equipment_name' => 'Test Excavator',
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $record = $this->makeRecord();

        $this->get(route('admin.rentals.index'))->assertRedirect(route('login'));
        $this->get(route('admin.rentals.show', $record))->assertRedirect(route('login'));
    }

    public function test_active_owners_receive_403(): void
    {
        $record = $this->makeRecord();

        $this->actingAs($this->owner)->get(route('admin.rentals.index'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.rentals.show', $record))->assertForbidden();
    }

    public function test_inactive_admins_receive_403(): void
    {
        $inactive = User::factory()->admin()->inactive()->create();
        $record = $this->makeRecord();

        $this->actingAs($inactive)->get(route('admin.rentals.index'))->assertForbidden();
        $this->actingAs($inactive)->get(route('admin.rentals.show', $record))->assertForbidden();
    }

    public function test_active_admin_can_access_index_and_detail(): void
    {
        $record = $this->makeRecord();

        $this->actingAs($this->admin)->get(route('admin.rentals.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rentals.show', $record))->assertOk();
    }

    public function test_index_shows_records_from_all_owners(): void
    {
        $other = User::factory()->create();
        $mine = $this->makeRecord(['equipment_name_snapshot' => 'Mine Excavator']);
        $theirs = $this->makeRecord(['equipment_name_snapshot' => 'Theirs Crane'], $other);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index'));

        $response->assertOk();
        $response->assertViewHas('records', fn ($records) => $records->total() === 2);
        $response->assertSee('Mine Excavator');
        $response->assertSee('Theirs Crane');
        $this->assertTrue($mine->isNot($theirs));
    }

    public function test_index_is_not_scoped_to_the_authenticated_admin(): void
    {
        $other = User::factory()->create();
        $this->makeRecord(['renter_name' => 'First Owner Renter']);
        $this->makeRecord(['renter_name' => 'Second Owner Renter'], $other);

        $this->assertSame(0, $this->admin->rentalRecords()->count());

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index'));

        $response->assertOk();
        $response->assertViewHas('records', fn ($records) => $records->total() === 2);
        $response->assertSee('First Owner Renter');
        $response->assertSee('Second Owner Renter');
    }

    public function test_records_are_sorted_newest_first_with_id_tie_breaker(): void
    {
        $old = $this->makeRecord(['created_at' => now()->subDays(3)]);
        $middle = $this->makeRecord(['created_at' => now()->subDay()]);
        $new = $this->makeRecord(['created_at' => now()]);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index'));

        $response->assertViewHas('records', fn ($records) => $records->pluck('id')->all() === [$new->id, $middle->id, $old->id]);

        $tiedEarlier = $this->makeRecord(['created_at' => '2020-01-01 08:00:00']);
        $tiedLater = $this->makeRecord(['created_at' => '2020-01-01 08:00:00']);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => $tiedEarlier->equipment_name_snapshot]));

        $response->assertViewHas('records', function ($records) use ($tiedLater, $tiedEarlier) {
            $ids = $records->pluck('id')->all();

            return count($ids) >= 2
                && array_search($tiedLater->id, $ids, true) < array_search($tiedEarlier->id, $ids, true);
        });
    }

    public function test_index_paginates_ten_records_per_page(): void
    {
        RentalRecord::factory()->count(12)->for($this->owner, 'owner')->create([
            'listing_id' => $this->listing->id,
            'equipment_name_snapshot' => 'Bulk Excavator',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index'));

        $response->assertOk();
        $response->assertViewHas('records', fn ($records) => $records->total() === 12
            && $records->count() === 10
            && $records->perPage() === 10);

        $pageTwo = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['page' => 2]));
        $pageTwo->assertViewHas('records', fn ($records) => $records->count() === 2);
    }

    public function test_pagination_preserves_search_and_filter_parameters(): void
    {
        RentalRecord::factory()->count(12)->for($this->owner, 'owner')->create([
            'listing_id' => $this->listing->id,
            'equipment_name_snapshot' => 'Shared Excavator',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', [
            'search' => 'Shared',
            'status' => 'planned',
            'owner' => (string) $this->owner->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('records', function ($records): bool {
            $url = $records->url(2);

            return str_contains($url, 'search=Shared')
                && str_contains($url, 'status=planned')
                && str_contains($url, 'owner='.$this->owner->id)
                && str_contains($url, 'page=2');
        });
    }

    public function test_empty_state_is_displayed(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index'));
        $response->assertOk();
        $response->assertSee('No rental records yet');

        $this->makeRecord();
        $filtered = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => 'no-such-equipment']));
        $filtered->assertOk();
        $filtered->assertSee('No matching rental records');
    }

    public function test_index_does_not_create_audit_logs(): void
    {
        RentalRecord::factory()->count(12)->for($this->owner, 'owner')->create([
            'listing_id' => $this->listing->id,
        ]);

        $this->actingAs($this->admin)->get(route('admin.rentals.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => 'Excavator']))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rentals.index', ['status' => 'planned', 'owner' => (string) $this->owner->id]))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rentals.index', ['page' => 2]))->assertOk();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_index_avoids_n_plus_one_queries(): void
    {
        $owners = User::factory()->count(3)->create();
        foreach ($owners as $owner) {
            $listing = Listing::factory()->for($owner, 'owner')->create([
                'category_id' => $this->category->id,
                'region_id' => $this->region->id,
            ]);
            RentalRecord::factory()->count(4)->for($owner, 'owner')->create([
                'listing_id' => $listing->id,
            ]);
        }

        DB::enableQueryLog();
        $this->actingAs($this->admin)->get(route('admin.rentals.index'))->assertOk();
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(10, $queryCount, 'Index must eager-load owner and listing data instead of issuing per-row queries.');
    }

    public function test_search_matches_equipment_snapshot_not_current_listing_name(): void
    {
        $record = $this->makeRecord(['equipment_name_snapshot' => 'Cordless Drill']);
        $this->makeRecord(['equipment_name_snapshot' => 'Heavy Excavator']);
        $this->listing->update(['equipment_name' => 'Renamed Machine']);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => 'Cordless']));

        $response->assertOk();
        $response->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->is($record));
        $response->assertSee('Cordless Drill');
        $response->assertDontSee('Renamed Machine');

        $renamed = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => 'Renamed']));
        $renamed->assertViewHas('records', fn ($records) => $records->total() === 0);
    }

    public function test_search_matches_renter_name(): void
    {
        $this->makeRecord(['renter_name' => 'Budi Renter']);
        $target = $this->makeRecord(['renter_name' => 'Siti Renter']);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => 'Siti']));

        $response->assertOk();
        $response->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->is($target));
    }

    public function test_search_matches_renter_whatsapp(): void
    {
        $this->makeRecord(['renter_whatsapp' => '089876543210']);
        $target = $this->makeRecord(['renter_whatsapp' => '081234567890']);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => '1234567']));

        $response->assertOk();
        $response->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->is($target));
    }

    public function test_search_matches_owner_username(): void
    {
        $other = User::factory()->create(['username' => 'zeta_owner']);
        $this->makeRecord();
        $target = $this->makeRecord([], $other);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => 'zeta_owner']));

        $response->assertOk();
        $response->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->is($target));
    }

    public function test_search_matches_owner_full_name(): void
    {
        $other = User::factory()->create(['full_name' => 'Josephine Stone', 'name' => 'Josephine Stone']);
        $this->makeRecord();
        $target = $this->makeRecord([], $other);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => 'Josephine']));

        $response->assertOk();
        $response->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->is($target));
    }

    public function test_search_is_partial_and_case_insensitive(): void
    {
        $target = $this->makeRecord(['equipment_name_snapshot' => 'Cordless Drill']);
        $this->makeRecord(['equipment_name_snapshot' => 'Heavy Excavator']);

        foreach (['drill', 'DRILL', 'less Dri'] as $term) {
            $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => $term]));

            $response->assertOk();
            $response->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->is($target));
        }
    }

    public function test_empty_and_whitespace_search_are_ignored(): void
    {
        $this->makeRecord();
        $this->makeRecord();

        foreach (['', '   '] as $term) {
            $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => $term]));

            $response->assertOk();
            $response->assertViewHas('records', fn ($records) => $records->total() === 2);
        }
    }

    public function test_search_works_when_the_original_listing_has_been_deleted(): void
    {
        $record = $this->makeRecord(['equipment_name_snapshot' => 'Historic Crane']);
        $this->listing->delete();

        $this->assertNull($record->refresh()->listing_id);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => 'Historic Crane']));

        $response->assertOk();
        $response->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->is($record));
        $response->assertSee('Historic Crane');
    }

    public function test_status_filter_returns_only_matching_records(): void
    {
        $records = [
            'planned' => $this->makeRecord(['status' => 'planned']),
            'ongoing' => $this->makeRecord(['status' => 'ongoing']),
            'completed' => $this->makeRecord(['status' => 'completed']),
            'cancelled' => $this->makeRecord(['status' => 'cancelled']),
        ];

        foreach ($records as $status => $record) {
            $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['status' => $status]));

            $response->assertOk();
            $response->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->is($record));
        }

        $all = $this->actingAs($this->admin)->get(route('admin.rentals.index'));
        $all->assertViewHas('records', fn ($records) => $records->total() === 4);
    }

    public function test_owner_filter_uses_record_owner_id_not_listing_ownership(): void
    {
        $other = User::factory()->create();
        $this->makeRecord(['renter_name' => 'Main Owner Renter']);
        $theirs = $this->makeRecord(['renter_name' => 'Cross Owner Renter'], $other);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['owner' => (string) $other->id]));

        $response->assertOk();
        $response->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->is($theirs));
        $response->assertSee('Cross Owner Renter');
        $response->assertDontSee('Main Owner Renter');
    }

    public function test_owner_options_only_include_users_with_the_owner_role(): void
    {
        $second = User::factory()->create(['username' => 'second_owner', 'full_name' => 'Second Owner', 'name' => 'Second Owner']);
        $inactiveOwner = User::factory()->inactive()->create([
            'username' => 'inactive_owner',
            'full_name' => 'Inactive Owner',
            'name' => 'Inactive Owner',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index'));

        $response->assertOk();
        $response->assertSee('Main Owner (@owner_main)', false);
        $response->assertSee('Second Owner (@second_owner)', false);
        $response->assertSee($inactiveOwner->username);
        $response->assertDontSee('@'.$this->admin->username);
        $this->assertSame(
            [$inactiveOwner->id, $this->owner->id, $second->id],
            array_keys($response->viewData('owners'))
        );
    }

    public function test_invalid_status_filter_is_ignored_safely(): void
    {
        $this->makeRecord(['status' => 'planned']);
        $this->makeRecord(['status' => 'ongoing']);

        foreach (['bogus', 'PLANNED', '1; DROP TABLE rental_records;--'] as $status) {
            $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['status' => $status]));

            $response->assertOk();
            $response->assertViewHas('records', fn ($records) => $records->total() === 2);
        }

        $this->assertSame(2, RentalRecord::count());
    }

    public function test_invalid_owner_filter_is_handled_safely(): void
    {
        $this->makeRecord();

        foreach (['not-a-number', '999999', '1 OR 1=1'] as $owner) {
            $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', ['owner' => $owner]));

            $response->assertOk();
            $response->assertViewHas('records', fn ($records) => $records->total() === 0);
        }

        $this->assertSame(1, RentalRecord::count());
    }

    public function test_search_and_filters_work_together(): void
    {
        $other = User::factory()->create();
        $target = $this->makeRecord(['equipment_name_snapshot' => 'Alpha Drill', 'status' => 'ongoing']);
        $this->makeRecord(['equipment_name_snapshot' => 'Alpha Saw', 'status' => 'planned']);
        $this->makeRecord(['equipment_name_snapshot' => 'Alpha Drill', 'status' => 'ongoing'], $other);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.index', [
            'search' => 'Alpha',
            'status' => 'ongoing',
            'owner' => (string) $this->owner->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->is($target));
    }

    public function test_detail_shows_existing_listing_information(): void
    {
        $record = $this->makeRecord();

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.show', $record));

        $response->assertOk();
        $response->assertSee('Test Excavator');
        $response->assertSee('#'.$this->listing->id);
        $response->assertSee('Published');
        $response->assertSee($this->category->name);
        $response->assertSee($this->region->name);
        $response->assertSee(route('admin.listings.show', $this->listing), false);
    }

    public function test_detail_remains_accessible_after_listing_deletion(): void
    {
        $record = $this->makeRecord(['equipment_name_snapshot' => 'Historic Crane']);
        $listingUrl = route('admin.listings.show', $this->listing);
        $this->listing->delete();

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.show', $record));

        $response->assertOk();
        $response->assertSee('Historic Crane');
        $response->assertSee('Original listing has been permanently deleted.');
        $response->assertDontSee($listingUrl, false);
        $this->assertDatabaseHas('rental_records', [
            'id' => $record->id,
            'listing_id' => null,
            'equipment_name_snapshot' => 'Historic Crane',
        ]);
    }

    public function test_detail_shows_renter_information(): void
    {
        $record = $this->makeRecord([
            'renter_name' => 'Budi Renter',
            'renter_whatsapp' => '081234567890',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.show', $record));

        $response->assertOk();
        $response->assertSee('Budi Renter');
        $response->assertSee('081234567890');

        $withoutWhatsapp = $this->makeRecord(['renter_whatsapp' => null]);
        $response = $this->actingAs($this->admin)->get(route('admin.rentals.show', $withoutWhatsapp));
        $response->assertOk();
        $response->assertSee('Not provided');
    }

    public function test_detail_shows_rental_period_and_status(): void
    {
        $record = $this->makeRecord([
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-22',
            'status' => 'ongoing',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.show', $record));

        $response->assertOk();
        $response->assertSee('20 Nov 2026');
        $response->assertSee('22 Nov 2026');
        $response->assertSee('Ongoing');
    }

    public function test_detail_shows_notes_when_available(): void
    {
        $record = $this->makeRecord(['notes' => 'Handle with care.']);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.show', $record));
        $response->assertOk();
        $response->assertSee('Handle with care.');

        $withoutNotes = $this->makeRecord(['notes' => null]);
        $response = $this->actingAs($this->admin)->get(route('admin.rentals.show', $withoutNotes));
        $response->assertOk();
        $response->assertSee('No notes');
    }

    public function test_detail_shows_owner_information(): void
    {
        $record = $this->makeRecord();

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.show', $record));

        $response->assertOk();
        $response->assertSee('Main Owner');
        $response->assertSee('@owner_main');
        $response->assertSee('Active');
        $response->assertSee($this->owner->created_at->format('j M Y'));
    }

    public function test_detail_does_not_expose_sensitive_owner_fields(): void
    {
        $record = $this->makeRecord();

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.show', $record));

        $response->assertOk();
        $response->assertDontSee($this->owner->password);
        $response->assertDontSee($this->owner->remember_token);
        $response->assertDontSee($this->owner->email);
    }

    public function test_detail_shows_category_and_region_hierarchy_paths(): void
    {
        $childCategory = Category::factory()->create(['parent_id' => $this->category->id]);
        $childRegion = Region::factory()->create(['parent_id' => $this->region->id]);
        $listing = Listing::factory()->for($this->owner, 'owner')->create([
            'category_id' => $childCategory->id,
            'region_id' => $childRegion->id,
        ]);
        $record = $this->makeRecord(['listing_id' => $listing->id]);

        $response = $this->actingAs($this->admin)->get(route('admin.rentals.show', $record));

        $response->assertOk();
        $response->assertSee($this->category->name.' — '.$childCategory->name);
        $response->assertSee($this->region->name.' — '.$childRegion->name);
    }

    public function test_detail_does_not_create_audit_logs(): void
    {
        $record = $this->makeRecord();

        $this->actingAs($this->admin)->get(route('admin.rentals.show', $record))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rentals.show', $record))->assertOk();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_detail_avoids_n_plus_one_queries(): void
    {
        $childCategory = Category::factory()->create(['parent_id' => $this->category->id]);
        $childRegion = Region::factory()->create(['parent_id' => $this->region->id]);
        $listing = Listing::factory()->for($this->owner, 'owner')->create([
            'category_id' => $childCategory->id,
            'region_id' => $childRegion->id,
        ]);
        $record = $this->makeRecord(['listing_id' => $listing->id]);

        DB::enableQueryLog();
        $this->actingAs($this->admin)->get(route('admin.rentals.show', $record))->assertOk();
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(10, $queryCount, 'Detail must eager-load owner, listing, category, and region relationships.');
    }

    public function test_no_admin_rental_mutation_routes_exist(): void
    {
        $record = $this->makeRecord();

        $routes = collect(Route::getRoutes()->getRoutesByName())
            ->filter(fn ($route, string $name): bool => str_starts_with($name, 'admin.rentals.'));

        $this->assertCount(2, $routes);
        $this->assertSame(['admin.rentals.index', 'admin.rentals.show'], $routes->keys()->all());
        foreach ($routes as $route) {
            $this->assertSame(['GET', 'HEAD'], $route->methods());
        }

        $this->actingAs($this->admin)->post('/admin/rentals')->assertStatus(405);
        $this->actingAs($this->admin)->put("/admin/rentals/{$record->id}")->assertStatus(405);
        $this->actingAs($this->admin)->patch("/admin/rentals/{$record->id}")->assertStatus(405);
        $this->actingAs($this->admin)->delete("/admin/rentals/{$record->id}")->assertStatus(405);
        $this->actingAs($this->admin)->get('/admin/rentals/create')->assertNotFound();
        $this->actingAs($this->admin)->get("/admin/rentals/{$record->id}/edit")->assertNotFound();
        $this->actingAs($this->admin)->patch("/admin/rentals/{$record->id}/status")->assertNotFound();

        $this->assertSame(1, RentalRecord::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_rental_record_data_is_unchanged_after_read_operations(): void
    {
        $record = $this->makeRecord(['notes' => 'Preserve me.']);
        $updatedAt = $record->updated_at->toDateTimeString();

        $this->actingAs($this->admin)->get(route('admin.rentals.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rentals.index', ['search' => 'Excavator', 'status' => 'planned', 'owner' => (string) $this->owner->id]))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rentals.show', $record))->assertOk();

        $this->assertDatabaseHas('rental_records', [
            'id' => $record->id,
            'owner_id' => $this->owner->id,
            'listing_id' => $this->listing->id,
            'equipment_name_snapshot' => 'Test Excavator',
            'renter_name' => 'Budi Renter',
            'renter_whatsapp' => '081234567890',
            'status' => 'planned',
            'notes' => 'Preserve me.',
        ]);
        $refreshed = $record->refresh();
        $this->assertSame('2026-11-20', $refreshed->start_date->format('Y-m-d'));
        $this->assertSame('2026-11-22', $refreshed->end_date->format('Y-m-d'));
        $this->assertSame($updatedAt, $refreshed->updated_at->toDateTimeString());
        $this->assertSame(1, RentalRecord::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_owner_rental_record_functionality_remains_operational(): void
    {
        $record = $this->makeRecord();

        $this->actingAs($this->owner)->get(route('owner.rentals.index'))->assertOk();
        $this->actingAs($this->owner)->get(route('owner.rentals.show', $record))->assertOk();

        $this->actingAs($this->owner)->post(route('owner.rentals.store'), [
            'listing_id' => $this->listing->id,
            'renter_name' => 'Owner Flow Renter',
            'renter_whatsapp' => '089999999999',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-03',
            'status' => 'planned',
            'notes' => 'Created during Phase 14 regression check.',
        ])->assertRedirect();

        $created = RentalRecord::where('renter_name', 'Owner Flow Renter')->first();
        $this->assertNotNull($created);

        $this->actingAs($this->owner)->patch(route('owner.rentals.status', $created), ['status' => 'ongoing'])->assertRedirect();
        $this->assertSame('ongoing', $created->refresh()->status);

        $this->actingAs($this->admin)->get(route('owner.rentals.index'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.rentals.index'))->assertForbidden();
    }

    private function makeRecord(array $overrides = [], ?User $owner = null): RentalRecord
    {
        return RentalRecord::factory()->for($owner ?? $this->owner, 'owner')->create(array_merge([
            'listing_id' => $this->listing->id,
            'equipment_name_snapshot' => $this->listing->equipment_name,
            'renter_name' => 'Budi Renter',
            'renter_whatsapp' => '081234567890',
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-22',
            'notes' => null,
        ], $overrides));
    }
}
