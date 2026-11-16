@extends('layouts.owner.app')

@section('title', 'Profile — RENT-ALL')

@section('content')
    <div class="space-y-8">
        <header>
            <h1 class="text-heading-2 text-primary-text">Profile</h1>
            <p class="mt-1 text-body text-secondary-text">Manage the contact information shown to renters on your public listings.</p>
        </header>

        @if ($owner->whatsapp_number === null)
            <div class="rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-body-small text-brand-800" role="status">
                Your profile is missing a WhatsApp number. Add one below so renters can contact you from your listings.
            </div>
        @endif

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Account</h2>
            </x-slot:header>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Username</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $owner->username }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Full name</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $owner->full_name ?? $owner->name }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-caption font-semibold uppercase text-muted-text">Email</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $owner->email }}</dd>
                    <p class="mt-1 text-body-small text-muted-text">Your email is used for login only and is never shown publicly.</p>
                </div>
            </dl>
        </x-ui.card>

        <form method="POST" action="{{ route('owner.profile.update') }}" class="space-y-6" novalidate>
            @csrf
            @method('PATCH')

            <x-ui.card>
                <x-slot:header>
                    <h2 class="text-heading-3 text-primary-text">Public contact information</h2>
                </x-slot:header>

                <div class="space-y-5">
                    <x-forms.textarea
                        name="address"
                        label="Full address (optional)"
                        :value="$owner->address"
                        rows="3"
                        maxlength="500"
                        hint="Shown on your public listings when provided, e.g. Jl. Contoh No. 10, RT 01/RW 02, Kelurahan Contoh, Kecamatan Contoh, Kota Malang, Jawa Timur."
                    />

                    <x-forms.input
                        name="whatsapp_number"
                        label="WhatsApp number"
                        :value="$owner->whatsapp_number"
                        type="tel"
                        maxlength="30"
                        inputmode="tel"
                        hint="Required. Indonesian local numbers are converted automatically: 081234567890 becomes 6281234567890. Renters reach you via a direct WhatsApp link."
                        required
                    />
                </div>
            </x-ui.card>

            <div class="flex justify-end">
                <x-ui.button type="submit">Save profile</x-ui.button>
            </div>
        </form>
    </div>
@endsection