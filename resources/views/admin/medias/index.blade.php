@extends('admin.layout')
@section('title', 'Médias')
@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-contenus.css') }}?v={{ @filemtime(public_path('css/admin-contenus.css')) }}">
@endpush
@section('content')
  <div class="a-top">
    <div>
      <h1>Médias</h1>
      <p>Images réutilisables dans les articles et les actualités. Chaque import est converti en WebP (largeur limitée à {{ config('publications.medias.largeur_max') }} px, métadonnées supprimées).</p>
    </div>
  </div>

  <section class="a-carte ac-import">
    <h2>Importer des images</h2>
    <form method="POST" action="{{ route('admin.medias.store') }}" enctype="multipart/form-data" class="ac-import-form">
      @csrf
      <div class="a-champ">
        <label for="fichiers">Images (JPG, PNG, WebP, GIF ; {{ round(config('publications.medias.poids_max_ko') / 1024) }} Mo maximum chacune)</label>
        <input class="a-input" type="file" id="fichiers" name="fichiers[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required>
        @error('fichiers')<span class="a-erreur">{{ $message }}</span>@enderror
        @error('fichiers.*')<span class="a-erreur">{{ $message }}</span>@enderror
      </div>
      <div class="a-champ">
        <label for="alt-import">Texte alternatif (facultatif, modifiable ensuite)</label>
        <input class="a-input" type="text" id="alt-import" name="alt" maxlength="500" placeholder="Décrivez l'image en une phrase">
      </div>
      <button type="submit" class="a-btn a-btn-primaire">Importer</button>
    </form>
    <p class="ac-petit a-muted">Le SVG est refusé (il peut contenir du script). Une image utilisée par une page publiée ou programmée ne peut pas être supprimée.</p>
  </section>

  <form method="GET" action="{{ route('admin.medias.index') }}" class="a-filtres" role="search">
    <div class="a-champ">
      <label for="q">Rechercher</label>
      <input class="a-input" type="search" id="q" name="q" value="{{ $q }}" placeholder="Nom ou texte alternatif">
    </div>
    <button type="submit" class="a-btn a-btn-noir">Filtrer</button>
    @if($q !== '')<a class="a-btn" href="{{ route('admin.medias.index') }}">Effacer</a>@endif
  </form>

  @if($medias->isEmpty())
    <div class="a-carte a-vide">{{ $q !== '' ? 'Aucune image pour cette recherche.' : 'Aucune image pour le moment.' }}</div>
  @else
    <div class="ac-medias">
      @foreach($medias as $m)
        @php $u = $usages[$m->id] ?? collect(); @endphp
        <article class="ac-media" id="media-{{ $m->id }}">
          <a class="ac-media-vignette" href="{{ $m->urlAffichage() }}" target="_blank" rel="noopener" title="Ouvrir l'image">
            <img src="{{ $m->urlAffichage() }}" alt="{{ $m->alt }}" loading="lazy" width="{{ $m->largeur }}" height="{{ $m->hauteur }}">
          </a>
          <div class="ac-media-corps">
            <p class="ac-media-nom" title="{{ $m->nom_origine }}">{{ $m->nom_origine }}</p>
            <p class="a-muted ac-petit">{{ $m->largeur }}×{{ $m->hauteur }} px · {{ $m->poidsLisible() }} · {{ $m->created_at?->format('d/m/Y') }}</p>
            <div class="ac-url">
              <input class="a-input" type="text" readonly value="{{ $m->url }}" aria-label="URL de l'image" onfocus="this.select()">
              <button type="button" class="a-btn a-btn-petit" data-copier="{{ $m->url }}">Copier</button>
            </div>
            <form method="POST" action="{{ route('admin.medias.update', ['media' => $m->id, 'page' => $medias->currentPage(), 'q' => $q ?: null]) }}" class="ac-alt">
              @csrf @method('PUT')
              <label class="ac-petit" for="alt-{{ $m->id }}">Texte alternatif</label>
              <div class="ac-url">
                <input class="a-input" type="text" id="alt-{{ $m->id }}" name="alt" value="{{ $m->alt }}" maxlength="500">
                <button type="submit" class="a-btn a-btn-petit">OK</button>
              </div>
            </form>
            @if($u->isNotEmpty())
              <details class="ac-usages">
                <summary>Utilisée par {{ $u->count() }} publication{{ $u->count() > 1 ? 's' : '' }}</summary>
                <ul>
                  @foreach($u as $usage)
                    <li>
                      <a href="{{ route($usage['publication']->type === 'article' ? 'admin.articles.edit' : 'admin.actualites.edit', $usage['publication']->id) }}">{{ $usage['publication']->titre }}</a>
                      <span class="a-muted">({{ $usage['usage'] }}, {{ mb_strtolower($usage['publication']->libelleEtat()) }})</span>
                    </li>
                  @endforeach
                </ul>
              </details>
            @endif
            <form method="POST" action="{{ route('admin.medias.destroy', ['media' => $m->id, 'page' => $medias->currentPage(), 'q' => $q ?: null]) }}"
                  onsubmit="return confirm('Supprimer définitivement cette image ?')">
              @csrf @method('DELETE')
              <button type="submit" class="a-btn a-btn-petit a-btn-danger" @if($u->where('bloquant', true)->isNotEmpty()) title="Utilisée par une page publiée ou programmée" @endif>Supprimer</button>
            </form>
          </div>
        </article>
      @endforeach
    </div>
    @include('admin.publications.pagination', ['pages' => $medias])
  @endif
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-copier]').forEach(function (b) {
  b.addEventListener('click', function () {
    var texte = b.dataset.copier, fin = function () { b.textContent = 'Copié'; setTimeout(function () { b.textContent = 'Copier'; }, 1500); };
    if (navigator.clipboard) { navigator.clipboard.writeText(texte).then(fin, function () {}); }
    else { var i = b.previousElementSibling; i.select(); document.execCommand('copy'); fin(); }
  });
});
</script>
@endpush
