<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class BladeComponentsTest extends TestCase
{
    public function test_button_supports_variants_icons_disabled_and_loading_states(): void
    {
        $html = $this->blade(<<<'BLADE'
            <x-ui.button variant="danger" loading>
                <x-slot:icon><span>!</span></x-slot:icon>
                Delete
            </x-ui.button>
        BLADE);

        $this->assertStringContainsString('bg-danger', $html);
        $this->assertStringContainsString('aria-busy="true"', $html);
        $this->assertStringContainsString('disabled', $html);
        $this->assertStringContainsString('Delete', $html);
        $this->assertStringContainsString('role="status"', $html);
    }

    public function test_form_components_render_required_state_hints_and_validation_errors(): void
    {
        $html = $this->withViewErrors(['email' => 'Enter a valid email address.'])
            ->blade(<<<'BLADE'
                <x-forms.input name="email" label="Email" type="email" required hint="Use your account email." />
                <x-forms.select name="role" label="Role" value="owner" :options="['owner' => 'Owner']" required />
                <x-forms.textarea name="notes" label="Notes" required>Existing notes</x-forms.textarea>
            BLADE);

        $this->assertStringContainsString('Enter a valid email address.', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('Use your account email.', $html);
        $this->assertStringContainsString('(required)', $html);
        $this->assertStringContainsString('<option value="owner" selected>Owner</option>', $html);
        $this->assertStringContainsString('Existing notes', $html);
        $this->assertStringContainsString('x-on:blur="$el.reportValidity()"', $html);
    }

    public function test_card_slots_and_domain_badges_render(): void
    {
        $html = $this->blade(<<<'BLADE'
            <x-ui.card>
                <x-slot:header>Equipment</x-slot:header>
                Drill
                <x-slot:footer>Updated today</x-slot:footer>
            </x-ui.card>
            <x-ui.badge status="suspended" />
            <x-ui.badge variant="info">Needs review</x-ui.badge>
        BLADE);

        $this->assertStringContainsString('Equipment', $html);
        $this->assertStringContainsString('Drill', $html);
        $this->assertStringContainsString('Updated today', $html);
        $this->assertStringContainsString('Suspended', $html);
        $this->assertStringContainsString('Needs review', $html);
    }

    public function test_modal_and_dropdown_render_accessible_alpine_controls(): void
    {
        $html = $this->blade(<<<'BLADE'
            <x-ui.modal id="delete-listing" title="Delete listing" destructive>
                <x-slot:trigger>Delete</x-slot:trigger>
                This action cannot be undone.
                <x-slot:footer><button type="button">Confirm deletion</button></x-slot:footer>
            </x-ui.modal>
            <x-ui.dropdown label="Account menu">
                <x-slot:trigger>Account</x-slot:trigger>
                <button role="menuitem" type="button">Profile</button>
            </x-ui.dropdown>
        BLADE);

        $this->assertStringContainsString('role="alertdialog"', $html);
        $this->assertStringContainsString('aria-modal="true"', $html);
        $this->assertStringContainsString('aria-labelledby="delete-listing-title"', $html);
        $this->assertStringContainsString('x-on:keydown.escape.window="close()"', $html);
        $this->assertStringContainsString('trapFocus($event)', $html);
        $this->assertStringContainsString('role="menu"', $html);
        $this->assertStringContainsString('aria-haspopup="menu"', $html);
        $this->assertStringContainsString('handleMenuKeydown($event)', $html);
    }

    public function test_toast_reads_flash_messages_and_deduplicates_identical_text(): void
    {
        $html = $this->withSession([
            'success' => 'Listing saved.',
            'info' => 'Listing saved.',
            'error' => 'Unable to save listing.',
        ])->blade('<x-ui.toast />');

        $this->assertSame(1, substr_count($html, 'Listing saved.'));
        $this->assertStringContainsString('Unable to save listing.', $html);
        $this->assertStringContainsString('aria-live="assertive"', $html);
        $this->assertStringContainsString('Dismiss error message', $html);
    }

    public function test_pagination_renders_links_and_preserves_query_parameters(): void
    {
        $this->get('/?search=drill');
        $paginator = new LengthAwarePaginator(range(11, 20), 30, 10, 2, ['path' => '/equipment']);

        $html = $this->blade('<x-ui.pagination :paginator="$paginator" />', ['paginator' => $paginator]);

        $this->assertStringContainsString('Showing 11 to 20 of 30 results', $html);
        $this->assertStringContainsString('search=drill&amp;page=3', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('aria-label="Pagination"', $html);
    }

    public function test_empty_and_loading_states_have_accessible_announcements(): void
    {
        $html = $this->blade(<<<'BLADE'
            <x-ui.empty-state title="No equipment" description="Try adjusting your search.">
                <x-slot:action><a href="/equipment">Browse equipment</a></x-slot:action>
            </x-ui.empty-state>
            <x-ui.loading label="Loading equipment" />
        BLADE);

        $this->assertStringContainsString('No equipment', $html);
        $this->assertStringContainsString('Try adjusting your search.', $html);
        $this->assertStringContainsString('Browse equipment', $html);
        $this->assertStringContainsString('aria-label="Loading equipment"', $html);
        $this->assertStringContainsString('motion-reduce:animate-none', $html);
    }

    public function test_invalid_variants_fall_back_safely_and_content_is_escaped(): void
    {
        $html = $this->blade(<<<'BLADE'
            <x-ui.button variant="unknown">{{ $payload }}</x-ui.button>
            <x-ui.badge variant="unknown">{{ $payload }}</x-ui.badge>
            <x-ui.loading size="unknown" />
            <x-ui.modal title="Confirmation" size="unknown">{{ $payload }}</x-ui.modal>
            <x-ui.dropdown label="Options" align="unknown">Menu content</x-ui.dropdown>
            <x-ui.empty-state :title="$payload" />
        BLADE, ['payload' => '<script>alert(1)</script>']);

        $this->assertStringContainsString('bg-brand-700', $html);
        $this->assertStringContainsString('bg-disabled text-secondary-text', $html);
        $this->assertStringContainsString('size-6 border-2', $html);
        $this->assertStringContainsString('max-w-2xl', $html);
        $this->assertStringContainsString('right-0', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public function test_badge_maps_all_supported_domain_statuses(): void
    {
        $statusVariants = [
            'Published' => 'bg-success/10',
            'Unavailable' => 'bg-warning/10',
            'Archived' => 'bg-disabled',
            'Suspended' => 'bg-danger/10',
            'Planned' => 'bg-info/10',
            'Ongoing' => 'bg-info/10',
            'Completed' => 'bg-success/10',
            'Cancelled' => 'bg-disabled',
            'Active' => 'bg-success/10',
            'Inactive' => 'bg-disabled',
        ];

        foreach ($statusVariants as $status => $variantClass) {
            $html = $this->blade('<x-ui.badge :status="$status" />', ['status' => $status]);

            $this->assertStringContainsString($status, $html);
            $this->assertStringContainsString($variantClass, $html);
        }
    }
}