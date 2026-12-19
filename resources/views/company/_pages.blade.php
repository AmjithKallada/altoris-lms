<nav class="pages" aria-label="Pagination">
  @if($items->previousPageUrl())<a class="secondary" href="{{ $items->previousPageUrl() }}">← Previous</a>@endif
  <span>Page {{ $items->currentPage() }} of {{ $items->lastPage() }} · {{ number_format($items->total()) }} records</span>
  @if($items->nextPageUrl())<a class="secondary" href="{{ $items->nextPageUrl() }}">Next →</a>@endif
</nav>
