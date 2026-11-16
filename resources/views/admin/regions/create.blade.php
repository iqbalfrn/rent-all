@extends('layouts.admin.app')

@section('title', 'New region — RENT-ALL')

@section('content')
    <div class="space-y-8">
        <header>
            <h1 class="text-heading-2 text-primary-text">New region</h1>
            <p class="mt-1 text-body text-secondary-text">Add a root region or a sub-region under an existing root.</p>
        </header>

        <a href="{{ route('admin.regions.index') }}" class="inline-block text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
            &larr; Back to regions
        </a>

        @include('admin.regions._form', [
            'region' => null,
            'action' => route('admin.regions.store'),
            'method' => 'POST',
            'parents' => $parents,
        ])
    </div>
@endsection