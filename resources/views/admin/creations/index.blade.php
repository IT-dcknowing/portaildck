@extends('admin.layout')
@section('title', 'Demandes de formalisation')
@push('head')
  <link rel="stylesheet" href="{{ asset('css/admin-demandes.css') }}?v={{ @filemtime(public_path('css/admin-demandes.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/admin-creations.css') }}?v={{ @filemtime(public_path('css/admin-creations.css')) }}">
@endpush
@section('content')
  @php
    $tz = 'Africa/Abidjan';
    $vues = ['non_lues' => 'Réponses non lues', 'a_examiner' => 'Réponses à examiner', 'echecs' => "Échecs d'envoi", 'en_cours' => 'Dossiers en cours'];
    $garder = fn (array $plus) => array_filter(array_merge(['conseiller' => $filtres['conseiller'], 'q' => $filtres['q'], 'vue' => $filtres['vue']], $plus));
  @endphp
  <div class="a-top">
    <div>
      <h1>Demandes de formalisation</h1>
      <p>Assistance à la formalisation : e-mail de confirmation automatique, réponses et documents du prospect, préparation de l'offre.</p>
    </div>
    <div class="a-actions">
      <a class="a-btn" href="{{ route('admin.creations.emails') }}">E-mails non rattachés @if($nonRattaches)<span class="a-badge a-badge-jaune">{{ $nonRattaches }}</span>@endif</a>
    </div>
  </div>

  <nav class="ac-compteurs" aria-label="Dossiers par statut">
    <a href="{{ route('admin.creations.index', $garder(['statut' => null])) }}" @if(! $filtres['statut']) aria-current="true" @endif>Tous <b>{{ $compteurs->sum() }}</b></a>
    @foreach($statuts as $cle => $libelle)
      @php($n = (int) ($compteurs[$cle] ?? 0))
      <a class="{{ $n ? '' : 'ac-zero' }}" href="{{ route('admin.creations.index', $garder(['statut' => $cle])) }}" @if($filtres['statut'] === $cle) aria-current="true" @endif>{{ $libelle }} <b>{{ $n }}</b></a>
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
    <div class="a-champ">
      <label for="f-vue">Affichage</label>
      <select class="a-select" id="f-vue" name="vue">
        <option value="">Tous les dossiers</option>
        @foreach($vues as $cle => $libelle)
          <option value="{{ $cle }}" @selected($filtres['vue'] === $cle)>{{ $libelle }}</option>
        @endforeach
      </select>
    </div>
    <div class="a-actions">
      <button type="submit" class="a-btn a-btn-primaire">Filtrer</button>
      @if(collect($filtres)->filter(fn ($v) => filled($v))->isNotEmpty())
        <a class="a-btn" href="{{ route('admin.creations.index') }}">Effacer</a>
      @endif
    </div>
  </form>

  <p class="ad-resume">{{ $dossiers->total() }} dossier(s) trouvé(s).@if($filtres['vue'] && isset($vues[$filtres['vue']])) Filtre : {{ \Illuminate\Support\Str::lower($vues[$filtres['vue']]) }}.@endif</p>

  @if($dossiers->isEmpty())
    <div class="a-carte a-vide">Aucun dossier ne correspond à ces critères.</div>
  @else
    <div class="a-table-wrap">
      <table class="a-table ad-table ac-table">
        <thead>
          <tr>
            <th scope="col">Référence</th>
            <th scope="col">Prospect</th>
            <th scope="col">Forme</th>
            <th scope="col">Conseiller</th>
            <th scope="col">Statut</th>
            <th scope="col">E-mail de confirmation</th>
            <th scope="col">Dernière réponse</th>
          </tr>
        </thead>
        <tbody>
          @foreach($dossiers as $d)
            <tr class="{{ $d->non_lues ? 'ac-non-lu' : '' }}">
              <td class="ad-ref" data-label="Référence"><a href="{{ route('admin.creations.show', $d) }}">{{ $d->reference }}</a>
                <span class="ad-coord">{{ $d->created_at->timezone($tz)->format('d/m/Y H:i') }}</span></td>
              <td data-label="Prospect">{{ $d->client_nom }}
                @if($d->denomination)<span class="ad-coord">{{ $d->denomination }}</span>@endif
                <span class="ad-coord">{{ $d->client_email }}</span></td>
              <td data-label="Forme">{{ preg_replace('/ \(.*\)$/', '', $d->libelleForme()) }}</td>
              <td data-label="Conseiller">@if($d->conseiller){{ $d->conseiller->name ?: $d->conseiller->email }}@else<span class="a-badge a-badge-jaune">Sans conseiller</span>@endif</td>
              <td data-label="Statut">@include('admin.creations._statut', ['statut' => $d->statut])</td>
              <td data-label="E-mail de confirmation">
                @if($d->confirmation_envoyee_le)
                  <span class="a-badge a-badge-vert">Envoyé</span> <span class="ac-heure">{{ $d->confirmation_envoyee_le->timezone($tz)->format('d/m/Y H:i') }}</span>
                @elseif($d->confirmationEnEchec())
                  <span class="a-badge a-badge-rouge">Échec ({{ $d->confirmation_tentatives }} essais)</span>
                @elseif($d->confirmation_tentatives)
                  <span class="a-badge a-badge-jaune">Nouvel essai prévu</span> <span class="ac-heure">{{ $d->confirmation_prevue_le?->timezone($tz)->format('H:i') }}</span>
                @elseif($d->estTermine())
                  <span class="a-muted">Non envoyé</span>
                @else
                  <span class="a-muted">Prévu à {{ $d->confirmation_prevue_le?->timezone($tz)->format('H:i') }}</span>
                @endif
              </td>
              <td data-label="Dernière réponse">
                @if($d->derniere_reponse_le){{ $d->derniere_reponse_le->timezone($tz)->format('d/m/Y') }} <span class="ac-heure">{{ $d->derniere_reponse_le->timezone($tz)->format('H:i') }}</span>@else<span class="a-muted">Aucune</span>@endif
                @if($d->non_lues)<span class="a-badge a-badge-jaune">{{ $d->non_lues }} non lue(s)</span>@endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @include('admin.demandes._pagination', ['pages' => $dossiers])
  @endif
@endsection
