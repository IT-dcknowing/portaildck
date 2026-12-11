{{-- Pagination simple du back-office (contenus et médias). --}}
@if($pages->hasPages())
<div class="a-pagination">
  <nav aria-label="Pagination">
    @if($pages->onFirstPage())
      <span class="a-btn a-btn-petit" aria-disabled="true">Précédent</span>
    @else
      <a class="a-btn a-btn-petit" href="{{ $pages->previousPageUrl() }}" rel="prev">Précédent</a>
    @endif
    <span class="a-muted">Page {{ $pages->currentPage() }} sur {{ $pages->lastPage() }} · {{ $pages->total() }} élément{{ $pages->total() > 1 ? 's' : '' }}</span>
    @if($pages->hasMorePages())
      <a class="a-btn a-btn-petit" href="{{ $pages->nextPageUrl() }}" rel="next">Suivant</a>
    @else
      <span class="a-btn a-btn-petit" aria-disabled="true">Suivant</span>
    @endif
  </nav>
</div>
@endif
