{{-- Bandeau d'annonce sur l'accueil : visible tant qu'un événement est à venir ou en cours. --}}
@php($evt = \App\Support\Actualites::aAnnoncer())
@if($evt)
<a class="event-banner dk-in" href="{{ route('actualites.show', $evt['slug']) }}">
  <span class="event-banner-flag">
    <span class="event-banner-dot" aria-hidden="true"></span>
    {{ $evt['statut'] === 'en_cours' ? 'En cours' : 'À venir' }}
  </span>
  <span class="event-banner-text"><strong>{{ $evt['titre'] }}</strong> · {{ \App\Support\Actualites::datesAbregees($evt) }}</span>
  <span class="event-banner-cta" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
</a>
@endif
