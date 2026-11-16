<?php

namespace Tests\Feature\Owner;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Region;
use App\Models\RentalRecord;
use App\Models\User;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class OwnerRentalRecordTest extends TestCase
{
    use CreatesOwnerListingSchema;

    private User $owner;

    private Category $category;

    private Region $region;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();

        $this->owner = User::factory()->create();
        $this->category = Category::factory()->create();
        $this->region = Region::factory()->create();
        $this->listing = Listing::factory()->for($this->owner, 'owner')->create([
            'equipment_name' => 'Test Excavator',
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);
    }

    public function test_owner_can_access_rental_records_index(): void
    {
        $record = $this->makeRecord(['renter_name' => 'Visible Renter']);

        $response = $this->actingAs($this->owner)->get(route('owner.rentals.index'));

        $response->assertOk();
        $response->assertSee('Rental records');
        $response->assertSee($record->equipment_name_snapshot);
        $response->assertSee('Visible Renter');
        $response->assertViewHas('records', fn ($records) => $records->total() === 1);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('owner.rentals.index'))->assertRedirect(route('login'));
        $this->get(route('owner.rentals.create'))->assertRedirect(route('login'));
        $this->post(route('owner.rentals.store'), $this->payload())->assertRedirect(route('login'));
    }

    public function test_inactive_owner_cannot_access_the_module(): void
    {
        $inactive = User::factory()->inactive()->create();

        $this->actingAs($inactive)->get(route('owner.rentals.index'))->assertForbidden();
        $this->actingAs($inactive)->post(route('owner.rentals.store'), $this->payload())->assertForbidden();

        $this->assertDatabaseCount('rental_records', 0);
    }

    public function test_admin_cannot_access_the_owner_module(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('owner.rentals.index'))->assertForbidden();
    }

    public function test_index_only_displays_the_authenticated_owners_records(): void
    {
        $mine = $this->makeRecord(['renter_name' => 'My Renter']);
        $other = User::factory()->create();
        RentalRecord::factory()->for($other, 'owner')->create([
            'equipment_name_snapshot' => 'Other Hidden Excavator',
            'renter_name' => 'Hidden Renter',
        ]);

        $response = $this->actingAs($this->owner)->get(route('owner.rentals.index'));

        $response->assertOk();
        $response->assertSee('My Renter');
        $response->assertDontSee('Other Hidden Excavator');
        $response->assertDontSee('Hidden Renter');
        $response->assertViewHas('records', fn ($records) => $records->total() === 1
            && $records->first()->is($mine));
    }

    public function test_owner_cannot_view_another_owners_rental_record(): void
    {
        $record = $this->makeRecord();
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('owner.rentals.show', $record))->assertForbidden();
    }

    public function test_owner_cannot_edit_another_owners_rental_record(): void
    {
        $record = $this->makeRecord();
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('owner.rentals.edit', $record))->assertForbidden();
        $this->actingAs($other)->put(route('owner.rentals.update', $record), $this->payload([
            'renter_name' => 'Hijacked Renter',
        ]))->assertForbidden();

        $this->assertDatabaseHas('rental_records', [
            'id' => $record->id,
            'renter_name' => $record->renter_name,
        ]);
    }

    public function test_owner_cannot_delete_another_owners_rental_record(): void
    {
        $record = $this->makeRecord();
        $other = User::factory()->create();

        $this->actingAs($other)->delete(route('owner.rentals.destroy', $record))->assertForbidden();

        $this->assertDatabaseHas('rental_records', ['id' => $record->id]);
    }

    public function test_owner_cannot_update_status_of_another_owners_record(): void
    {
        $record = $this->makeRecord();
        $other = User::factory()->create();

        $this->actingAs($other)->patch(route('owner.rentals.status', $record), ['status' => 'ongoing'])->assertForbidden();

        $this->assertDatabaseHas('rental_records', ['id' => $record->id, 'status' => 'planned']);
    }

    public function test_owner_can_create_a_rental_record_with_snapshot_and_audit(): void
    {
        $response = $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload());

        $record = RentalRecord::first();

        $response->assertRedirect(route('owner.rentals.show', $record));
        $this->assertDatabaseHas('rental_records', [
            'id' => $record->id,
            'owner_id' => $this->owner->id,
            'listing_id' => $this->listing->id,
            'equipment_name_snapshot' => 'Test Excavator',
            'renter_name' => 'Budi Renter',
            'renter_whatsapp' => '081234567890',
            'status' => 'planned',
            'notes' => 'Handle with care.',
        ]);
        $this->assertSame('2026-11-20', $record->start_date->format('Y-m-d'));
        $this->assertSame('2026-11-22', $record->end_date->format('Y-m-d'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'rental_record.created',
            'actor_id' => $this->owner->id,
            'actor_username' => $this->owner->username,
            'actor_role' => 'owner',
            'target_type' => RentalRecord::class,
            'target_id' => $record->id,
        ]);

        $audit = AuditLog::where('action', 'rental_record.created')->first();
        $this->assertNull($audit->old_values);
        $this->assertSame('Test Excavator', $audit->new_values['equipment_name_snapshot']);
        $this->assertSame('Budi Renter', $audit->new_values['renter_name']);
    }

    public function test_forged_owner_id_is_ignored(): void
    {
        $other = User::factory()->create();

        $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'owner_id' => $other->id,
        ]))->assertRedirect();

        $this->assertDatabaseHas('rental_records', [
            'owner_id' => $this->owner->id,
            'renter_name' => 'Budi Renter',
        ]);
        $this->assertDatabaseMissing('rental_records', ['owner_id' => $other->id]);
    }

    public function test_forged_snapshot_cannot_override_the_server_generated_snapshot(): void
    {
        $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'equipment_name_snapshot' => 'Forged Equipment Name',
        ]))->assertRedirect();

        $this->assertDatabaseHas('rental_records', [
            'equipment_name_snapshot' => 'Test Excavator',
        ]);
        $this->assertDatabaseMissing('rental_records', [
            'equipment_name_snapshot' => 'Forged Equipment Name',
        ]);
    }

    public function test_another_owners_listing_cannot_be_selected(): void
    {
        $other = User::factory()->create();
        $foreignListing = Listing::factory()->for($other, 'owner')->create();

        $response = $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'listing_id' => $foreignListing->id,
        ]));

        $response->assertSessionHasErrors('listing_id');
        $this->assertDatabaseCount('rental_records', 0);
    }

    public function test_suspended_listing_cannot_be_selected(): void
    {
        $suspended = Listing::factory()->for($this->owner, 'owner')->suspended()->create();

        $response = $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'listing_id' => $suspended->id,
        ]));

        $response->assertSessionHasErrors('listing_id');
        $this->assertDatabaseCount('rental_records', 0);
    }

    public function test_archived_listing_can_be_selected(): void
    {
        $archived = Listing::factory()->for($this->owner, 'owner')->archived()->create([
            'equipment_name' => 'Archived Crane',
        ]);

        $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'listing_id' => $archived->id,
        ]))->assertRedirect();

        $this->assertDatabaseHas('rental_records', [
            'listing_id' => $archived->id,
            'equipment_name_snapshot' => 'Archived Crane',
        ]);
    }

    public function test_unavailable_listing_can_be_selected(): void
    {
        $unavailable = Listing::factory()->for($this->owner, 'owner')->unavailable()->create([
            'equipment_name' => 'Unavailable Mixer',
        ]);

        $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'listing_id' => $unavailable->id,
        ]))->assertRedirect();

        $this->assertDatabaseHas('rental_records', [
            'listing_id' => $unavailable->id,
            'equipment_name_snapshot' => 'Unavailable Mixer',
        ]);
    }

    public function test_permanently_deleted_listing_cannot_be_selected(): void
    {
        $deleted = Listing::factory()->for($this->owner, 'owner')->create();
        $deletedId = $deleted->id;
        $deleted->delete();

        $response = $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'listing_id' => $deletedId,
        ]));

        $response->assertSessionHasErrors('listing_id');
        $this->assertDatabaseCount('rental_records', 0);
    }

    public function test_missing_renter_name_is_rejected(): void
    {
        $response = $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'renter_name' => '',
        ]));

        $response->assertSessionHasErrors('renter_name');
        $this->assertDatabaseCount('rental_records', 0);
    }

    public function test_invalid_date_range_is_rejected(): void
    {
        $response = $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'start_date' => '2026-11-22',
            'end_date' => '2026-11-20',
        ]));

        $response->assertSessionHasErrors('end_date');
        $this->assertDatabaseCount('rental_records', 0);
    }

    public function test_equal_start_and_end_dates_are_accepted(): void
    {
        $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-20',
        ]))->assertRedirect();

        $this->assertDatabaseCount('rental_records', 1);
    }

    public function test_all_four_approved_statuses_are_accepted(): void
    {
        foreach (['planned', 'ongoing', 'completed', 'cancelled'] as $status) {
            $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
                'status' => $status,
            ]))->assertRedirect();
        }

        $this->assertDatabaseCount('rental_records', 4);
        foreach (['planned', 'ongoing', 'completed', 'cancelled'] as $status) {
            $this->assertDatabaseHas('rental_records', ['status' => $status]);
        }
    }

    public function test_invalid_status_is_rejected(): void
    {
        $response = $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'status' => 'lost',
        ]));

        $response->assertSessionHasErrors('status');
        $this->assertDatabaseCount('rental_records', 0);
    }

    public function test_renter_name_max_length_is_enforced(): void
    {
        $response = $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'renter_name' => str_repeat('a', 101),
        ]));

        $response->assertSessionHasErrors('renter_name');
        $this->assertDatabaseCount('rental_records', 0);
    }

    public function test_renter_whatsapp_max_length_is_enforced(): void
    {
        $response = $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload([
            'renter_whatsapp' => str_repeat('1', 31),
        ]));

        $response->assertSessionHasErrors('renter_whatsapp');
        $this->assertDatabaseCount('rental_records', 0);
    }

    public function test_optional_fields_may_be_omitted(): void
    {
        $payload = $this->payload();
        unset($payload['renter_whatsapp'], $payload['notes']);

        $this->actingAs($this->owner)->post(route('owner.rentals.store'), $payload)->assertRedirect();

        $this->assertDatabaseHas('rental_records', [
            'renter_whatsapp' => null,
            'notes' => null,
        ]);
    }

    public function test_create_form_lists_only_eligible_own_listings(): void
    {
        $unavailable = Listing::factory()->for($this->owner, 'owner')->unavailable()->create(['equipment_name' => 'Eligible Unavailable']);
        $archived = Listing::factory()->for($this->owner, 'owner')->archived()->create(['equipment_name' => 'Eligible Archived']);
        $suspended = Listing::factory()->for($this->owner, 'owner')->suspended()->create(['equipment_name' => 'Ineligible Suspended']);
        $other = User::factory()->create();
        Listing::factory()->for($other, 'owner')->create(['equipment_name' => 'Foreign Published']);

        $response = $this->actingAs($this->owner)->get(route('owner.rentals.create'));

        $response->assertOk();
        $response->assertViewHas('listings', fn ($listings) => isset($listings[$this->listing->id], $listings[$unavailable->id], $listings[$archived->id])
            && ! isset($listings[$suspended->id])
            && ! isset($listings[$other->listings()->first()->id]));
        $response->assertSee('Test Excavator');
        $response->assertSee('Eligible Unavailable');
        $response->assertSee('Eligible Archived');
        $response->assertDontSee('Ineligible Suspended');
        $response->assertDontSee('Foreign Published');
    }

    public function test_owner_can_view_rental_record_details(): void
    {
        $record = $this->makeRecord([
            'renter_name' => 'Detail Renter',
            'renter_whatsapp' => '089876543210',
            'notes' => 'Bring the spare battery.',
        ]);

        $response = $this->actingAs($this->owner)->get(route('owner.rentals.show', $record));

        $response->assertOk();
        $response->assertSee('Test Excavator');
        $response->assertSee('Detail Renter');
        $response->assertSee('089876543210');
        $response->assertSee('Bring the spare battery.');
        $response->assertSee('20 Nov 2026');
        $response->assertSee('22 Nov 2026');
    }

    public function test_renaming_a_listing_does_not_change_existing_snapshots(): void
    {
        $record = $this->makeRecord();

        $this->listing->update(['equipment_name' => 'Renamed Excavator']);

        $this->assertDatabaseHas('rental_records', [
            'id' => $record->id,
            'equipment_name_snapshot' => 'Test Excavator',
        ]);

        $response = $this->actingAs($this->owner)->get(route('owner.rentals.show', $record));
        $response->assertOk();
        $response->assertSee('Test Excavator');
        $response->assertSee('Renamed Excavator');
    }

    public function test_deleting_a_listing_preserves_rental_records_and_nulls_listing_id(): void
    {
        $record = $this->makeRecord(['renter_name' => 'History Renter']);

        $this->actingAs($this->owner)->delete(route('owner.listings.destroy', $this->listing))->assertRedirect();

        $this->assertDatabaseMissing('listings', ['id' => $this->listing->id]);
        $this->assertDatabaseHas('rental_records', [
            'id' => $record->id,
            'listing_id' => null,
            'equipment_name_snapshot' => 'Test Excavator',
            'renter_name' => 'History Renter',
        ]);
    }

    public function test_historical_record_remains_accessible_after_listing_deletion(): void
    {
        $record = $this->makeRecord();
        $this->actingAs($this->owner)->delete(route('owner.listings.destroy', $this->listing));

        $response = $this->actingAs($this->owner)->get(route('owner.rentals.show', $record));

        $response->assertOk();
        $response->assertSee('Test Excavator');
        $response->assertSee('permanently deleted');

        $this->actingAs($this->owner)->get(route('owner.rentals.edit', $record))->assertOk();
        $this->actingAs($this->owner)->get(route('owner.rentals.index'))->assertSee('Test Excavator');
    }

    public function test_owner_can_update_their_own_rental_record(): void
    {
        $record = $this->makeRecord(['renter_name' => 'Original Renter']);

        $response = $this->actingAs($this->owner)->put(route('owner.rentals.update', $record), $this->payload([
            'renter_name' => 'Updated Renter',
            'renter_whatsapp' => '081111111111',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-03',
            'status' => 'ongoing',
            'notes' => 'Extended by two days.',
        ]));

        $response->assertRedirect(route('owner.rentals.show', $record));
        $this->assertDatabaseHas('rental_records', [
            'id' => $record->id,
            'owner_id' => $this->owner->id,
            'listing_id' => $this->listing->id,
            'equipment_name_snapshot' => 'Test Excavator',
            'renter_name' => 'Updated Renter',
            'renter_whatsapp' => '081111111111',
            'status' => 'ongoing',
            'notes' => 'Extended by two days.',
        ]);
        $record->refresh();
        $this->assertSame('2026-12-01', $record->start_date->format('Y-m-d'));
        $this->assertSame('2026-12-03', $record->end_date->format('Y-m-d'));

        $audit = AuditLog::where('action', 'rental_record.updated')->first();
        $this->assertNotNull($audit);
        $this->assertSame($this->owner->id, $audit->actor_id);
        $this->assertSame('Original Renter', $audit->old_values['renter_name']);
        $this->assertSame('Updated Renter', $audit->new_values['renter_name']);
        $this->assertSame('planned', $audit->old_values['status']);
        $this->assertSame('ongoing', $audit->new_values['status']);
        $this->assertArrayNotHasKey('equipment_name_snapshot', $audit->new_values);
    }

    public function test_update_cannot_change_listing_snapshot_or_owner(): void
    {
        $record = $this->makeRecord();
        $other = User::factory()->create();
        $foreignListing = Listing::factory()->for($other, 'owner')->create();

        $this->actingAs($this->owner)->put(route('owner.rentals.update', $record), $this->payload([
            'listing_id' => $foreignListing->id,
            'equipment_name_snapshot' => 'Forged Snapshot',
            'owner_id' => $other->id,
            'renter_name' => 'Legitimate Renter',
        ]))->assertRedirect();

        $this->assertDatabaseHas('rental_records', [
            'id' => $record->id,
            'owner_id' => $this->owner->id,
            'listing_id' => $this->listing->id,
            'equipment_name_snapshot' => 'Test Excavator',
            'renter_name' => 'Legitimate Renter',
        ]);
    }

    public function test_noop_update_does_not_write_an_audit_record(): void
    {
        $this->actingAs($this->owner)->post(route('owner.rentals.store'), $this->payload())->assertRedirect();
        $record = RentalRecord::first();
        $auditCount = AuditLog::count();

        $this->actingAs($this->owner)->put(route('owner.rentals.update', $record), $this->payload())->assertRedirect();

        $this->assertSame($auditCount, AuditLog::count(), 'A no-op update must not write an audit record.');
        $this->assertDatabaseMissing('audit_logs', ['action' => 'rental_record.updated']);
    }

    public function test_owner_can_update_status_manually_with_audit(): void
    {
        $record = $this->makeRecord();

        $response = $this->actingAs($this->owner)->patch(route('owner.rentals.status', $record), [
            'status' => 'ongoing',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('rental_records', ['id' => $record->id, 'status' => 'ongoing']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'rental_record.status_updated',
            'actor_id' => $this->owner->id,
            'actor_username' => $this->owner->username,
            'actor_role' => 'owner',
            'target_type' => RentalRecord::class,
            'target_id' => $record->id,
        ]);

        $audit = AuditLog::where('action', 'rental_record.status_updated')->first();
        $this->assertSame(['status' => 'planned'], $audit->old_values);
        $this->assertSame(['status' => 'ongoing'], $audit->new_values);
    }

    public function test_noop_status_update_does_not_write_an_audit_record(): void
    {
        $record = $this->makeRecord();
        $auditCount = AuditLog::count();

        $this->actingAs($this->owner)->patch(route('owner.rentals.status', $record), [
            'status' => 'planned',
        ])->assertRedirect();

        $this->assertSame($auditCount, AuditLog::count());
        $this->assertDatabaseHas('rental_records', ['id' => $record->id, 'status' => 'planned']);
    }

    public function test_invalid_status_on_status_endpoint_is_rejected(): void
    {
        $record = $this->makeRecord();

        $response = $this->actingAs($this->owner)->patch(route('owner.rentals.status', $record), [
            'status' => 'bogus',
        ]);

        $response->assertSessionHasErrors('status');
        $this->assertDatabaseHas('rental_records', ['id' => $record->id, 'status' => 'planned']);
    }

    public function test_owner_can_delete_their_own_rental_record_with_audit(): void
    {
        $record = $this->makeRecord(['renter_name' => 'Doomed Renter']);

        $response = $this->actingAs($this->owner)->delete(route('owner.rentals.destroy', $record));

        $response->assertRedirect(route('owner.rentals.index'));
        $this->assertDatabaseMissing('rental_records', ['id' => $record->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'rental_record.deleted',
            'actor_id' => $this->owner->id,
            'actor_username' => $this->owner->username,
            'actor_role' => 'owner',
            'target_type' => RentalRecord::class,
            'target_id' => $record->id,
        ]);

        $audit = AuditLog::where('action', 'rental_record.deleted')->first();
        $this->assertSame('Test Excavator', $audit->old_values['equipment_name_snapshot']);
        $this->assertSame('Doomed Renter', $audit->old_values['renter_name']);
        $this->assertNull($audit->new_values);
    }

    public function test_index_search_matches_equipment_renter_and_whatsapp(): void
    {
        $this->makeRecord(['renter_name' => 'Alpha Renter', 'renter_whatsapp' => '081111111111']);
        $this->makeRecord(['renter_name' => 'Beta Renter', 'renter_whatsapp' => '082222222222']);
        $other = User::factory()->create();
        $otherListing = Listing::factory()->for($other, 'owner')->create(['equipment_name' => 'Gamma Drill']);
        RentalRecord::factory()->for($this->owner, 'owner')->for($otherListing, 'listing')->create([
            'equipment_name_snapshot' => 'Gamma Drill',
            'renter_name' => 'Gamma Renter',
            'renter_whatsapp' => '083333333333',
        ]);

        $this->actingAs($this->owner)->get(route('owner.rentals.index', ['search' => 'Alpha']))
            ->assertSee('Alpha Renter')
            ->assertDontSee('Beta Renter');

        $this->actingAs($this->owner)->get(route('owner.rentals.index', ['search' => 'Gamma Drill']))
            ->assertSee('Gamma Renter')
            ->assertDontSee('Alpha Renter');

        $this->actingAs($this->owner)->get(route('owner.rentals.index', ['search' => '082222222222']))
            ->assertSee('Beta Renter')
            ->assertDontSee('Alpha Renter');
    }

    public function test_index_status_filter_only_shows_matching_records(): void
    {
        $this->makeRecord(['renter_name' => 'Planned Renter']);
        $this->makeRecord(['renter_name' => 'Ongoing Renter', 'status' => 'ongoing']);

        $response = $this->actingAs($this->owner)->get(route('owner.rentals.index', ['status' => 'ongoing']));

        $response->assertOk();
        $response->assertSee('Ongoing Renter');
        $response->assertDontSee('Planned Renter');
        $response->assertViewHas('records', fn ($records) => $records->total() === 1);
    }

    public function test_index_paginates_records(): void
    {
        RentalRecord::factory()->for($this->owner, 'owner')->for($this->listing, 'listing')->count(11)->create([
            'equipment_name_snapshot' => 'Test Excavator',
        ]);

        $firstPage = $this->actingAs($this->owner)->get(route('owner.rentals.index'));
        $firstPage->assertViewHas('records', fn ($records) => $records->total() === 11 && $records->count() === 10);

        $secondPage = $this->actingAs($this->owner)->get(route('owner.rentals.index', ['page' => 2]));
        $secondPage->assertViewHas('records', fn ($records) => $records->count() === 1);
    }

    public function test_edit_form_displays_current_values(): void
    {
        $record = $this->makeRecord([
            'renter_name' => 'Edit Form Renter',
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-22',
        ]);

        $response = $this->actingAs($this->owner)->get(route('owner.rentals.edit', $record));

        $response->assertOk();
        $response->assertSee('Edit rental record');
        $response->assertSee('Test Excavator');
        $response->assertSee('Edit Form Renter');
        $response->assertSee('2026-11-20');
        $response->assertSee('2026-11-22');
        $response->assertDontSee('name="listing_id"', false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'listing_id' => $this->listing->id,
            'renter_name' => 'Budi Renter',
            'renter_whatsapp' => '081234567890',
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-22',
            'status' => 'planned',
            'notes' => 'Handle with care.',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeRecord(array $overrides = []): RentalRecord
    {
        return RentalRecord::factory()->for($this->owner, 'owner')->for($this->listing, 'listing')->create(array_merge([
            'equipment_name_snapshot' => $this->listing->equipment_name,
            'renter_name' => 'Budi Renter',
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-22',
        ], $overrides));
    }
}
