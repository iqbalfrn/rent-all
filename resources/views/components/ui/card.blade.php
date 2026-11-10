@props(['padding' => true])

<section {{ $attributes->class(['overflow-hidden rounded-lg border border-border bg-surface shadow-sm']) }}>
    @if (isset($header) && $header->isNotEmpty())
        <header class="border-b border-border px-5 py-4">
            {{ $header }}
        </header>
    @endif

    <div @class(['p-5' => $padding])>
        {{ $slot }}
    </div>

    @if (isset($footer) && $footer->isNotEmpty())
        <footer class="border-t border-border bg-background px-5 py-4">
            {{ $footer }}
        </footer>
    @endif
</section>