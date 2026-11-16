@extends('layouts.public')

@section('title', 'Register — RENT-ALL')

@section('content')
    <div class="mx-auto max-w-md py-8">
        <x-ui.card>
            <x-slot:header>
                <h1 class="text-heading-3 text-primary-text">Create your owner account</h1>
                <p class="mt-1 text-body-small text-secondary-text">List equipment and manage your rentals.</p>
            </x-slot:header>

            <form method="POST" action="{{ route('register.store') }}" class="space-y-5">
                @csrf

                <x-forms.input
                    name="full_name"
                    label="Full name"
                    autocomplete="name"
                    :required="true"
                    maxlength="100"
                />

                <x-forms.input
                    name="username"
                    label="Username"
                    autocomplete="username"
                    :required="true"
                    maxlength="20"
                    hint="4–20 characters: lowercase letters, numbers, and underscores."
                />

                <x-forms.input
                    name="email"
                    label="Email"
                    type="email"
                    autocomplete="email"
                    :required="true"
                    maxlength="255"
                />

                <x-forms.input
                    name="password"
                    label="Password"
                    type="password"
                    autocomplete="new-password"
                    :required="true"
                    minlength="8"
                    hint="At least 8 characters."
                />

                <x-forms.input
                    name="password_confirmation"
                    label="Confirm password"
                    type="password"
                    autocomplete="new-password"
                    :required="true"
                    minlength="8"
                />

                <x-ui.button type="submit" class="w-full">Create account</x-ui.button>
            </form>

            <p class="mt-5 text-body-small text-secondary-text">
                Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-brand-800 hover:underline">Log in</a>
            </p>
        </x-ui.card>
    </div>
@endsection