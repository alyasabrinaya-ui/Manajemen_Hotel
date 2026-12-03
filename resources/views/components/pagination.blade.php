@if ($paginator->hasPages())
    <nav class="pager" aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <button class="button button-small button-outline" disabled>Sebelumnya</button>
        @else
            <a class="button button-small button-outline" rel="prev" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
        @endif
        <span>{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="button button-small button-outline" rel="next" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
        @else
            <button class="button button-small button-outline" disabled>Berikutnya</button>
        @endif
    </nav>
@endif
