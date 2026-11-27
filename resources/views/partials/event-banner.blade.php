{{-- Bandeau d'annonce sur l'accueil : visible tant qu'un événement est à venir ou en cours. --}}
@php($evt = \App\Support\Actualites::aAnnoncer())
@if($evt)
<a class="event-banner" href="{{ route('actualites.show', $evt['slug']) }}">
  <span class="event-banner-flag">
    <span class="event-banner-dot" aria-hidden="true"></span>
    {{ $evt['statut'] === 'en_cours' ? 'Événement en cours' : 'Événement à venir' }}
  </span>
  <span class="event-banner-text"><strong>{{ $evt['titre'] }}</strong> · {{ \App\Support\Actualites::datesAbregees($evt) }}</span>
  <span class="event-banner-cta">Voir →</span>
</a>
@endif
