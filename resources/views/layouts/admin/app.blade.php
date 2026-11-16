<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>@yield('title', 'Admin — RENT-ALL')</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="min-h-screen bg-background font-sans text-primary-text antialiased">
        <a href="#main-content" class="sr-only rounded-md bg-surface px-4 py-2 text-primary-text focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60]">
            Skip to content
        </a>

        <div x-data="disclosure" x-on:keydown.escape.window="if (open) { close(); $refs.trigger.focus() }">
            <div
                x-cloak
                x-show="open"
                x-on:click="close()"
                class="fixed inset-0 z-40 bg-primary-text/40 lg:hidden"
                aria-hidden="true"
            ></div>

            <aside
                id="admin-sidebar"
                x-bind:class="{ 'max-lg:flex': open }"
                class="fixed inset-y-0 left-0 z-50 hidden w-64 flex-col border-r border-border bg-surface lg:flex"
                aria-label="Admin navigation"
            >
                <div class="flex min-h-16 items-center border-b border-border px-5">
                    <a href="{{ route('admin.dashboard') }}" class="rounded-sm text-heading-3 font-bold text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-700">
                        RENT-ALL
                    </a>
                </div>

                <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Admin workspace">
                    <p class="px-3 text-caption font-semibold uppercase text-muted-text">Administration</p>
                    @php
                        $navLinks = [
                            ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'active' => request()->routeIs('admin.dashboard')],
                            ['route' => 'admin.users.index', 'label' => 'User Management', 'active' => request()->routeIs('admin.users.*')],
                            ['route' => 'admin.categories.index', 'label' => 'Category Management', 'active' => request()->routeIs('admin.categories.*')],
                            ['route' => 'admin.regions.index', 'label' => 'Region Management', 'active' => request()->routeIs('admin.regions.*')],
                            ['route' => 'admin.listings.index', 'label' => 'Listing Management', 'active' => request()->routeIs('admin.listings.*')],
                            ['route' => 'admin.rentals.index', 'label' => 'Rental Records', 'active' => request()->routeIs('admin.rentals.*')],
                        ];
                    @endphp
                    @foreach ($navLinks as $link)
                        <a
                            href="{{ route($link['route']) }}"
                            @class([
                                'mt-2 block rounded-md px-3 py-2 text-body-small font-semibold focus-visible:outline-2 focus-visible:outline-brand-700',
                                'bg-brand-50 text-brand-800' => $link['active'],
                                'text-secondary-text hover:bg-background' => ! $link['active'],
                            ])
                            @if ($link['active']) aria-current="page" @endif
                        >
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="border-t border-border px-5 py-4">
                    <p class="truncate text-body-small font-semibold text-primary-text">{{ auth()->user()->full_name ?? auth()->user()->name }}</p>
                    <p class="truncate text-caption text-muted-text">{{ auth()->user()->email }}</p>
                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <x-ui.button type="submit" variant="secondary" class="w-full">Log out</x-ui.button>
                    </form>
                </div>
            </aside>

            <div class="flex min-h-screen flex-col lg:pl-64">
                <header class="sticky top-0 z-30 flex min-h-16 items-center justify-between border-b border-border bg-surface px-4 lg:hidden">
                    <a href="{{ route('admin.dashboard') }}" class="rounded-sm text-heading-3 font-bold text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-700">
                        RENT-ALL
                    </a>

                    <x-ui.button
                        x-ref="trigger"
                        x-on:click="toggle()"
                        x-bind:aria-expanded="open.toString()"
                        aria-controls="admin-sidebar"
                        aria-label="Toggle navigation"
                        variant="secondary"
                    >
                        <x-slot:icon>
                            <span class="flex flex-col gap-1">
                                <span class="h-0.5 w-4 rounded-full bg-current"></span>
                                <span class="h-0.5 w-4 rounded-full bg-current"></span>
                                <span class="h-0.5 w-4 rounded-full bg-current"></span>
                            </span>
                        </x-slot:icon>
                        <span class="sr-only">Menu</span>
                    </x-ui.button>
                </header>

                <main id="main-content" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
                    @yield('content')
                </main>
            </div>
        </div>

        <x-ui.toast />
    </body>
</html>