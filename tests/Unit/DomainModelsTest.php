<?php

namespace Tests\Unit;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\RentalRecord;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Tests\TestCase;

class DomainModelsTest extends TestCase
{
    /**
     * Test User model attributes, casts, helpers, and relationships.
     */
    public function test_user_model_foundation(): void
    {
        $user = new User();

        // 1. Fillable attributes
        $fillable = $user->getFillable();
        $this->assertContains('name', $fillable);
        $this->assertContains('full_name', $fillable);
        $this->assertContains('username', $fillable);
        $this->assertContains('email', $fillable);
        $this->assertContains('password', $fillable);
        $this->assertContains('role', $fillable);
        $this->assertContains('status', $fillable);
        $this->assertContains('deactivation_reason', $fillable);
        $this->assertContains('deactivated_at', $fillable);

        // 2. Casts
        $casts = $user->getCasts();
        $this->assertSame('datetime', $casts['deactivated_at']);
        $this->assertSame('datetime', $casts['email_verified_at']);
        $this->assertSame('hashed', $casts['password']);

        // 3. Helper methods
        $user->role = 'admin';
        $this->assertTrue($user->isAdmin());
        $this->assertFalse($user->isOwner());

        $user->role = 'owner';
        $this->assertTrue($user->isOwner());
        $this->assertFalse($user->isAdmin());

        $user->status = 'active';
        $this->assertTrue($user->isActive());

        $user->status = 'inactive';
        $this->assertFalse($user->isActive());

        // 4. Relationships
        $listingsRel = $user->listings();
        $this->assertInstanceOf(HasMany::class, $listingsRel);
        $this->assertSame('owner_id', $listingsRel->getForeignKeyName());
        $this->assertInstanceOf(Listing::class, $listingsRel->getRelated());

        $rentalsRel = $user->rentalRecords();
        $this->assertInstanceOf(HasMany::class, $rentalsRel);
        $this->assertSame('owner_id', $rentalsRel->getForeignKeyName());
        $this->assertInstanceOf(RentalRecord::class, $rentalsRel->getRelated());

        $auditsRel = $user->auditLogs();
        $this->assertInstanceOf(HasMany::class, $auditsRel);
        $this->assertSame('actor_id', $auditsRel->getForeignKeyName());
        $this->assertInstanceOf(AuditLog::class, $auditsRel->getRelated());
    }

    /**
     * Test Category model attributes and relationships.
     */
    public function test_category_model_foundation(): void
    {
        $category = new Category();

        $fillable = $category->getFillable();
        $this->assertContains('parent_id', $fillable);
        $this->assertContains('name', $fillable);
        $this->assertContains('slug', $fillable);
        $this->assertContains('description', $fillable);
        $this->assertContains('icon', $fillable);
        $this->assertContains('status', $fillable);

        $parentRel = $category->parent();
        $this->assertInstanceOf(BelongsTo::class, $parentRel);
        $this->assertSame('parent_id', $parentRel->getForeignKeyName());

        $childrenRel = $category->children();
        $this->assertInstanceOf(HasMany::class, $childrenRel);
        $this->assertSame('parent_id', $childrenRel->getForeignKeyName());

        $listingsRel = $category->listings();
        $this->assertInstanceOf(HasMany::class, $listingsRel);
        $this->assertSame('category_id', $listingsRel->getForeignKeyName());
    }

    /**
     * Test Region model attributes and relationships.
     */
    public function test_region_model_foundation(): void
    {
        $region = new Region();

        $fillable = $region->getFillable();
        $this->assertContains('parent_id', $fillable);
        $this->assertContains('name', $fillable);
        $this->assertContains('slug', $fillable);
        $this->assertContains('status', $fillable);

        $parentRel = $region->parent();
        $this->assertInstanceOf(BelongsTo::class, $parentRel);
        $this->assertSame('parent_id', $parentRel->getForeignKeyName());

        $childrenRel = $region->children();
        $this->assertInstanceOf(HasMany::class, $childrenRel);
        $this->assertSame('parent_id', $childrenRel->getForeignKeyName());

        $listingsRel = $region->listings();
        $this->assertInstanceOf(HasMany::class, $listingsRel);
        $this->assertSame('region_id', $listingsRel->getForeignKeyName());
    }

