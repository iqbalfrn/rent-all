<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use App\Services\PublicCatalogService;
use App\Services\WhatsAppNormalizer;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class PublicOwnerContactTest extends TestCase
{
    use CreatesOwnerListingSchema;

    private User $owner;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();

        $this->owner = User::factory()->owner()->create([
            'full_name' => 'Budi Santoso',
            'username' => 'budi_contact',
            'email' => 'private.contact@example.com',
            'address' => 'Jl. Contoh No. 10, RT 01/RW 02, Kota Malang, Jawa Timur',
            'whatsapp_number' => '6281234567890',
        ]);
        $this->listing = Listing::factory()->create([
            'owner_id' => $this->owner->id,
            'equipment_name' => 'Contact Excavator',
            'rental_price' => 150000,
            'rental_price_unit' => 'day',
        ]);
    }

    public function test_listing_card_shows_owner_display_name_and_address(): void
    {
        $response = $this->get(route('catalog.index'));

        $response->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Jl. Contoh No. 10, RT 01/RW 02, Kota Malang, Jawa Timur');
    }

    public function test_listing_card_omits_empty_address_and_missing_whatsapp_gracefully(): void
    {
        $this->owner->fill(['address' => null, 'whatsapp_number' => null])->save();

        $response = $this->get(route('catalog.index'));

        $response->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('WhatsApp contact not available yet.')
            ->assertDontSee('wa.me', false);
    }

    public function test_card_whatsapp_button_targets_the_listing_owner_number(): void
    {
        $expected = app(WhatsAppNormalizer::class)->link('6281234567890', 'Contact Excavator');

        $response = $this->get(route('catalog.index'));

        $response->assertOk()
            ->assertSee('href="'.e($expected).'"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('WhatsApp');
    }

    public function test_detail_shows_owner_address_and_whatsapp_button(): void
    {
        $expected = app(WhatsAppNormalizer::class)->link('6281234567890', 'Contact Excavator');

        $response = $this->get(route('catalog.show', $this->listing));

        $response->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Address')
            ->assertSee('Jl. Contoh No. 10, RT 01/RW 02, Kota Malang, Jawa Timur')
            ->assertSee('Hubungi via WhatsApp')
            ->assertSee('href="'.e($expected).'"', false);
    }

    public function test_detail_without_address_shows_no_empty_address_label(): void
    {
        $this->owner->fill(['address' => null])->save();

        $response = $this->get(route('catalog.show', $this->listing));

        $response->assertOk()
            ->assertSee('Hubungi via WhatsApp')
            ->assertDontSee('Address');
    }

    public function test_detail_without_whatsapp_shows_fallback_instead_of_button(): void
    {
        $this->owner->fill(['whatsapp_number' => null])->save();

        $response = $this->get(route('catalog.show', $this->listing));

        $response->assertOk()
            ->assertSee('This owner has not provided a WhatsApp contact yet.')
            ->assertDontSee('wa.me', false);
    }

    public function test_owner_number_is_never_shared_across_owners(): void
    {
        $other = User::factory()->owner()->create([
            'full_name' => 'Siti Owner',
            'whatsapp_number' => '6289999999999',
        ]);
        $otherListing = Listing::factory()->create([
            'owner_id' => $other->id,
            'equipment_name' => 'Other Crane',
        ]);

        $this->get(route('catalog.show', $otherListing))
            ->assertOk()
            ->assertSee('wa.me/6289999999999', false)
            ->assertDontSee('wa.me/6281234567890', false);

        $this->get(route('catalog.show', $this->listing))
            ->assertOk()
            ->assertSee('wa.me/6281234567890', false)
            ->assertDontSee('wa.me/6289999999999', false);
    }

    public function test_whatsapp_destination_cannot_be_manipulated_via_query_parameters(): void
    {
        $response = $this->get(route('catalog.show', $this->listing).'?whatsapp_number=6299999999999&owner=999');

        $response->assertOk()
            ->assertSee('wa.me/6281234567890', false)
            ->assertDontSee('wa.me/6299999999999', false);
    }

    public function test_public_pages_never_leak_email_hash_or_remember_token(): void
    {
        foreach ([route('catalog.index'), route('catalog.show', $this->listing), route('home')] as $url) {
            $response = $this->get($url);

            $response->assertOk()
                ->assertDontSee('private.contact@example.com')
                ->assertDontSee((string) $this->owner->password)
                ->assertDontSee((string) $this->owner->remember_token);
        }
    }

    public function test_ineligible_listings_stay_hidden_from_catalog_and_landing(): void
    {
        $unavailable = Listing::factory()->unavailable()->create(['equipment_name' => 'Hidden Unavailable']);
        $archived = Listing::factory()->archived()->create(['equipment_name' => 'Hidden Archived']);
        $suspended = Listing::factory()->suspended()->create(['equipment_name' => 'Hidden Suspended']);
        $inactiveOwner = Listing::factory()->create([
            'owner_id' => User::factory()->owner()->inactive()->create(),
            'equipment_name' => 'Hidden Inactive Owner',
        ]);

        foreach ([$unavailable, $archived, $suspended, $inactiveOwner] as $hidden) {
            $this->get(route('catalog.index'))->assertDontSee($hidden->equipment_name);
            $this->get(route('home'))->assertDontSee($hidden->equipment_name);
            $this->get(route('catalog.show', $hidden))->assertNotFound();
        }
    }

    public function test_visibility_rules_and_pagination_behavior_are_unchanged(): void
    {
        Listing::factory()->count(13)->create(['description' => 'Contact pagination token']);

        $response = $this->get(route('catalog.index', ['search' => 'Contact pagination token']));

        $response->assertOk()
            ->assertSee('search=Contact%20pagination%20token&amp;page=2', false);

        $this->get(route('catalog.index', ['search' => 'Contact pagination token', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('listings', fn ($listings): bool => $listings->count() === 1 && $listings->total() === 13);

        $this->assertSame(14, app(PublicCatalogService::class)->query()->count());
    }

    public function test_catalog_contact_integration_does_not_cause_n_plus_one(): void
    {
        Listing::factory()->count(5)->create(['owner_id' => $this->owner->id]);

        DB::enableQueryLog();
        $this->get(route('catalog.index'))->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(10, count($queries));
    }

    public function test_equipment_name_and_address_are_escaped_in_contact_output(): void
    {
        $this->listing->fill(['equipment_name' => 'Excavator <script>alert(1)</script>'])->save();
        $this->owner->fill(['address' => 'Jl. "Quote" <b>Bold</b> No. 1'])->save();

        $response = $this->get(route('catalog.show', $this->listing));

        $response->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>Bold</b>', false)
            ->assertSee('Excavator &lt;script&gt;', false);
    }
}
