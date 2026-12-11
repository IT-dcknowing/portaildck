@extends('admin.layout')
@section('title', $libelles[1])
@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-contenus.css') }}?v={{ @filemtime(public_path('css/admin-contenus.css')) }}">
@endpush
@section('content')
  <div class="a-top">
    <div>
      <h1>{{ $libelles[1] }}</h1>
      <p>{{ $type === 'article' ? 'Articles du centre de ressources (/ressources), rédigés en HTML.' : 'Actualités du cabinet (/actualites) : événements, formations, partenariats, annonces.' }}</p>
    </div>
    <div class="a-actions">
      <a class="a-btn a-btn-primaire" href="{{ route($routes.'.create') }}">{{ $libelles[3] }}</a>
    </div>
  </div>

  <form method="GET" action="{{ route($routes.'.index') }}" class="a-filtres" role="search">
    <div class="a-champ">
      <label for="q">Rechercher</label>
      <input class="a-input" type="search" id="q" name="q" value="{{ $q }}" placeholder="Titre ou slug">
    </div>
    <div class="a-champ">
      <label for="etat">Statut</label>
      <select class="a-select" id="etat" name="etat">
        <option value="">Tous</option>
        @foreach(['brouillon' => 'Brouillon', 'programme' => 'Programmé', 'publie' => 'Publié', 'archive' => 'Archivé'] as $val => $lib)
          <option value="{{ $val }}" @selected($etat === $val)>{{ $lib }}</option>
        @endforeach
      </select>
    </div>
    <button type="submit" class="a-btn a-btn-noir">Filtrer</button>
    @if($q !== '' || $etat !== '')
      <a class="a-btn" href="{{ route($routes.'.index') }}">Effacer</a>
    @endif
  </form>

  @if($publications->isEmpty())
    <div class="a-carte a-vide">
      @if($q !== '' || $etat !== '')
        Aucun résultat pour ces critères.
      @else
        Aucun contenu pour le moment. <a href="{{ route($routes.'.create') }}">Créer {{ $libelles[2] }}</a>.
      @endif
    </div>
  @else
    <div class="a-table-wrap">
      <table class="a-table">
        <thead>
          <tr><th>Titre</th><th>Statut</th><th>Publication</th><th>Dernière modification</th><th><span class="ac-sr">Actions</span></th></tr>
        </thead>
        <tbody>
          @foreach($publications as $p)
          <tr>
            <td>
              <a href="{{ route($routes.'.edit', $p->id) }}"><strong>{{ $p->titre }}</strong></a>
              <div class="a-muted ac-petit">{{ $p->chemin() }}</div>
            </td>
            <td><span class="{{ $p->classeBadge() }}">{{ $p->libelleEtat() }}</span></td>
            <td class="a-nowrap">{{ $p->publie_le ? $p->publie_le->format('d/m/Y H:i') : '·' }}</td>
            <td class="a-nowrap">{{ $p->updated_at?->format('d/m/Y H:i') }}<div class="a-muted ac-petit">{{ $p->modifiePar?->name }}</div></td>
            <td class="a-nowrap">
              <a class="a-btn a-btn-petit" href="{{ route($routes.'.edit', $p->id) }}">Modifier</a>
              @if($p->estVisible())
                <a class="a-btn a-btn-petit" href="{{ $p->urlPublique() }}" target="_blank" rel="noopener">Voir</a>
              @else
                <a class="a-btn a-btn-petit" href="{{ route($routes.'.apercu', $p->id) }}" target="_blank" rel="noopener">Aperçu</a>
              @endif
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @include('admin.publications.pagination', ['pages' => $publications])
  @endif
@endsection
