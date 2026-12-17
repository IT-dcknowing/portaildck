{{-- Gabarit de l'espace d'administration. Aucun suivi analytique ici. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Administration') · DC-KNOWING</title>
  <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-dc-knowing.jpeg') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
  @stack('head')
</head>
<body>
@php
  $aMenu = [
    ['admin.dashboard', 'Tableau de bord', 'admin.dashboard'],
    ['admin.demandes.index', 'Demandes', 'admin.demandes.*'],
    ['admin.creations.index', "Création d'entreprise", 'admin.creations.*'],
    ['admin.articles.index', 'Articles', 'admin.articles.*'],
    ['admin.actualites.index', 'Actualités', 'admin.actualites.*'],
    ['admin.medias.index', 'Médias', 'admin.medias.*'],
    ['admin.journal.index', 'Journal', 'admin.journal.*'],
    ['admin.profil', 'Mon profil', 'admin.profil*'],
  ];
@endphp
<div class="a-shell">
  <aside class="a-side" id="a-side">
    <a class="a-logo" href="{{ route('admin.dashboard') }}"><img src="{{ asset('images/dk/logo-dc-knowing-fond-noir.png') }}" alt="DC-KNOWING, administration" width="720" height="248"></a>
    <button type="button" class="a-btn a-btn-ghost a-btn-petit a-menu-btn" aria-expanded="false" aria-controls="a-side" onclick="var s=document.getElementById('a-side');var o=s.classList.toggle('ouvert');this.setAttribute('aria-expanded',o)">Menu</button>
    <nav class="a-nav" aria-label="Administration">
      @foreach($aMenu as [$route, $libelle, $motif])
        @if(\Illuminate\Support\Facades\Route::has($route))
          <a href="{{ route($route) }}" @if(request()->routeIs($motif)) aria-current="page" @endif>{{ $libelle }}</a>
        @endif
      @endforeach
      <span class="a-nav-sep">Site public</span>
      <a href="{{ url('/') }}" target="_blank" rel="noopener">Voir le site</a>
    </nav>
    <div class="a-side-bas">
      <span>{{ auth()->user()->name ?? auth()->user()->email }}</span>
      <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit" class="a-btn a-btn-ghost a-btn-petit">Se déconnecter</button>
      </form>
    </div>
  </aside>
  <main class="a-main">
    @if(session('status'))
      <div class="a-flash a-flash-ok" role="status">{{ session('status') }}</div>
    @endif
    @if(session('erreur'))
      <div class="a-flash a-flash-err" role="alert">{{ session('erreur') }}</div>
    @endif
    @yield('content')
  </main>
</div>
@stack('scripts')
</body>
</html>