    /**
     * Test Listing model attributes, casts, and relationships.
     */
    public function test_listing_model_foundation(): void
    {
        $listing = new Listing();

        $fillable = $listing->getFillable();
        $this->assertContains('owner_id', $fillable);
        $this->assertContains('category_id', $fillable);
        $this->assertContains('region_id', $fillable);
        $this->assertContains('equipment_name', $fillable);
        $this->assertContains('description', $fillable);
        $this->assertContains('condition', $fillable);
        $this->assertContains('rental_price', $fillable);
        $this->assertContains('rental_price_unit', $fillable);
        $this->assertContains('rental_terms', $fillable);
        $this->assertContains('area_detail', $fillable);
        $this->assertContains('status', $fillable);
        $this->assertContains('suspended_from_status', $fillable);
        $this->assertContains('suspend_reason_category', $fillable);
        $this->assertContains('suspend_reason_details', $fillable);

        $casts = $listing->getCasts();
        $this->assertSame('decimal:2', $casts['rental_price']);

        $ownerRel = $listing->owner();
        $this->assertInstanceOf(BelongsTo::class, $ownerRel);
        $this->assertSame('owner_id', $ownerRel->getForeignKeyName());

        $categoryRel = $listing->category();
        $this->assertInstanceOf(BelongsTo::class, $categoryRel);
        $this->assertSame('category_id', $categoryRel->getForeignKeyName());

        $regionRel = $listing->region();
        $this->assertInstanceOf(BelongsTo::class, $regionRel);
        $this->assertSame('region_id', $regionRel->getForeignKeyName());

        $imagesRel = $listing->images();
        $this->assertInstanceOf(HasMany::class, $imagesRel);
        $this->assertSame('listing_id', $imagesRel->getForeignKeyName());

        $rentalsRel = $listing->rentalRecords();
        $this->assertInstanceOf(HasMany::class, $rentalsRel);
        $this->assertSame('listing_id', $rentalsRel->getForeignKeyName());
    }

    /**
     * Test ListingImage model attributes, casts, and relationship.
     */
    public function test_listing_image_model_foundation(): void
    {
        $image = new ListingImage();

        $fillable = $image->getFillable();
        $this->assertContains('listing_id', $fillable);
        $this->assertContains('image_path', $fillable);
        $this->assertContains('mime_type', $fillable);
        $this->assertContains('file_size', $fillable);
        $this->assertContains('sort_order', $fillable);

        $casts = $image->getCasts();
        $this->assertSame('integer', $casts['file_size']);
        $this->assertSame('integer', $casts['sort_order']);

        $listingRel = $image->listing();
        $this->assertInstanceOf(BelongsTo::class, $listingRel);
        $this->assertSame('listing_id', $listingRel->getForeignKeyName());
    }

    /**
     * Test RentalRecord model attributes, casts, relationships, and price prohibition.
     */
    public function test_rental_record_model_foundation(): void
    {
        $rental = new RentalRecord();

        $fillable = $rental->getFillable();
        $this->assertContains('owner_id', $fillable);
        $this->assertContains('listing_id', $fillable);
        $this->assertContains('equipment_name_snapshot', $fillable);
        $this->assertContains('renter_name', $fillable);
        $this->assertContains('renter_whatsapp', $fillable);
        $this->assertContains('start_date', $fillable);
        $this->assertContains('end_date', $fillable);
        $this->assertContains('status', $fillable);
        $this->assertContains('notes', $fillable);

        // MANDATORY SAFEGUARD: No price or transaction amount attributes allowed
        $this->assertNotContains('rental_price', $fillable);
        $this->assertNotContains('price', $fillable);
        $this->assertNotContains('amount', $fillable);
        $this->assertNotContains('total', $fillable);
        $this->assertNotContains('price_snapshot', $fillable);

        $casts = $rental->getCasts();
        $this->assertSame('date', $casts['start_date']);
        $this->assertSame('date', $casts['end_date']);

        $ownerRel = $rental->owner();
        $this->assertInstanceOf(BelongsTo::class, $ownerRel);
        $this->assertSame('owner_id', $ownerRel->getForeignKeyName());

        $listingRel = $rental->listing();
        $this->assertInstanceOf(BelongsTo::class, $listingRel);
        $this->assertSame('listing_id', $listingRel->getForeignKeyName());
    }

