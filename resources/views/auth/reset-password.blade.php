@extends('layouts.public')

@section('title', 'Reset password — RENT-ALL')

@section('content')
    <div class="mx-auto max-w-md py-8">
        <x-ui.card>
            <x-slot:header>
                <h1 class="text-heading-3 text-primary-text">Choose a new password</h1>
                <p class="mt-1 text-body-small text-secondary-text">Enter your email and a new password below.</p>
            </x-slot:header>

            <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
                @csrf

                <input type="hidden" name="token" value="{{ $token }}">

                <x-forms.input
                    name="email"
                    label="Email"
                    type="email"
                    autocomplete="email"
                    :required="true"
                    :value="$email"
                    maxlength="255"
                />

                <x-forms.input
                    name="password"
                    label="New password"
                    type="password"
                    autocomplete="new-password"
                    :required="true"
                    minlength="8"
                    hint="At least 8 characters."
                />

                <x-forms.input
                    name="password_confirmation"
                    label="Confirm new password"
                    type="password"
                    autocomplete="new-password"
                    :required="true"
                    minlength="8"
                />

                <x-ui.button type="submit" class="w-full">Reset password</x-ui.button>
            </form>
        </x-ui.card>
    </div>
@endsection