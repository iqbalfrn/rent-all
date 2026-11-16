@extends('layouts.admin.app')

@section('title', 'Edit region — RENT-ALL')

@section('content')
    <div class="space-y-8">
        <header>
            <h1 class="text-heading-2 text-primary-text">Edit region</h1>
            <p class="mt-1 text-body text-secondary-text">{{ $region->name }}</p>
        </header>

        <a href="{{ route('admin.regions.show', $region) }}" class="inline-block text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
            &larr; Back to region
        </a>

        @include('admin.regions._form', [
            'region' => $region,
            'action' => route('admin.regions.update', $region),
            'method' => 'PATCH',
            'parents' => $parents,
        ])
    </div>
@endsection