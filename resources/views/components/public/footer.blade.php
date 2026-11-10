<footer class="border-t border-border bg-surface">
    <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-8 sm:px-6 md:flex-row md:items-end md:justify-between lg:px-8">
        <div class="max-w-md">
            <a href="{{ url('/') }}" class="rounded-sm text-body font-bold text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-700">RENT-ALL</a>
            <p class="mt-2 text-body-small text-secondary-text">A platform that brings equipment owners and renters together.</p>
        </div>

        <nav class="flex flex-wrap gap-x-5 gap-y-2 text-body-small" aria-label="Footer navigation">
            <a href="{{ url('/') }}" class="rounded-sm text-secondary-text hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">Home</a>
            <a href="{{ url('/equipment') }}" class="rounded-sm text-secondary-text hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">Equipment Catalog</a>
            <a href="{{ url('/login') }}" class="rounded-sm text-secondary-text hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">Login</a>
            <a href="{{ url('/register') }}" class="rounded-sm text-secondary-text hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">Register</a>
        </nav>

        <p class="text-caption text-muted-text">&copy; {{ now()->year }} RENT-ALL</p>
    </div>
</footer>