{{-- Gabarit des pages de l'adhésion CGA : en-tête, pied de page et charte des pages intérieures. --}}
<!DOCTYPE html>
<html lang="fr-CI">
<head>
  <meta charset="UTF-8">
  @include('partials.gtm.head')
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('partials.seo.head', ['seo' => $seo ?? []])
  @include('partials.dk-head')
  <link rel="stylesheet" href="{{ asset('css/main.css') }}">
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dk-components.css') }}?v={{ filemtime(public_path('css/dk-components.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/dk-pages.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dk-cga.css') }}?v={{ filemtime(public_path('css/dk-cga.css')) }}">
</head>
<body class="dk-page dk-inner">
  @include('partials.gtm.body')
  @include('partials.icon-sprite')
  @include('partials.dk-header')

  <main class="dk-main" id="contenu">
    @yield('contenu')
  </main>

  @include('partials.dk-footer')
  @include('partials.form-feedback')

  <script src="{{ asset('js/dk-home.js') }}?v={{ filemtime(public_path('js/dk-home.js')) }}" defer></script>
  @stack('scripts')
  @include('partials.analytics')
</body>
</html>
