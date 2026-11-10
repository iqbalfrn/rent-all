@props(['paginator'])

@if ($paginator->hasPages())
    @php
        $paginator->appends(request()->query());
        $hasPageNumbers = method_exists($paginator, 'lastPage');
        $elements = $hasPageNumbers ? $paginator->linkCollection()->slice(1, -1)->all() : [];
    @endphp

    <nav class="flex flex-col gap-3 border-t border-border pt-4 sm:flex-row sm:items-center sm:justify-between" aria-label="Pagination">
        @if (method_exists($paginator, 'total'))
            <p class="text-body-small text-secondary-text">
                Showing {{ $paginator->firstItem() ?? 0 }} to {{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }} results
            </p>
        @endif

        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="rounded-md border border-border px-3 py-2 text-body-small text-muted-text" aria-disabled="true">Previous</span>
            @else
                <a class="rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text hover:bg-background" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text hover:bg-background" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="rounded-md border border-border px-3 py-2 text-body-small text-muted-text" aria-disabled="true">Next</span>
            @endif
        </div>

        @if ($hasPageNumbers)
            <div class="hidden items-center gap-1 sm:flex">
                @foreach ($elements as $element)
                    @if ($element['page'] === null)
                        <span class="px-2 py-2 text-body-small text-muted-text" aria-hidden="true">{{ $element['label'] }}</span>
                    @elseif ($element['active'])
                        <span class="min-w-10 rounded-md bg-brand-700 px-3 py-2 text-center text-body-small font-semibold text-white" aria-current="page" aria-label="Page {{ $element['page'] }}">{{ $element['label'] }}</span>
                    @else
                        <a class="min-w-10 rounded-md px-3 py-2 text-center text-body-small text-primary-text hover:bg-background" href="{{ $element['url'] }}" aria-label="Go to page {{ $element['page'] }}">{{ $element['label'] }}</a>
                    @endif
                @endforeach
            </div>
        @endif
    </nav>
@endif