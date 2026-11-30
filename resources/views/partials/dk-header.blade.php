{{-- En-tête du design v3 pour les pages autres que l'accueil (liens vers les sections de l'accueil). --}}
@php($dkHome = url('/'))
<header class="dk-header">
  <nav aria-label="Navigation principale" class="dk-nav">
    <a href="{{ $dkHome }}" class="dk-brand"><img src="{{ asset('images/dk/logo-dc-knowing.png') }}" alt="DC-KNOWING — The bespoke partner" width="600" height="196"></a>
    <button type="button" class="dk-burger" id="dkBurger" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="dk-menu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg></button>
    <div id="dk-menu" class="dk-menu">
      <a class="dk-navlink" href="{{ $dkHome }}#services">Services</a>
      <a class="dk-navlink" href="{{ route('services.offres') }}">Offres</a>
      <a class="dk-navlink" href="{{ route('services.cga') }}">CGA</a>
      <a class="dk-navlink" href="{{ $dkHome }}#digital">Solutions digitales</a>
      <a class="dk-navlink" href="{{ route('services.formation') }}">Formation</a>
      <a class="dk-navlink" href="{{ $dkHome }}#mes-devis">Mes devis</a>
      <a class="dk-navlink" href="{{ route('actualites.index') }}">Actualités</a>
      <a class="dk-navlink" href="{{ url('/ressources') }}">Ressources</a>
      <a class="dk-navlink" href="{{ $dkHome }}#contact">Contact</a>
      <a class="dk-btn dk-btn-accent" href="{{ $dkHome }}#contact" data-dck-demo="nav">Consultation offerte</a>
    </div>
  </nav>
  <span class="dk-progress" aria-hidden="true"></span>
</header>
