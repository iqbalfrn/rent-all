@extends('layouts.admin.app')

@section('title', 'User details — RENT-ALL')

@section('content')
    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-2 text-primary-text">{{ $user->username ?? $user->full_name ?? $user->name }}</h1>
                <p class="mt-1 text-body text-secondary-text">{{ $user->email }}</p>
            </div>
            <x-ui.badge :status="$user->status" class="shrink-0" />
        </header>

        <a href="{{ route('admin.users.index') }}" class="inline-block text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
            &larr; Back to users
        </a>

        @if ($user->isOwner())
            <x-ui.card>
                <x-slot:header>
                    <h2 class="text-heading-3 text-primary-text">Account actions</h2>
                </x-slot:header>

                @if ($errors->any())
                    <div class="mb-4 rounded-md border border-danger/30 bg-danger/10 px-4 py-3 text-body-small text-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                @if ($user->isActive())
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <p class="max-w-prose text-body-small text-secondary-text">
                            Deactivation signs the owner out, blocks access to owner features, and hides their listings from the public catalog. Listings, rental records, and history are preserved.
                        </p>
                        <x-ui.modal title="Deactivate owner account" size="sm" destructive>
                            <x-slot:trigger>
                                <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-danger px-4 py-2 text-body-small font-semibold text-white hover:bg-danger/90">
                                    Deactivate
                                </span>
                            </x-slot:trigger>
                            <form method="POST" action="{{ route('admin.users.deactivate', $user) }}" class="space-y-4">
                                @csrf
                                @method('PATCH')
                                <p>
                                    Deactivate <span class="font-semibold text-primary-text">{{ $user->username ?? $user->email }}</span>?
                                    They will be signed out immediately and cannot log in until reactivated. Their listings and rental history remain stored.
                                </p>
                                <x-forms.textarea
                                    name="reason"
                                    label="Deactivation reason"
                                    required
                                    rows="3"
                                    maxlength="1000"
                                    hint="Required. Recorded in the audit log (max 1000 characters)."
                                />
                                <div class="flex justify-end gap-2">
                                    <x-ui.button type="button" variant="secondary" x-on:click="close()">Cancel</x-ui.button>
                                    <x-ui.button type="submit" variant="danger">Deactivate account</x-ui.button>
                                </div>
                            </form>
                        </x-ui.modal>
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <p class="max-w-prose text-body-small text-secondary-text">
                            This owner account is inactive. Reactivation restores login and owner-feature access immediately. Listings and rental records are not modified.
                        </p>
                        <x-ui.modal title="Reactivate owner account" size="sm">
                            <x-slot:trigger>
                                <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800">
                                    Reactivate
                                </span>
                            </x-slot:trigger>
                            <form method="POST" action="{{ route('admin.users.activate', $user) }}" class="space-y-4">
                                @csrf
                                @method('PATCH')
                                <p>
                                    Reactivate <span class="font-semibold text-primary-text">{{ $user->username ?? $user->email }}</span>?
                                    The deactivation reason and timestamp will be cleared, and the owner will be able to log in again.
                                </p>
                                <div class="flex justify-end gap-2">
                                    <x-ui.button type="button" variant="secondary" x-on:click="close()">Cancel</x-ui.button>
                                    <x-ui.button type="submit" variant="primary">Reactivate account</x-ui.button>
                                </div>
                            </form>
                        </x-ui.modal>
                    </div>
                @endif
            </x-ui.card>
        @endif

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Account information</h2>
            </x-slot:header>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Username</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $user->username ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Full name</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $user->full_name ?? $user->name }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Email</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Role</dt>
                    <dd class="mt-1"><x-ui.badge :variant="$user->isAdmin() ? 'info' : 'neutral'">{{ ucfirst($user->role) }}</x-ui.badge></dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Account status</dt>
                    <dd class="mt-1"><x-ui.badge :status="$user->status" /></dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Registration date</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $user->created_at->format('j M Y, H:i') }}</dd>
                </div>
                @if (! $user->isActive())
                    <div class="sm:col-span-2">
                        <dt class="text-caption font-semibold uppercase text-muted-text">Deactivation reason</dt>
                        <dd class="mt-1 whitespace-pre-line text-body text-primary-text">{{ $user->deactivation_reason }}</dd>
                    </div>
                    <div>
                        <dt class="text-caption font-semibold uppercase text-muted-text">Deactivated at</dt>
                        <dd class="mt-1 text-body text-primary-text">{{ $user->deactivated_at?->format('j M Y, H:i') }}</dd>
                    </div>
                @endif
            </dl>
        </x-ui.card>
    </div>
@endsection