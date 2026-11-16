@extends('layouts.public')

@section('title', 'RENT-ALL')

@section('content')
    <div class="space-y-20 pb-12 sm:space-y-24 sm:pb-16">
        <section class="grid items-center gap-10 py-8 sm:py-12 lg:grid-cols-2 lg:gap-14" aria-labelledby="hero-title">
            <div class="max-w-2xl">
                <p class="mb-4 text-body-small font-semibold uppercase text-brand-800">Equipment rental, made straightforward</p>
                <h1 id="hero-title" class="max-w-xl text-4xl font-bold leading-tight text-primary-text sm:text-5xl lg:text-display">
                    The right equipment for your next project.
                </h1>
                <p class="mt-5 max-w-xl text-body-large text-secondary-text">
                    Discover equipment shared by local owners and find what you need for work at home, in the garden, or in the workshop.
                </p>

                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ url('/equipment') }}" class="inline-flex min-h-11 items-center justify-center rounded-md bg-brand-700 px-5 py-2.5 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                        Explore Equipment
                    </a>
                    <a href="{{ url('/register') }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-border bg-surface px-5 py-2.5 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                        Register Equipment
                    </a>
                </div>
            </div>

            <figure class="relative aspect-[4/3] overflow-hidden rounded-xl border border-border bg-brand-100">
                <img
                    src="https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&amp;fit=crop&amp;w=1200&amp;q=75"
                    srcset="https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&amp;fit=crop&amp;w=640&amp;q=70 640w, https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&amp;fit=crop&amp;w=960&amp;q=75 960w, https://images.unsplash.com/photo-1504148455328-c376907d081c?auto=format&amp;fit=crop&amp;w=1200&amp;q=75 1200w"
                    sizes="(min-width: 1024px) 50vw, 100vw"
                    width="1200"
                    height="900"
                    alt="Hand tools arranged on a workshop bench"
                    class="size-full object-cover"
                    fetchpriority="high"
                    decoding="async"
                >
                <figcaption class="absolute bottom-3 left-3 rounded-sm bg-surface/95 px-3 py-1.5 text-caption font-medium text-secondary-text">
                    Illustrative workspace image
                </figcaption>
            </figure>
        </section>

        <section aria-labelledby="search-title">
            <x-ui.card padding="false" class="border-brand-200">
                <form method="GET" action="{{ route('catalog.index') }}" class="grid gap-5 p-5 sm:p-6 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
                    <div>
                        <h2 id="search-title" class="text-heading-3 text-primary-text">What are you working on?</h2>
                        <p class="mt-1 text-body-small text-secondary-text">Search live equipment from local owners by tool, task, or area.</p>
                        <label for="equipment-search" class="sr-only">Search equipment</label>
                        <input
                            id="equipment-search"
                            name="search"
                            type="search"
                            placeholder="Search by tool or task"
                            class="mt-4 min-h-12 w-full rounded-md border border-border bg-background px-4 text-body text-primary-text placeholder:text-muted-text focus:border-brand-700 focus:outline-none"
                        >
                    </div>
                    <x-ui.button type="submit">
                        Search
                    </x-ui.button>
                </form>
            </x-ui.card>
        </section>

        <section aria-labelledby="categories-title">
            <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-body-small font-semibold uppercase text-brand-800">Start with a category</p>
                    <h2 id="categories-title" class="mt-1 text-heading-2 text-primary-text">Ideas for your next task</h2>
                </div>
                <a href="{{ route('catalog.index') }}" class="rounded-sm text-body-small font-semibold text-brand-800 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                    Browse all equipment
                </a>
            </div>

            @if ($rootCategories->isEmpty())
                <p class="text-body-small text-muted-text">Categories will appear here once they are available.</p>
            @else
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($rootCategories as $category)
                        <a href="{{ route('catalog.index', ['category' => $category->id]) }}" class="block rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                            <x-ui.card padding="false" class="min-h-36 transition-colors duration-150 hover:border-brand-200">
                                <div class="flex h-full flex-col justify-between gap-3 p-5">
                                    <span class="text-caption font-semibold uppercase text-brand-800">Category</span>
                                    <div>
                                        <h3 class="text-heading-3 text-primary-text">{{ $category->name }}</h3>
                                        <p class="mt-1 line-clamp-2 text-body-small text-secondary-text">{{ $category->description }}</p>
                                    </div>
                                </div>
                            </x-ui.card>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <section aria-labelledby="featured-title">
            <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-body-small font-semibold uppercase text-brand-800">Fresh from local owners</p>
                    <h2 id="featured-title" class="mt-1 text-heading-2 text-primary-text">Recently added equipment</h2>
                </div>
                <a href="{{ route('catalog.index') }}" class="rounded-sm text-body-small font-semibold text-brand-800 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                    Browse all equipment
                </a>
            </div>

            @if ($featuredListings->isEmpty())
                <p class="text-body-small text-muted-text">No equipment has been published yet. Check back soon.</p>
            @else
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featuredListings as $listing)
                        @include('catalog._card', ['listing' => $listing])
                    @endforeach
                </div>
            @endif
        </section>

        <section aria-labelledby="steps-title">
            <div class="max-w-2xl">
                <p class="text-body-small font-semibold uppercase text-brand-800">A simple starting point</p>
                <h2 id="steps-title" class="mt-1 text-heading-2 text-primary-text">How equipment rental works</h2>
            </div>

            <ol class="mt-7 grid gap-6 border-t border-border pt-6 sm:grid-cols-3">
                <li>
                    <span class="text-caption font-semibold text-brand-800">01</span>
                    <h3 class="mt-2 text-heading-3 text-primary-text">Find what you need</h3>
                    <p class="mt-2 text-body-small text-secondary-text">Explore equipment shared by owners in your area.</p>
                </li>
                <li>
                    <span class="text-caption font-semibold text-brand-800">02</span>
                    <h3 class="mt-2 text-heading-3 text-primary-text">Connect with an owner</h3>
                    <p class="mt-2 text-body-small text-secondary-text">Discuss the equipment and arrange details directly.</p>
                </li>
                <li>
                    <span class="text-caption font-semibold text-brand-800">03</span>
                    <h3 class="mt-2 text-heading-3 text-primary-text">Get to your project</h3>
                    <p class="mt-2 text-body-small text-secondary-text">Use the equipment for the task you have in mind.</p>
                </li>
            </ol>
        </section>

        <section class="flex flex-col gap-6 rounded-xl bg-brand-700 px-6 py-8 text-white sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:py-10" aria-labelledby="owner-cta-title">
            <div class="max-w-2xl">
                <p class="text-body-small font-semibold uppercase text-brand-100">For equipment owners</p>
                <h2 id="owner-cta-title" class="mt-2 text-heading-2 text-white">Give your equipment another useful day.</h2>
                <p class="mt-2 text-body text-brand-50">Join RENT-ALL and help people find equipment for the projects ahead.</p>
            </div>
            <a href="{{ url('/register') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-md bg-surface px-5 py-2.5 text-body-small font-semibold text-brand-800 hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                Register Equipment
            </a>
        </section>
    </div>
@endsection