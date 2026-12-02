{{-- En-tête du design v3 pour les pages autres que l'accueil (liens vers les sections de l'accueil). --}}
@php($dkHome = url('/'))
<header class="dk-header">
  <nav aria-label="Navigation principale" class="dk-nav">
    <a href="{{ $dkHome }}" class="dk-brand"><img src="{{ asset('images/dk/logo-dc-knowing.png') }}" alt="DC-KNOWING — The bespoke partner" width="600" height="196"></a>
    <button type="button" class="dk-burger" id="dkBurger" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="dk-menu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg></button>
    <div id="dk-menu" class="dk-menu">
      <div class="dk-dropdown">
        <button type="button" class="dk-navlink dk-dropdown-toggle" aria-expanded="false" aria-haspopup="true">
          Services <svg class="dk-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
        </button>
        <div class="dk-dropdown-menu">
          <a class="dk-dropdown-link" href="{{ route('services.offres') }}">Offres</a>
          <a class="dk-dropdown-link" href="{{ route('services.cga') }}">CGA</a>
          <a class="dk-dropdown-link" href="{{ $dkHome }}#digital">Solutions digitales</a>
        </div>
      </div>
      <a class="dk-navlink" href="{{ route('services.formation') }}">Formation</a>
      <div class="dk-dropdown">
        <button type="button" class="dk-navlink dk-dropdown-toggle" aria-expanded="false" aria-haspopup="true">
          Blog <svg class="dk-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
        </button>
        <div class="dk-dropdown-menu">
          <a class="dk-dropdown-link" href="{{ route('actualites.index') }}">Actualités</a>
          <a class="dk-dropdown-link" href="{{ url('/ressources') }}">Ressources</a>
        </div>
      </div>
      <a class="dk-btn dk-btn-accent" href="{{ $dkHome }}#contact" data-dck-demo="nav">Consultation offerte</a>
    </div>
  </nav>
  <span class="dk-progress" aria-hidden="true"></span>
</header>
