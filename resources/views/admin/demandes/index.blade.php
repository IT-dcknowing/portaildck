@extends('admin.layout')
@section('title', 'Demandes')
@push('head')
  <link rel="stylesheet" href="{{ asset('css/admin-demandes.css') }}?v={{ @filemtime(public_path('css/admin-demandes.css')) }}">
@endpush
@section('content')
  @php($tz = \App\Models\Demande::TZ)
  <div class="a-top">
    <div>
      <h1>Demandes</h1>
      <p>Soumissions des formulaires du site, conservées telles qu'envoyées. {{ $nonLues }} non lue(s).</p>
    </div>
    <div class="a-actions">
      <a class="a-btn a-btn-noir" href="{{ route('admin.demandes.export', array_filter($filtres, fn ($v) => filled($v))) }}">Exporter en CSV</a>
    </div>
  </div>

  <form method="GET" action="{{ route('admin.demandes.index') }}" class="a-filtres ad-filtres" role="search">
    <div class="a-champ ad-champ-large">
      <label for="f-q">Recherche</label>
      <input class="a-input" type="search" id="f-q" name="q" value="{{ $filtres['q'] }}" placeholder="Nom, entreprise, e-mail, référence, réponse…">
    </div>
    <div class="a-champ">
      <label for="f-du">Du</label>
      <input class="a-input" type="date" id="f-du" name="du" value="{{ $filtres['du'] }}">
    </div>
    <div class="a-champ">
      <label for="f-au">Au</label>
      <input class="a-input" type="date" id="f-au" name="au" value="{{ $filtres['au'] }}">
    </div>
    <div class="a-champ">
      <label for="f-type">Formulaire</label>
      <select class="a-select" id="f-type" name="type">
        <option value="">Tous</option>
        @foreach($types as $cle => $libelle)
          <option value="{{ $cle }}" @selected($filtres['type'] === $cle)>{{ $libelle }}</option>
        @endforeach
      </select>
    </div>
    <div class="a-champ">
      <label for="f-offre">Offre ou prestation</label>
      <select class="a-select" id="f-offre" name="offre">
        <option value="">Toutes</option>
        @foreach($offres as $cle => $libelle)
          <option value="{{ $cle }}" @selected($filtres['offre'] === (string) $cle)>{{ $libelle }}</option>
        @endforeach
      </select>
    </div>
    <div class="a-champ">
      <label for="f-etat">État</label>
      <select class="a-select" id="f-etat" name="etat">
        <option value="">Toutes</option>
        <option value="non_lu" @selected($filtres['etat'] === 'non_lu')>Non lues</option>
        <option value="lu" @selected($filtres['etat'] === 'lu')>Lues</option>
      </select>
    </div>
    <div class="a-actions">
      <button type="submit" class="a-btn a-btn-primaire">Filtrer</button>
      @if(collect($filtres)->filter(fn ($v) => filled($v))->isNotEmpty())
        <a class="a-btn" href="{{ route('admin.demandes.index') }}">Effacer</a>
      @endif
    </div>
  </form>

  <p class="ad-resume">{{ $demandes->total() }} demande(s) trouvée(s).</p>

  @if($demandes->isEmpty())
    <div class="a-carte a-vide">Aucune demande ne correspond à ces critères.</div>
  @else
    <div class="a-table-wrap">
      <table class="a-table ad-table">
        <thead>
          <tr>
            <th scope="col">Identifiant</th>
            <th scope="col">Nom</th>
            <th scope="col">Entreprise</th>
            <th scope="col">Coordonnées</th>
            <th scope="col">Offre ou prestation</th>
            <th scope="col">Reçue le</th>
            <th scope="col">État</th>
          </tr>
        </thead>
        <tbody>
          @foreach($demandes as $d)
            <tr class="{{ $d->estLue() ? '' : 'a-non-lu' }}">
              <td class="ad-ref" data-label="Identifiant"><a href="{{ route('admin.demandes.show', ['demande' => $d, 'retour' => request()->fullUrl()]) }}">{{ $d->reference }}</a></td>
              <td data-label="Nom">{{ $d->nom ?: '·' }}</td>
              <td data-label="Entreprise">{{ $d->entreprise ?: '·' }}</td>
              <td data-label="Coordonnées">
                @if($d->email)<span class="ad-coord">{{ $d->email }}</span>@endif
                @if($d->telephone)<span class="ad-coord">{{ $d->telephone }}</span>@endif
              </td>
              <td data-label="Offre">{{ $d->offre_libelle ?: $d->libelleType() }}
                @if($d->offre_libelle && $d->offre_libelle !== $d->libelleType())<span class="ad-coord">{{ $d->libelleType() }}</span>@endif
              </td>
              <td class="a-nowrap" data-label="Reçue le">{{ $d->created_at?->timezone($tz)->format('d/m/Y H:i') }}</td>
              <td data-label="État">
                @if($d->estLue())
                  <span class="a-badge">Lue</span>
                @else
                  <span class="a-badge a-badge-jaune">Non lue</span>
                @endif
                @if($d->source === 'import')<span class="a-badge" title="Reprise d'une ancienne table">Import</span>@endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @include('admin.demandes._pagination', ['pages' => $demandes])
  @endif
@endsection
