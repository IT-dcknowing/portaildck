@extends('admin.layout')
@section('title', 'Journal des activités')
@push('head')
  <link rel="stylesheet" href="{{ asset('css/admin-demandes.css') }}?v={{ @filemtime(public_path('css/admin-demandes.css')) }}">
@endpush
@section('content')
  @php($tz = \App\Models\Demande::TZ)
  <div class="a-top">
    <div>
      <h1>Journal des activités</h1>
      <p>Opérations d'administration, enregistrements des formulaires et erreurs techniques. Consultation seule : les entrées ne peuvent être ni modifiées ni supprimées.</p>
    </div>
  </div>

  <form method="GET" action="{{ route('admin.journal.index') }}" class="a-filtres ad-filtres" role="search">
    <div class="a-champ ad-champ-large">
      <label for="j-q">Recherche</label>
      <input class="a-input" type="search" id="j-q" name="q" value="{{ $filtres['q'] }}" placeholder="Administrateur, élément, message…">
    </div>
    <div class="a-champ">
      <label for="j-du">Du</label>
      <input class="a-input" type="date" id="j-du" name="du" value="{{ $filtres['du'] }}">
    </div>
    <div class="a-champ">
      <label for="j-au">Au</label>
      <input class="a-input" type="date" id="j-au" name="au" value="{{ $filtres['au'] }}">
    </div>
    <div class="a-champ">
      <label for="j-cat">Catégorie</label>
      <select class="a-select" id="j-cat" name="categorie">
        <option value="">Toutes</option>
        @foreach($categories as $cle => $libelle)
          <option value="{{ $cle }}" @selected($filtres['categorie'] === $cle)>{{ $libelle }}</option>
        @endforeach
      </select>
    </div>
    <div class="a-champ">
      <label for="j-action">Type d'événement</label>
      <select class="a-select" id="j-action" name="action">
        <option value="">Tous</option>
        @foreach($actions as $action)
          <option value="{{ $action }}" @selected($filtres['action'] === $action)>{{ \App\Support\JournalAffichage::action($action) }}</option>
        @endforeach
      </select>
    </div>
    <div class="a-champ">
      <label for="j-res">Résultat</label>
      <select class="a-select" id="j-res" name="resultat">
        <option value="">Tous</option>
        @foreach($resultats as $cle => $libelle)
          <option value="{{ $cle }}" @selected($filtres['resultat'] === $cle)>{{ $libelle }}</option>
        @endforeach
      </select>
    </div>
    <div class="a-actions">
      <button type="submit" class="a-btn a-btn-primaire">Filtrer</button>
      @if(collect($filtres)->filter(fn ($v) => filled($v))->isNotEmpty())
        <a class="a-btn" href="{{ route('admin.journal.index') }}">Effacer</a>
      @endif
    </div>
  </form>

  <p class="ad-resume">{{ $entrees->total() }} entrée(s).</p>

  @if($entrees->isEmpty())
    <div class="a-carte a-vide">Aucune entrée ne correspond à ces critères.</div>
  @else
    <div class="a-table-wrap">
      <table class="a-table ad-table">
        <thead>
          <tr>
            <th scope="col">Date et heure</th>
            <th scope="col">Catégorie</th>
            <th scope="col">Action</th>
            <th scope="col">Acteur</th>
            <th scope="col">Élément concerné</th>
            <th scope="col">Résultat</th>
            <th scope="col">Message</th>
          </tr>
        </thead>
        <tbody>
          @foreach($entrees as $e)
            <tr>
              <td class="a-nowrap" data-label="Date">{{ $e->created_at?->timezone($tz)->format('d/m/Y H:i:s') }}</td>
              <td data-label="Catégorie">{{ $categories[$e->categorie] ?? $e->categorie }}</td>
              <td data-label="Action">{{ \App\Support\JournalAffichage::action($e->action) }}<span class="ad-cle">{{ $e->action }}</span></td>
              <td data-label="Acteur">{{ $e->acteur ?: ($e->categorie === 'admin' ? 'Ligne de commande' : 'Système') }}@if($e->ip)<span class="ad-coord">{{ $e->ip }}</span>@endif</td>
              <td data-label="Élément">
                @if($e->cible_type === 'Demande' && $e->cible_id && Route::has('admin.demandes.show'))
                  <a href="{{ route('admin.demandes.show', $e->cible_id) }}">{{ $e->cible_libelle ?: $e->cible_id }}</a>
                @elseif($e->cible_type === 'demande' && $e->cible_id && Route::has('admin.demandes.index'))
                  <a href="{{ route('admin.demandes.index', ['q' => $e->cible_id]) }}">{{ $e->cible_libelle ?: $e->cible_id }}</a>
                @elseif($e->cible_libelle || $e->cible_id)
                  {{ $e->cible_libelle ?: $e->cible_id }}
                @else
                  <span class="a-muted">·</span>
                @endif
                @if($e->cible_type)<span class="ad-coord">{{ $e->cible_type }}</span>@endif
              </td>
              <td data-label="Résultat"><span class="a-badge {{ \App\Support\JournalAffichage::classeResultat($e->resultat) }}">{{ $resultats[$e->resultat] ?? $e->resultat }}</span></td>
              <td data-label="Message">
                {{ $e->message }}
                @if($e->details)
                  <details class="ad-details"><summary>Détails</summary><pre>{{ json_encode($e->details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></details>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @include('admin.demandes._pagination', ['pages' => $entrees])
  @endif
@endsection
