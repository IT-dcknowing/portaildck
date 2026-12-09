{{--
  Grille d'offres de l'accueil (onglet « Tous »), rendue côté serveur pour les
  moteurs. Même balisage que renderCard() / renderGrilleTarifaire() /
  renderAvantagesFidelite() du JS de la page, qui reprend la main au clic
  sur un onglet. Les éléments en ligne sont collés (pas d'espace ajoutée).
--}}
@php
  use App\Support\OffresCatalogue;
  $dckIcones = ['ico-shield' => 'shield', 'ico-chart' => 'chart', 'ico-crown' => 'crown'];
  $dckGrille = config('offres_catalogue.grille', []);
  $dckGrilleFormules = config('offres_catalogue.grille_formules', []);
@endphp
@foreach(OffresCatalogue::ordreAffichage() as $o)
  @php
    [$prixValeur, $prixUnite] = OffresCatalogue::prix($o);
    $icone = $dckIcones[$o['iconeCls'] ?? ''] ?? null;
  @endphp
  <div class="offre-card{{ !empty($o['recommended']) ? ' recommended' : '' }}{{ isset($o['iconeCls']) ? ' formule-card' : '' }}" data-offre-id="{{ $o['id'] }}">
    @if($icone)<div class="offre-icone"><svg class="icon icon-{{ $icone }}" aria-hidden="true" focusable="false"><use href="#icon-{{ $icone }}"></use></svg></div>@endif
    <div class="offre-tier">{{ $o['tier'] }}</div>
    <div class="offre-name">{{ $o['nom'] }}</div>
    <div class="offre-tagline">{{ $o['tagline'] }}</div>
    @if(!empty($o['clientCible']))<div class="offre-cible">{{ $o['clientCible'] }}</div>@endif
    <div class="offre-price"><span class="price-value">{{ $prixValeur }}</span>@if($prixUnite)<span class="price-unit">{{ $prixUnite }}</span>@endif</div>
    <ul class="offre-features">
      @if(!empty($o['prefixe']) && !empty($o['features']))<li class="prefixe-item">{{ $o['prefixe'] }}</li>@endif
      @foreach($o['features'] ?? [] as $f)
      <li><svg class="icon icon-check" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg><span>{{ $f }}</span></li>
      @endforeach
    </ul>
    @if(!empty($o['ctaUrl']))
    <a class="btn-primary offre-cta" href="{{ $o['ctaUrl'] }}">{{ $o['cta'] ?? 'Souscrire →' }}</a>
    @else
    <button class="btn-primary offre-cta" onclick="openSouscriptionModal('{{ $o['id'] }}')">{{ $o['cta'] ?? 'Souscrire →' }}</button>
    @endif
  </div>
@endforeach
<div class="grille-tarifaire">
  <h3 class="grille-title">Grille tarifaire (FCFA HT / mois)</h3>
  <div class="grille-scroll">
    <table class="grille-table">
      <thead><tr><th>Profil client</th><th>Chiffre d’affaires</th><th>Essentielle</th><th>Croissance</th><th>Premium</th></tr></thead>
      <tbody>
        @foreach($dckGrille as $row)
        <tr><td><strong>{{ $row['profil'] }}</strong></td><td>{{ $row['ca'] }}</td><td>{{ $row['essentielle'] }}</td><td>{{ $row['croissance'] }}</td><td>{{ $row['premium'] }}</td></tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="grille-mobile-story">
    <p class="tarif-mobile-intro">Faites défiler : le profil reste visible pendant que ses formules apparaissent une à une.</p>
    @foreach($dckGrille as $row)
    <article class="tarif-profile-step">
      <div class="tarif-profile-sticky">
        <span class="tarif-profile-index">Profil client</span>
        <h4 class="tarif-profile-name">{{ $row['profil'] }}</h4>
        <p class="tarif-profile-ca">{{ $row['ca'] }}</p>
        <div class="tarif-profile-progress"><span></span><span></span><span></span></div>
      </div>
      <div class="tarif-formules">
        @foreach($dckGrilleFormules as $i => $formule)
          @php $prix = $row[$formule['key']]; $indisponible = $prix === 'Non proposé'; @endphp
        <div class="tarif-formule{{ $indisponible ? ' is-unavailable' : '' }}">
          <span class="tarif-formule-eyebrow">Formule {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
          <h5 class="tarif-formule-name">{{ $formule['name'] }}</h5>
          <strong class="tarif-formule-price">{{ $indisponible ? 'Non inclus pour ce profil' : $prix }}</strong>
          <p class="tarif-formule-description">{{ $formule['description'] }}</p>
        </div>
        @endforeach
      </div>
    </article>
    @endforeach
  </div>
  <p class="grille-note">{{ config('offres_catalogue.grille_note') }}</p>
</div>
<div class="avantages-fidelite">
  <h3 class="grille-title"> Avantages fidélité</h3>
  <div class="fidelite-cards">
    @foreach(config('offres_catalogue.fidelite', []) as [$fort, $suite])
    <div class="fidelite-card"><span class="fidelite-icon"></span><strong>{{ $fort }}</strong> {{ $suite }}</div>
    @endforeach
  </div>
</div>
