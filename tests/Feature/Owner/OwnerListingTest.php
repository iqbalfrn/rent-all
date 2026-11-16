<?php

namespace Tests\Feature\Owner;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\Region;
use App\Models\RentalRecord;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class OwnerListingTest extends TestCase
{
    use CreatesOwnerListingSchema;

    private User $owner;

    private Category $category;

    private Region $region;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();
        Storage::fake('public');

        $this->owner = User::factory()->create();
        $this->category = Category::factory()->create();
        $this->region = Region::factory()->create();
    }

    public function test_create_form_lists_only_assignable_active_taxonomy(): void
    {
        $parent = Category::factory()->create(['name' => 'Parent Group']);
        $child = Category::factory()->create(['parent_id' => $parent->id, 'name' => 'Assignable Child']);
        $inactive = Category::factory()->inactive()->create(['name' => 'Inactive Category']);
        $inactiveParent = Category::factory()->inactive()->create(['name' => 'Inactive Parent']);
        $orphan = Category::factory()->create(['parent_id' => $inactiveParent->id, 'name' => 'Orphaned Child']);
        $inactiveRegion = Region::factory()->inactive()->create(['name' => 'Inactive Region']);

        $response = $this->actingAs($this->owner)->get(route('owner.listings.create'));

        $response->assertOk();
        $response->assertViewHas('categories', fn ($cats) => isset($cats[$this->category->id], $cats[$child->id])
            && ! isset($cats[$parent->id])
            && ! isset($cats[$inactive->id])
            && ! isset($cats[$orphan->id]));
        $response->assertViewHas('regions', fn ($regs) => isset($regs[$this->region->id]) && ! isset($regs[$inactiveRegion->id]));
        $response->assertSee($this->category->name);
        $response->assertSee($this->region->name);
        $response->assertDontSee('Inactive Category');
        $response->assertDontSee('Inactive Region');
    }

    public function test_owner_can_create_a_listing_with_a_photo_and_an_audit_record(): void
    {
        $response = $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
            'status' => 'published',
            'photos' => [UploadedFile::fake()->image('photo.jpg')],
        ]));

        $listing = Listing::first();

        $response->assertRedirect(route('owner.listings.show', $listing));
        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'owner_id' => $this->owner->id,
            'equipment_name' => 'Test Excavator',
            'status' => 'published',
        ]);

        $image = $listing->images()->first();
        $this->assertNotNull($image);
        $this->assertSame(1, $image->sort_order);
        $this->assertStringStartsWith('listings/', $image->image_path);
        Storage::disk('public')->assertExists($image->image_path);

        if (function_exists('imagewebp')) {
            $this->assertSame('image/webp', $image->mime_type);
            $this->assertStringEndsWith('.webp', $image->image_path);
        }

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'listing.created',
            'actor_id' => $this->owner->id,
            'actor_username' => $this->owner->username,
            'actor_role' => 'owner',
            'target_type' => Listing::class,
            'target_id' => $listing->id,
        ]);

        $audit = AuditLog::where('action', 'listing.created')->first();
        $this->assertSame('Test Excavator', $audit->new_values['equipment_name']);
        $this->assertCount(1, $audit->new_values['photos']);
    }

    public function test_publishing_without_a_photo_is_rejected(): void
    {
        $response = $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
            'status' => 'published',
        ]));

        $response->assertSessionHasErrors('photos');
        $this->assertDatabaseCount('listings', 0);
    }

    public function test_other_owners_cannot_view_update_or_delete_a_listing(): void
    {
        $listing = Listing::factory()->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('owner.listings.show', $listing))->assertForbidden();
        $this->actingAs($other)->put(route('owner.listings.update', $listing), $this->payload())->assertForbidden();
        $this->actingAs($other)->patch(route('owner.listings.availability', $listing), ['status' => 'unavailable'])->assertForbidden();
        $this->actingAs($other)->patch(route('owner.listings.archive', $listing))->assertForbidden();
        $this->actingAs($other)->delete(route('owner.listings.destroy', $listing))->assertForbidden();

        $this->assertDatabaseHas('listings', ['id' => $listing->id]);
    }

    public function test_listing_index_is_scoped_to_the_authenticated_owner(): void
    {
        $mine = Listing::factory()->for($this->owner, 'owner')->create(['equipment_name' => 'My Visible Drill']);
        $other = User::factory()->create();
        Listing::factory()->for($other, 'owner')->create(['equipment_name' => 'Other Hidden Drill']);

        $response = $this->actingAs($this->owner)->get(route('owner.listings.index'));

        $response->assertOk();
        $response->assertSee('My Visible Drill');
        $response->assertDontSee('Other Hidden Drill');
        $response->assertViewHas('listings', fn ($listings) => $listings->total() === 1
            && $listings->first()->is($mine));
    }

    public function test_unavailable_taxonomy_is_rejected_on_create(): void
    {
        $inactive = Category::factory()->inactive()->create();
        $parent = Category::factory()->create();
        Category::factory()->create(['parent_id' => $parent->id]);
        $inactiveRegion = Region::factory()->inactive()->create();

        $this->actingAs($this->owner)
            ->post(route('owner.listings.store'), $this->payload(['category_id' => $inactive->id]))
            ->assertSessionHasErrors('category_id');

        $this->actingAs($this->owner)
            ->post(route('owner.listings.store'), $this->payload(['category_id' => $parent->id]))
            ->assertSessionHasErrors('category_id');

        $this->actingAs($this->owner)
            ->post(route('owner.listings.store'), $this->payload(['region_id' => $inactiveRegion->id]))
            ->assertSessionHasErrors('region_id');

        $this->assertDatabaseCount('listings', 0);
    }

    public function test_archived_listings_cannot_be_edited_or_republished(): void
    {
        $listing = Listing::factory()->for($this->owner, 'owner')->archived()->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);

        $this->actingAs($this->owner)->get(route('owner.listings.edit', $listing))->assertForbidden();
        $this->actingAs($this->owner)->put(route('owner.listings.update', $listing), $this->payload())->assertForbidden();
        $this->actingAs($this->owner)->patch(route('owner.listings.availability', $listing), ['status' => 'published'])->assertForbidden();
        $this->actingAs($this->owner)->patch(route('owner.listings.archive', $listing))->assertForbidden();

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'archived']);
    }

    public function test_suspended_listings_are_read_only(): void
    {
        $listing = Listing::factory()->for($this->owner, 'owner')->suspended()->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);

        $this->actingAs($this->owner)->get(route('owner.listings.show', $listing))
            ->assertOk()
            ->assertSee('read-only');
        $this->actingAs($this->owner)->get(route('owner.listings.edit', $listing))->assertForbidden();
        $this->actingAs($this->owner)->put(route('owner.listings.update', $listing), $this->payload())->assertForbidden();
        $this->actingAs($this->owner)->patch(route('owner.listings.availability', $listing), ['status' => 'published'])->assertForbidden();
        $this->actingAs($this->owner)->patch(route('owner.listings.archive', $listing))->assertForbidden();
        $this->actingAs($this->owner)->delete(route('owner.listings.destroy', $listing))->assertForbidden();

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'suspended']);
    }

    public function test_owner_can_update_details_and_manage_photo_metadata(): void
    {
        $listing = Listing::factory()->for($this->owner, 'owner')->create([
            'equipment_name' => 'Original Excavator',
            'status' => 'unavailable',
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);
        $first = $this->attachImage($listing, 'listings/existing-1.webp', 1);
        $second = $this->attachImage($listing, 'listings/existing-2.webp', 2);

        $response = $this->actingAs($this->owner)->put(route('owner.listings.update', $listing), $this->payload([
            'equipment_name' => 'Updated Excavator',
            'status' => 'unavailable',
            'photo_positions' => [$first->id => 2, $second->id => 1],
            'photos' => [UploadedFile::fake()->image('new.jpg')],
        ]));

        $response->assertRedirect(route('owner.listings.show', $listing));
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'equipment_name' => 'Updated Excavator']);

        $images = $listing->images()->orderBy('sort_order')->get();
        $this->assertCount(3, $images);
        $this->assertSame('listings/existing-2.webp', $images[0]->image_path);
        $this->assertSame('listings/existing-1.webp', $images[1]->image_path);
        $this->assertSame(3, $images[2]->sort_order);
        Storage::disk('public')->assertExists($images[2]->image_path);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'listing.updated',
            'target_id' => $listing->id,
        ]);
        $audit = AuditLog::where('action', 'listing.updated')->first();
        $this->assertSame('Original Excavator', $audit->old_values['equipment_name']);
        $this->assertSame('Updated Excavator', $audit->new_values['equipment_name']);

        $auditCount = AuditLog::count();
        $this->actingAs($this->owner)->put(route('owner.listings.update', $listing), $this->payload([
            'equipment_name' => 'Updated Excavator',
            'status' => 'unavailable',
        ]))->assertRedirect();
        $this->assertSame($auditCount, AuditLog::count(), 'A no-op update must not write an audit record.');
    }

    public function test_availability_toggle_and_archive_are_validated_and_audited(): void
    {
        $listing = Listing::factory()->for($this->owner, 'owner')->unavailable()->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);
        $this->attachImage($listing, 'listings/availability.webp', 1);

        $this->actingAs($this->owner)
            ->patch(route('owner.listings.availability', $listing), ['status' => 'published'])
            ->assertRedirect();
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'published']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'listing.availability_updated', 'target_id' => $listing->id]);

        $this->actingAs($this->owner)
            ->patch(route('owner.listings.availability', $listing), ['status' => 'unavailable'])
            ->assertRedirect();
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'unavailable']);

        $this->actingAs($this->owner)
            ->patch(route('owner.listings.archive', $listing))
            ->assertRedirect(route('owner.listings.show', $listing));
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'archived']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'listing.archived', 'target_id' => $listing->id]);

        $photoless = Listing::factory()->for($this->owner, 'owner')->unavailable()->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);
        $this->actingAs($this->owner)
            ->patch(route('owner.listings.availability', $photoless), ['status' => 'published'])
            ->assertSessionHasErrors('photos');
        $this->assertDatabaseHas('listings', ['id' => $photoless->id, 'status' => 'unavailable']);
    }

    public function test_deletion_preserves_rental_history_and_writes_an_audit_record(): void
    {
        $listing = Listing::factory()->for($this->owner, 'owner')->create([
            'equipment_name' => 'Deleted Excavator',
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);
        $image = $this->attachImage($listing, 'listings/to-delete.webp', 1);
        $rental = RentalRecord::factory()->for($this->owner, 'owner')->for($listing, 'listing')->create([
            'equipment_name_snapshot' => 'Deleted Excavator',
            'renter_name' => 'Renter One',
        ]);

        $response = $this->actingAs($this->owner)->delete(route('owner.listings.destroy', $listing));

        $response->assertRedirect(route('owner.listings.index'));
        $this->assertDatabaseMissing('listings', ['id' => $listing->id]);
        $this->assertDatabaseMissing('listing_images', ['listing_id' => $listing->id]);
        Storage::disk('public')->assertMissing($image->image_path);
        $this->assertDatabaseHas('rental_records', [
            'id' => $rental->id,
            'listing_id' => null,
            'equipment_name_snapshot' => 'Deleted Excavator',
            'renter_name' => 'Renter One',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'listing.deleted',
            'target_id' => $listing->id,
            'actor_id' => $this->owner->id,
        ]);
    }

    public function test_more_than_five_photos_are_rejected(): void
    {
        $photos = [];
        for ($i = 0; $i < 6; $i++) {
            $photos[] = UploadedFile::fake()->image("photo-{$i}.jpg");
        }

        $response = $this->actingAs($this->owner)->post(route('owner.listings.store'), $this->payload([
            'status' => 'published',
            'photos' => $photos,
        ]));

        $response->assertSessionHasErrors('photos');
        $this->assertDatabaseCount('listings', 0);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'equipment_name' => 'Test Excavator',
            'description' => 'A well-maintained excavator for rent.',
            'condition' => 'good',
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
            'rental_price' => '150000',
            'rental_price_unit' => 'day',
            'rental_terms' => 'Deposit required.',
            'area_detail' => 'Jl. Merdeka No. 1',
            'status' => 'unavailable',
        ], $overrides);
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
