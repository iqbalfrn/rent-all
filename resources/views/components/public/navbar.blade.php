<header class="sticky top-0 z-40 border-b border-border bg-surface">
    <nav x-data="disclosure" x-on:keydown.escape.window="if (open) { close(); $refs.trigger.focus() }" class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-label="Primary navigation">
        <div class="flex min-h-16 items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="shrink-0 rounded-sm text-heading-3 font-bold text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-700" aria-label="RENT-ALL home">
                RENT-ALL
            </a>

            <div class="hidden items-center gap-6 md:flex">
                <a href="{{ url('/') }}" class="rounded-sm text-body-small font-medium text-secondary-text hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-700" @if (request()->is('/')) aria-current="page" @endif>Home</a>
                <a href="{{ url('/equipment') }}" class="rounded-sm text-body-small font-medium text-secondary-text hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-700" @if (request()->is('equipment') || request()->is('equipment/*')) aria-current="page" @endif>Equipment Catalog</a>
                <a href="{{ url('/login') }}" class="rounded-sm px-2 py-2 text-body-small font-semibold text-primary-text hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-700">Login</a>
                <a href="{{ url('/register') }}" class="inline-flex min-h-10 items-center justify-center rounded-md bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">Register</a>
            </div>

            <x-ui.button
                x-ref="trigger"
                x-on:click="toggle()"
                x-bind:aria-expanded="open.toString()"
                aria-controls="primary-mobile-navigation"
                aria-label="Toggle navigation"
                variant="secondary"
                class="md:hidden"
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
        </div>

        <div
            id="primary-mobile-navigation"
            x-cloak
            x-show="open"
            class="flex flex-col gap-1 border-t border-border py-3 md:hidden"
        >
            <a href="{{ url('/') }}" x-on:click="close()" class="rounded-md px-3 py-2 text-body-small font-medium text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-brand-700" @if (request()->is('/')) aria-current="page" @endif>Home</a>
            <a href="{{ url('/equipment') }}" x-on:click="close()" class="rounded-md px-3 py-2 text-body-small font-medium text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-brand-700" @if (request()->is('equipment') || request()->is('equipment/*')) aria-current="page" @endif>Equipment Catalog</a>
            <a href="{{ url('/login') }}" x-on:click="close()" class="rounded-md px-3 py-2 text-body-small font-medium text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-brand-700">Login</a>
            <a href="{{ url('/register') }}" x-on:click="close()" class="rounded-md px-3 py-2 text-body-small font-semibold text-brand-800 hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-brand-700">Register</a>
        </div>
    </nav>
</header>