{{-- Google Tag Manager, à placer tout en haut du <head> (une seule fois par page).
     Mode de consentement Google : tout est refusé par défaut, puis mis à jour
     selon le choix enregistré (cookie dck_consent) ou le bandeau (js/analytics.js).
     Jamais chargé dans /admin (voir App\Support\Suivi). --}}
@if(\App\Support\Suivi::actif())
@php
  $__dckPageView = json_encode(['event' => 'page_view', 'page_type' => \App\Support\Suivi::typePage(), 'page_path' => '/'.ltrim(request()->path(), '/')], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
@endphp
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('consent', 'default', {ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied', wait_for_update: 500});
  (function () {
    var m = document.cookie.match(/(?:^|; ){{ config('analytics.consent_cookie', 'dck_consent') }}=([^;]*)/);
    if (!m) return;
    var v = decodeURIComponent(m[1]), a = /\.a1(\.|$)/.test(v), p = /\.m1(\.|$)/.test(v);
    gtag('consent', 'update', {analytics_storage: a ? 'granted' : 'denied', ad_storage: p ? 'granted' : 'denied', ad_user_data: p ? 'granted' : 'denied', ad_personalization: p ? 'granted' : 'denied'});
  })();
  dataLayer.push({!! $__dckPageView !!});
</script>
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','{{ \App\Support\Suivi::conteneur() }}');</script>
<!-- End Google Tag Manager -->
@endif
