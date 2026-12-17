@extends('admin.layout')
@section('title', "Création d'entreprise")
@push('head')
  <link rel="stylesheet" href="{{ asset('css/admin-demandes.css') }}?v={{ @filemtime(public_path('css/admin-demandes.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/admin-creations.css') }}?v={{ @filemtime(public_path('css/admin-creations.css')) }}">
@endpush
@section('content')
  @php($tz = 'Africa/Abidjan')
  <div class="a-top">
    <div>
      <h1>Dossiers de création</h1>
      <p>Parcours « Création d'entreprise » : devis, paiements, pièces, dépôt au CEPICI et documents finaux.</p>
    </div>
  </div>

  <nav class="ac-compteurs" aria-label="Dossiers par statut">
    <a href="{{ route('admin.creations.index', array_filter(['conseiller' => $filtres['conseiller'], 'q' => $filtres['q']])) }}" @if(! $filtres['statut']) aria-current="true" @endif>Tous <b>{{ $compteurs->sum() }}</b></a>
    @foreach($statuts as $cle => $libelle)
      @php($n = (int) ($compteurs[$cle] ?? 0))
      <a class="{{ $n ? '' : 'ac-zero' }}" href="{{ route('admin.creations.index', array_filter(['statut' => $cle, 'conseiller' => $filtres['conseiller'], 'q' => $filtres['q']])) }}" @if($filtres['statut'] === $cle) aria-current="true" @endif>{{ $libelle }} <b>{{ $n }}</b></a>
    @endforeach
  </nav>

  <form method="GET" action="{{ route('admin.creations.index') }}" class="a-filtres ad-filtres" role="search">
    <div class="a-champ ad-champ-large">
      <label for="f-q">Recherche</label>
      <input class="a-input" type="search" id="f-q" name="q" value="{{ $filtres['q'] }}" placeholder="Référence, nom, e-mail, dénomination">
    </div>
    <div class="a-champ">
      <label for="f-statut">Statut</label>
      <select class="a-select" id="f-statut" name="statut">
        <option value="">Tous</option>
        @foreach($statuts as $cle => $libelle)
          <option value="{{ $cle }}" @selected($filtres['statut'] === $cle)>{{ $libelle }}</option>
        @endforeach
      </select>
    </div>
    <div class="a-champ">
      <label for="f-conseiller">Conseiller</label>
      <select class="a-select" id="f-conseiller" name="conseiller">
        <option value="">Tous</option>
        <option value="aucun" @selected($filtres['conseiller'] === 'aucun')>Sans conseiller</option>
        @foreach($conseillers as $c)
          <option value="{{ $c->id }}" @selected($filtres['conseiller'] === (string) $c->id)>{{ $c->name ?: $c->email }}</option>
        @endforeach
      </select>
    </div>
    @if($filtres['attente'])<input type="hidden" name="attente" value="{{ $filtres['attente'] }}">@endif
    <div class="a-actions">
      <button type="submit" class="a-btn a-btn-primaire">Filtrer</button>
      @if(collect($filtres)->filter(fn ($v) => filled($v))->isNotEmpty())
        <a class="a-btn" href="{{ route('admin.creations.index') }}">Effacer</a>
      @endif
    </div>
  </form>

  <p class="ad-resume">{{ $dossiers->total() }} dossier(s) trouvé(s).
    @if($filtres['attente'] === 'pieces') Filtre : pièces reçues à vérifier. @elseif($filtres['attente'] === 'en_cours') Filtre : dossiers en cours. @endif</p>

  @if($dossiers->isEmpty())
    <div class="a-carte a-vide">Aucun dossier ne correspond à ces critères.</div>
  @else
    <div class="a-table-wrap">
      <table class="a-table ad-table ac-table">
        <thead>
          <tr>
            <th scope="col">Référence</th>
            <th scope="col">Client</th>
            <th scope="col">Forme</th>
            <th scope="col">Conseiller</th>
            <th scope="col">Statut</th>
            <th scope="col">Dernière activité</th>
            <th scope="col">Pièces</th>
            <th scope="col">Paiement</th>
          </tr>
        </thead>
        <tbody>
          @foreach($dossiers as $d)
            <tr>
              <td class="ad-ref" data-label="Référence"><a href="{{ route('admin.creations.show', $d) }}">{{ $d->reference }}</a></td>
              <td data-label="Client">{{ $d->client_nom }}
                @if($d->denomination)<span class="ad-coord">{{ $d->denomination }}</span>@endif
                <span class="ad-coord">{{ $d->client_email }}</span></td>
              <td data-label="Forme">{{ preg_replace('/ \(.*\)$/', '', $d->libelleForme()) }}</td>
              <td data-label="Conseiller">{{ $d->conseiller ? ($d->conseiller->name ?: $d->conseiller->email) : '' }}@unless($d->conseiller)<span class="a-badge a-badge-jaune">Sans conseiller</span>@endunless</td>
              <td data-label="Statut">@include('admin.creations._statut', ['statut' => $d->statut])</td>
              @php($act = \Illuminate\Support\Carbon::parse($d->derniere_activite ?? $d->updated_at)->timezone($tz))
              <td class="a-nowrap" data-label="Dernière activité">{{ $act->format('d/m/Y') }} <span class="ac-heure">{{ $act->format('H:i') }}</span></td>
              <td data-label="Pièces">{{ $d->pieces_validees }}/{{ $d->pieces_client }} validées
                @if($d->pieces_recues)<span class="a-badge a-badge-jaune">{{ $d->pieces_recues }} à vérifier</span>@endif</td>
              <td data-label="Paiement">
                @if($d->paiements_a_verifier)<span class="a-badge a-badge-jaune">À vérifier</span>
                @elseif($d->paiements_valides)<span class="a-badge a-badge-vert">Validé</span>
                @elseif($d->devis_montant)<span class="a-muted">{{ \App\Services\CreationBackOffice::montant((int) $d->devis_montant) }}</span>
                @else<span class="a-muted">Pas de devis</span>@endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @include('admin.demandes._pagination', ['pages' => $dossiers])
  @endif
@endsection
