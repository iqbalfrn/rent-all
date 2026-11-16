@extends('layouts.public')

@section('title', 'Log in — RENT-ALL')

@section('content')
    <div class="mx-auto max-w-md py-8">
        <x-ui.card>
            <x-slot:header>
                <h1 class="text-heading-3 text-primary-text">Log in</h1>
                <p class="mt-1 text-body-small text-secondary-text">Welcome back to RENT-ALL.</p>
            </x-slot:header>

            <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                @csrf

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
                    autocomplete="current-password"
                    :required="true"
                />

                <label class="flex items-center gap-2 text-body-small text-secondary-text">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        class="size-4 rounded-sm border-border text-brand-700 focus:ring-brand-700"
                    >
                    Remember me
                </label>

                <x-ui.button type="submit" class="w-full">Log in</x-ui.button>
            </form>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-2 text-body-small">
                <a href="{{ route('password.request') }}" class="font-semibold text-brand-800 hover:underline">Forgot password?</a>
                <a href="{{ route('register') }}" class="font-semibold text-brand-800 hover:underline">Create account</a>
            </div>
        </x-ui.card>
    </div>
@endsection