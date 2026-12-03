@if($items->hasPages())
<nav class="list-pagination" aria-label="Paginação">
    @if($items->onFirstPage())<span class="btn btn-outline-secondary disabled">← Anterior</span>@else<a class="btn btn-outline-primary" href="{{ $items->previousPageUrl() }}" rel="prev">← Anterior</a>@endif
    <span>Página {{ $items->currentPage() }} de {{ $items->lastPage() }}</span>
    @if($items->hasMorePages())<a class="btn btn-outline-primary" href="{{ $items->nextPageUrl() }}" rel="next">Próxima →</a>@else<span class="btn btn-outline-secondary disabled">Próxima →</span>@endif
</nav>
@endif
