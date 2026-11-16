@extends('layouts.public')

@section('title', 'Forgot password — RENT-ALL')

@section('content')
    <div class="mx-auto max-w-md py-8">
        <x-ui.card>
            <x-slot:header>
                <h1 class="text-heading-3 text-primary-text">Forgot your password?</h1>
                <p class="mt-1 text-body-small text-secondary-text">
                    Enter your email address and we will send you a link to reset your password.
                </p>
            </x-slot:header>

            <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
                @csrf

                <x-forms.input
                    name="email"
                    label="Email"
                    type="email"
                    autocomplete="email"
                    :required="true"
                    maxlength="255"
                />

                <x-ui.button type="submit" class="w-full">Send reset link</x-ui.button>
            </form>

            <p class="mt-5 text-body-small text-secondary-text">
                Remembered it?
                <a href="{{ route('login') }}" class="font-semibold text-brand-800 hover:underline">Back to log in</a>
            </p>
        </x-ui.card>
    </div>
@endsection