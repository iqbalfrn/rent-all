@extends('layouts.admin.app')

@section('title', 'New category — RENT-ALL')

@section('content')
    <div class="space-y-8">
        <header>
            <h1 class="text-heading-2 text-primary-text">New category</h1>
            <p class="mt-1 text-body text-secondary-text">Add a root category or a subcategory under an existing root.</p>
        </header>

        <a href="{{ route('admin.categories.index') }}" class="inline-block text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
            &larr; Back to categories
        </a>

        @include('admin.categories._form', [
            'category' => null,
            'action' => route('admin.categories.store'),
            'method' => 'POST',
            'parents' => $parents,
        ])
    </div>
@endsection