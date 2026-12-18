@if($paginator->hasPages())
    <nav class="admin-actions admin-pagination" aria-label="Halaman hasil">
        @if($paginator->previousPageUrl())<a class="button button-outline" rel="prev" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>@endif
        <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if($paginator->nextPageUrl())<a class="button button-outline" rel="next" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>@endif
    </nav>
@endif
