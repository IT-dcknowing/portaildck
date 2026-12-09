{{-- Pied de page du design v3 (noir, intitulés jaunes), commun à toutes les pages. --}}
@php($dkHome = url('/'))
<footer class="dk-foot">
  <div class="dk-foot-inner">
    <div class="dk-foot-grid">
      <div class="dk-foot-col">
        <a href="{{ $dkHome }}" class="dk-foot-logo"><img src="{{ asset('images/dk/logo-dc-knowing-fond-noir.png') }}" alt="DC-KNOWING, The bespoke partner" width="720" height="248" loading="lazy"></a>
        <p>Cabinet agréé FDFP spécialisé dans l'accompagnement des entreprises en Côte d'Ivoire et zone UEMOA.</p>
      </div>
      <div class="dk-foot-col">
        <span class="dk-foot-h">Services</span>
        <a href="{{ $dkHome }}#services">Juridique &amp; Corporate</a>
        <a href="{{ $dkHome }}#services">Comptabilité &amp; Finance</a>
        <a href="{{ route('services.cga') }}">Centre de Gestion Agréé</a>
        <a href="{{ $dkHome }}#services">Paie &amp; RH</a>
        <a href="{{ route('services.formation') }}">Formation</a>
      </div>
      <div class="dk-foot-col">
        <span class="dk-foot-h">Entreprise</span>
        <a href="{{ route('services.offres') }}">Nos offres</a>
        <a href="{{ route('actualites.index') }}">Actualités</a>
        <a href="{{ url('/ressources') }}">Ressources</a>
        <a href="{{ $dkHome }}#contact">Contact</a>
      </div>
      <div class="dk-foot-col">
        <span class="dk-foot-h">Nous joindre</span>
        <a href="tel:+2252722421443">+225 27 22 42 14 43</a>
        <a href="tel:+2250767131993">+225 07 67 13 19 93</a>
        <a href="mailto:infos@dc-knowing.com">infos@dc-knowing.com</a>
        <span class="dk-foot-addr">Cocody Riviera 2, Abidjan</span>
      </div>
    </div>
    <div class="dk-foot-bottom">
      <span>© 2026 DC-KNOWING. Tous droits réservés.</span>
      <nav aria-label="Liens légaux" class="dk-foot-legal" style="display:flex;flex-wrap:wrap;gap:14px;">
        <a href="{{ route('legal.mentions') }}">Mentions légales</a>
        <a href="{{ route('legal.cgu') }}">CGU</a>
        <a href="{{ route('legal.cgv') }}">CGV</a>
        <a href="{{ route('legal.privacy') }}">Politique de confidentialité</a>
      </nav>
      @include('partials.consent-link')
      <span class="dk-foot-badge">LA SUITE FLOW</span>
    </div>
  </div>
</footer>
