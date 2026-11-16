<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\Region;
use App\Models\RentalRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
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

    public function test_guests_are_redirected_to_login_from_all_admin_user_routes(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->get(route('admin.users.show', $this->owner))->assertRedirect(route('login'));
        $this->patch(route('admin.users.deactivate', $this->owner), ['reason' => 'Policy violation'])->assertRedirect(route('login'));
        $this->patch(route('admin.users.activate', $this->owner))->assertRedirect(route('login'));
    }

    public function test_owners_receive_403_on_all_admin_user_routes(): void
    {
        $this->actingAs($this->owner)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.users.show', $this->owner))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('admin.users.deactivate', $this->owner), ['reason' => 'Self attempt'])->assertForbidden();
        $this->actingAs($this->owner)->patch(route('admin.users.activate', $this->owner))->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'status' => 'active']);
    }

    public function test_inactive_admins_receive_403_on_admin_user_routes(): void
    {
        $inactive = User::factory()->admin()->inactive()->create();

        $this->actingAs($inactive)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($inactive)->patch(route('admin.users.deactivate', $this->owner), ['reason' => 'Policy violation'])->assertForbidden();
        $this->actingAs($inactive)->patch(route('admin.users.activate', $this->owner))->assertForbidden();
    }

    public function test_admin_accounts_cannot_be_deactivated_or_reactivated(): void
    {
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($this->admin)->patch(route('admin.users.deactivate', $otherAdmin), ['reason' => 'Policy violation'])->assertForbidden();
        $this->actingAs($this->admin)->patch(route('admin.users.activate', $otherAdmin))->assertForbidden();
        $this->actingAs($this->admin)->patch(route('admin.users.deactivate', $this->admin), ['reason' => 'Self attempt'])->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id, 'status' => 'active']);
        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'status' => 'active']);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_user_index_is_paginated(): void
    {
        User::factory()->count(12)->create();

        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertViewHas('users', fn ($users) => $users->total() === 14 && $users->count() === 10);

        $pageTwo = $this->actingAs($this->admin)->get(route('admin.users.index', ['page' => 2]));
        $pageTwo->assertViewHas('users', fn ($users) => $users->count() === 4);
    }

    public function test_search_matches_username_full_name_and_email(): void
    {
        $alpha = User::factory()->create(['username' => 'alphauser_101', 'full_name' => 'Alpha Person', 'email' => 'alpha@example.test']);
        $beta = User::factory()->create(['username' => 'betauser_202', 'full_name' => 'Beta Person', 'email' => 'beta@example.test']);
        $gamma = User::factory()->create(['username' => 'gammauser_303', 'full_name' => 'Gamma Person', 'email' => 'gamma@example.test']);

        foreach ([['alphauser', $alpha], ['Beta Person', $beta], ['gamma@example', $gamma]] as [$term, $expected]) {
            $response = $this->actingAs($this->admin)->get(route('admin.users.index', ['search' => $term]));

            $response->assertOk();
            $response->assertViewHas('users', fn ($users) => $users->total() === 1 && $users->first()->is($expected));
            $response->assertSee($expected->email);
        }
    }

    public function test_role_filter_returns_only_matching_users(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'admin']));

        $response->assertOk();
        $response->assertViewHas('users', fn ($users) => $users->total() === 1 && $users->first()->is($this->admin));

        $response = $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'owner']));

        $response->assertOk();
        $response->assertViewHas('users', fn ($users) => $users->total() === 1 && $users->first()->is($this->owner));
    }

    public function test_status_filter_returns_only_matching_users(): void
    {
        $inactive = User::factory()->inactive()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.users.index', ['status' => 'inactive']));

        $response->assertOk();
        $response->assertViewHas('users', fn ($users) => $users->total() === 1 && $users->first()->is($inactive));

        $response = $this->actingAs($this->admin)->get(route('admin.users.index', ['status' => 'active']));

        $response->assertOk();
        $response->assertViewHas('users', fn ($users) => $users->total() === 2);
    }

    public function test_invalid_filter_values_are_ignored(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'superuser', 'status' => 'bogus']));

        $response->assertOk();
        $response->assertViewHas('users', fn ($users) => $users->total() === 2);
    }

    public function test_user_detail_displays_account_information(): void
    {
        $this->owner->update(['username' => 'detailowner_1', 'full_name' => 'Detail Owner']);

        $response = $this->actingAs($this->admin)->get(route('admin.users.show', $this->owner));

        $response->assertOk();
        $response->assertViewHas('user', fn ($user) => $user->is($this->owner));
        $response->assertSee('detailowner_1');
        $response->assertSee('Detail Owner');
        $response->assertSee($this->owner->email);
        $response->assertSee('Owner');
        $response->assertSee('Active');
        $response->assertSee($this->owner->created_at->format('j M Y, H:i'));
        $response->assertSee('Deactivate');
    }

    public function test_user_detail_shows_deactivation_metadata_when_inactive(): void
    {
        $inactive = User::factory()->inactive('Repeated policy violations')->create();

        $response = $this->actingAs($this->admin)->get(route('admin.users.show', $inactive));

        $response->assertOk();
        $response->assertSee('Repeated policy violations');
        $response->assertSee($inactive->deactivated_at->format('j M Y, H:i'));
        $response->assertSee('Reactivate');
    }

    public function test_user_detail_does_not_expose_sensitive_fields(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.show', $this->owner));

        $response->assertOk();
        $response->assertDontSee($this->owner->password);
        $response->assertDontSee($this->owner->remember_token);
    }

    public function test_admin_can_deactivate_an_active_owner(): void
    {
        $response = $this->actingAs($this->admin)->patch(route('admin.users.deactivate', $this->owner), [
            'reason' => 'Repeated policy violations',
        ]);

        $response->assertRedirect(route('admin.users.show', $this->owner));
        $response->assertSessionHas('success');

        $this->owner->refresh();
        $this->assertSame('inactive', $this->owner->status);
        $this->assertSame('Repeated policy violations', $this->owner->deactivation_reason);
        $this->assertNotNull($this->owner->deactivated_at);
        $this->assertNull($this->owner->remember_token);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deactivated',
            'actor_id' => $this->admin->id,
            'actor_username' => $this->admin->username,
            'actor_role' => 'admin',
            'target_type' => User::class,
            'target_id' => $this->owner->id,
        ]);

        $audit = AuditLog::where('action', 'user.deactivated')->first();
        $this->assertSame('active', $audit->old_values['status']);
        $this->assertSame('inactive', $audit->new_values['status']);
        $this->assertSame('Repeated policy violations', $audit->new_values['deactivation_reason']);
        $this->assertSame('Repeated policy violations', $audit->metadata['reason']);
        $this->assertArrayNotHasKey('password', $audit->old_values);
        $this->assertArrayNotHasKey('password', $audit->new_values);
        $this->assertArrayNotHasKey('remember_token', $audit->new_values);
    }

    public function test_deactivation_requires_a_reason(): void
    {
        $response = $this->actingAs($this->admin)->patch(route('admin.users.deactivate', $this->owner), []);

        $response->assertSessionHasErrors('reason');
        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'status' => 'active']);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_deactivation_reason_must_not_exceed_1000_characters(): void
    {
        $response = $this->actingAs($this->admin)->patch(route('admin.users.deactivate', $this->owner), [
            'reason' => str_repeat('a', 1001),
        ]);

        $response->assertSessionHasErrors('reason');
        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'status' => 'active']);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_deactivation_preserves_listings_rentals_images_and_audit_history(): void
    {
        [$listing, $rental, $image, $existingAudit] = $this->ownerWithHistory();

        $this->actingAs($this->admin)->patch(route('admin.users.deactivate', $this->owner), [
            'reason' => 'Policy violation',
        ])->assertRedirect();

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'owner_id' => $this->owner->id]);
        $this->assertDatabaseHas('rental_records', [
            'id' => $rental->id,
            'owner_id' => $this->owner->id,
            'equipment_name_snapshot' => $rental->equipment_name_snapshot,
        ]);
        $this->assertDatabaseHas('listing_images', ['id' => $image->id, 'listing_id' => $listing->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $existingAudit->id]);
        $this->assertSame(1, AuditLog::where('action', 'user.deactivated')->count());
    }

    public function test_repeated_deactivation_is_rejected_without_duplicate_audit(): void
    {
        $inactive = User::factory()->inactive('First reason')->create();
        $originalDeactivatedAt = $inactive->deactivated_at->format('Y-m-d H:i:s');

        $response = $this->actingAs($this->admin)->patch(route('admin.users.deactivate', $inactive), [
            'reason' => 'Second reason',
        ]);

        $response->assertSessionHasErrors('status');
        $this->assertDatabaseHas('users', [
            'id' => $inactive->id,
            'status' => 'inactive',
            'deactivation_reason' => 'First reason',
        ]);
        $this->assertSame($originalDeactivatedAt, $inactive->refresh()->deactivated_at->format('Y-m-d H:i:s'));
        $this->assertSame(0, AuditLog::count());
    }

    public function test_deactivation_revokes_existing_owner_sessions(): void
    {
        DB::table('sessions')->insert([
            'id' => 'owner-session-1',
            'user_id' => $this->owner->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'test-payload',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($this->admin)->patch(route('admin.users.deactivate', $this->owner), [
            'reason' => 'Policy violation',
        ])->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['user_id' => $this->owner->id]);
        $this->assertNull($this->owner->refresh()->remember_token);
    }

    public function test_deactivated_owner_cannot_login(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.users.deactivate', $this->owner), [
            'reason' => 'Policy violation',
        ])->assertRedirect();

        auth()->logout();

        $response = $this->post(route('login.store'), [
            'email' => $this->owner->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_owner_cannot_access_owner_features(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.users.deactivate', $this->owner), [
            'reason' => 'Policy violation',
        ])->assertRedirect();

        $this->actingAs($this->owner->refresh())->get(route('owner.dashboard'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('owner.listings.index'))->assertForbidden();
    }

    public function test_admin_can_reactivate_an_inactive_owner(): void
    {
        $inactive = User::factory()->inactive('Policy violation')->create();

        $response = $this->actingAs($this->admin)->patch(route('admin.users.activate', $inactive));

        $response->assertRedirect(route('admin.users.show', $inactive));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $inactive->id,
            'status' => 'active',
            'deactivation_reason' => null,
            'deactivated_at' => null,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.activated',
            'actor_id' => $this->admin->id,
            'actor_username' => $this->admin->username,
            'actor_role' => 'admin',
            'target_type' => User::class,
            'target_id' => $inactive->id,
        ]);

        $audit = AuditLog::where('action', 'user.activated')->first();
        $this->assertSame('inactive', $audit->old_values['status']);
        $this->assertSame('Policy violation', $audit->old_values['deactivation_reason']);
        $this->assertSame('active', $audit->new_values['status']);
        $this->assertNull($audit->new_values['deactivation_reason']);
        $this->assertNull($audit->new_values['deactivated_at']);
    }

    public function test_reactivation_preserves_listings_and_rental_records(): void
    {
        [$listing, $rental, $image] = $this->ownerWithHistory();
        $this->owner->update(['status' => 'inactive', 'deactivation_reason' => 'Policy violation', 'deactivated_at' => now()]);

        $this->actingAs($this->admin)->patch(route('admin.users.activate', $this->owner))->assertRedirect();

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'owner_id' => $this->owner->id]);
        $this->assertDatabaseHas('rental_records', ['id' => $rental->id, 'owner_id' => $this->owner->id]);
        $this->assertDatabaseHas('listing_images', ['id' => $image->id, 'listing_id' => $listing->id]);
    }

    public function test_repeated_reactivation_is_rejected_without_duplicate_audit(): void
    {
        $response = $this->actingAs($this->admin)->patch(route('admin.users.activate', $this->owner));

        $response->assertSessionHasErrors('status');
        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'status' => 'active']);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_reactivated_owner_can_login_again(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.users.deactivate', $this->owner), [
            'reason' => 'Policy violation',
        ])->assertRedirect();
        $this->actingAs($this->admin)->patch(route('admin.users.activate', $this->owner))->assertRedirect();

        auth()->logout();

        $response = $this->post(route('login.store'), [
            'email' => $this->owner->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticatedAs($this->owner->refresh());
    }

    /**
     * @return array{0: Listing, 1: RentalRecord, 2: ListingImage, 3: AuditLog}
     */
    private function ownerWithHistory(): array
    {
        $listing = Listing::factory()->for($this->owner, 'owner')->create([
            'category_id' => $this->category->id,
            'region_id' => $this->region->id,
        ]);
        $rental = RentalRecord::factory()->for($this->owner, 'owner')->for($listing, 'listing')->create();
        $image = ListingImage::factory()->for($listing, 'listing')->create();
        $audit = AuditLog::factory()->create([
            'actor_id' => $this->owner->id,
            'action' => 'listing.created',
            'target_type' => Listing::class,
            'target_id' => $listing->id,
        ]);

        return [$listing, $rental, $image, $audit];
    }
}
