{{-- Pagination sobre (précédent / suivant), partagée par les listes Demandes et Journal. --}}
@if($pages->hasPages())
  <nav class="ad-pagination" aria-label="Pagination">
    @if($pages->onFirstPage())
      <span class="a-btn a-btn-petit" aria-disabled="true">Précédent</span>
    @else
      <a class="a-btn a-btn-petit" href="{{ $pages->previousPageUrl() }}" rel="prev">Précédent</a>
    @endif
    <span class="ad-page-info">Page {{ $pages->currentPage() }} sur {{ $pages->lastPage() }}</span>
    @if($pages->hasMorePages())
      <a class="a-btn a-btn-petit" href="{{ $pages->nextPageUrl() }}" rel="next">Suivant</a>
    @else
      <span class="a-btn a-btn-petit" aria-disabled="true">Suivant</span>
    @endif
  </nav>
@endif
