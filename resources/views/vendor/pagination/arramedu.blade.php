@if ($paginator->hasPages())
    <nav class="mt-10 flex flex-wrap items-center justify-center gap-2" role="navigation" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="btn rounded-xl border border-line bg-white px-4 py-2.5 text-muted opacity-50" aria-disabled="true">← Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn rounded-xl border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary">← Previous</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-2 text-muted" aria-hidden="true">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="btn rounded-xl bg-primary px-4 py-2.5 text-white" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="btn rounded-xl border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn rounded-xl border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary">Next →</a>
        @else
            <span class="btn rounded-xl border border-line bg-white px-4 py-2.5 text-muted opacity-50" aria-disabled="true">Next →</span>
        @endif
    </nav>
@endif