    /**
     * Test AuditLog model attributes, casts, immutability, and relationships.
     */
    public function test_audit_log_model_foundation(): void
    {
        $audit = new AuditLog();

        $fillable = $audit->getFillable();
        $this->assertContains('actor_id', $fillable);
        $this->assertContains('actor_username', $fillable);
        $this->assertContains('actor_role', $fillable);
        $this->assertContains('action', $fillable);
        $this->assertContains('target_type', $fillable);
        $this->assertContains('target_id', $fillable);
        $this->assertContains('old_values', $fillable);
        $this->assertContains('new_values', $fillable);
        $this->assertContains('metadata', $fillable);

        // Immutable: NO updated_at column
        $this->assertNull(AuditLog::UPDATED_AT);

        $casts = $audit->getCasts();
        $this->assertSame('array', $casts['old_values']);
        $this->assertSame('array', $casts['new_values']);
        $this->assertSame('array', $casts['metadata']);
        $this->assertSame('datetime', $casts['created_at']);

        $actorRel = $audit->actor();
        $this->assertInstanceOf(BelongsTo::class, $actorRel);
        $this->assertSame('actor_id', $actorRel->getForeignKeyName());

        $targetRel = $audit->target();
        $this->assertInstanceOf(MorphTo::class, $targetRel);
        $this->assertSame('target_type', $targetRel->getMorphType());
        $this->assertSame('target_id', $targetRel->getForeignKeyName());
    }

    /**
     * Test UserFactory definition, username regex, full_name, defaults, and states.
     */
    public function test_user_factory_compliance(): void
    {
        $raw = User::factory()->raw();

        // 1. Mandatory fields
        $this->assertArrayHasKey('username', $raw);
        $this->assertArrayHasKey('full_name', $raw);
        $this->assertArrayHasKey('name', $raw);
        $this->assertArrayHasKey('role', $raw);
        $this->assertArrayHasKey('status', $raw);

        // 2. Username format: [a-z0-9_]{4,20} lowercase ASCII only
        $this->assertMatchesRegularExpression('/\A[a-z0-9_]{4,20}\z/', $raw['username']);
        $this->assertSame(strtolower($raw['username']), $raw['username']);

        // 3. Defaults
        $this->assertSame('owner', $raw['role']);
        $this->assertSame('active', $raw['status']);
        $this->assertNull($raw['deactivation_reason']);
        $this->assertNull($raw['deactivated_at']);

        // 4. Legacy name preserved and matches full_name in factory
        $this->assertSame($raw['name'], $raw['full_name']);

        // 5. State helpers
        $adminRaw = User::factory()->admin()->raw();
        $this->assertSame('admin', $adminRaw['role']);

        $inactiveRaw = User::factory()->inactive('Violation of terms')->raw();
        $this->assertSame('inactive', $inactiveRaw['status']);
        $this->assertSame('Violation of terms', $inactiveRaw['deactivation_reason']);
        $this->assertNotNull($inactiveRaw['deactivated_at']);

        $unverifiedRaw = User::factory()->unverified()->raw();
        $this->assertNull($unverifiedRaw['email_verified_at']);
    }

    /**
     * Test UserFactory generates unique, policy-compliant usernames in bulk.
     */
    public function test_user_factory_generates_unique_usernames(): void
    {
        $usernames = [];

        for ($i = 0; $i < 50; $i++) {
            $raw = User::factory()->raw();
            $this->assertMatchesRegularExpression('/\A[a-z0-9_]{4,20}\z/', $raw['username']);
            $usernames[] = $raw['username'];
        }

        $this->assertCount(50, array_unique($usernames));
    }

