@extends('admin.layout')
@section('title', 'Demande '.$demande->reference)
@push('head')
  <link rel="stylesheet" href="{{ asset('css/admin-demandes.css') }}?v={{ @filemtime(public_path('css/admin-demandes.css')) }}">
@endpush
@section('content')
  @php($tz = \App\Models\Demande::TZ)
  <div class="a-top">
    <div>
      <h1>{{ $demande->reference }}</h1>
      <p>{{ $demande->libelleType() }}@if($demande->offre_libelle && $demande->offre_libelle !== $demande->libelleType()) : {{ $demande->offre_libelle }}@endif</p>
    </div>
    <div class="a-actions">
      <a class="a-btn" href="{{ $retour }}">Retour à la liste</a>
      <form method="POST" action="{{ route('admin.demandes.non-lue', $demande) }}">
        @csrf
        <input type="hidden" name="retour" value="{{ $retour }}">
        <button type="submit" class="a-btn a-btn-noir">Marquer non lue</button>
      </form>
    </div>
  </div>

  <div class="ad-fiche">
    <section class="a-carte ad-reponses" aria-labelledby="t-reponses">
      <h2 id="t-reponses">Réponses envoyées</h2>
      @if(empty($demande->payload))
        <p class="a-vide">Aucune réponse enregistrée.</p>
      @else
        <dl class="a-dl">
          @foreach($demande->payload as $cle => $valeur)
            @php($lib = $demande->libelleChamp((string) $cle))
            <dt>{{ $lib ?? $cle }}@if($lib)<span class="ad-cle">{{ $cle }}</span>@endif</dt>
            <dd>@include('admin.demandes._valeur', ['valeur' => $valeur])</dd>
          @endforeach
        </dl>
      @endif
    </section>

    <div class="ad-cote">
      <section class="a-carte ad-reponses" aria-labelledby="t-demande">
        <h2 id="t-demande">Demande</h2>
        <dl class="a-dl">
          <dt>Reçue le</dt>
          <dd>{{ $demande->created_at?->timezone($tz)->format('d/m/Y à H:i:s') }} <span class="a-muted">(heure d'Abidjan)</span></dd>
          <dt>Formulaire</dt><dd>{{ $demande->libelleType() }}</dd>
          <dt>Offre ou prestation</dt><dd>{{ $demande->offre_libelle ?: '·' }}@if($demande->offre_cle)<span class="ad-cle">{{ $demande->offre_cle }}</span>@endif</dd>
          <dt>Nom</dt><dd>{{ $demande->nom ?: '·' }}</dd>
          <dt>Entreprise</dt><dd>{{ $demande->entreprise ?: '·' }}</dd>
          <dt>E-mail</dt><dd>@if($demande->email)<a href="mailto:{{ $demande->email }}">{{ $demande->email }}</a>@else·@endif</dd>
          <dt>Téléphone</dt><dd>@if($demande->telephone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $demande->telephone) }}">{{ $demande->telephone }}</a>@else·@endif</dd>
          <dt>Consultation</dt>
          <dd>@if($demande->estLue())Lue le {{ $demande->lu_le->timezone($tz)->format('d/m/Y à H:i') }}@if($demande->lecteur) par {{ $demande->lecteur->name ?: $demande->lecteur->email }}@endif @else Non lue @endif</dd>
          <dt>Source</dt>
          <dd>@if($demande->source === 'import')Reprise de l'ancienne table « {{ $demande->origine_table }} » (n° {{ $demande->origine_id }})@else Formulaire du site @if($demande->origine_table)<span class="ad-coord">Aussi enregistrée dans « {{ $demande->origine_table }} » (n° {{ $demande->origine_id }})</span>@endif @endif</dd>
        </dl>
      </section>

      <section class="a-carte ad-reponses" aria-labelledby="t-envoi">
        <h2 id="t-envoi">Envoi</h2>
        <dl class="a-dl">
          <dt>Page d'envoi</dt><dd>{{ $demande->page_envoi ?: 'Non transmise par le navigateur' }}</dd>
          <dt>Adresse du formulaire</dt><dd>{{ $demande->url_action ?: '·' }}</dd>
          <dt>Navigateur</dt><dd>{{ $demande->user_agent ?: '·' }}</dd>
        </dl>
      </section>

      <section class="a-carte ad-reponses" aria-labelledby="t-provenance">
        <h2 id="t-provenance">Provenance marketing</h2>
        @if(! $demande->provenance() && ! $demande->page_arrivee && ! $demande->referer)
          <p class="a-muted">Aucun paramètre de campagne (utm, gclid, fbclid) n'a été relevé pour ce visiteur.</p>
        @else
          <dl class="a-dl">
            @foreach($demande->provenance() as $cle => $valeur)
              <dt>{{ $cle }}</dt><dd>{{ $valeur }}</dd>
            @endforeach
            <dt>Page d'arrivée</dt><dd>{{ $demande->page_arrivee ?: '·' }}</dd>
            <dt>Site d'origine</dt><dd>{{ $demande->referer ?: '·' }}</dd>
            @if($demande->provenance_le)
              <dt>Arrivée le</dt><dd>{{ $demande->provenance_le->timezone($tz)->format('d/m/Y à H:i') }}</dd>
            @endif
          </dl>
        @endif
      </section>
    </div>
  </div>
@endsection
