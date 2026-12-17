{{-- Gabarit des pages du parcours « Création d'entreprise » (confirmation, suivi du dossier).
     $sansTiers = true : ni Google Tag Manager, ni bandeau de consentement, ni script tiers
     (pages de suivi : référence du dossier dans l'URL et données personnelles à l'écran). --}}
@php $sansTiers = $sansTiers ?? false; @endphp
<!DOCTYPE html>
<html lang="fr-CI">
<head>
  <meta charset="UTF-8">
  @unless($sansTiers) @include('partials.gtm.head') @endunless
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('partials.seo.head', ['seo' => $seo ?? []])
  @include('partials.dk-head')
  <link rel="stylesheet" href="{{ asset('css/main.css') }}">
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dk-components.css') }}?v={{ filemtime(public_path('css/dk-components.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/dk-pages.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dk-cga.css') }}?v={{ filemtime(public_path('css/dk-cga.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/dk-creation.css') }}?v={{ filemtime(public_path('css/dk-creation.css')) }}">
</head>
<body class="dk-page dk-inner">
  @unless($sansTiers) @include('partials.gtm.body') @endunless
  @include('partials.icon-sprite')
  @include('partials.dk-header')

  <main class="dk-main" id="contenu">
    @yield('contenu')
  </main>

  @include('partials.dk-footer')

  <script src="{{ asset('js/dk-home.js') }}?v={{ filemtime(public_path('js/dk-home.js')) }}" defer></script>
  @stack('scripts')
  @unless($sansTiers) @include('partials.analytics') @endunless
</body>
</html>
