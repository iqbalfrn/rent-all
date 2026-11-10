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
                <div class="grid gap-5 p-5 sm:p-6 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
                    <div>
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 id="search-title" class="text-heading-3 text-primary-text">What are you working on?</h2>
                            <span class="rounded-full bg-brand-50 px-2.5 py-1 text-caption font-semibold text-brand-800">Search preview</span>
                        </div>
                        <p id="search-preview-note" class="mt-1 text-body-small text-secondary-text">This visual preview is not connected to live equipment yet.</p>
                        <label for="equipment-search-preview" class="sr-only">Search equipment</label>
                        <input
                            id="equipment-search-preview"
                            type="search"
                            placeholder="Search by tool or task"
                            readonly
                            aria-describedby="search-preview-note"
                            class="mt-4 min-h-12 w-full rounded-md border border-border bg-background px-4 text-body text-primary-text placeholder:text-muted-text"
                        >
                    </div>
                    <x-ui.button type="button" disabled aria-label="Search preview is not active">
                        Search
                    </x-ui.button>
                </div>
            </x-ui.card>
        </section>

        <section aria-labelledby="categories-title">
            <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-body-small font-semibold uppercase text-brand-800">Start with a category</p>
                    <h2 id="categories-title" class="mt-1 text-heading-2 text-primary-text">Ideas for your next task</h2>
                </div>
                <p class="text-body-small text-muted-text">Temporary category examples, not live catalog data.</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.card padding="false" class="min-h-36">
                    <div class="flex h-full flex-col justify-between p-5">
                        <span class="text-caption font-semibold uppercase text-brand-800">Example category</span>
                        <h3 class="text-heading-3 text-primary-text">Power tools</h3>
                    </div>
                </x-ui.card>
                <x-ui.card padding="false" class="min-h-36">
                    <div class="flex h-full flex-col justify-between p-5">
                        <span class="text-caption font-semibold uppercase text-brand-800">Example category</span>
                        <h3 class="text-heading-3 text-primary-text">Garden equipment</h3>
                    </div>
                </x-ui.card>
                <x-ui.card padding="false" class="min-h-36">
                    <div class="flex h-full flex-col justify-between p-5">
                        <span class="text-caption font-semibold uppercase text-brand-800">Example category</span>
                        <h3 class="text-heading-3 text-primary-text">Workshop tools</h3>
                    </div>
                </x-ui.card>
                <x-ui.card padding="false" class="min-h-36">
                    <div class="flex h-full flex-col justify-between p-5">
                        <span class="text-caption font-semibold uppercase text-brand-800">Example category</span>
                        <h3 class="text-heading-3 text-primary-text">Moving and access</h3>
                    </div>
                </x-ui.card>
            </div>
        </section>

        <section aria-labelledby="featured-title">
            <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-body-small font-semibold uppercase text-brand-800">A glimpse of what could be shared</p>
                    <h2 id="featured-title" class="mt-1 text-heading-2 text-primary-text">Illustrative equipment</h2>
                </div>
                <p class="text-body-small text-muted-text">Mock examples only. No live listings, owners, or availability are shown.</p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <x-ui.card padding="false" class="min-w-0">
                    <figure class="relative aspect-[4/3] overflow-hidden bg-background">
                        <img
                            src="https://images.unsplash.com/photo-1586864387967-d02ef85d93e8?auto=format&amp;fit=crop&amp;w=720&amp;q=70"
                            width="720"
                            height="540"
                            alt="Power drill and tools on a work surface"
                            class="size-full object-cover"
                            loading="lazy"
                            decoding="async"
                        >
                        <figcaption class="absolute left-3 top-3 rounded-full bg-surface/95 px-2.5 py-1 text-caption font-semibold text-secondary-text">Illustrative mock</figcaption>
                    </figure>
                    <div class="p-4">
                        <h3 class="text-body font-semibold text-primary-text">Cordless drill</h3>
                        <p class="mt-1 text-body-small text-secondary-text">A familiar tool for household projects.</p>
                    </div>
                </x-ui.card>

                <x-ui.card padding="false" class="min-w-0">
                    <figure class="relative aspect-[4/3] overflow-hidden bg-background">
                        <img
                            src="https://images.unsplash.com/photo-1504307651254-35680f356dfd?auto=format&amp;fit=crop&amp;w=720&amp;q=70"
                            width="720"
                            height="540"
                            alt="Construction tools and equipment at a work site"
                            class="size-full object-cover"
                            loading="lazy"
                            decoding="async"
                        >
                        <figcaption class="absolute left-3 top-3 rounded-full bg-surface/95 px-2.5 py-1 text-caption font-semibold text-secondary-text">Illustrative mock</figcaption>
                    </figure>
                    <div class="p-4">
                        <h3 class="text-body font-semibold text-primary-text">Work platform</h3>
                        <p class="mt-1 text-body-small text-secondary-text">An example for reaching a project safely.</p>
                    </div>
                </x-ui.card>

                <x-ui.card padding="false" class="min-w-0 sm:col-span-2 lg:col-span-1">
                    <figure class="relative aspect-[4/3] overflow-hidden bg-background">
                        <img
                            src="https://images.unsplash.com/photo-1530124566582-a618bc2615dc?auto=format&amp;fit=crop&amp;w=720&amp;q=70"
                            width="720"
                            height="540"
                            alt="Workshop equipment arranged for a home improvement project"
                            class="size-full object-cover"
                            loading="lazy"
                            decoding="async"
                        >
                        <figcaption class="absolute left-3 top-3 rounded-full bg-surface/95 px-2.5 py-1 text-caption font-semibold text-secondary-text">Illustrative mock</figcaption>
                    </figure>
                    <div class="p-4">
                        <h3 class="text-body font-semibold text-primary-text">Workshop set</h3>
                        <p class="mt-1 text-body-small text-secondary-text">A sample selection for hands-on work.</p>
                    </div>
                </x-ui.card>
            </div>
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