@extends('layouts.admin.app')

@section('title', 'Edit category — RENT-ALL')

@section('content')
    <div class="space-y-8">
        <header>
            <h1 class="text-heading-2 text-primary-text">Edit category</h1>
            <p class="mt-1 text-body text-secondary-text">{{ $category->name }}</p>
        </header>

        <a href="{{ route('admin.categories.show', $category) }}" class="inline-block text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
            &larr; Back to category
        </a>

        @include('admin.categories._form', [
            'category' => $category,
            'action' => route('admin.categories.update', $category),
            'method' => 'PATCH',
            'parents' => $parents,
        ])
    </div>
@endsection