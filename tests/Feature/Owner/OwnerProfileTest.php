<?php

namespace Tests\Feature\Owner;

use App\Models\AuditLog;
use App\Models\User;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class OwnerProfileTest extends TestCase
{
    use CreatesOwnerListingSchema;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();

        $this->owner = User::factory()->owner()->create([
            'username' => 'owner_profile',
            'full_name' => 'Profile Owner',
            'email' => 'profile.owner@example.com',
            'address' => null,
            'whatsapp_number' => null,
        ]);
    }

    public function test_guest_cannot_open_or_update_the_profile(): void
    {
        $this->get(route('owner.profile.edit'))->assertRedirect(route('login'));
        $this->patch(route('owner.profile.update'), [])->assertRedirect(route('login'));
    }

    public function test_active_owner_can_open_the_profile(): void
    {
        $response = $this->actingAs($this->owner)->get(route('owner.profile.edit'));

        $response->assertOk()
            ->assertViewIs('owner.profile.edit')
            ->assertSee('owner_profile')
            ->assertSee('Profile Owner')
            ->assertSee('profile.owner@example.com')
            ->assertSee('WhatsApp number')
            ->assertSee('Full address (optional)');
    }

    public function test_inactive_owner_and_admin_are_forbidden(): void
    {
        $inactive = User::factory()->owner()->inactive()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($inactive)->get(route('owner.profile.edit'))->assertForbidden();
        $this->actingAs($admin)->get(route('owner.profile.edit'))->assertForbidden();
        $this->actingAs($admin)->patch(route('owner.profile.update'), [
            'whatsapp_number' => '081234567890',
        ])->assertForbidden();
    }

    public function test_owner_can_update_the_address(): void
    {
        $response = $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'address' => 'Jl. Contoh No. 10, RT 01/RW 02, Kota Malang, Jawa Timur',
            'whatsapp_number' => '081234567890',
        ]);

        $response->assertRedirect(route('owner.profile.edit'))->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'id' => $this->owner->id,
            'address' => 'Jl. Contoh No. 10, RT 01/RW 02, Kota Malang, Jawa Timur',
        ]);
    }

    public function test_owner_can_clear_the_address(): void
    {
        $this->owner->fill([
            'address' => 'Jl. Lama No. 1',
            'whatsapp_number' => '6281234567890',
        ])->save();

        $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'address' => '',
            'whatsapp_number' => '6281234567890',
        ])->assertRedirect(route('owner.profile.edit'));

        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'address' => null]);
        $audit = AuditLog::where('action', 'owner.profile_updated')->firstOrFail();
        $this->assertSame(['address'], array_keys($audit->new_values));
        $this->assertNull($audit->new_values['address']);
    }

    public function test_address_is_optional_but_length_limited(): void
    {
        $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'whatsapp_number' => '081234567890',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'address' => str_repeat('a', 501),
            'whatsapp_number' => '081234567890',
        ])->assertSessionHasErrors('address');
    }

    public function test_whatsapp_is_required(): void
    {
        $response = $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'address' => 'Jl. Contoh No. 10',
        ]);

        $response->assertSessionHasErrors('whatsapp_number');
        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'whatsapp_number' => null]);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_indonesian_number_is_normalized_before_storage(): void
    {
        $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'whatsapp_number' => '081234567890',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'whatsapp_number' => '6281234567890']);
    }

    public function test_formatted_and_international_numbers_are_normalized_consistently(): void
    {
        $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'whatsapp_number' => '+62 812-3456-7890',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'whatsapp_number' => '6281234567890']);

        $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'whatsapp_number' => '+14155552671',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'whatsapp_number' => '14155552671']);
    }

    public function test_invalid_numbers_are_rejected(): void
    {
        foreach (['abc12345678', '12345', '081234567890ext5', ''] as $invalid) {
            $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
                'whatsapp_number' => $invalid,
            ])->assertSessionHasErrors('whatsapp_number');
        }

        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'whatsapp_number' => null]);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_unsupported_number_formats_are_rejected(): void
    {
        foreach (['006281234567890', '+081234567890', '0812.3456.7890'] as $invalid) {
            $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
                'whatsapp_number' => $invalid,
            ])->assertSessionHasErrors('whatsapp_number');
        }

        $this->assertSame(0, AuditLog::count());
    }

    public function test_owner_cannot_modify_another_owners_profile(): void
    {
        $other = User::factory()->owner()->create([
            'address' => 'Jl. Other No. 99',
            'whatsapp_number' => '6289999999999',
        ]);

        $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'id' => $other->id,
            'user_id' => $other->id,
            'address' => 'Hacked address',
            'whatsapp_number' => '081234567890',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $other->id,
            'address' => 'Jl. Other No. 99',
            'whatsapp_number' => '6289999999999',
        ]);
        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'whatsapp_number' => '6281234567890']);
    }

    public function test_no_op_update_writes_no_audit_and_changes_nothing(): void
    {
        $this->owner->fill([
            'address' => 'Jl. Contoh No. 10',
            'whatsapp_number' => '6281234567890',
        ])->save();
        $updatedAt = $this->owner->fresh()->updated_at->toDateTimeString();

        $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'address' => 'Jl. Contoh No. 10',
            'whatsapp_number' => '081234567890',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, AuditLog::count());
        $this->assertSame($updatedAt, $this->owner->fresh()->updated_at->toDateTimeString());
    }

    public function test_profile_change_is_audited_with_changed_fields_only(): void
    {
        $this->owner->fill([
            'address' => 'Jl. Contoh No. 10',
            'whatsapp_number' => '6281234567890',
        ])->save();

        $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'address' => 'Jl. Contoh No. 10',
            'whatsapp_number' => '089876543210',
        ])->assertSessionHasNoErrors();

        $audit = AuditLog::where('action', 'owner.profile_updated')->firstOrFail();
        $this->assertSame($this->owner->id, $audit->actor_id);
        $this->assertSame('owner_profile', $audit->actor_username);
        $this->assertSame('owner', $audit->actor_role);
        $this->assertSame(User::class, $audit->target_type);
        $this->assertSame($this->owner->id, $audit->target_id);
        $this->assertSame(['whatsapp_number'], array_keys($audit->old_values));
        $this->assertSame(['whatsapp_number'], array_keys($audit->new_values));
        $this->assertSame('62*********90', $audit->old_values['whatsapp_number']);
        $this->assertSame('62*********10', $audit->new_values['whatsapp_number']);
    }

    public function test_audit_never_contains_credentials_or_full_contact_values(): void
    {
        $this->owner->fill(['address' => 'Jl. Rahasia No. 42, Kota Malang'])->save();
        $longAddress = 'Jl. Rahasia No. 42, Kelurahan Contoh, Kecamatan Contoh, Kota Malang, Jawa Timur';

        $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'address' => $longAddress,
            'whatsapp_number' => '081234567890',
        ])->assertSessionHasNoErrors();

        $audit = AuditLog::where('action', 'owner.profile_updated')->firstOrFail();
        $json = json_encode([$audit->old_values, $audit->new_values], JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('6281234567890', $json);
        $this->assertStringNotContainsString($longAddress, $json);
        $this->assertStringNotContainsString('Jl. Rahasia No. 42, Kota Malang', $json);
        $this->assertStringNotContainsString('profile.owner@example.com', $json);
        $this->assertStringNotContainsString((string) $this->owner->password, $json);
        $this->assertStringNotContainsString((string) $this->owner->remember_token, $json);
        $this->assertSame('Jl. Ra…', $audit->new_values['address']);
        $this->assertSame('Jl. Ra…', $audit->old_values['address']);
    }

    public function test_legacy_owner_without_whatsapp_can_complete_the_profile(): void
    {
        $this->assertNull($this->owner->whatsapp_number);

        $this->actingAs($this->owner)->get(route('owner.profile.edit'))
            ->assertOk()
            ->assertSee('Your profile is missing a WhatsApp number');

        $this->actingAs($this->owner)->patch(route('owner.profile.update'), [
            'whatsapp_number' => '081234567890',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'whatsapp_number' => '6281234567890']);
    }
}
