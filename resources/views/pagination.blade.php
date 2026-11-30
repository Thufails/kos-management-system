<nav class="pages" aria-label="Halaman">
  @if ($rows->previousPageUrl())
    <a href="{{ $rows->previousPageUrl() }}">Sebelumnya</a>
  @endif
  <span>Halaman {{ $rows->currentPage() }} dari {{ $rows->lastPage() }}</span>
  @if ($rows->nextPageUrl())
    <a href="{{ $rows->nextPageUrl() }}">Berikutnya</a>
  @endif
</nav>