    /**
     * Test RentalRecordFactory always satisfies end_date >= start_date.
     */
    public function test_rental_record_factory_dates_are_ordered(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $raw = RentalRecord::factory()->raw([
                'owner_id' => 1,
                'listing_id' => 1,
            ]);

            $this->assertGreaterThanOrEqual($raw['start_date'], $raw['end_date']);
        }
    }

    /**
     * Test domain model factories definitions and states.
     */
    public function test_domain_model_factories(): void
    {
        // Category factory
        $catRaw = Category::factory()->raw();
        $this->assertSame('active', $catRaw['status']);
        $this->assertNotEmpty($catRaw['name']);
        $this->assertNotEmpty($catRaw['slug']);

        $catInactive = Category::factory()->inactive()->raw();
        $this->assertSame('inactive', $catInactive['status']);

        // Region factory
        $regRaw = Region::factory()->raw();
        $this->assertSame('active', $regRaw['status']);
        $this->assertNotEmpty($regRaw['name']);
        $this->assertNotEmpty($regRaw['slug']);

        $regInactive = Region::factory()->inactive()->raw();
        $this->assertSame('inactive', $regInactive['status']);

        // Listing factory (with explicit FK IDs to prevent DB insertion in unit test)
        $listingRaw = Listing::factory()->raw([
            'owner_id' => 1,
            'category_id' => 1,
            'region_id' => 1,
        ]);
        $this->assertSame('published', $listingRaw['status']);
        $this->assertSame('good', $listingRaw['condition']);
        $this->assertNotNull($listingRaw['rental_price']);
        $this->assertSame('day', $listingRaw['rental_price_unit']);

        $listingUnavailable = Listing::factory()->unavailable()->raw([
            'owner_id' => 1,
            'category_id' => 1,
            'region_id' => 1,
        ]);
        $this->assertSame('unavailable', $listingUnavailable['status']);

        $listingArchived = Listing::factory()->archived()->raw([
            'owner_id' => 1,
            'category_id' => 1,
            'region_id' => 1,
        ]);
        $this->assertSame('archived', $listingArchived['status']);

        $listingSuspended = Listing::factory()->suspended('published', 'policy_violation')->raw([
            'owner_id' => 1,
            'category_id' => 1,
            'region_id' => 1,
        ]);
        $this->assertSame('suspended', $listingSuspended['status']);
        $this->assertSame('published', $listingSuspended['suspended_from_status']);
        $this->assertSame('policy_violation', $listingSuspended['suspend_reason_category']);

        // ListingImage factory
        $imageRaw = ListingImage::factory()->raw(['listing_id' => 1]);
        $this->assertSame(1, $imageRaw['sort_order']);
        $this->assertSame('image/webp', $imageRaw['mime_type']);

        // RentalRecord factory
        $rentalRaw = RentalRecord::factory()->raw([
            'owner_id' => 1,
            'listing_id' => 1,
        ]);
        $this->assertSame('planned', $rentalRaw['status']);
        $this->assertArrayNotHasKey('rental_price', $rentalRaw);
        $this->assertArrayNotHasKey('price', $rentalRaw);

        $rentalOngoing = RentalRecord::factory()->ongoing()->raw([
            'owner_id' => 1,
            'listing_id' => 1,
        ]);
        $this->assertSame('ongoing', $rentalOngoing['status']);

        $rentalCompleted = RentalRecord::factory()->completed()->raw([
            'owner_id' => 1,
            'listing_id' => 1,
        ]);
        $this->assertSame('completed', $rentalCompleted['status']);

        $rentalCancelled = RentalRecord::factory()->cancelled()->raw([
            'owner_id' => 1,
            'listing_id' => 1,
        ]);
        $this->assertSame('cancelled', $rentalCancelled['status']);

        // AuditLog factory
        $auditRaw = AuditLog::factory()->raw(['actor_id' => 1]);
        $this->assertSame('listing.created', $auditRaw['action']);
        $this->assertSame('owner', $auditRaw['actor_role']);
    }
}
