{{--
  Mesure d'audience + bandeau de consentement (config/analytics.php).
  À inclure juste avant </body>. GTM lui-même est chargé dans le <head>
  (partials/gtm/head). Sans GTM ni identifiant : pas de bandeau, aucun
  script tiers ; dckTrack() alimente seulement window.dataLayer.
  Jamais rendu dans l'administration (ni dans ses aperçus).
--}}
@unless(request()->is('admin', 'admin/*'))
@php
  $dckGtm = \App\Support\Suivi::conteneur();
  // Avec GTM, GA4 et le pixel se règlent dans GTM : pas de chargement direct.
  $dckGa4 = $dckGtm === '' ? (string) config('analytics.ga4_measurement_id', '') : '';
  $dckPixel = $dckGtm === '' ? (string) config('analytics.meta_pixel_id', '') : '';
@endphp
@if($dckGtm !== '' || $dckGa4 !== '' || $dckPixel !== '')
<div class="dck-consent" id="dck-consent" role="dialog" aria-labelledby="dck-consent-title" aria-describedby="dck-consent-text" hidden>
  <div class="dck-consent__inner">
    <div class="dck-consent__body">
      <p class="dck-consent__title" id="dck-consent-title">Cookies de mesure d'audience</p>
      <p class="dck-consent__text" id="dck-consent-text">
        Avec votre accord, nous mesurons la fréquentation du site et l'efficacité de nos campagnes
        ({{ $dckGtm !== '' ? 'Google Analytics et, le cas échéant, pixel Meta, via Google Tag Manager' : implode(', ', array_filter([$dckGa4 !== '' ? 'Google Analytics' : null, $dckPixel !== '' ? 'pixel Meta' : null])) }}).
        Les informations saisies dans nos formulaires ne leur sont jamais transmises.
        Votre choix est conservé 6 mois et modifiable à tout moment via « Gestion des cookies » en bas de page.
      </p>
      <fieldset class="dck-consent__prefs">
        <legend class="dck-consent__legend">Vos préférences</legend>
        @if($dckGtm !== '' || $dckGa4 !== '')
        <label class="dck-consent__option"><input type="checkbox" name="analytics"> <span><strong>Mesure d'audience</strong> : statistiques de visite (Google Analytics 4)</span></label>
        @endif
        @if($dckGtm !== '' || $dckPixel !== '')
        <label class="dck-consent__option"><input type="checkbox" name="marketing"> <span><strong>Publicité</strong> : mesure et ciblage des campagnes (pixel Meta)</span></label>
        @endif
      </fieldset>
    </div>
    <div class="dck-consent__actions">
      <button type="button" class="dck-consent__btn dck-consent__btn--ghost" data-consent="refuse">Refuser</button>
      <button type="button" class="dck-consent__btn dck-consent__btn--ghost dck-consent__only-main" data-consent="settings">Paramétrer</button>
      <button type="button" class="dck-consent__btn dck-consent__btn--ghost dck-consent__only-settings" data-consent="save">Enregistrer mes choix</button>
      <button type="button" class="dck-consent__btn dck-consent__btn--accept" data-consent="accept">Accepter</button>
    </div>
  </div>
</div>
@endif
@php
  $dckAnalyticsCfg = [
    'gtm' => $dckGtm, 'ga4' => $dckGa4, 'pixel' => $dckPixel,
    'pageType' => \App\Support\Suivi::typePage(),
    'cookie' => config('analytics.consent_cookie', 'dck_consent'),
    'days' => (int) config('analytics.consent_days', 182),
  ];
@endphp
<script>window.DCK_ANALYTICS = @json($dckAnalyticsCfg);</script>
<script src="{{ asset('js/analytics.js') }}" defer></script>
@endunless
