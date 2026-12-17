<!DOCTYPE html>
<html lang="fr-CI">

<head>
  <meta charset="UTF-8">
  @include('partials.gtm.head')
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('partials.seo.head', ['seo' => $seo ?? []])

  <!-- Design system v3 : Montserrat -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dk-design.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dk-legacy.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dk-components.css') }}?v={{ filemtime(public_path('css/dk-components.css')) }}">
  <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
</head>

<body class="dk-page">
  @include('partials.gtm.body')
  <!-- Sprite d'icônes SVG local : aucun émoji ni dépendance externe. -->
  <svg class="svg-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="icon-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6" /></symbol>
    <symbol id="icon-scales" viewBox="0 0 24 24"><path d="M12 3v18M5 7h14M4 18h6L7 11l-3 7ZM14 18h6l-3-7-3 7ZM8 21h8" /></symbol>
    <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M4 19V5M4 19h16M8 16v-4M12 16V8M16 16v-7M8 9l4-3 4 2 4-4" /></symbol>
    <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6l8-3Z" /><path d="m8.5 12 2.2 2.2 4.8-5" /></symbol>
    <symbol id="icon-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3" /><path d="M3.5 20c.5-3.5 2.4-5.5 5.5-5.5s5 2 5.5 5.5M16 5.5a3 3 0 0 1 0 5M17 14.5c2.2.4 3.4 2.2 3.8 5.5" /></symbol>
    <symbol id="icon-graduation" viewBox="0 0 24 24"><path d="m3 9 9-5 9 5-9 5-9-5Z" /><path d="M7 12v4c2.8 2.7 7.2 2.7 10 0v-4M21 9v6" /></symbol>
    <symbol id="icon-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5" /><path d="M5 21c.6-4 3-6 7-6s6.4 2 7 6" /></symbol>
    <symbol id="icon-document" viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6V3Z" /><path d="M14 3v5h5M9 13h6M9 17h6" /></symbol>
    <symbol id="icon-briefcase" viewBox="0 0 24 24"><path d="M4 8h16v11H4V8ZM9 8V5h6v3M4 12h16M10 12v2h4v-2" /></symbol>
    <symbol id="icon-pin" viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" /><circle cx="12" cy="10" r="2.5" /></symbol>
    <symbol id="icon-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="1" /><path d="m4 7 8 6 8-6" /></symbol>
    <symbol id="icon-phone" viewBox="0 0 24 24"><path d="M7 3 4.5 5.5c-.7.7-.5 2.4.5 4.6 2.2 4.8 5.1 7.7 9.9 9.9 2.2 1 3.9 1.2 4.6.5L22 18l-4-3-2.2 2.2c-2.8-1.2-4.8-3.2-6-6L12 9l-3-4Z" /></symbol>
    <symbol id="icon-crown" viewBox="0 0 24 24"><path d="m4 7 4 4 4-6 4 6 4-4-2 12H6L4 7ZM6 21h12" /></symbol>
    <symbol id="icon-warning" viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4L12 3Z" /><path d="M12 9v5M12 17h.01" /></symbol>
    <symbol id="icon-hand" viewBox="0 0 24 24"><path d="M8 11V5a1.5 1.5 0 0 1 3 0v5V3.5a1.5 1.5 0 0 1 3 0V10V5a1.5 1.5 0 0 1 3 0v6V8a1.5 1.5 0 0 1 3 0v6c0 4-2.5 7-6.5 7H12c-2.8 0-5-2.2-5-5v-4a1.5 1.5 0 0 1 1-1Z" /></symbol>
    <symbol id="icon-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16" /></symbol>
    <symbol id="icon-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18" /></symbol>
  </svg>


  <div id="app" class="dk-canvas">

    <!-- ================= HEADER STICKY ================= -->
    <header class="dk-header">
      <nav aria-label="Navigation principale" class="dk-nav">
        <a href="{{ url('/') }}" class="dk-brand"><img src="{{ asset('images/dk/logo-dc-knowing.png') }}" alt="DC-KNOWING, The bespoke partner" width="600" height="196"></a>
        <button type="button" class="dk-burger" id="dkBurger" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="dk-menu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg></button>
        <div id="dk-menu" class="dk-menu">
          <div class="dk-dropdown">
            <button type="button" class="dk-navlink dk-dropdown-toggle" aria-expanded="false" aria-haspopup="true">
              Services <svg class="dk-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
            </button>
            <div class="dk-dropdown-menu">
              <a class="dk-dropdown-link" href="#offres">Offres</a>
              <a class="dk-dropdown-link" href="{{ route('services.cga') }}">CGA</a>
              <a class="dk-dropdown-link" href="#digital">Solutions digitales</a>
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
          <a class="dk-btn dk-btn-accent" href="#contact" data-dck-demo="nav">Consultation offerte</a>
        </div>
      </nav>
      <span class="dk-progress" aria-hidden="true"></span>
    </header>

    <!-- ================= HERO ================= -->
    <section id="accueil" class="dk-hero">
      <div aria-hidden="true" class="dk-glow dk-hero-glow dk-hero-glow-shape"></div>
      <div class="dk-hero-inner">

        <div class="dk-hero-copy">
          @include('partials.event-banner')

          <div class="dk-in dk-d1 dk-eyebrow-line">
            <span class="dk-eyebrow-rule"></span>
            <span class="dk-eyebrow-text">Cabinet agréé FDFP · Côte d'Ivoire</span>
          </div>

          <h1 class="dk-in dk-d2 dk-h1"><span class="dk-thin">Votre</span> Cabinet de gestion &amp; de conseil <span class="dk-mark-yellow">Premium</span></h1>

          <p class="dk-in dk-d3 dk-lead">DC-KNOWING accompagne les entrepreneurs et dirigeants dans la création, la structuration et le développement de leur entreprise, avec <strong>rigueur juridique</strong>, <strong>excellence financière</strong> et <strong>innovation digitale</strong>.</p>

          <div class="dk-in dk-d4 dk-actions">
            <a class="dk-btn dk-btn-primary dk-btn-lg" href="#services">Découvrir nos services <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
            <a class="dk-btn dk-btn-ghost dk-btn-lg" href="#contact" data-dck-demo="hero">Réserver ma consultation</a>
          </div>

          <div class="dk-in dk-d5 dk-stats">
            <div class="dk-stat"><span class="dk-stat-n"><span data-count="500">500</span><span class="dk-y">+</span></span><span class="dk-stat-l">Entreprises créées</span></div>
            <div class="dk-stat"><span class="dk-stat-n"><span data-count="12">12</span><span class="dk-y"> ans</span></span><span class="dk-stat-l">D'expertise</span></div>
            <div class="dk-stat"><span class="dk-stat-n"><span data-count="100">100</span><span class="dk-y">%</span></span><span class="dk-stat-l">Dossiers conformes</span></div>
          </div>

          <div class="dk-cue" aria-hidden="true">
            <span class="dk-cue-line"><span class="dk-scrollline"></span></span>
            <span class="dk-cue-text">Défiler</span>
          </div>
        </div>

        <!-- Pile de cartes animée -->
        @php
          $dkDeck = [
            ['label' => 'Créer', 'title' => 'Créer & sécuriser votre entreprise', 'sub' => '', 'kind' => 'value',
             'desc' => "Création, modification et radiation d'entreprise, avec un accompagnement juridique complet conforme au droit OHADA et aux formalités ivoiriennes.",
             'metric' => 'Accompagnement', 'value' => 'A → Z', 'unit' => '', 'chips' => ['RCCM', 'OHADA', 'DGI / DFE'], 'seq' => false,
             'icon' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M9 13h6M9 17h4'],
            ['label' => 'Gérer', 'title' => 'Gérer & sécuriser', 'sub' => 'Comptabilité · Fiscalité · CGA', 'kind' => 'ring',
             'desc' => 'Comptabilité OHADA, déclarations fiscales, conformité, suivi de gestion et accompagnement CGA pour garder une entreprise en règle et mieux piloter ses finances.',
             'metric' => 'Conformité administrative', 'value' => 98, 'unit' => '', 'chips' => ['OHADA', 'DGI', 'CGA'], 'seq' => false,
             'icon' => 'M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1 1 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1zM9 12l2 2 4-4'],
            ['label' => 'Digitaliser', 'title' => 'Digitaliser votre entreprise', 'sub' => '', 'kind' => 'value',
             'desc' => 'Les solutions Flow réunissent comptabilité, RH, ventes et juridique dans des outils conçus pour les réalités des PME africaines et synchronisés avec les experts DC-KNOWING.',
             'metric' => 'Solutions connectées', 'value' => 4, 'unit' => 'FLOW', 'chips' => ['COMPTA', 'RH', 'SELL', 'LEGAL'], 'seq' => true,
             'icon' => 'M12 2 2 7l10 5 10-5-10-5ZM2 12l10 5 10-5M2 17l10 5 10-5'],
            ['label' => 'Former', 'title' => 'Former & faire monter en compétences', 'sub' => '', 'kind' => 'bar',
             'desc' => 'Des formations pratiques en comptabilité, fiscalité, droit OHADA, gestion, paie et outils professionnels pour devenir rapidement opérationnel.',
             'metric' => 'Progression professionnelle', 'value' => 80, 'unit' => '', 'chips' => ['2 MOIS', 'STAGE GARANTI', 'FDFP'], 'seq' => false,
             'icon' => 'M21.42 10.92a1 1 0 0 0 0-1.84l-8.42-4.29a1 1 0 0 0-.9 0l-8.42 4.29a1 1 0 0 0 0 1.84l8.42 4.29a1 1 0 0 0 .9 0zM22 10v6M6 12.5V16a6 3 0 0 0 12 0v-3.5'],
          ];
        @endphp
        <div class="dk-in dk-d3 dk-hero-side">
          <div class="dk-float dk-hero-deck dk-deck" id="dkDeck" aria-label="Nos quatre services">
            @foreach($dkDeck as $i => $c)
            <article class="dk-deckcard" data-i="{{ $i }}" data-pos="{{ $i }}" data-kind="{{ $c['kind'] }}" data-value="{{ $c['value'] }}" aria-hidden="{{ $i === 0 ? 'false' : 'true' }}">
              <div class="dk-deck-top">
                <div class="dk-deck-icon"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#FFD700" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $c['icon'] }}"></path></svg></div>
                <span class="dk-deck-num">0{{ $i + 1 }} / 04</span>
              </div>
              <h2 class="dk-deck-title">{{ $c['title'] }}</h2>
              @if($c['sub'])<span class="dk-deck-sub">{{ $c['sub'] }}</span>@endif
              <p class="dk-deck-desc">{{ $c['desc'] }}</p>
              <div class="dk-deck-metric">
                @if($c['kind'] === 'ring')
                <div class="dk-deck-ringrow">
                  <div role="img" aria-label="{{ $c['metric'] }} {{ $c['value'] }} sur 100" class="dk-deck-ring" style="--p: 0%"><span>{{ $c['value'] }}</span></div>
                  <div class="dk-deck-ringtxt"><span>{{ $c['metric'] }}</span><span class="dk-deck-ringsub">SCORE / 100</span></div>
                </div>
                @elseif($c['kind'] === 'bar')
                <div class="dk-deck-barrow">
                  <div class="dk-deck-barlabel"><span>{{ $c['metric'] }}</span><span class="dk-deck-barval">{{ $c['value'] }}%</span></div>
                  <div class="dk-deck-bartrack"><div class="dk-deck-barfill" style="width:0%" data-fill="{{ $c['value'] }}"></div></div>
                </div>
                @else
                <div class="dk-deck-valuerow">
                  <span class="dk-deck-valuelabel">{{ $c['metric'] }}</span>
                  <span class="dk-deck-value">@if(is_numeric($c['value']))<span data-count="{{ $c['value'] }}">{{ $c['value'] }}</span>@else<span>{{ $c['value'] }}</span>@endif @if($c['unit'])<span class="dk-deck-unit">{{ $c['unit'] }}</span>@endif</span>
                </div>
                @endif
              </div>
              <div class="dk-deck-chips{{ $c['seq'] ? ' is-seq' : '' }}">
                @foreach($c['chips'] as $k => $chip)<span style="--k: {{ $k }}">{{ $chip }}</span>@endforeach
              </div>
            </article>
            @endforeach
          </div>
          <div role="tablist" aria-label="Choisir un service" class="dk-deck-tabs">
            @foreach($dkDeck as $i => $c)
            <button type="button" role="tab" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" data-i="{{ $i }}" class="dk-deck-tab{{ $i === 0 ? ' is-active' : '' }}">
              <span class="dk-deck-tabtrack"><span class="dk-tabfill"></span></span>
              <span class="dk-deck-tablabel">{{ $c['label'] }}</span>
            </button>
            @endforeach
          </div>
        </div>

      </div>
    </section>

    <!-- ================= ILS NOUS FONT CONFIANCE (bandeau) ================= -->
    <div class="dk-trust">
      <div class="dk-trust-title">
        <span aria-hidden="true" class="dk-trust-rule"></span>
        <span class="dk-trust-label">Ils nous font confiance</span>
        <span aria-hidden="true" class="dk-trust-rule"></span>
      </div>
      <div class="dk-logos" role="region" aria-label="Logos de nos clients">
        <div class="dk-marquee2" style="display: flex; width: max-content">
          @foreach(array_merge(config('clients', []), config('clients', [])) as $cl)
          <div class="dk-clientlogo"@if($loop->index >= count(config('clients', []))) aria-hidden="true"@endif><img src="{{ asset('images/dk/clients/' . $cl['logo']) }}" alt="{{ $loop->index >= count(config('clients', [])) ? '' : $cl['nom'] }}" width="{{ $cl['w'] }}" height="{{ $cl['h'] }}" loading="lazy"></div>
          @endforeach
        </div>
      </div>
    </div>

    <!-- ================= SERVICES ================= -->
    @php
      $dkServices = [
        ['num' => '02', 'name' => 'Juridique & Corporate', 'note' => 'Exception : les contrats de bail ne sont pas pris en charge.',
         'desc' => "Création d'entreprises (SARL, SA, SAS, ONG…), modifications statutaires, secrétariat juridique annuel, rédaction d'actes et PV d'assemblée.",
         'href' => '#offres', 'cat' => 'juridique', 'cta' => 'Voir les offres juridiques',
         'icon' => 'M12 3v18M5 7h14M4 18h6L7 11l-3 7ZM14 18h6l-3-7-3 7ZM8 21h8'],
        ['num' => '03', 'name' => 'Comptabilité & Finance', 'note' => '',
         'desc' => 'Tenue comptable OHADA, états financiers, direction financière externalisée (DFE), tableaux de bord et pilotage de la performance.',
         'href' => '#offres', 'cat' => 'comptabilite', 'cta' => 'Voir les offres comptables',
         'icon' => 'M4 19V5M4 19h16M8 16v-4M12 16V8M16 16v-7M8 9l4-3 4 2 4-4'],
        ['num' => '04', 'name' => 'Paie & Ressources Humaines', 'note' => '',
         'desc' => 'Bulletins de paie certifiés, déclarations CNPS/CMU, contrats de travail, règlement intérieur, gestion des procédures sociales et disciplinaires.',
         'href' => '#offres', 'cat' => 'rh', 'cta' => 'Voir les offres paie & RH',
         'icon' => 'M9 5a3 3 0 1 1 0 6 3 3 0 0 1 0-6ZM3.5 20c.5-3.5 2.4-5.5 5.5-5.5s5 2 5.5 5.5M16 5.5a3 3 0 0 1 0 5M17 14.5c2.2.4 3.4 2.2 3.8 5.5'],
        ['num' => '05', 'name' => 'Transformation digitale', 'note' => '',
         'desc' => 'La Suite Flow et nos solutions sur mesure pour automatiser votre gestion, de la facturation à la paie, synchronisées avec vos experts.',
         'href' => '#digital', 'cat' => '', 'cta' => 'Découvrir la Suite Flow',
         'icon' => 'M12 2 2 7l10 5 10-5-10-5ZM2 12l10 5 10-5M2 17l10 5 10-5'],
        ['num' => '06', 'name' => 'Formation professionnelle', 'note' => '',
         'desc' => 'Programmes certifiés agréés FDFP : Pack Forfaitaire (CAPG), FNE, E-impôts, SYSCOHADA et gestion de paie. Devenez opérationnel en 2 mois.',
         'href' => route('services.formation'), 'cat' => '', 'cta' => 'Voir le programme',
         'icon' => 'm3 9 9-5 9 5-9 5-9-5ZM7 12v4c2.8 2.7 7.2 2.7 10 0v-4M21 9v6'],
      ];
      $dkFinance = [
        ['Business plan', 'Projections 3 à 5 ans'], ['Dossier bancaire', 'Standards banques ivoiriennes'],
        ['Pitch investisseurs', 'Coaching & mise en relation'], ['Subventions', 'FDFP, BAD, AFD, GIZ, USAID'],
        ['Success fee', 'Honoraires alignés sur vos résultats'],
      ];
    @endphp
    <section id="services" class="dk-section dk-services">

      <div class="dk-aside">
        <span class="dk-reveal dk-pill">Nos expertises</span>
        <h2 class="dk-reveal dk-h2">Un cabinet <span class="dk-thin">complet</span> pour chaque étape</h2>
        <p class="dk-reveal dk-p">De la création de votre structure à sa croissance internationale, DC-KNOWING mobilise des experts certifiés pour couvrir l'ensemble de vos besoins.</p>
        <div class="dk-reveal dk-tags">
          <span>OHADA</span><span>Droit ivoirien</span><span>CNPS / CMU</span><span>DGI</span><span>RCCM</span><span>CEPICI</span>
        </div>
        <a class="dk-btn dk-btn-primary dk-reveal" href="#contact" style="align-self: flex-start; margin-top: 8px">Parler à un expert</a>
      </div>

      <div class="dk-svc-grid">

        <!-- CGA : mis en avant, avec un vrai bouton -->
        <article class="dk-reveal dk-cga">
          <div aria-hidden="true" class="dk-cga-glow"></div>
          <div class="dk-cga-main">
            <span class="dk-cga-tag">01 · Centre de Gestion Agréé</span>
            <h3 class="dk-cga-title">Adhérez au CGA et réduisez votre TEE de 50&nbsp;%</h3>
            <p class="dk-cga-text">DC-KNOWING est un Centre de Gestion Agréé (agrément n° 296). Les entreprises adhérentes soumises à la Taxe d'État de l'Entreprenant bénéficient d'une réduction de 50 % de leur impôt, avec un suivi comptable, fiscal et social assuré par nos experts.</p>
            <div class="dk-cga-actions">
              <a class="dk-btn dk-btn-primary dk-btn-lg" href="{{ route('services.cga') }}">Adhérer au CGA <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
              <a class="dk-link" href="{{ route('services.cga') }}#avantages">Voir les avantages</a>
            </div>
          </div>
          <ul class="dk-cga-list">
            <li><strong>−50 % de TEE</strong> : réduction pour les adhérents (art. 80 du CGI)</li>
            <li><strong>RME à 4 %</strong> : au lieu de 6 % pour les entreprises suivies par un CGA</li>
            <li><strong>Attestation d'adhésion</strong> : générée avec CGA Connect</li>
            <li><strong>Adhésion en ligne</strong> : formulaire en 8 étapes</li>
          </ul>
        </article>

        @foreach($dkServices as $s)
        <article class="dk-card dk-reveal dk-svc">
          <div class="dk-svc-top">
            <span class="dk-svc-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#FFD700" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path class="dk-draw" pathLength="1" d="{{ $s['icon'] }}"></path></svg></span>
            <span class="dk-svc-num">{{ $s['num'] }}</span>
          </div>
          <h3 class="dk-svc-name">{{ $s['name'] }}</h3>
          <p class="dk-svc-desc">{{ $s['desc'] }}</p>
          @if($s['note'])
          <p class="dk-svc-note"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M12 3 2.8 20h18.4L12 3Z"></path><path d="M12 9v5M12 17h.01"></path></svg>{{ $s['note'] }}</p>
          @endif
          <a class="dk-link" href="{{ $s['href'] }}"@if($s['cat']) onclick="goToOffres('{{ $s['cat'] }}')"@endif style="font-size: 14px; align-self: flex-start">{{ $s['cta'] }} →</a>
        </article>
        @endforeach

        <article class="dk-reveal dk-black">
          <div aria-hidden="true" class="dk-black-glow"></div>
          <div class="dk-black-main">
            <span class="dk-black-tag">07 · Offre stratégique</span>
            <h3 class="dk-black-title">Structuration financière &amp; levées de fonds</h3>
            <p class="dk-black-text">Nous préparons votre entreprise à accéder aux financements bancaires, aux fonds d'investissement et aux subventions. Modélisation financière, mémorandum d'information, mise en relation investisseurs et success fee aligné sur vos résultats.</p>
            <div class="dk-black-actions">
              <a class="dk-btn dk-btn-accent" href="#contact" data-dck-demo="services-financement">Prendre rendez-vous</a>
              <a class="dk-btn dk-btn-light" href="#offres" onclick="goToOffres('finance')">Voir les tarifs</a>
            </div>
          </div>
          <div class="dk-black-list">
            @foreach($dkFinance as $k => $f)
            <div class="dk-tick" style="--k: {{ $k }}">
              <span class="dk-tick-check"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12l5 5L20 6"></path></svg></span>
              <span><strong>{{ $f[0] }}</strong> <span class="dk-muted-d">: {{ $f[1] }}</span></span>
            </div>
            @endforeach
          </div>
        </article>
      </div>
    </section>

    <!-- ================= OFFRES ================= -->
    <section id="offres" class="dk-section dk-offres">
      <div class="dk-offres-head">
        <div class="dk-offres-intro">
          <span class="dk-reveal dk-pill">Formules &amp; tarifs</span>
          <h2 class="dk-reveal dk-h2">Des offres <span class="dk-mark-sm">claires</span> à chaque stade</h2>
          <p class="dk-reveal dk-p">Chaque formule est pensée pour délivrer une valeur mesurable, du conseil à l'acte jusqu'à l'abonnement qui vous protège au quotidien.</p>
        </div>
      </div>

      <!-- Filtres par catégorie -->
      <div class="offres-controls dk-reveal">
        <div class="offres-tabs" role="tablist" aria-label="Filtrer les offres">
          <button class="offre-tab active" data-target="all" role="tab">Tous</button>
          <button class="offre-tab" data-target="juridique" role="tab">Juridique</button>
          <button class="offre-tab" data-target="comptabilite" role="tab">Comptabilité</button>
          <button class="offre-tab" data-target="rh" role="tab">Paie & RH</button>
          <button class="offre-tab" data-target="flow" role="tab">Solutions Flow</button>
          <button class="offre-tab" data-target="finance" role="tab">Finance</button>
        </div>
      </div>

      <!-- Grille d'offres : rendue côté serveur (onglet « Tous »), le JS la régénère au changement d'onglet. -->
      <div class="offres-grid" id="offresGrid" data-ssr="1">
        @include('partials.offres-grid')
      </div>
    </section>

    <!-- ================= MES DEVIS ================= -->
    <section id="mes-devis" class="dk-section dk-devis">
      <div class="dk-reveal dk-devis-box">
        <div class="dk-devis-icon"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#000000" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h8l4 4v14H6V3Z"></path><path d="M14 3v5h5M9 13h6M9 17h6"></path></svg></div>
        <div class="dk-devis-body">
          <span class="dk-devis-tag">Vos commandes</span>
          <h2 class="dk-devis-title">Mes devis</h2>
          <p class="dk-devis-text">Retrouvez ici tous les devis générés pendant votre session et validez-les pour confirmer votre commande.</p>
        </div>
        <div class="devis-container" id="devisContainer">
          <div class="devis-empty">
            <div class="empty-text">Aucun devis créé pour le moment</div>
            <a class="dk-btn dk-btn-primary dk-btn-lg" href="#offres">Découvrir nos offres</a>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= SITUATIONS TYPES ================= -->
    @php
      $dkCases = [
        ['service' => 'Création d’entreprise', 'name' => 'Awa', 'role' => 'veut ouvrir son salon de coiffure',
         'before' => 'Moi je veux juste ouvrir mon salon sans faire de bêtise. SARL, entreprise individuelle… franchement ', 'key' => 'je ne sais pas par où commencer', 'after' => ', et j’ai pas envie de payer deux fois parce que j’ai raté un papier.',
         'steps' => ['Immatriculation CEPICI, RCCM et DFE', 'Choix du régime fiscal adapté', 'Constitution du dossier juridique complet'],
         'price' => '150 000 à 500 000 FCFA HT', 'cta' => 'Voir l’offre', 'href' => '#offres', 'cat' => 'juridique'],
        ['service' => 'Comptabilité', 'name' => 'Koffi', 'role' => 'tient une boutique de pièces auto',
         'before' => 'Les factures sont dans un carton, la caisse dans un cahier. Et à chaque fin de mois, ', 'key' => 'je prie pour n’avoir rien oublié', 'after' => ' aux impôts. On ne peut pas gérer une boutique comme ça !',
         'steps' => ['Tenue comptable SYSCOHADA et télédéclarations DGI', 'Déclarations sociales CNPS', 'Alertes sur les échéances fiscales et sociales'],
         'price' => 'À partir de 100 000 FCFA HT / mois', 'cta' => 'Voir la formule', 'href' => '#offres', 'cat' => 'comptabilite'],
        ['service' => 'Contrôle fiscal', 'name' => 'Mariam', 'role' => 'dirige une petite agence de communication',
         'before' => 'L’avis de contrôle est arrivé un mardi matin. Je l’ai relu trois fois. Mes papiers existent, hein, mais ', 'key' => 'je ne savais pas quoi répondre', 'after' => ' ni dans quel ordre les sortir.',
         'steps' => ['Préparation du dossier et des justificatifs', 'Présence lors du contrôle sur site', 'Rédaction des réponses aux notifications'],
         'price' => '100 000 à 150 000 FCFA HT / jour', 'cta' => 'Voir l’offre', 'href' => '#offres', 'cat' => 'comptabilite'],
        ['service' => 'Financement', 'name' => 'Serge', 'role' => 'transforme du manioc en attiéké emballé',
         'before' => 'Les commandes arrivent, c’est la machine qui ne suit pas. La banque m’a demandé un business plan… ', 'key' => 'moi j’avais deux pages et beaucoup d’espoir', 'after' => '.',
         'steps' => ['Constitution du dossier bancaire complet', 'Préparation aux rendez-vous avec les banques', 'Accompagnement dans les négociations'],
         'price' => 'À partir de 500 000 FCFA HT + success fee', 'cta' => 'Voir l’offre', 'href' => '#offres', 'cat' => 'finance'],
        ['service' => 'Paie · RH Flow', 'name' => 'Fatou', 'role' => 'gère une équipe de douze personnes',
         'before' => 'La paie, c’était ', 'key' => 'tout mon dimanche', 'after' => '. Excel, la calculette, la CNPS… et le lundi, il y avait toujours quelqu’un pour me dire qu’il manquait quelque chose.',
         'steps' => ['Paie, CNPS, CMU et ITS', 'Bulletins et déclarations au même endroit', 'Un déploiement adapté à votre effectif'],
         'price' => 'Sur devis', 'cta' => 'Découvrir RH Flow', 'href' => '#digital', 'cat' => ''],
      ];
    @endphp
    <section id="testimonials" class="dk-section dk-cases">
      <div class="dk-cases-head">
        <span class="dk-reveal dk-pill">Situations types</span>
        <h2 class="dk-reveal dk-h2" style="max-width: 760px">Vous vous <span class="dk-thin">reconnaissez</span> ?</h2>
        <p class="dk-reveal dk-p" style="max-width: 620px; font-size: 16px">Cinq exemples pour illustrer ce que nous pouvons prendre en charge. Les personnes et les propos sont fictifs : ce ne sont pas des avis clients.</p>
      </div>
      <div class="dk-stack">
        @foreach($dkCases as $i => $s)
        <article class="dk-case{{ $i % 2 ? ' dk-case-dark' : '' }}" style="--i: {{ $i }}">
          <div class="dk-case-top"><span class="dk-case-label">Exemple fictif</span><span class="dk-case-service">{{ $s['service'] }}</span><span class="dk-case-count">0{{ $i + 1 }} / 0{{ count($dkCases) }}</span></div>
          <p class="dk-case-quote">« {{ $s['before'] }}<mark>{{ $s['key'] }}</mark>{{ $s['after'] }} »</p>
          <div class="dk-case-who"><span aria-hidden="true">{{ mb_substr($s['name'], 0, 1) }}</span><span><strong>{{ $s['name'] }}</strong>{{ $s['role'] }}</span></div>
          <div class="dk-case-foot">
            <ul>@foreach($s['steps'] as $st)<li>{{ $st }}</li>@endforeach</ul>
            <div class="dk-case-cta"><span>{{ $s['price'] }}</span><a class="dk-btn dk-btn-accent" href="{{ $s['href'] }}"@if($s['cat']) onclick="goToOffres('{{ $s['cat'] }}')"@endif>{{ $s['cta'] }}</a></div>
          </div>
        </article>
        @endforeach
      </div>
    </section>

    <!-- ================= SUITE FLOW ================= -->
    @php $dkFlows = config('dck.flow', []); $dkSuite = config('dck.suite_url'); @endphp
    <section id="digital" class="dk-digital">
      <div class="dk-digital-box">
        <div class="dk-digital-inner">

          <div class="dk-digital-head">
            <span class="dk-reveal dk-suite-badge"><img src="{{ asset('images/dk/flow/suite-flow.png') }}" alt="" width="28" height="28">LA SUITE <strong>FLOW</strong></span>
            <h2 class="dk-reveal dk-digital-title">Votre entreprise <span class="dk-digital-mark">digitalisée</span> dès aujourd'hui</h2>
            <p class="dk-reveal dk-digital-lead">Toute votre entreprise, une seule suite. Des outils pensés pour les PME ivoiriennes : conformité OHADA native, interface en français, synchronisés avec votre équipe d'experts DC-KNOWING.</p>
            <div class="dk-reveal dk-flowlogos">
              @foreach($dkFlows as $fl)
              <span><img src="{{ asset($fl['logo']) }}" alt="" width="44" height="44">{{ $fl['nom'] }}</span>
              @endforeach
            </div>
          </div>

          <div class="dk-digital-body">

            <!-- Maquettes flottantes -->
            <div class="dk-mock" aria-hidden="true">
              <div class="dk-floatB dk-mock-a">
                <div class="dk-mock-title"><img src="{{ asset('images/dk/flow/rh-flow.png') }}" alt="" width="30" height="30"><strong>RH Flow</strong></div>
                <div class="dk-mock-row"><span>Employés actifs</span><strong>47</strong></div>
                <div class="dk-mock-row"><span>Paie du mois</span><span class="dk-badge-ok">Validée</span></div>
                <div class="dk-mock-row"><span>Déclaration CNPS</span><span class="dk-badge-ok">Envoyée</span></div>
                <div class="dk-mock-row"><span>Alertes sociales</span><strong>0 en attente</strong></div>
              </div>

              <div class="dk-float dk-mock-b">
                <div class="dk-mock-head"><span class="dk-mock-title"><img src="{{ asset('images/dk/flow/compta-flow.png') }}" alt="" width="30" height="30"><strong>Compta Flow</strong></span><span class="dk-live"><span class="dk-dotred"></span>En direct</span></div>
                <div class="dk-chart">
                  @foreach([35, 60, 45, 78, 55, 88, 70] as $k => $h)
                  <span class="dk-bar{{ $k === 5 ? ' dk-bar-hi' : '' }}" style="height: {{ $h }}%; --k: {{ $k }}"></span>
                  @endforeach
                </div>
                <div class="dk-mock-row dk-mock-row-l"><span>Chiffre d'affaires</span><strong>142,5M FCFA</strong></div>
                <div class="dk-mock-row dk-mock-row-l"><span>Marge nette</span><strong style="color: #15803D">+23,4 %</strong></div>
                <div class="dk-mock-row dk-mock-row-l"><span>TVA à déclarer</span><strong>8,2M FCFA</strong></div>
                <div class="dk-mock-ringrow">
                  <div role="img" aria-label="Conformité OHADA 100 sur 100" class="dk-ring dk-mock-ring" style="--dk-p: 100%; --d: 52px"><span>100</span></div>
                  <span style="font-size: 12px; font-weight: 700">Conformité OHADA</span>
                </div>
              </div>

              <div class="dk-floatC dk-mock-c">
                <div class="dk-mock-title"><img src="{{ asset('images/dk/flow/sell-flow.png') }}" alt="" width="30" height="30"><strong>Sell Flow</strong></div>
                <div class="dk-mock-row"><span>Factures en attente</span><strong>12</strong></div>
                <div class="dk-mock-row"><span>Encaissé ce mois</span><strong>34,2M</strong></div>
                <div class="dk-mock-row"><span>Pipeline actif</span><strong>8 prospects</strong></div>
                <div class="dk-mock-ringrow">
                  <div role="img" aria-label="Taux de conversion 72 sur 100" class="dk-ring dk-mock-ring" style="--dk-p: 72%; --d: 46px"><span>72</span></div>
                  <span style="font-size: 12px; font-weight: 700">Taux de conversion</span>
                </div>
              </div>
            </div>

            <!-- Liste des modules : chaque carte est un vrai lien (solution si son URL est connue, sinon demande de démo) -->
            <div class="dk-flowlist">
              @foreach($dkFlows as $cle => $fl)
              @if(!empty($fl['url']))
              <a class="dk-flowrow dk-reveal" href="{{ $fl['url'] }}" target="_blank" rel="noopener" data-dck-solution="{{ $fl['nom'] }}">
              @else
              <a class="dk-flowrow dk-reveal" href="#contact" data-dck-demo="flow-{{ $cle }}" data-dck-solution="{{ $fl['nom'] }}">
              @endif
                <img src="{{ asset($fl['logo']) }}" alt="" width="56" height="56">
                <span class="dk-flowrow-text"><strong>{{ $fl['nom'] }}</strong><span>{{ $fl['description'] }}</span>@if(empty($fl['url']))<em>Demander une démo</em>@endif</span>
                <span class="dk-flowrow-go"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
              </a>
              @endforeach
              <div class="dk-flow-cta">
                <a class="dk-btn dk-btn-flow dk-btn-lg" href="#contact" data-dck-demo="suite-flow">Réserver une démo</a>
                <a class="dk-btn dk-btn-flowline dk-btn-lg" href="{{ $dkSuite }}" target="_blank" rel="noopener">Découvrir la Suite Flow</a>
              </div>
            </div>

          </div>
        </div>
      </div>
      @include('partials.jsonld', ['data' => \App\Support\DonneesStructurees::suiteFlow()])
    </section>

    <!-- ================= CONTACT ================= -->
    <section id="contact" class="dk-contact">
      <div class="dk-contact-box dk-black-pad">
        <div aria-hidden="true" class="dk-glow dk-contact-glow"></div>

        <div class="dk-contact-left">
          <span class="dk-contact-tag">Parlons-en</span>
          <h2 class="dk-contact-title">Prêt à <span class="dk-mark-yellow-c">démarrer</span>&nbsp;?</h2>
          <p class="dk-contact-lead">Prenez rendez-vous pour une consultation offerte de 30 minutes avec un expert du cabinet.</p>
          <div class="dk-hotline">
            <span class="dk-hotline-label">Pour plus d'infos</span>
            <div class="dk-hotline-nums"><a href="tel:+2252722421443">27 22 42 14 43</a><span aria-hidden="true">/</span><a href="tel:+2250767131993">07 67 13 19 93</a></div>
          </div>
          <div class="dk-contact-items">
            <div class="dk-contact-item">
              <span class="dk-contact-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#FFD700" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg></span>
              <span class="dk-contact-txt"><span class="dk-contact-k">Adresse</span>Siège : Cocody Riviera 2, Collège André Malraux, Abidjan, Côte d'Ivoire</span>
            </div>
            <div class="dk-contact-item">
              <span class="dk-contact-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#FFD700" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m4 7 8 6 8-6"></path></svg></span>
              <span class="dk-contact-txt"><span class="dk-contact-k">Email</span><a href="mailto:infos@dc-knowing.com">infos@dc-knowing.com</a></span>
            </div>
          </div>
        </div>

        <form class="dk-reveal dk-contact-form" id="contactForm">
          <div class="dk-form-head">
            <strong>Réserver ma consultation</strong>
            <span>Gratuite · 30 minutes · sans engagement</span>
          </div>
          <div class="dk-form-grid">
            <label>Nom complet<input class="dk-in-field" type="text" name="nom" placeholder="Jean Dupont" required></label>
            <label>Email<input class="dk-in-field" type="email" name="email" placeholder="jean@entreprise.com" required></label>
            <label>Téléphone<input class="dk-in-field" type="tel" name="telephone" placeholder="+225 XX XX XX XX XX"></label>
            <label>Entreprise<input class="dk-in-field" type="text" name="entreprise" placeholder="Nom de votre structure"></label>
          </div>
          <label>Service souhaité<select class="dk-in-field" name="service">
            <option value="">Choisir un service</option>
            <option>Juridique &amp; Corporate</option><option>Comptabilité &amp; Finance</option><option>CGA (Centre de Gestion Agréé)</option>
            <option>Paie &amp; RH</option><option>La Suite Flow</option><option>Formation professionnelle</option><option>Levée de fonds</option>
          </select></label>
          <label>Votre besoin<textarea class="dk-in-field" name="besoin" rows="4" placeholder="Décrivez brièvement votre projet ou besoin..." style="padding: 12px 16px; min-height: 104px; resize: vertical"></textarea></label>
          <button type="submit" class="dk-btn dk-btn-accent dk-btn-lg" id="contactSubmitBtn" style="width: 100%">Envoyer ma demande <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></button>
        </form>

      </div>
    </section>

    @include('partials.dk-footer')

  </div><!-- /#app -->

  <!-- Assistant DC-KNOWING (réponses via /api/chat) -->
  <button type="button" class="chatbot-trigger" id="chatbotTrigger"
    aria-label="Ouvrir l'assistant DC-KNOWING" aria-expanded="false" aria-controls="chatbotWindow">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
      <path d="M20 2H4C2.9 2 2 2.9 2 4V22L6 18H20C21.1 18 22 17.1 22 16V4C22 2.9 21.1 2 20 2ZM20 16H6L4 18V4H20V16Z"
        fill="currentColor" />
    </svg>
  </button>

  <div class="chatbot-window" id="chatbotWindow" role="dialog" aria-modal="true" aria-labelledby="chatbotTitle">
    <div class="chatbot-header">
      <div class="chatbot-header-left">
        <div class="chatbot-avatar" aria-hidden="true">DC</div>
        <div>
          <div class="chatbot-title" id="chatbotTitle">Assistant DC-KNOWING</div>
          <div class="chatbot-status" role="status" aria-live="polite">En ligne</div>
        </div>
      </div>
      <div class="chat-header-actions">
        <button type="button" class="chatbot-new" id="chatbotNew" title="Nouvelle conversation" aria-label="Nouvelle conversation">↺</button>
        <button type="button" class="chatbot-close" id="chatbotClose" aria-label="Fermer l'assistant">×</button>
      </div>
    </div>
    <div class="chatbot-messages" role="log" aria-label="Conversation">
      <div class="chatbot-message bot">
        <div class="chatbot-message-content">
          Bonjour ! <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-hand"></use></svg> Comment puis-je vous aider aujourd'hui ?
        </div>
      </div>
    </div>
    <div class="chatbot-input-container">
      <input type="text" class="chatbot-input" placeholder="Posez votre question..." maxlength="500"
        aria-label="Votre message" autocomplete="off">
      <button type="button" class="chatbot-send" aria-label="Envoyer le message">→</button>
    </div>
    <div class="chatbot-footer">
      Réponses indicatives, à confirmer avec un conseiller
    </div>
  </div>

  <!-- Modal Souscription -->
  <div class="modal-overlay" id="modalOverlay">
    <div class="modal-container">
      <div class="modal-header">
        <div class="modal-tag">Nouvelle souscription</div>
        <h3 class="modal-title" id="modalTitle">Souscrire à cette offre</h3>
        <button class="modal-close" id="modalClose">×</button>
      </div>

      <div class="modal-steps">
        <div class="step active" data-step="1">
          <div class="step-dot">1</div>
          <div class="step-label">Offre</div>
        </div>
        <div class="step" data-step="2">
          <div class="step-dot">2</div>
          <div class="step-label">Identité</div>
        </div>
        <div class="step" data-step="3">
          <div class="step-dot">3</div>
          <div class="step-label">Détails</div>
        </div>
        <div class="step" data-step="4">
          <div class="step-dot">4</div>
          <div class="step-label">Récapitulatif</div>
        </div>
      </div>

      <div class="modal-body" id="modalBody">
        <!-- Contenu généré dynamiquement par JS -->
      </div>

      <div class="modal-footer" id="modalFooter">
        <!-- Boutons générés dynamiquement par JS -->
      </div>
    </div>
  </div>

  <!-- Modal Devis Detail -->
  <div class="modal-overlay" id="devisModal">
    <div class="modal-container modal-devis">
      <button class="modal-close" id="devisModalClose">×</button>
      <div id="devisModalContent"></div>
    </div>
  </div>

  <!-- Notification -->
  <div class="notification" id="notification">
    <div class="notification-dot"></div>
    <div class="notification-text" id="notificationText"></div>
  </div>


  <script>
    // =============================================
    // DC-KNOWING : JavaScript Principal
    // Curseur élastique lerp + Animations fluides
    // =============================================

    // ── CONFIGURATION & DONNÉES ──
    // Catalogue des offres : config/offres_catalogue.php (même source que la grille HTML serveur).
    const DCK_CATALOGUE = @json(\App\Support\OffresCatalogue::pourJs());
    const OFFRES_DATA = DCK_CATALOGUE.offres;

    let currentModalStep = 1;
    let currentOffreData = null;
    let formData = {};
    let sessionDevis = [];

    // ════════════════════════════════════════════
    // INITIALISATION
    // ════════════════════════════════════════════
    document.addEventListener('DOMContentLoaded', () => {
      initOffres();
      initFiltres();
      initSmoothLinks();
      loadSessionDevis();
      renderDevisList();

      document.getElementById('contactForm')?.addEventListener('submit', handleContactSubmit);
      document.getElementById('modalClose')?.addEventListener('click', closeModal);
      document.getElementById('devisModalClose')?.addEventListener('click', closeDevisModal);
      document.getElementById('modalOverlay')?.addEventListener('click', e => {
        if (e.target.id === 'modalOverlay') closeModal();
      });
      document.getElementById('devisModal')?.addEventListener('click', e => {
        if (e.target.id === 'devisModal') closeDevisModal();
      });
    });









    // ════════════════════════════════════════════
    // LIENS LISSES (ancres)
    // ════════════════════════════════════════════
    function initSmoothLinks() {
      document.querySelectorAll('a[href^="#"]').forEach(link => {
        link.addEventListener('click', e => {
          const target = document.querySelector(link.getAttribute('href'));
          if (!target) return;
          e.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
      });
    }



    // ════════════════════════════════════════════
    // OFFRES
    // ════════════════════════════════════════════
    //  Initialisation
    // Au chargement, la grille « Tous » est déjà rendue côté serveur
    // (partials/offres-grid) : on n'anime que la grille tarifaire mobile.
    function initOffres() {
      const grid = document.getElementById('offresGrid');
      if (grid && grid.dataset.ssr === '1' && grid.children.length) {
        initTarifMobileStory();
        return;
      }
      renderOffres();
    }


    function renderOffres(filters = { categorie: 'all' }) {
      const grid = document.getElementById('offresGrid');
      if (!grid) return;


      let filtered = OFFRES_DATA;
      if (filters.categorie !== 'all') {
        filtered = filtered.filter(o => {
          // Supporte categories (array) ET categorie (string unique)
          if (o.categories) return o.categories.includes(filters.categorie);
          return o.categorie === filters.categorie;
        });
      }


      // Toujours garder les 3 formules + grille en haut quand on est sur TOUS ou COMPTABILITÉ
      const showGrille = filters.categorie === 'all' || filters.categorie === 'comptabilite';
      const formulesIds = DCK_CATALOGUE.formulesIds;
      const formules = showGrille ? filtered.filter(o => formulesIds.includes(o.id)) : [];
      const autres = filtered.filter(o => !formulesIds.includes(o.id));


      if (filtered.length === 0) {
        grid.innerHTML = '<div class="offres-empty">Aucune offre ne correspond à ces critères.</div>';
        return;
      }


      grid.innerHTML = [
        ...formules.map(o => renderCard(o)),
        ...autres.map(o => renderCard(o))
      ].join('');


      if (showGrille) {
        grid.innerHTML += renderGrilleTarifaire();
      }

      initTarifMobileStory();
    }


    function iconSVG(name, extraClass = '') {
      const classes = 'icon icon-' + name + (extraClass ? ' ' + extraClass : '');
      return '<svg class="' + classes + '" aria-hidden="true" focusable="false"><use href="#icon-' + name + '"></use></svg>';
    }

    // Échappe un texte inséré en HTML (les données viennent de la config).
    function escHTML(s) {
      return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // Même balisage que partials/offres-grid.blade.php.
    function renderCard(o) {
      const isFormule = o.iconeCls !== undefined;
      const prixAffichage = o.prixMin === 0 && o.prixMax === 0
        ? '<div class="offre-price"><span class="price-value">Sur devis</span></div>'
        : o.prixMax > 0 && o.prixMin !== o.prixMax
          ? '<div class="offre-price"><span class="price-value">' + o.prixMin.toLocaleString('fr-FR') + ' – ' + o.prixMax.toLocaleString('fr-FR') + '</span><span class="price-unit">' + escHTML(o.unite) + '</span></div>'
          : '<div class="offre-price"><span class="price-value">Dès ' + o.prixMin.toLocaleString('fr-FR') + '</span><span class="price-unit">' + escHTML(o.unite) + '</span></div>';


      const ctaText = escHTML(o.cta || 'Souscrire →');
      // Lien de navigation réel quand l'offre renvoie vers une page, sinon bouton d'action.
      const ctaHTML = o.ctaUrl
        ? '<a class="btn-primary offre-cta" href="' + escHTML(o.ctaUrl) + '">' + ctaText + '</a>'
        : '<button class="btn-primary offre-cta" onclick="openSouscriptionModal(\'' + o.id + '\')">' + ctaText + '</button>';


      const iconNames = { 'ico-shield': 'shield', 'ico-chart': 'chart', 'ico-crown': 'crown' };
      const iconName = iconNames[o.iconeCls];
      const iconeBlock = iconName ? '<div class="offre-icone">' + iconSVG(iconName) + '</div>' : '';
      const cibleBlock = o.clientCible ? '<div class="offre-cible">' + escHTML(o.clientCible) + '</div>' : '';


      let featuresHTML = '<ul class="offre-features">';
      if (o.prefixe && o.features) {
        featuresHTML += '<li class="prefixe-item">' + escHTML(o.prefixe) + '</li>';
      }
      if (o.features) {
        featuresHTML += o.features.map(f => '<li>' + iconSVG('check') + '<span>' + escHTML(f) + '</span></li>').join('');
      }
      featuresHTML += '</ul>';


      return '<div class="offre-card' + (o.recommended ? ' recommended' : '') + (isFormule ? ' formule-card' : '') + '" data-offre-id="' + o.id + '">' +
        iconeBlock +
        '<div class="offre-tier">' + escHTML(o.tier) + '</div>' +
        '<div class="offre-name">' + escHTML(o.nom) + '</div>' +
        '<div class="offre-tagline">' + escHTML(o.tagline) + '</div>' +
        cibleBlock +
        prixAffichage +
        featuresHTML +
        ctaHTML +
        '</div>';
    }


    //  Grille tarifaire par profil
    const GRILLE_TARIFAIRE = DCK_CATALOGUE.grille;


    function renderGrilleMobileStory() {
      const formules = DCK_CATALOGUE.grilleFormules;

      return '<div class="grille-mobile-story">' +
        '<p class="tarif-mobile-intro">Faites défiler : le profil reste visible pendant que ses formules apparaissent une à une.</p>' +

        GRILLE_TARIFAIRE.map((row, profileIndex) => {
          const formulesHtml = formules.map((formule, formuleIndex) => {
            const prix = row[formule.key];
            const indisponible = prix === 'Non proposé';
            const prixAffiche = indisponible ? 'Non inclus pour ce profil' : prix;

            return '<div class="tarif-formule' + (indisponible ? ' is-unavailable' : '') + '">' +
              '<span class="tarif-formule-eyebrow">Formule ' + String(formuleIndex + 1).padStart(2, '0') + '</span>' +
              '<h5 class="tarif-formule-name">' + escHTML(formule.name) + '</h5>' +
              '<strong class="tarif-formule-price">' + escHTML(prixAffiche) + '</strong>' +
              '<p class="tarif-formule-description">' + escHTML(formule.description) + '</p>' +
              '</div>';
          }).join('');

          return '<article class="tarif-profile-step">' +
            '<div class="tarif-profile-sticky">' +
            '<span class="tarif-profile-index">Profil client</span>' +
            '<h4 class="tarif-profile-name">' + escHTML(row.profil) + '</h4>' +
            '<p class="tarif-profile-ca">' + escHTML(row.ca) + '</p>' +
            '<div class="tarif-profile-progress"><span></span><span></span><span></span></div>' +
            '</div>' +
            '<div class="tarif-formules">' + formulesHtml + '</div>' +
            '</article>';
        }).join('') +

        '</div>';
    }

    function renderGrilleTarifaire() {
      return '<div class="grille-tarifaire">' +
        '<h3 class="grille-title">Grille tarifaire (FCFA HT / mois)</h3>' +

        '<div class="grille-scroll">' +
        '<table class="grille-table">' +
        '<thead><tr>' +
        '<th>Profil client</th><th>Chiffre d’affaires</th><th>Essentielle</th><th>Croissance</th><th>Premium</th>' +
        '</tr></thead>' +

        '<tbody>' +
        GRILLE_TARIFAIRE.map(row =>
          '<tr>' +
          '<td><strong>' + escHTML(row.profil) + '</strong></td>' +
          '<td>' + escHTML(row.ca) + '</td>' +
          '<td>' + escHTML(row.essentielle) + '</td>' +
          '<td>' + escHTML(row.croissance) + '</td>' +
          '<td>' + escHTML(row.premium) + '</td>' +
          '</tr>'
        ).join('') +
        '</tbody></table></div>' +

        renderGrilleMobileStory() +

        '<p class="grille-note">' + escHTML(DCK_CATALOGUE.grilleNote) + '</p>' +
        '</div>';
    }

    function initTarifMobileStory() {
      const grid = document.getElementById('offresGrid');
      if (!grid) return;

      if (grid._tarifStoryObserver) {
        grid._tarifStoryObserver.disconnect();
        grid._tarifStoryObserver = null;
      }

      const formules = grid.querySelectorAll('.tarif-formule');
      const mobile = window.matchMedia('(max-width: 767px)').matches;
      const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

      if (!mobile || reducedMotion || !('IntersectionObserver' in window)) {
        formules.forEach(formule => formule.classList.add('is-visible'));
        return;
      }

      const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        });
      }, { threshold: 0.35, rootMargin: '0px 0px -10% 0px' });

      formules.forEach(formule => observer.observe(formule));
      grid._tarifStoryObserver = observer;
    }

    let tarifStoryResizeTimer;
    window.addEventListener('resize', () => {
      clearTimeout(tarifStoryResizeTimer);
      tarifStoryResizeTimer = setTimeout(initTarifMobileStory, 160);
    });



    function initFiltres() {
      const tabs = document.querySelectorAll('.offre-tab');


      tabs.forEach(tab => {
        tab.addEventListener('click', () => {
          tabs.forEach(t => t.classList.remove('active'));
          tab.classList.add('active');
          const target = tab.dataset.target;
          renderOffres({ categorie: target });
        });
      });
    }

    // ════════════════════════════════════════════
    // MODAL SOUSCRIPTION
    // ════════════════════════════════════════════
    function openSouscriptionModal(offreId) {
      currentOffreData = OFFRES_DATA.find(o => o.id === offreId);
      if (!currentOffreData) return;

      currentModalStep = 1;
      formData = { offre: currentOffreData };

      document.getElementById('modalTitle').textContent = `Souscrire : ${currentOffreData.nom}`;
      renderModalStep();

      const overlay = document.getElementById('modalOverlay');
      overlay.classList.add('open');
      // Focus trap léger
      overlay.querySelector('.modal-btn-primary')?.focus();
    }

    function renderModalStep() {
      document.querySelectorAll('.step').forEach((step, i) => {
        step.classList.remove('active', 'done');
        if (i + 1 < currentModalStep) step.classList.add('done');
        if (i + 1 === currentModalStep) step.classList.add('active');
      });

      const body = document.getElementById('modalBody');
      const footer = document.getElementById('modalFooter');

      // Micro-animation du body
      body.style.opacity = '0';
      body.style.transform = 'translateY(10px)';
      body.style.transition = 'opacity 0.25s ease, transform 0.25s ease';

      const inputStyle = `
    background:var(--noir);border:1px solid var(--ligne);padding:12px;
    color:var(--blanc);font-family:var(--dck-font-body);font-size:14px;
    outline:none;width:100%;transition:border-color .3s;
  `;
      const labelStyle = `
    font-size:11px;letter-spacing:1px;text-transform:uppercase;
    color:var(--dck-text-muted);font-weight:500;margin-bottom:6px;display:block;
  `;

      switch (currentModalStep) {
        case 1:
          body.innerHTML = `
        <h4 style="font-size:18px;font-weight:600;margin-bottom:16px;">Offre sélectionnée</h4>
        <div style="background:rgba(255,215,0,0.05);border:1px solid var(--ligne);padding:24px;margin-bottom:24px;">
          <div style="font-size:14px;color:var(--dck-accent-text);font-weight:600;margin-bottom:8px;">${currentOffreData.nom}</div>
          <div style="font-size:13px;color:var(--dck-text-muted);margin-bottom:16px;">${currentOffreData.tagline}</div>
          <div style="font-size:28px;font-weight:700;color:#000;">
            ${(() => {
              const o = currentOffreData, fmt = n => Number(n).toLocaleString('fr-FR');
              if (!(o.prixMin > 0)) return 'Sur devis';
              return o.prixMax > 0 && o.prixMax !== o.prixMin ? fmt(o.prixMin) + ' – ' + fmt(o.prixMax) + ' FCFA' : (o.prixMax === o.prixMin ? '' : 'Dès ') + fmt(o.prixMin) + ' FCFA';
            })()}
            ${currentOffreData.prixMin > 0 ? `<span style="font-size:12px;font-weight:400;color:var(--dck-text-subtle);margin-left:8px;">${currentOffreData.unite}</span>` : ''}
          </div>
        </div>
        <p style="font-size:14px;color:var(--dck-text-muted);line-height:1.7;">
          Vous êtes sur le point de souscrire à cette offre. Remplissez les informations suivantes pour générer votre devis personnalisé.
        </p>`;
          footer.innerHTML = `
        <button class="modal-btn modal-btn-secondary" onclick="closeModal()">Annuler</button>
        <button class="modal-btn modal-btn-primary"   onclick="nextModalStep()">Suivant →</button>`;
          break;

        case 2:
          body.innerHTML = `
        <h4 style="font-size:18px;font-weight:600;margin-bottom:20px;">Informations d'identité</h4>
        <div class="modal-form-row">
          <div><label style="${labelStyle}">Nom complet</label>
            <input type="text" id="inputNom" placeholder="Jean Dupont" style="${inputStyle}" value="${formData.nom || ''}"></div>
          <div><label style="${labelStyle}">Email</label>
            <input type="email" id="inputEmail" placeholder="jean@entreprise.com" style="${inputStyle}" value="${formData.email || ''}"></div>
        </div>
        <div class="modal-form-row">
          <div><label style="${labelStyle}">Téléphone</label>
            <input type="tel" id="inputTel" placeholder="+225 XX XX XX XX XX" style="${inputStyle}" value="${formData.tel || ''}"></div>
          <div><label style="${labelStyle}">Entreprise</label>
            <input type="text" id="inputEntreprise" placeholder="Nom de votre structure" style="${inputStyle}" value="${formData.entreprise || ''}"></div>
        </div>
        <div><label style="${labelStyle}">Forme juridique</label>
          <select id="inputForme" style="${inputStyle}">
            <option value="">Sélectionner...</option>
            ${['SARL', 'SAS', 'SA', 'ONG', 'EI', 'Autre'].map(f =>
            `<option value="${f}" ${formData.forme === f ? 'selected' : ''}>${f === 'ONG' ? 'ONG / Association' : f === 'EI' ? 'Entreprise Individuelle' : f}</option>`
          ).join('')}
          </select>
        </div>`;
          footer.innerHTML = `
        <button class="modal-btn modal-btn-secondary" onclick="prevModalStep()">← Retour</button>
        <button class="modal-btn modal-btn-primary"   onclick="nextModalStep()">Suivant →</button>`;

          // Focus sur premier champ après animation
          setTimeout(() => document.getElementById('inputNom')?.focus(), 300);
          break;

        case 3:
          body.innerHTML = `
        <h4 style="font-size:18px;font-weight:600;margin-bottom:20px;">Détails de votre projet</h4>
        <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:16px;">
          <label style="${labelStyle}">Objet de la demande</label>
          <textarea id="inputObjet" placeholder="Décrivez brièvement votre besoin ou projet..." rows="5"
            style="${inputStyle}resize:none;">${formData.objet || ''}</textarea>
        </div>
        <div style="display:flex;flex-direction:column;gap:6px;">
          <label style="${labelStyle}">Date de démarrage souhaitée</label>
          <input type="date" id="inputDate" style="${inputStyle}" value="${formData.dateDemarrage || ''}">
        </div>`;
          footer.innerHTML = `
        <button class="modal-btn modal-btn-secondary" onclick="prevModalStep()">← Retour</button>
        <button class="modal-btn modal-btn-primary"   onclick="nextModalStep()">Suivant →</button>`;
          break;

        case 4: {
          const tva = currentOffreData.prix > 0 ? Math.round(currentOffreData.prix * 0.18) : 0;
          const ttc = currentOffreData.prix + tva;
          const fmt = n => Number(n).toLocaleString('fr-FR');
          const rangeLabel = currentOffreData.prixMin > 0
            ? (currentOffreData.prixMax > 0 && currentOffreData.prixMax !== currentOffreData.prixMin
                ? `${fmt(currentOffreData.prixMin)} à ${fmt(currentOffreData.prixMax)} FCFA ${currentOffreData.unite || 'HT'}`
                : `${currentOffreData.prixMax === currentOffreData.prixMin ? '' : 'Dès '}${fmt(currentOffreData.prixMin)} FCFA ${currentOffreData.unite || 'HT'}`)
            : 'Tarif sur devis personnalisé';
          body.innerHTML = `
        <h4 style="font-size:18px;font-weight:600;margin-bottom:20px;">Récapitulatif</h4>
        <div style="background:var(--noir);border:1px solid var(--ligne);padding:24px;margin-bottom:24px;">
          <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:var(--dck-accent-text);font-weight:600;margin-bottom:16px;">Détails du devis</div>
          ${[
              ['Offre', currentOffreData.nom],
              ['Client', formData.nom],
              ['Entreprise', `${formData.entreprise} (${formData.forme || 'Non précisé'})`],
            ].map(([k, v]) => `
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--dck-line);font-size:13px;">
              <span style="color:var(--dck-text-muted);">${k}</span>
              <span style="font-weight:600;">${v}</span>
            </div>`).join('')}
          ${currentOffreData.prix > 0 ? `
            <div style="display:flex;justify-content:space-between;padding:12px 0 8px;font-size:13px;margin-top:16px;">
              <span style="color:var(--dck-text-muted);">Montant HT</span>
              <span style="font-weight:600;">${currentOffreData.prix.toLocaleString('fr-FR')} FCFA</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--dck-line);font-size:13px;">
              <span style="color:var(--dck-text-muted);">TVA 18%</span>
              <span style="font-weight:600;">${tva.toLocaleString('fr-FR')} FCFA</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:12px 0 0;font-size:20px;font-weight:700;">
              <span>Total TTC</span>
              <span style="background:var(--dck-accent-text-gradient);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">${ttc.toLocaleString('fr-FR')} FCFA</span>
            </div>` : `
            <div style="padding:12px 0;margin-top:16px;text-align:center;color:var(--dck-accent-text);font-weight:600;">${rangeLabel}</div>`}
        </div>
        <p style="font-size:12px;color:var(--dck-text-subtle);line-height:1.7;font-style:italic;">
          En validant ce devis, vous confirmez les informations fournies. Un membre de l'équipe DC-KNOWING vous contactera sous 24h.
        </p>`;
          footer.innerHTML = `
        <button class="modal-btn modal-btn-secondary" onclick="prevModalStep()">← Retour</button>
        <button class="modal-btn modal-btn-primary"   onclick="validerDevis()">Valider le devis →</button>`;
          break;
        }
      }

      // Lance le fade-in du body
      requestAnimationFrame(() => {
        requestAnimationFrame(() => {
          body.style.opacity = '1';
          body.style.transform = 'translateY(0)';
        });
      });
    }

    function nextModalStep() {
      if (currentModalStep === 2) {
        formData.nom = document.getElementById('inputNom')?.value.trim();
        formData.email = document.getElementById('inputEmail')?.value.trim();
        formData.tel = document.getElementById('inputTel')?.value.trim();
        formData.entreprise = document.getElementById('inputEntreprise')?.value.trim();
        formData.forme = document.getElementById('inputForme')?.value;

        if (!formData.nom || !formData.email || !formData.entreprise) {
          showNotification('Veuillez remplir tous les champs obligatoires', 'error');
          // Shake léger sur les champs vides
          ['inputNom', 'inputEmail', 'inputEntreprise'].forEach(id => {
            const el = document.getElementById(id);
            if (el && !el.value.trim()) {
              el.style.borderColor = '#E74C3C';
              el.style.animation = 'shake 0.3s ease';
              setTimeout(() => { el.style.borderColor = ''; el.style.animation = ''; }, 600);
            }
          });
          return;
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) {
          showNotification('Veuillez saisir une adresse e-mail valide', 'error');
          const el = document.getElementById('inputEmail');
          if (el) {
            el.style.borderColor = '#E74C3C';
            el.style.animation = 'shake 0.3s ease';
            el.focus();
            setTimeout(() => { el.style.borderColor = ''; el.style.animation = ''; }, 600);
          }
          return;
        }
      }

      if (currentModalStep === 3) {
        formData.objet = document.getElementById('inputObjet')?.value.trim();
        formData.dateDemarrage = document.getElementById('inputDate')?.value;
      }

      currentModalStep++;
      renderModalStep();
    }

    function prevModalStep() {
      currentModalStep--;
      renderModalStep();
    }

    function validerDevis() {
      const btn = document.querySelector('.modal-footer .modal-btn-primary');
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Traitement...';
      }

      const devisId = 'DEV-' + Date.now();
      const devis = {
        id: devisId,
        date: new Date().toLocaleDateString('fr-FR'),
        offre: currentOffreData.nom,
        offre_id: currentOffreData.id,
        categorie: currentOffreData.categorie,
        client: formData.nom,
        email: formData.email,
        tel: formData.tel,
        entreprise: formData.entreprise,
        forme: formData.forme,
        objet: formData.objet || '',
        dateDemarrage: formData.dateDemarrage || '',
        montant: currentOffreData.prix,
        unite: currentOffreData.unite,
        statut: 'pending'
      };

      const controller = new AbortController();
      const timer = setTimeout(() => controller.abort(), 15000);

      // Envoi au serveur pour notification mail
      fetch('{{ route("quote.submit") }}', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(devis),
        signal: controller.signal
      })
        .then(response => response.json().catch(() => ({})))
        .then(data => {
          if (data.success) {
            // Devis « Assistance à la formalisation » : un dossier de création est ouvert (suivi en ligne).
            if (data.dossier && data.dossier.suivi_url) {
              devis.dossierRef = data.dossier.reference;
              devis.suiviUrl = data.dossier.suivi_url;
            }
            sessionDevis.push(devis);
            saveSessionDevis();
            renderDevisList();
            closeModal();
            showNotification(devis.suiviUrl ? 'Devis envoyé. Dossier ' + devis.dossierRef + ' ouvert : suivez-le depuis « Mes devis ».' : 'Devis créé et envoyé par email avec succès !', 'success');
            if (typeof window.dckTrack === 'function') {
              window.dckTrack('request_quote', { offer_family: devis.categorie });
              window.dckTrack('generate_lead', { form_name: 'devis', offer_family: devis.categorie });
            }

            setTimeout(() => {
              document.getElementById('mes-devis')?.scrollIntoView({ behavior: 'smooth' });
            }, 500);
          } else {
            const errMsg = data.errors
              ? Object.values(data.errors).flat().join(' ')
              : (data.message || 'Impossible d\'envoyer la demande.');
            showNotification('Erreur : ' + errMsg, 'error');
          }
        })
        .catch(error => {
          console.error('Erreur:', error);
          const msg = error && error.name === 'AbortError'
            ? 'Délai dépassé (15 s). Vérifiez votre connexion ou appelez-nous.'
            : 'Erreur de connexion au serveur.';
          showNotification(msg, 'error');
        })
        .finally(() => {
          clearTimeout(timer);
          if (btn) {
            btn.disabled = false;
            btn.innerHTML = 'Valider le devis →';
          }
        });
    }

    function closeModal() {
      const overlay = document.getElementById('modalOverlay');
      overlay.classList.remove('open');
      currentModalStep = 1;
      formData = {};
      currentOffreData = null;
    }

    // ════════════════════════════════════════════
    // SESSION DEVIS
    // ════════════════════════════════════════════
    function saveSessionDevis() {
      sessionStorage.setItem('dc_knowing_devis', JSON.stringify(sessionDevis));
    }

    function loadSessionDevis() {
      const saved = sessionStorage.getItem('dc_knowing_devis');
      if (saved) {
        try { sessionDevis = JSON.parse(saved); }
        catch { sessionDevis = []; }
      }
    }

    function renderDevisList() {
      const container = document.getElementById('devisContainer');
      if (!container) return;

      if (sessionDevis.length === 0) {
        container.innerHTML = `
      <div class="devis-empty">
        <div class="empty-icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-document"></use></svg></div>
        <div class="empty-text">Aucun devis créé pour le moment</div>
        <a href="{{ route('services.offres') }}" class="btn-primary">Découvrir nos offres</a>
      </div>`;
        return;
      }

      const statusLabels = { pending: 'En attente', signed: 'Signé', cancelled: 'Annulé' };

      container.innerHTML = `
    <div class="devis-list">
      ${sessionDevis.map(d => `
        <div class="devis-item" onclick="openDevisDetail('${d.id}')">
          <div class="devis-id">${d.id}</div>
          <div class="devis-info">
            <div class="devis-name">${d.offre}</div>
            <div class="devis-details">${d.entreprise} • ${d.date}</div>
          </div>
          <div class="devis-status ${d.statut}">${statusLabels[d.statut]}</div>
          ${d.suiviUrl && /^\/creation\/suivi\?ref=|^https?:\/\/[^/]+\/creation\/suivi\?ref=/.test(d.suiviUrl) ? `<a class="btn-primary devis-suivi" href="${d.suiviUrl.replace(/"/g, '&quot;')}" onclick="event.stopPropagation()">Suivre mon dossier</a>` : ''}
        </div>`).join('')}
    </div>`;
    }

    function openDevisDetail(devisId) {
      const devis = sessionDevis.find(d => d.id === devisId);
      if (!devis) return;

      const tva = devis.montant > 0 ? Math.round(devis.montant * 0.18) : 0;
      const ttc = devis.montant + tva;
      const canSign = devis.statut === 'pending';
      const catLabel = {
        juridique: 'Service Juridique & Corporate',
        comptabilite: 'Comptabilité & Finance',
        rh: 'Gestion Paie & RH',
        flow: 'Solution Digitale Flow',
        finance: 'Structuration Financière'
      }[devis.categorie] || devis.categorie;

      const inputStyle = `
    width:100%;background:var(--noir);border:1px solid var(--ligne);
    padding:12px;color:var(--blanc);font-family:var(--dck-font-body);
    font-size:14px;outline:none;margin-bottom:8px;transition:border-color .3s;
  `;

      const content = `
    <div style="padding:32px;">
      <!-- En-tête -->
      <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:32px;padding-bottom:24px;border-bottom:1px solid var(--ligne);">
        <div>
          <div style="font-size:28px;font-weight:700;letter-spacing:2px;background:var(--dck-accent-text-gradient);-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:8px;display:inline-block;">DC-KNOWING</div>
          <div style="font-size:12px;color:var(--dck-text-subtle);line-height:1.7;">
            Cocody Riviera 2, Abidjan<br>
            infos@dc-knowing.com<br>
            +225 07 67 13 19 93
          </div>
        </div>
        <div style="text-align:right;">
          <div style="font-size:24px;font-weight:700;margin-bottom:8px;">${devis.statut === 'signed' ? 'FACTURE' : 'DEVIS'}</div>
          <div style="font-size:12px;color:var(--dck-text-muted);">N° ${devis.id}</div>
          <div style="font-size:12px;color:var(--dck-text-muted);">Date : ${devis.date}</div>
          <div style="font-size:12px;color:var(--dck-text-muted);margin-bottom:12px;">Validité : 30 jours</div>
          <div class="devis-status ${devis.statut}">${devis.statut === 'pending' ? 'En attente' : devis.statut === 'signed' ? 'Signé' : 'Annulé'}</div>
        </div>
      </div>

      <!-- Émetteur / Client -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:32px;margin-bottom:32px;padding-bottom:24px;border-bottom:1px solid var(--ligne);">
        <div>
          <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--dck-text-subtle);margin-bottom:8px;">Émetteur</div>
          <div style="font-size:16px;font-weight:600;margin-bottom:6px;">DC-KNOWING</div>
          <div style="font-size:12px;color:var(--dck-text-muted);line-height:1.6;">
            Cabinet agréé FDFP<br>Cocody Riviera 2, Abidjan CI<br>infos@dc-knowing.com
          </div>
        </div>
        <div>
          <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--dck-text-subtle);margin-bottom:8px;">Client</div>
          <div style="font-size:16px;font-weight:600;margin-bottom:6px;">${devis.client}</div>
          <div style="font-size:12px;color:var(--dck-text-muted);line-height:1.6;">
            ${devis.entreprise}<br>Forme : ${devis.forme}<br>${devis.email}<br>${devis.tel}
          </div>
        </div>
      </div>

      <!-- Table -->
      <table style="width:100%;margin-bottom:24px;border-collapse:collapse;">
        <thead>
          <tr style="border-bottom:1px solid var(--ligne);">
            ${['Désignation', 'Qté', 'Prix HT', 'Total HT'].map((h, i) => `
              <th style="text-align:${i === 0 ? 'left' : i === 1 ? 'center' : 'right'};padding:12px 0;
                font-size:11px;letter-spacing:1px;text-transform:uppercase;
                color:var(--dck-text-muted);font-weight:600;">${h}</th>`).join('')}
          </tr>
        </thead>
        <tbody>
          <tr style="border-bottom:1px solid var(--dck-line);">
            <td style="padding:16px 0;">
              <div style="font-weight:600;margin-bottom:4px;">${devis.offre}</div>
              <div style="font-size:11px;color:var(--dck-text-subtle);">${catLabel}</div>
              ${devis.objet ? `<div style="font-size:11px;color:var(--dck-text-subtle);margin-top:4px;">${devis.objet}</div>` : ''}
            </td>
            <td style="text-align:center;padding:16px 0;">1</td>
            <td style="text-align:right;padding:16px 0;">${devis.montant > 0 ? devis.montant.toLocaleString('fr-FR') + ' FCFA' : 'Sur devis'}</td>
            <td style="text-align:right;padding:16px 0;font-weight:600;">${devis.montant > 0 ? devis.montant.toLocaleString('fr-FR') + ' FCFA' : 'Sur devis'}</td>
          </tr>
        </tbody>
      </table>

      <!-- Totaux -->
      ${devis.montant > 0 ? `
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px;padding:16px 0;border-top:1px solid var(--ligne);">
          ${[
            ['Sous-total HT', devis.montant.toLocaleString('fr-FR') + ' FCFA'],
            ['TVA 18%', tva.toLocaleString('fr-FR') + ' FCFA'],
          ].map(([k, v]) => `
            <div style="display:flex;justify-content:space-between;width:300px;font-size:13px;">
              <span style="color:var(--dck-text-muted);">${k}</span>
              <span style="font-weight:600;">${v}</span>
            </div>`).join('')}
          <div style="display:flex;justify-content:space-between;width:300px;font-size:20px;font-weight:700;padding-top:8px;border-top:1px solid var(--ligne);">
            <span>Total TTC</span>
            <span style="background:var(--dck-accent-text-gradient);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">${ttc.toLocaleString('fr-FR')} FCFA</span>
          </div>
        </div>` : ''}

      <!-- Conditions -->
      <div style="margin-top:32px;padding:16px;background:rgba(255,215,0,0.05);border:1px solid var(--ligne);font-size:11px;color:var(--dck-text-muted);line-height:1.7;">
        <strong style="color:var(--dck-accent-text);">Conditions :</strong>
        Règlement par virement bancaire ou Mobile Money (Orange / MTN / Wave) à réception du devis signé.
        Validité 30 jours. DC-KNOWING, cabinet agréé FDFP, Abidjan, Côte d'Ivoire.
      </div>

      <!-- Signature -->
      ${canSign ? `
        <div style="margin-top:24px;padding:20px;background:var(--gris2);border:1px solid var(--ligne);">
          <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;color:var(--dck-accent-text);font-weight:600;margin-bottom:8px;">
            Signature électronique du client
          </div>
          <div style="font-size:11px;color:var(--dck-text-subtle);margin-bottom:12px;">
            En signant, vous acceptez les conditions générales et validez la commande.
          </div>
          <input type="text" id="signatureInput" placeholder="Tapez votre nom complet pour signer..."
            style="${inputStyle}">
          <div style="font-size:10px;color:var(--dck-text-subtle);font-style:italic;">
            Date : ${new Date().toLocaleDateString('fr-FR', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}
          </div>
        </div>
        <div style="margin-top:24px;display:flex;justify-content:flex-end;gap:12px;">
          <button class="modal-btn modal-btn-secondary" onclick="closeDevisModal()">Fermer</button>
          <button class="modal-btn modal-btn-primary"   onclick="signerDevis('${devis.id}')">Valider & Signer →</button>
        </div>` : `
        <div style="margin-top:24px;padding:16px;background:rgba(46,204,113,0.05);border:1px solid rgba(46,204,113,0.2);font-size:13px;color:rgba(46,204,113,0.9);text-align:center;">
          ${iconSVG('check')} Document signé électroniquement le ${devis.signedDate || devis.date}
        </div>
        <div style="margin-top:16px;display:flex;justify-content:flex-end;">
          <button class="modal-btn modal-btn-secondary" onclick="closeDevisModal()">Fermer</button>
        </div>`}
    </div>`;

      document.getElementById('devisModalContent').innerHTML = content;
      document.getElementById('devisModal').classList.add('open');
    }

    function signerDevis(devisId) {
      const signature = document.getElementById('signatureInput')?.value.trim();
      if (!signature) {
        showNotification('Veuillez taper votre nom complet pour signer', 'error');
        document.getElementById('signatureInput').style.borderColor = '#E74C3C';
        return;
      }

      const devis = sessionDevis.find(d => d.id === devisId);
      if (devis) {
        devis.statut = 'signed';
        devis.signedDate = new Date().toLocaleDateString('fr-FR');
        saveSessionDevis();
        renderDevisList();
        closeDevisModal();
        showNotification('Document signé ! Votre commande est confirmée.', 'success');
      }
    }

    function closeDevisModal() {
      document.getElementById('devisModal').classList.remove('open');
    }

    // ════════════════════════════════════════════
    // NOTIFICATIONS
    // ════════════════════════════════════════════
    function showNotification(message, type = 'info') {
      const notif = document.getElementById('notification');
      const text = document.getElementById('notificationText');
      const dot = notif?.querySelector('.notification-dot');

      if (!notif || !text || !dot) return;

      text.textContent = message;

      const colors = { success: '#2ECC71', error: '#E74C3C', info: '#FFD700' };
      dot.style.background = colors[type] || colors.info;

      // Reset animation si déjà visible
      notif.classList.remove('show');
      void notif.offsetWidth; // reflow
      notif.classList.add('show');

      clearTimeout(notif._hideTimer);
      notif._hideTimer = setTimeout(() => notif.classList.remove('show'), 4500);
    }

    // ════════════════════════════════════════════
    // CSS DYNAMIQUE : animation shake pour inputs
    // ════════════════════════════════════════════
    const styleSheet = document.createElement('style');
    styleSheet.textContent = `
  @keyframes shake {
    0%,100% { transform: translateX(0); }
    20%,60% { transform: translateX(-5px); }
    40%,80% { transform: translateX(5px); }
  }
`;
    document.head.appendChild(styleSheet);

    // ════════════════════════════════════════════
    // NAVIGATION DYNAMIQUE VERS OFFRES
    // ════════════════════════════════════════════
    function goToOffres(category) {
      const targetTab = document.querySelector(`.offre-tab[data-target="${category}"]`);
      if (targetTab) {
        targetTab.click();
      }
      const section = document.getElementById('offres');
      if (section) {
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }

    // ════════════════════════════════════════════
    // FORMULAIRE DE CONTACT : AJAX
    // ════════════════════════════════════════════
    function handleContactSubmit(e) {
      e.preventDefault();
      const form = e.target;
      const btn = document.getElementById('contactSubmitBtn');

      if (btn) {
        btn.disabled = true;
        btn.innerHTML = 'Envoi en cours...';
      }

      const formData = new FormData(form);
      const data = Object.fromEntries(formData.entries());

      const controller = new AbortController();
      const timer = setTimeout(() => controller.abort(), 15000);

      fetch('{{ route("contact.submit") }}', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(data),
        signal: controller.signal
      })
        .then(r => r.json().catch(() => ({})))
        .then(res => {
          if (res.success) {
            if (typeof window.dckTrack === 'function') window.dckTrack('generate_lead', { form_name: 'contact' });
            showNotification('Votre demande a été envoyée ! Nous vous contactons sous 24h.', 'success');
            form.reset();
          } else {
            const errMsg = res.errors ? Object.values(res.errors).flat().join(' ') : (res.message || 'Réessayez plus tard.');
            showNotification('Erreur : ' + errMsg, 'error');
          }
        })
        .catch(err => {
          console.error('Erreur:', err);
          const msg = err && err.name === 'AbortError'
            ? 'Délai dépassé (15 s). Vérifiez votre connexion ou appelez-nous.'
            : 'Erreur de connexion. Réessayez.';
          showNotification(msg, 'error');
        })
        .finally(() => {
          clearTimeout(timer);
          if (btn) { btn.disabled = false; btn.innerHTML = 'Envoyer ma demande →'; }
        });
    }


    // ============================================
    // IA DC-KNOWING : Moteur + Chatbot Actif
    // ============================================

    // -- ia-knowledge.js --
    //  IA DC-KNOWING : Base de connaissance & System Prompt

    const DC_KNOWING_KNOWLEDGE = {
      cabinet: {
        nom: "DC-KNOWING : Conseil & Assistance en Gestion des Entreprises",
        slogan: "Votre gestion entre de bonnes mains, votre énergie au service de votre croissance",
        creation: "Cabinet ivoirien de référence",
        stats: "Accompagnement d'entrepreneurs, TPE, PME et structures en croissance",
        localisation: "Abidjan, Côte d'Ivoire",
        email: "infos@dcknowing.com",
        emailCopie: "alexkoffi@dc-knowing.com, constant.keyman@dcknowing.com",
        telephone: "+225 27 22 42 14 43 / 07 67 13 19 93",
        whatsapp: "https://wa.me/2250767131993",
        reseaux: "Facebook (CabinetDCknowing), LinkedIn (DC-Knowing), TikTok (@dcknowing)",
        agrements: ["Conformité SYSCOHADA révisé", "Droit OHADA", "DGI (e-impôts)", "CNPS", "Centre de Gestion Agréé (CGA)"]
      },

      equipe: [
        { nom: "Keyman-Bi Irie Constant", role: "Directeur Général, Gérant du cabinet", specialite: "Décisions stratégiques" },
        { nom: "Foto Noël", role: "Expert-Comptable Diplômé", specialite: "Comptabilité, Fiscalité, Finance" },
        { nom: "M. Semeridiangone", role: "Expert-Comptable Diplômé", specialite: "IFG, Levées de fonds" },
        { nom: "Me Nékouresslaïme", role: "Notaire Partenaire", specialite: "Actes notariés, contrats" },
        { nom: "Williams", role: "Développeur, Chef de projet logiciel", specialite: "Solutions logicielles, ERP" },
        { nom: "Alex Mardochée", role: "Chef Projet IA & Digital", specialite: "Transformation digitale, IA, contenu" }
      ],

      pages: {
        accueil: { url: "/", titre: "Accueil DC-KNOWING", description: "Page d'accueil du cabinet" },
        services: {
          juridique: { url: "{{ route('services.offres') }}", titre: "Juridique & Corporate", description: "Création d'entreprises, modifications statutaires, secrétariat juridique" },
          creation: { url: "{{ route('services.creation') }}", titre: "Création d'entreprise", description: "Création SARL, SA, SAS, SASU, GIE, EI" },
          cga: { url: "{{ route('services.cga') }}", titre: "Centre de Gestion Agréé", description: "Réduction de 50 % de la TEE, conformité comptable et sociale" },
          formation: { url: "{{ route('services.formation') }}", titre: "Formation Professionnelle", description: "Programmes certifiés agréés FDFP" },
          modification: { url: "{{ route('services.modification') }}", titre: "Modifications statutaires", description: "Modifications de statuts, transferts de siège" },
          radiation: { url: "{{ route('services.radiation') }}", titre: "Radiation d'entreprise", description: "Radiation RCCM, dissolution" }
        },
        ancres: {
          offres: { url: "#offres", titre: "Offres et tarifs", description: "Toutes les formules et forfaits" },
          services_section: { url: "#services", titre: "Nos expertises", description: "Les services du cabinet" },
          digital: { url: "#digital", titre: "Transformation Digitale", description: "Accompagnement digital et solutions sur mesure" },
          contact: { url: "#contact", titre: "Formulaire de contact", description: "Nous écrire" },
          mes_devis: { url: "#mes-devis", titre: "Mes Devis", description: "Vos devis en cours" },
          experts: { url: "#experts", titre: "Notre équipe", description: "Les experts du cabinet" }
        }
      },

      services_description: {
        essentielle: "**Formule Essentielle** : Sécurisez vos bases : tenue comptable SYSCOHADA, télédéclarations fiscales (e-impôts DGI), déclarations sociales CNPS, assistance à la formalisation, veille sur les échéances. Pour entrepreneurs, TPE, activités en formalisation. Forfait mensuel accessible.",
        croissance: "**Formule Croissance** : Pilotez votre développement : tout Essentielle + tableaux de bord mensuels, suivi budgétaire, gestion prévisionnelle de trésorerie, états financiers annuels et liasse fiscale SYSCOHADA. Pour PME structurées en croissance.",
        premium: "**Formule Premium** : Votre direction financière externalisée (DFE) : tout Croissance + business plans, recherche de financement, contrôle de gestion, conseil et optimisation fiscale, assistance aux contrôles, participation aux comités de direction. Pour PME établies et projets d'investissement.",
        juridique: "Création d'entreprises (SARL, SA, SAS, SASU, GIE, EI), modifications statutaires, secrétariat juridique annuel, rédaction d'actes et PV d'assemblée.  Exception : Les contrats de bails ne sont pas pris en charge.",
        prestations: "Prestations ponctuelles : diagnostic initial (à partir de 100 000 FCFA), assistance formalisation (150 000-500 000 FCFA), états financiers annuels (à partir de 300 000 FCFA), business plan (à partir de 500 000 FCFA), montage dossier financement (à partir de 500 000 FCFA), assistance contrôle fiscal (100 000-150 000 FCFA/jour), formation (150 000-300 000 FCFA/jour), consultation (50 000-200 000 FCFA).",
        formation: "Programmes certifiés agréés FDFP en comptabilité, fiscalité, droit des affaires et management. Formations IA, bureautique, logiciels de gestion."
      },

      tarifs_rapides: {
        "essentielle_tpe": "100 000 – 150 000 FCFA HT/mois : Formule Essentielle pour TPE (CA < 50M)",
        "essentielle_pe": "150 001 – 200 000 FCFA HT/mois : Formule Essentielle pour Petite Entreprise (CA 50-200M)",
        "essentielle_pme": "200 000 – 500 000 FCFA HT/mois : Formule Essentielle pour PME (CA 200M-1Md)",
        "croissance_pe": "250 000 – 500 000 FCFA HT/mois : Formule Croissance pour Petite Entreprise",
        "croissance_pme": "500 001 – 1 000 000 FCFA HT/mois : Formule Croissance pour PME (RECOMMANDÉ)",
        "premium_pme": "1 000 000 – 1 500 000 FCFA HT/mois : Formule Premium (DFE)",
        "secretariat": "180 000 FCFA HT/an : Secrétariat Juridique Annuel",
        "diagnostic": "À partir de 100 000 FCFA HT : Diagnostic initial de gestion",
        "formalisation": "150 000 – 500 000 FCFA HT : Assistance à la formalisation",
        "etats_financiers": "À partir de 300 000 FCFA HT : États financiers annuels et liasse fiscale",
        "business_plan": "À partir de 500 000 FCFA HT : Business plan et étude de rentabilité",
        "financement": "À partir de 500 000 FCFA HT : Montage dossier de financement (+ success fee)",
        "controle_fiscal": "100 000 – 150 000 FCFA HT/jour : Assistance contrôle fiscal ou social",
        "formation": "150 000 – 300 000 FCFA HT/jour : Formation du personnel",
        "consultation": "50 000 – 200 000 FCFA HT : Consultation ponctuelle"
      },

      processus: [
        "Étape 1 : Premier échange gratuit pour comprendre votre activité et vos attentes",
        "Étape 2 : Diagnostic de votre situation comptable, fiscale et sociale",
        "Étape 3 : Proposition d'accompagnement sur mesure avec devis détaillé",
        "Étape 4 : Signature de la lettre de mission et démarrage de la collaboration"
      ],

      engagements: [
        "Interlocuteur dédié qui connaît votre dossier",
        "Confidentialité absolue de vos informations",
        "Respect strict des échéances légales, fiscales et sociales",
        "Honoraires clairs, définis à l'avance, sans frais cachés",
        "Points réguliers et livrables compréhensibles"
      ]
    };

    // -- ia-core.js --
    //  IA DC-KNOWING : Moteur Core (appels OpenRouter + parsing actions)

    const DC_IA_CONFIG = {
      model: 'meta-llama/llama-3.1-8b-instruct', // recommandé par OpenRouter
      maxTokens: 2000,
      temperature: 0.3,
      maxHistory: 20
    };

    //  Mémoire de conversation
    let _iaHistory = [];

    function iaGetHistory() { return _iaHistory; }
    function iaClearHistory() { _iaHistory = []; }

    function iaPushMessage(role, content) {
      _iaHistory.push({ role, content });
      if (_iaHistory.length > DC_IA_CONFIG.maxHistory * 2) {
        _iaHistory = _iaHistory.slice(-DC_IA_CONFIG.maxHistory * 2);
      }
    }

    //  Parser la réponse de l'IA pour détecter les actions
    // Accepte plusieurs formats :
    //   ACTION:navigate:#offres
    //   [ACTION:navigate:#offres]
    //   <action>navigate:#offres</action>
    //   iaNaviguerVers("#offres")
    function iaParseActions(text) {
      if (!text) return { actions: [], cleanText: '' };

      const actions = [];
      let cleanText = text;

      // Format 1 : ACTION:nomFonction:params (séparés par |)
      const actionRegex1 = /ACTION:(\w+):(.+?)(?:\n|$)/g;
      let match;
      while ((match = actionRegex1.exec(text)) !== null) {
        const [, name, rawParams] = match;
        actions.push({ name, params: rawParams.split('|').map(p => p.trim()) });
        cleanText = cleanText.replace(match[0], '');
      }

      // Format 2 : [ACTION:nomFonction:params]
      const actionRegex2 = /\[ACTION:(\w+):(.+?)\]/g;
      while ((match = actionRegex2.exec(text)) !== null) {
        const [, name, rawParams] = match;
        actions.push({ name, params: rawParams.split('|').map(p => p.trim()) });
        cleanText = cleanText.replace(match[0], '');
      }

      // Format 3 : Appels directs iaNaviguerVers("url"), iaGenererDevis(...), etc.
      const directCalls = [
        { pattern: /iaNaviguerVers\s*\(\s*["']([^"']+)["']\s*\)/g, name: 'navigate', extract: m => [m[1]] },
        { pattern: /iaSoumettreContact\s*\(\s*["']([^"']+)["']\s*,\s*["']([^"']+)["']\s*,\s*["']([^"']+)["']\s*,\s*["']([^"']+)["']\s*,\s*["']([^"']+)["']\s*\)/g, name: 'contact', extract: m => [m[1], m[2], m[3], m[4], m[5]] },
        { pattern: /iaRechercherInfos\s*\(\s*["']([^"']+)["']\s*\)/g, name: 'search', extract: m => [m[1]] },
      ];

      for (const call of directCalls) {
        while ((match = call.pattern.exec(text)) !== null) {
          actions.push({ name: call.name, params: call.extract(match) });
          cleanText = cleanText.replace(match[0], '');
        }
      }

      // Nettoyage final : supprimer tout ce qui ressemble à du code/action
      cleanText = sanitizeResponse(cleanText);

      return { actions, cleanText };
    }

    //  Nettoyer la réponse de tout résidu d'action ou de code
    function sanitizeResponse(text) {
      if (!text) return '';

      let clean = text;

      // Supprimer les lignes qui sont purement des actions
      clean = clean.replace(/^.*ACTION:.*$/gm, '');
      clean = clean.replace(/^.*\[ACTION:.*\]$/gm, '');
      clean = clean.replace(/^.*iaNaviguerVers\s*\(.+$/gm, '');
      clean = clean.replace(/^.*iaGenererDevis\s*\(.+$/gm, '');
      clean = clean.replace(/^.*iaSoumettreContact\s*\(.+$/gm, '');
      clean = clean.replace(/^.*iaRechercherInfos\s*\(.+$/gm, '');
      clean = clean.replace(/^.*<action>.*<\/action>.*$/gm, '');

      // Supprimer les blocs de code qui contiennent des appels de fonction
      clean = clean.replace(/```[\s\S]*?```/g, '');
      clean = clean.replace(/`[^`]*iaNaviguerVers[^`]*`/g, '');
      clean = clean.replace(/`[^`]*iaGenererDevis[^`]*`/g, '');

      // Supprimer les phrases qui disent d'utiliser des fonctions
      clean = clean.replace(/Vous pouvez (utiliser|appeler|cliquer sur|cliquer) .+/gi, '');
      clean = clean.replace(/Cliquez sur .+/gi, '');
      clean = clean.replace(/Utilisez (la fonction |le bouton |le lien ).+/gi, '');

      // Nettoyer les lignes vides multiples
      clean = clean.replace(/\n{3,}/g, '\n\n');

      return clean.trim();
    }

    //  Fallback : détecter l'intention de l'utilisateur si l'IA n'a pas utilisé d'action
    function detectFallbackAction(userMessage) {
      const msg = userMessage.toLowerCase().trim();

      // Mapping intention → action
      const patterns = [
        { keywords: ['offre', 'tarif', 'prix', 'formule', 'forfait', 'combien coûte', 'coût'], action: 'navigate', param: '#offres' },
        { keywords: ['créer', 'creation', 'création', 'immatriculer', 'enregistrer entreprise', 'mon entreprise', 'création entreprise'], action: 'navigate', param: 'creation' },
        { keywords: ['juridique', 'statuts', 'statut', 'rccm', 'forme juridique'], action: 'navigate', param: 'creation' },
        { keywords: ['cga', 'centre de gestion', 'agréé', 'optimisation fiscale'], action: 'navigate', param: 'cga' },
        { keywords: ['formation', 'former', 'apprendre', 'academy', 'fdfp'], action: 'navigate', param: 'formation' },
        { keywords: ['contact', 'contacter', 'joindre', 'écrire', 'appeler', 'téléphone', 'email', 'formulaire'], action: 'navigate', param: '#contact' },
        { keywords: ['devis', 'mes devis'], action: 'navigate', param: '#mes-devis' },
        { keywords: ['digital', 'flow', 'solution digitale', 'logiciel'], action: 'navigate', param: '#digital' },
        { keywords: ['modifier', 'modification', 'changement'], action: 'navigate', param: 'modification' },
        { keywords: ['fermer', 'radiation', 'dissoudre', 'dissolution'], action: 'navigate', param: 'radiation' },
        { keywords: ['expert', 'équipe', 'qui êtes', 'dirigeant'], action: 'navigate', param: '#experts' },
        { keywords: ['service', 'expertise', 'que faites', 'accompagnement'], action: 'navigate', param: '#services' },
        { keywords: ['article', 'ressource', 'guide', 'conseil'], action: 'navigate', param: 'ressources' },
        { keywords: ['actualité', 'actualite', 'événement', 'evenement', 'portes ouvertes'], action: 'navigate', param: 'actualites' },
      ];

      for (const pattern of patterns) {
        if (pattern.keywords.some(kw => msg.includes(kw))) {
          return { name: pattern.action, params: [pattern.param] };
        }
      }

      return null;
    }
    function iaExecuteAction(action) {
      switch (action.name) {
        case 'navigate':
          return DC_IA_Tools.navigate(action.params[0]);

        case 'devis':
          return DC_IA_Tools.genererDevis(
            action.params[0], // offreId
            action.params[1], // nom
            action.params[2], // email
            action.params[3], // telephone
            action.params[4]  // entreprise
          );

        case 'contact':
          return DC_IA_Tools.soumettreContact(
            action.params[0], // nom
            action.params[1], // email
            action.params[2], // telephone
            action.params[3], // entreprise
            action.params[4]  // message
          );

        case 'search':
          return DC_IA_Tools.rechercherInfos(action.params[0]);

        default:
          return { error: 'Action inconnue : ' + action.name };
      }
    }

    //  Relais serveur POST /api/chat (la clé OpenRouter n'est jamais exposée).
    //  Le serveur renvoie un flux SSE : deltas de texte + événement final
    //  {"__tool_calls__": [...]} puis [DONE].
    async function iaCallServerStream(userMessage, history, onToken, onDone, signal) {
      const response = await fetch('{{ route('api.chat') }}', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          // JSON pour les erreurs de validation, le corps reste un flux SSE
          'Accept': 'application/json, text/event-stream',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ message: userMessage, history: history }),
        signal: signal
      });

      if (!response.ok) {
        let code = 'down';
        try {
          const j = await response.clone().json();
          if (j && j.error) code = j.error;
        } catch { /* ignore */ }
        if (response.status === 429) code = 'busy';
        const err = new Error(code === 'busy' ? 'busy' : 'down');
        err.chatError = code;
        err.status = response.status;
        throw err;
      }

      // Lire le stream SSE
      const reader = response.body.getReader();
      const decoder = new TextDecoder();
      let fullText = '';
      let buffer = '';
      let toolCalls = [];

      function handleData(data) {
        if (data === '[DONE]') return;
        let parsed = null;
        try { parsed = JSON.parse(data); } catch { return; } // Ignorer les chunks malformés
        if (parsed && parsed.__tool_calls__) {
          toolCalls = parsed.__tool_calls__;
          return;
        }
        const delta = parsed?.choices?.[0]?.delta?.content;
        if (delta) {
          fullText += delta;
          onToken(delta, fullText);
        }
      }

      while (true) {
        const { done, value } = await reader.read();
        if (done) break;

        buffer += decoder.decode(value, { stream: true });

        // Parser les lignes SSE
        const lines = buffer.split('\n');
        buffer = lines.pop() || ''; // Garder la dernière ligne incomplète

        for (const line of lines) {
          const trimmed = line.trim();
          if (!trimmed || !trimmed.startsWith('data: ')) continue;
          handleData(trimmed.slice(6)); // Enlever "data: "
        }
      }

      // Traiter le buffer restant
      const rest = buffer.trim();
      if (rest.startsWith('data: ') && rest !== 'data: [DONE]') {
        handleData(rest.slice(6));
      }

      onDone(fullText, toolCalls);
      return { text: fullText.trim(), tools: toolCalls };
    }

    // Compat : collecte le stream (le serveur ne propose que du streaming).
    async function iaCallOpenRouter(userMessage) {
      let full = '';
      let tools = [];
      await iaCallServerStream(
        userMessage,
        iaGetHistory().slice(-DC_IA_CONFIG.maxHistory * 2),
        (delta, acc) => { full = acc; },
        (done, tc) => { full = done; tools = tc || []; }
      );

      if (!full || typeof full !== 'string') {
        throw new Error("Réponse vide de l'IA.");
      }

      return { text: full.trim(), tools };
    }

    // Streaming via le relais serveur (même signature qu'avant : onDone reçoit aussi les tool calls).
    async function iaCallOpenRouterStream(userMessage, onToken, onDone, signal) {
      return iaCallServerStream(
        userMessage,
        iaGetHistory().slice(-DC_IA_CONFIG.maxHistory * 2),
        onToken,
        onDone,
        signal
      );
    }

    // Convertit un tool call serveur en action interne.
    function toolCallToAction(tc) {
      if (!tc || !tc.name) return null;
      let args = {};
      try { args = JSON.parse(tc.arguments || '{}'); } catch { return null; }
      switch (tc.name) {
        case 'navigate':
          return args.page_id ? { name: 'navigate', params: [args.page_id], via: 'tool' } : null;
        case 'create_quote':
          if (!args.offer_id) return null;
          return { name: 'devis', params: [args.offer_id, args.name || '', args.email || '', args.phone || '', args.company || ''], via: 'tool' };
        case 'send_contact':
          return { name: 'contact', params: [args.name || '', args.email || '', args.phone || '', args.company || '', args.message || ''], via: 'tool' };
        default:
          return null;
      }
    }

    // Sépare les actions immédiates (navigation/recherche + balises)
    // des actions sensibles (devis/contact via tool calling → confirmation).
    function splitActions(tagActions, toolCalls) {
      const toolActions = (toolCalls || []).map(toolCallToAction).filter(Boolean);
      const immediate = [...tagActions];
      const pending = [];
      for (const action of toolActions) {
        if (action.name === 'devis' || action.name === 'contact') {
          pending.push(action);
        } else {
          immediate.push(action);
        }
      }
      return { immediate, pending };
    }

    function runImmediate(actions) {
      const actionResults = [];
      for (const action of actions) {
        try { actionResults.push({ action: action.name, result: iaExecuteAction(action) }); }
        catch (err) { actionResults.push({ action: action.name, error: err.message }); }
      }
      return actionResults;
    }

    //  Fonction principale utilisée par le chatbot (compat : exécution directe)
    async function iaProcessMessage(userMessage) {
      iaPushMessage('user', userMessage);
      const { text: rawResponse, tools } = await iaCallOpenRouter(userMessage);
      const { actions, cleanText } = iaParseActions(rawResponse);
      const { immediate, pending } = splitActions(actions, tools);
      const actionResults = runImmediate([...immediate, ...pending]);
      const finalText = cleanText || rawResponse;
      iaPushMessage('assistant', finalText);
      return { text: finalText, raw: rawResponse, actions: actionResults };
    }

    //  Fonction streaming utilisée par le chatbot
    async function iaProcessMessageStream(userMessage, callbacks) {
      const { onToken, onComplete, onError, onAbort, signal } = callbacks;
      iaPushMessage('user', userMessage);
      let fullText = '';

      try {
        await iaCallOpenRouterStream(
          userMessage,
          // onToken : appelé à chaque morceau de texte
          (delta, accumulated) => {
            fullText = accumulated;
            if (onToken) onToken(delta, accumulated);
          },
          // onDone : appelé quand le stream est terminé
          (accumulated, toolCalls) => {
            fullText = accumulated;

            // Parser les actions sur le texte complet
            let { actions, cleanText } = iaParseActions(fullText);
            const { immediate, pending } = splitActions(actions, toolCalls || []);

            //  FALLBACK (mode balises) : si l'IA n'a pas mis d'action mais que
            // l'utilisateur demande clairement une navigation
            if (immediate.length === 0 && pending.length === 0) {
              const fallbackAction = detectFallbackAction(userMessage);
              if (fallbackAction) {
                immediate.push(fallbackAction);
                // Ne pas modifier cleanText : l'IA n'a pas écrit d'action donc rien à nettoyer
              }
            }

            const finalText = cleanText || fullText;

            // Exécuter les actions non sensibles ; les devis/contacts
            // issus du tool calling attendent la confirmation du visiteur.
            const actionResults = runImmediate(immediate);
            for (const action of pending) {
              actionResults.push({ action: action.name, pending: { name: action.name, params: action.params } });
            }

            // Une réponse vide (souvent un tool call sans texte) ne doit pas
            // polluer l'historique envoyé au modèle.
            if (finalText.trim() !== '') {
              iaPushMessage('assistant', finalText);
            }

            if (onComplete) onComplete(finalText, actionResults);
          },
          signal
        );
      } catch (error) {
        // Arrêt demandé par le visiteur : on conserve le texte déjà reçu.
        if (error && error.name === 'AbortError') {
          if (onAbort) onAbort(fullText);
          return;
        }
        console.error('[IA Stream] Erreur:', error);
        if (onError) onError(error);
      }
    }

    // Validation avant tout envoi (devis, contact, rappel).
    function validateEmail(email) {
      return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(email || '').trim());
    }

    function validatePhone(phone) {
      const digits = String(phone || '').replace(/\D/g, '');
      return digits.length >= 8;
    }

    //  Fonction d'aide pour formater les résultats d'action
    function iaFormatActionResult(actionResult) {
      if (actionResult.error) {
        return ' *Erreur* : ' + actionResult.error;
      }

      switch (actionResult.action) {
        case 'navigate':
          return actionResult.result?.success
            ? 'Navigation vers ' + actionResult.result.target
            : ' Navigation impossible.';

        case 'devis':
          if (actionResult.result?.success) {
            const d = actionResult.result;
            const montantTxt = d.montantLabel || ((Number(d.montant) || 0).toLocaleString('fr-FR') + ' FCFA');
            return ` **Devis ${d.devisId} créé !**\n- Offre : ${d.offre}\n- Montant : ${montantTxt}\n- Client : ${d.client.nom}\n\n[Voir mes devis →](#mes-devis)`;
          }
          return ' ' + (actionResult.result?.error || 'Erreur devis');

        case 'contact':
          return actionResult.result?.success
            ? ' Formulaire envoyé ! L\'équipe vous répond sous 24h.'
            : ' ' + (actionResult.result?.error || 'Erreur formulaire');

        case 'search':
          if (actionResult.result?.success) {
            const r = actionResult.result;
            const count = r.totalResults;
            return ` ${count} résultat(s) trouvé(s) pour "${r.query}"`;
          }
          return ' Aucun résultat.';

        default:
          return '';
      }
    }

    // Exécute une action sensible préalablement confirmée par le visiteur.
    function iaExecutePending(pending) {
      try {
        const result = iaExecuteAction(pending);
        return { action: pending.name, result };
      } catch (err) {
        return { action: pending.name, error: err.message };
      }
    }

    //  Exposer l'API
    window.DC_IA_Core = {
      processMessage: iaProcessMessage,
      processMessageStream: iaProcessMessageStream,
      getHistory: iaGetHistory,
      clearHistory: iaClearHistory,
      executePending: iaExecutePending,
      validateEmail: validateEmail,
      validatePhone: validatePhone,
      config: DC_IA_CONFIG
    };

    // -- ia-tools.js --
    //  IA DC-KNOWING : Fonctions exposées à l'agent IA

    // Liste blanche des destinations (générée côté serveur via route()).
    // Protège d'une réponse détournée par un message malveillant.
    const CHAT_PAGES = {
      accueil: '{{ url('/') }}',
      offres: '#offres',
      services: '#services',
      contact: '#contact',
      devis: '#mes-devis',
      digital: '#digital',
      experts: '#experts',
      cga: '{{ route('services.cga') }}',
      'nos-offres': '{{ route('services.offres') }}',
      formation: '{{ route('services.formation') }}',
      creation: '{{ route('services.creation') }}',
      modification: '{{ route('services.modification') }}',
      radiation: '{{ route('services.radiation') }}',
      actualites: '{{ route('actualites.index') }}',
      ressources: '{{ route('ressources.index') }}',
      // Alias conservé pour les anciennes conversations en cache.
      juridique: '{{ route('services.creation') }}'
    };

    window.DC_IA_Tools = {
      /**
       * Naviguer vers une page du site (identifiant de la liste blanche CHAT_PAGES)
       * @param {string} pageId - identifiant de page (ex. 'offres', 'juridique')
       */
      navigate: function (pageId) {
        const url = CHAT_PAGES[pageId] || (typeof pageId === 'string' && pageId.startsWith('#') ? pageId : null);
        if (!url) return { error: 'Destination inconnue : ' + pageId };

        // Si c'est une ancre sur la même page
        if (url.startsWith('#')) {
          const el = document.querySelector(url);
          if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            // Si c'est #offres, déclencher l'événement de scroll
            if (url === '#offres' && typeof initFiltres === 'function') {
              setTimeout(() => initFiltres(), 400);
            }
            if (typeof showNotification === 'function') {
              showNotification(' Navigation vers : ' + url, 'info');
            }
            return { success: true, action: 'scroll', target: url };
          }
          return { error: 'Section ' + url + ' introuvable sur cette page' };
        }

        // Navigation vers une autre page
        window.location.href = url;
        return { success: true, action: 'navigate', target: url };
      },

      /**
       * Générer un devis pour une offre
       * @param {string} offreId - ID de l'offre dans OFFRES_DATA
       * @param {string} nom - Nom du client
       * @param {string} email - Email du client
       * @param {string} telephone - Téléphone du client
       * @param {string} entreprise - Nom de l'entreprise
       */
      genererDevis: function (offreId, nom, email, telephone, entreprise) {
        if (!offreId || !nom || !email) {
          return { error: 'Informations manquantes : offreId, nom et email requis.' };
        }

        if (typeof OFFRES_DATA === 'undefined') {
          return { error: 'Données des offres non disponibles.' };
        }

        const offre = OFFRES_DATA.find(o => o.id === offreId);
        if (!offre) {
          const suggestions = OFFRES_DATA
            .filter(o => o.id.includes(offreId) || o.nom.toLowerCase().includes(offreId.toLowerCase()))
            .map(o => o.id + ' (' + o.nom + ')');
          return {
            error: 'Offre "' + offreId + '" introuvable.',
            suggestions: suggestions.length > 0 ? suggestions : Object.keys(DC_KNOWING_KNOWLEDGE.tarifs_rapides)
          };
        }

        // Assurer que sessionDevis est initialisé
        if (typeof sessionDevis === 'undefined') {
          window.sessionDevis = [];
        }
        if (!Array.isArray(sessionDevis)) {
          sessionDevis = [];
        }

        const fmtPrix = (n) => (Number(n) || 0).toLocaleString('fr-FR');
        const prixMin = Number(offre.prixMin) || 0;
        const prixMax = Number(offre.prixMax) || 0;
        let montant = 0, montantLabel = offre.unite || 'Sur devis';
        if (prixMax > 0 && prixMax !== prixMin) {
          montant = prixMax;
          montantLabel = fmtPrix(prixMin) + ' – ' + fmtPrix(prixMax) + ' FCFA';
        } else if (prixMin > 0) {
          montant = prixMin;
          montantLabel = 'à partir de ' + fmtPrix(prixMin) + ' FCFA';
        }

        const devis = {
          id: 'DEV-' + Date.now(),
          offre: offre.tier + ' - ' + offre.nom,
          montant: montant,
          montantLabel: montantLabel,
          categorie: offre.categorie,
          entreprise: entreprise || '',
          date: new Date().toLocaleDateString('fr-FR'),
          statut: 'pending',
          client: { nom, email, telephone }
        };

        sessionDevis.push(devis);

        if (typeof saveSessionDevis === 'function') saveSessionDevis();
        if (typeof renderDevisList === 'function') renderDevisList();

        if (typeof showNotification === 'function') {
          showNotification(' Devis créé : ' + devis.id, 'success');
        }

        // Navigation vers la section devis
        setTimeout(() => {
          const devisSection = document.querySelector('#mes-devis');
          if (devisSection) devisSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 500);

        return {
          success: true,
          devisId: devis.id,
          offre: devis.offre,
          montant: devis.montant,
          montantLabel: devis.montantLabel,
          categorie: devis.categorie,
          client: devis.client
        };
      },

      /**
       * Soumettre le formulaire de contact
       * @param {string} nom - Nom complet
       * @param {string} email - Email
       * @param {string} telephone - Téléphone
       * @param {string} entreprise - Nom de l'entreprise
       * @param {string} message - Message/Besoin
       */
      soumettreContact: function (nom, email, telephone, entreprise, message) {
        if (!nom || !email) {
          return { error: 'Nom et email requis pour soumettre le formulaire.' };
        }

        const form = document.getElementById('contactForm');
        if (!form) {
          return { error: 'Formulaire de contact introuvable sur cette page.' };
        }

        // Remplit les champs par leur nom puis déclenche l'envoi réel (AJAX).
        const set = (name, value) => { const f = form.querySelector(`[name="${name}"]`); if (f) f.value = value || ''; };
        set('nom', nom); set('email', email); set('telephone', telephone);
        set('entreprise', entreprise); set('besoin', message);
        form.requestSubmit();

        return {
          success: true,
          message: 'Formulaire soumis avec succès. L\'équipe DC-KNOWING répond sous 24h.',
          details: { nom, email, telephone, entreprise }
        };
      },

      /**
       * Rechercher des informations dans les offres et la base de connaissance
       * @param {string} query - Mots-clés de recherche
       */
      rechercherInfos: function (query) {
        if (!query) return { error: 'Requête vide.' };

        const q = query.toLowerCase().trim();
        const results = { offres: [], services: [], tarifs: [], pages: [] };

        // Chercher dans OFFRES_DATA
        if (typeof OFFRES_DATA !== 'undefined') {
          OFFRES_DATA.forEach(o => {
            const searchStr = (o.id + ' ' + o.nom + ' ' + o.categorie + ' ' + o.tier + ' ' + o.tagline + ' ' + (o.features || []).join(' ')).toLowerCase();
            if (searchStr.includes(q)) {
            results.offres.push({
              id: o.id,
              nom: o.tier + ' - ' + o.nom,
              categorie: o.categorie,
              prixMin: o.prixMin,
              prixMax: o.prixMax,
              unite: o.unite,
              tagline: o.tagline
            });
            }
          });
          // Limiter à 5 offres max
          results.offres = results.offres.slice(0, 5);
        }

        // Chercher dans les services
        Object.entries(DC_KNOWING_KNOWLEDGE.services_description).forEach(([key, desc]) => {
          if (desc.toLowerCase().includes(q) || key.includes(q)) {
            results.services.push({ service: key, description: desc.substring(0, 200) + '...' });
          }
        });

        // Chercher dans les tarifs rapides
        Object.entries(DC_KNOWING_KNOWLEDGE.tarifs_rapides).forEach(([key, tarif]) => {
          if (key.includes(q) || tarif.toLowerCase().includes(q)) {
            results.tarifs.push({ nom: key, tarif: tarif });
          }
        });

        // Chercher dans les pages
        if (DC_KNOWING_KNOWLEDGE.pages) {
          Object.entries(DC_KNOWING_KNOWLEDGE.pages.services || {}).forEach(([key, page]) => {
            if ((page.titre + ' ' + page.description).toLowerCase().includes(q)) {
              results.pages.push({ nom: page.titre, url: page.url, description: page.description });
            }
          });
        }

        const totalResults = results.offres.length + results.services.length + results.tarifs.length + results.pages.length;

        return {
          success: true,
          query: query,
          totalResults: totalResults,
          results: results
        };
      }
    };

    //  Exposer les fonctions en global pour l'IA
    window.iaNaviguerVers = DC_IA_Tools.navigate;
    window.iaGenererDevis = DC_IA_Tools.genererDevis;
    window.iaSoumettreContact = DC_IA_Tools.soumettreContact;
    window.iaRechercherInfos = DC_IA_Tools.rechercherInfos;

    // -- chatbot.js --
    //  DC-KNOWING : Chatbot Agent IA
    // Connecté à ia-core.js (moteur IA) et ia-tools.js (actions)

    const CHATBOT_STORAGE_KEY = 'dc_knowing_chat_history';
    const CHATBOT_MAX_MESSAGES = 30;
    const CHAT_CALLBACK_KEY = 'dc_knowing_callback_offered';
    const CHAT_WELCOME = "**Bienvenue chez DC-KNOWING !**\n\nJe suis votre **assistant IA**. Je peux vous aider à :\n\n- **Explorer nos services** : juridique, comptabilité, CGA, formation…\n- **Consulter les offres et tarifs** : formules, CGA, formation\n- **Trouver un article** : ressources vérifiées sur la fiscalité, la paie, le droit…\n- **Naviguer sur le site** : liens directs vers chaque page\n- **Préparer un devis ou une demande de contact**\n\n*Posez votre question, je suis là pour vous aider.*";

    document.addEventListener('DOMContentLoaded', initChatbot);

    function initChatbot() {
      const trigger = document.getElementById('chatbotTrigger');
      const win = document.getElementById('chatbotWindow');
      const close = document.getElementById('chatbotClose');
      const newConv = document.getElementById('chatbotNew');
      const input = document.querySelector('.chatbot-input');
      const send = document.querySelector('.chatbot-send');
      const messages = document.querySelector('.chatbot-messages');
      const status = document.querySelector('.chatbot-status');

      if (!trigger || !win || !close || !input || !send || !messages) return;

      // Clics délégués : suggestions, cartes, confirmations, erreurs, rappel
      messages.addEventListener('click', onChatAction);

      const state = {
        history: loadHistory(),
        sending: false,
        lastUser: '',
        pendings: {},
        pendingSeq: 0,
        abort: null,
        lastFocused: null,
      };

      const SEND_ICON = '→';
      const STOP_ICON = '<svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true" focusable="false"><rect width="14" height="14" rx="2" fill="currentColor"></rect></svg>';

      function userExchanges() {
        return state.history.filter(m => m.role === 'user').length;
      }

      function clearThinking() {
        messages.querySelectorAll('.thinking').forEach(el => el.remove());
      }

          // Message de bienvenue (si historique vide)
          if (state.history.length === 0) {
            state.history.push({ role: 'assistant', content: CHAT_WELCOME });
            saveHistory(state.history);
          }

      function setStatus(text) {
        if (status) status.textContent = text;
      }

      function setSending(isSending) {
        state.sending = isSending;
        input.disabled = isSending;
        input.placeholder = isSending ? 'Réflexion en cours…' : 'Posez votre question…';
        send.innerHTML = isSending ? STOP_ICON : SEND_ICON;
        send.classList.toggle('is-stop', isSending);
        send.setAttribute('aria-label', isSending ? 'Arrêter la réponse' : 'Envoyer le message');
        newConv.disabled = isSending;
        messages.setAttribute('aria-busy', isSending ? 'true' : 'false');
        setStatus(isSending ? 'Analyse en cours…' : 'En ligne | Agent IA actif');
      }

      function stopGeneration() {
        if (!state.sending || !state.abort) return;
        state.abort.abort();
      }

      function renderHistory() {
        messages.innerHTML = '';
        state.history.slice(-CHATBOT_MAX_MESSAGES).forEach(msg => {
          messages.appendChild(createBubble(msg.role, msg.content, msg.isActionFeedback));
        });
        if (state.sending) {
          const thinking = createBubble('assistant', '*Réflexion en cours…*', false);
          thinking.classList.add('thinking');
          messages.appendChild(thinking);
        }
        if (state.history.length <= 1) {
          appendSuggestions();
          appendRecommendedCard();
          messages.scrollTop = 0; // montrer le début du message d'accueil
        } else {
          messages.scrollTop = messages.scrollHeight;
        }
      }

      // Boutons de suggestion à l'ouverture
      function appendSuggestions() {
        const wrap = document.createElement('div');
        wrap.className = 'chat-suggest';
        const items = [
          'Adhérer au CGA',
          'Voir les tarifs',
          'Créer mon entreprise',
          'Un article sur la paie'
        ];
        items.forEach(text => {
          const b = document.createElement('button');
          b.type = 'button';
          b.textContent = text;
          b.setAttribute('data-suggest', text);
          wrap.appendChild(b);
        });
        messages.appendChild(wrap);
      }

      // Mini-carte de l'offre recommandée
      function appendRecommendedCard() {
        if (typeof OFFRES_DATA === 'undefined') return;
        const offre = OFFRES_DATA.find(o => o.recommended) || OFFRES_DATA.find(o => o.id === 'presta-formalisation');
        if (!offre) return;
        const prixMin = Number(offre.prixMin) || 0;
        const prixTxt = prixMin > 0
          ? 'à partir de ' + prixMin.toLocaleString('fr-FR') + ' FCFA'
          : (offre.unite || 'Sur devis');
        const card = document.createElement('div');
        card.className = 'chat-card';
        const safeNom = escapeHtml(offre.nom);
        card.innerHTML =
          '<div class="chat-card-title">' + safeNom + '</div>' +
          '<div class="chat-card-price">' + escapeHtml(prixTxt) + ' ' + escapeHtml(offre.unite || '') + '</div>' +
          '<div class="chat-card-row">' +
          '<button type="button" data-navigate="#offres">Voir l\u2019offre</button>' +
          '<button type="button" class="primary" data-quote="' + escapeHtml(offre.id) + '">Demander un devis</button>' +
          '</div>';
        messages.appendChild(card);
      }

      function pushMessage(role, content, isActionFeedback) {
        state.history.push({ role, content, isActionFeedback });
        if (state.history.length > CHATBOT_MAX_MESSAGES) {
          state.history = state.history.slice(-CHATBOT_MAX_MESSAGES);
        }
        saveHistory(state.history);
      }

          async function sendMessage() {
            const text = input.value.trim();
            if (!text || state.sending) return;

            // Message utilisateur
            state.lastUser = text;
            pushMessage('user', text);
            input.value = '';
            setSending(true);
            renderHistory();

        //  Créer une bulle de streaming
        const streamWrapper = document.createElement('div');
        streamWrapper.className = 'chatbot-message assistant streaming';
        const streamBubble = document.createElement('div');
        streamBubble.className = 'chatbot-message-content';
        streamBubble.innerHTML = '<span class="stream-cursor"></span>';
        streamWrapper.appendChild(streamBubble);
        messages.appendChild(streamWrapper);
        messages.scrollTop = messages.scrollHeight;

        //  Système de machine à écrire
        let fullBuffer = '';       // Texte complet reçu du modèle
        let displayedLen = 0;     // Nombre de caractères déjà affichés
        let typewriterTimer = null;
        let streamEnded = false;
        const CHARS_PER_TICK = 6; // Caractères affichés par tick (~60/sec → 360 chars/sec, fluide)

        function startTypewriter() {
          if (typewriterTimer) return;
          typewriterTimer = setInterval(() => {
            if (displayedLen >= fullBuffer.length) {
              if (streamEnded) stopTypewriter();
              return;
            }
            // Avancer de quelques caractères
            displayedLen = Math.min(displayedLen + CHARS_PER_TICK, fullBuffer.length);
            let visible = fullBuffer.substring(0, displayedLen);
            // Filtrer les lignes d'action pour ne jamais les montrer
            visible = visible.replace(/^.*ACTION:.*$/gm, '').replace(/^.*\[ACTION:.*\]$/gm, '');
            streamBubble.innerHTML = escapeHtml(visible) + '<span class="stream-cursor"></span>';
            messages.scrollTop = messages.scrollHeight;
          }, 16); // ~60 fps
        }

        function stopTypewriter() {
          if (typewriterTimer) {
            clearInterval(typewriterTimer);
            typewriterTimer = null;
          }
        }

        function finalizeStreamBubble(finalText) {
          stopTypewriter();
          streamWrapper.classList.remove('streaming');
          streamWrapper.classList.add('stream-done');
          streamBubble.innerHTML = renderMarkdown(finalText);
          messages.scrollTop = messages.scrollHeight;
        }

        try {
          if (!window.DC_IA_Core || typeof DC_IA_Core.processMessageStream !== 'function') {
            throw new Error('Le moteur IA n\'est pas encore chargé. Rechargez la page.');
          }

          // Appeler l'IA en streaming (avec possibilité d'arrêter la réponse)
          state.abort = new AbortController();
          await DC_IA_Core.processMessageStream(text, {
            signal: state.abort.signal,
            onToken: (delta, accumulated) => {
              // Ajouter au buffer et démarrer/continuer la machine à écrire
              clearThinking();
              fullBuffer = accumulated;
              if (!typewriterTimer) startTypewriter();
            },
                              onComplete: (finalText, actionResults) => {
                                streamEnded = true;
                                fullBuffer = finalText || '';
                                clearThinking();

                                const hasText = fullBuffer.trim() !== '';
                                const hasActions = Boolean(actionResults && actionResults.length > 0);

                                // Accélérer la fin : afficher tout ce qui reste
                                if (hasText) {
                                  if (displayedLen < fullBuffer.length) {
                                    // Vider le reste rapidement (50 chars par tick)
                                    const fastTicks = setInterval(() => {
                                      displayedLen = Math.min(displayedLen + 50, fullBuffer.length);
                                      streamBubble.innerHTML = escapeHtml(fullBuffer.substring(0, displayedLen)) + '<span class="stream-cursor"></span>';
                                      messages.scrollTop = messages.scrollHeight;
                                      if (displayedLen >= fullBuffer.length) {
                                        clearInterval(fastTicks);
                                        finalizeStreamBubble(finalText);
                                      }
                                    }, 30);
                                  } else {
                                    finalizeStreamBubble(finalText);
                                  }

                                  // Sauvegarder dans l'historique
                                  state.history.push({ role: 'assistant', content: finalText, isActionFeedback: false });
                                  if (state.history.length > CHATBOT_MAX_MESSAGES) {
                                    state.history = state.history.slice(-CHATBOT_MAX_MESSAGES);
                                  }
                                  saveHistory(state.history);
                                } else {
                                  // Pas de texte : ne pas laisser une bulle vide.
                                  stopTypewriter();
                                  if (hasActions) {
                                    streamWrapper.remove();
                                  } else {
                                    streamWrapper.classList.remove('streaming');
                                    streamBubble.innerHTML = chatErrorHtml(new Error('empty'));
                                  }
                                }

                                // Retours d'actions : exécution immédiate OU carte de confirmation
                                if (hasActions) {
                                  for (const action of actionResults) {
                                    if (action.pending) {
                                      renderConfirmCard(action.pending);
                                    } else {
                                      const feedback = iaFormatActionResult(action);
                                      if (feedback) {
                                        pushMessage('assistant', feedback, true);
                                      }
                                    }
                                  }
                                  renderHistory();
                                }

                                maybeCallback();
                              },
                              onAbort: (partial) => {
                                streamEnded = true;
                                clearThinking();
                                const trimmed = (partial || '').trim();
                                if (!trimmed) {
                                  stopTypewriter();
                                  streamWrapper.remove();
                                  if (typeof showNotification === 'function') {
                                    showNotification('Réponse arrêtée.', 'info');
                                  }
                                  return;
                                }
                                const interrupted = trimmed + '\n\n*Réponse interrompue.*';
                                fullBuffer = interrupted;
                                displayedLen = interrupted.length;
                                finalizeStreamBubble(interrupted);
                                pushMessage('assistant', interrupted, false);
                              },
                              onError: (error) => {
                                clearThinking();
                                stopTypewriter();
                                streamWrapper.classList.remove('streaming');
                                streamBubble.innerHTML = chatErrorHtml(error);
                                messages.scrollTop = messages.scrollHeight;
                                if (typeof showNotification === 'function') {
                                  showNotification('L\'IA n\'a pas pu répondre. Vérifiez la connexion.', 'error');
                                }
                              }
          });

                          } catch (error) {
                            console.error('[Chatbot] Erreur:', error);
                            clearThinking();
                            stopTypewriter();
                            streamWrapper.classList.remove('streaming');
                            streamBubble.innerHTML = chatErrorHtml(error);
                            messages.scrollTop = messages.scrollHeight;
                            if (typeof showNotification === 'function') {
                              showNotification('L\'IA n\'a pas pu répondre. Vérifiez la connexion.', 'error');
                            }
                          } finally {
          state.abort = null;
          setSending(false);
          input.focus();
        }
      }

                          // Erreur propre : message + boutons de contact + réessayer
                          function chatErrorHtml(error) {
                            const busy = error && (error.chatError === 'busy' || error.status === 429);
                            const text = busy
                              ? '**Beaucoup de demandes en ce moment**, réessayez dans une minute.'
                              : '**L\u2019assistant est momentanément indisponible.**';
                            const wa = (typeof DC_KNOWING_KNOWLEDGE !== 'undefined' && DC_KNOWING_KNOWLEDGE.cabinet.whatsapp) || 'https://wa.me/2250767131993';
                            const tel = '+2252722421443';
                            const html = text + '\n\n<div class="chat-error-buttons">' +
                              '<a class="chat-link-btn" href="' + wa + '" target="_blank" rel="noopener">WhatsApp</a>' +
                              '<a class="chat-link-btn" href="tel:' + tel + '">Appeler</a>' +
                              '<button type="button" data-goto="#contact">Réserver une consultation</button>' +
                              '<button type="button" data-retry="1">Réessayer</button>' +
                              '</div>';
                            if (typeof marked !== 'undefined') {
                              marked.setOptions({ breaks: true, gfm: true });
                              return marked.parse(html);
                            }
                            return escapeHtml(text).replace(/\n/g, '<br>');
                          }

                          // Carte de confirmation avant toute action sensible (devis / contact)
                          function renderConfirmCard(pending) {
                            const pid = 'p' + (++state.pendingSeq);
                            state.pendings[pid] = pending;
                            const isDevis = pending.name === 'devis';
                            const [a, b, c, d, e] = pending.params;
                            let title = '', rows = '';
                            if (isDevis) {
                              const offre = (typeof OFFRES_DATA !== 'undefined')
                                ? OFFRES_DATA.find(o => o.id === a) : null;
                              title = 'Confirmer ce devis : ' + escapeHtml(offre ? offre.nom : a);
                              rows =
                                confirmField(pid, 'nom', 'Nom', b) +
                                confirmField(pid, 'email', 'Email', c) +
                                confirmField(pid, 'tel', 'Téléphone', d) +
                                confirmField(pid, 'entreprise', 'Entreprise (facultatif)', e);
                            } else {
                              title = 'Confirmer l\u2019envoi :';
                              rows =
                                confirmField(pid, 'nom', 'Nom', a) +
                                confirmField(pid, 'email', 'Email', b) +
                                confirmField(pid, 'tel', 'Téléphone', c) +
                                confirmField(pid, 'entreprise', 'Entreprise (facultatif)', d) +
                                confirmField(pid, 'message', 'Message', e);
                            }
                            const card = document.createElement('div');
                            card.className = 'chat-card';
                            card.setAttribute('data-pid', pid);
                            card.innerHTML =
                              '<div class="chat-card-title">' + title + '</div>' + rows +
                              '<div class="chat-card-error" hidden></div>' +
                              '<div class="chat-card-row" style="margin-top:10px">' +
                              '<button type="button" class="primary" data-confirm="' + pid + '">Confirmer</button>' +
                              '<button type="button" data-edit="' + pid + '">Modifier</button>' +
                              '</div>';
                            messages.appendChild(card);
                            messages.scrollTop = messages.scrollHeight;
                          }

                          function confirmField(pid, key, label, value) {
                            return '<label>' + label + '</label>' +
                              '<input data-field="' + key + '" value="' + escapeHtml(value || '') + '" disabled>';
                          }

                          function cardError(pid, msg) {
                            const card = messages.querySelector('[data-pid="' + pid + '"]');
                            const err = card ? card.querySelector('.chat-card-error') : null;
                            if (err) { err.textContent = msg; err.hidden = false; }
                          }

                          function confirmPending(btn) {
                            const pid = btn.getAttribute('data-confirm');
                            const pending = state.pendings[pid];
                            if (!pending) return;
                            const card = messages.querySelector('[data-pid="' + pid + '"]');
                            const get = (k) => {
                              const inp = card ? card.querySelector('[data-field="' + k + '"]') : null;
                              return inp ? inp.value.trim() : '';
                            };
                            const isDevis = pending.name === 'devis';
                            const vals = isDevis
                              ? [pending.params[0], get('nom'), get('email'), get('tel'), get('entreprise')]
                              : [get('nom'), get('email'), get('tel'), get('entreprise'), get('message')];
                            if (!vals[1] || vals[1].length < 2) { cardError(pid, 'Indiquez votre nom.'); return; }
                            if (!DC_IA_Core.validateEmail(vals[2])) { cardError(pid, 'Email invalide. Vérifiez l\u2019adresse.'); return; }
                            if (vals[3] && !DC_IA_Core.validatePhone(vals[3])) { cardError(pid, 'Numéro de téléphone invalide.'); return; }
                            btn.disabled = true;
                            const res = DC_IA_Core.executePending({ name: pending.name, params: vals });
                            const feedback = iaFormatActionResult(res);
                            if (feedback) pushMessage('assistant', feedback, true);
                            delete state.pendings[pid];
                            renderHistory();
                          }

                          function editPending(btn) {
                            const pid = btn.getAttribute('data-edit');
                            const card = messages.querySelector('[data-pid="' + pid + '"]');
                            if (!card) return;
                            card.querySelectorAll('input').forEach(inp => { inp.disabled = false; });
                            const first = card.querySelector('input');
                            if (first) first.focus();
                            btn.textContent = 'Modifié : vérifiez puis confirmez';
                          }

                          // Après 2 à 3 échanges : proposer un rappel (nom + numéro)
                          function maybeCallback() {
                            if (userExchanges() < 3) return;
                            try {
                              if (sessionStorage.getItem(CHAT_CALLBACK_KEY)) return;
                            } catch { /* ignore */ }
                            const card = document.createElement('div');
                            card.className = 'chat-card';
                            card.innerHTML =
                              '<div class="chat-card-title">Être rappelé par un expert ?</div>' +
                              '<div style="font-size:12px;color:var(--dck-text-muted)">Laissez votre nom et votre numéro, on vous rappelle sous 24 h.</div>' +
                              '<label>Nom</label><input data-cb="nom" placeholder="Votre nom">' +
                              '<label>Téléphone</label><input data-cb="tel" placeholder="+225 ...">' +
                              '<div class="chat-card-error" hidden></div>' +
                              '<div class="chat-card-row" style="margin-top:10px">' +
                              '<button type="button" class="primary" data-callback-send="1">Me rappeler</button>' +
                              '</div>';
                            messages.appendChild(card);
                            messages.scrollTop = messages.scrollHeight;
                          }

                          async function sendCallback(btn) {
                            const card = btn.closest('.chat-card');
                            const nom = card.querySelector('[data-cb="nom"]').value.trim();
                            const tel = card.querySelector('[data-cb="tel"]').value.trim();
                            const err = card.querySelector('.chat-card-error');
                            if (nom.length < 2) { err.textContent = 'Indiquez votre nom.'; err.hidden = false; return; }
                            if (!DC_IA_Core.validatePhone(tel)) { err.textContent = 'Numéro de téléphone invalide.'; err.hidden = false; return; }
                            btn.disabled = true;
                            btn.textContent = 'Envoi...';
                            try {
                              const res = await fetch('{{ route('api.callback') }}', {
                                method: 'POST',
                                headers: {
                                  'Content-Type': 'application/json',
                                  'Accept': 'application/json',
                                  'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({ nom: nom, telephone: tel })
                              });
                              if (!res.ok) throw new Error('callback ' + res.status);
                              try { sessionStorage.setItem(CHAT_CALLBACK_KEY, '1'); } catch { /* ignore */ }
                              if (typeof window.dckTrack === 'function') window.dckTrack('generate_lead', { form_name: 'rappel_assistant' });
                              pushMessage('assistant', 'Merci ' + nom + ' ! Un expert vous rappellera au ' + tel + ' sous 24 h.', true);
                            } catch (e) {
                              err.textContent = 'Envoi impossible. Réessayez ou écrivez-nous sur WhatsApp.';
                              err.hidden = false;
                              btn.disabled = false;
                              btn.textContent = 'Me rappeler';
                              return;
                            }
                            renderHistory();
                          }

                          // Clics délégués sur tout le contenu du chat
                          function onChatAction(e) {
                            const t = e.target.closest('[data-suggest],[data-navigate],[data-quote],[data-confirm],[data-edit],[data-retry],[data-goto],[data-callback-send]');
                            if (!t || !messages.contains(t)) return;
                            if (t.hasAttribute('data-suggest')) {
                              input.value = t.getAttribute('data-suggest');
                              sendMessage();
                            } else if (t.hasAttribute('data-navigate')) {
                              DC_IA_Tools.navigate(t.getAttribute('data-navigate'));
                            } else if (t.hasAttribute('data-quote')) {
                              const id = t.getAttribute('data-quote');
                              const o = (typeof OFFRES_DATA !== 'undefined') ? OFFRES_DATA.find(x => x.id === id) : null;
                              input.value = 'Je veux un devis pour ' + (o ? o.nom : id);
                              if (!win.classList.contains('open')) openChat();
                              sendMessage();
                            } else if (t.hasAttribute('data-goto')) {
                              DC_IA_Tools.navigate(t.getAttribute('data-goto'));
                            } else if (t.hasAttribute('data-retry')) {
                              if (state.lastUser && !state.sending) {
                                input.value = state.lastUser;
                                sendMessage();
                              }
                            } else if (t.hasAttribute('data-confirm')) {
                              confirmPending(t);
                            } else if (t.hasAttribute('data-edit')) {
                              editPending(t);
                            } else if (t.hasAttribute('data-callback-send')) {
                              sendCallback(t);
                            }
                          }

                          // Nouvelle conversation (message de bienvenue conservé)
                          if (newConv) {
                            newConv.addEventListener('click', () => {
                              if (state.sending) stopGeneration();
                              state.history = [{ role: 'assistant', content: CHAT_WELCOME }];
                              saveHistory(state.history);
                              if (window.DC_IA_Core) DC_IA_Core.clearHistory();
                              state.lastUser = '';
                              state.pendings = {};
                              renderHistory();
                              input.focus();
                            });
                          }

                          //  Ouverture / fermeture accessible
                          function openChat() {
                            if (win.classList.contains('open')) return;
                            const active = document.activeElement;
                            state.lastFocused = (active && active !== document.body && !win.contains(active))
                              ? active
                              : trigger;
                            win.classList.add('open');
                            document.body.classList.add('chat-open');
                            trigger.setAttribute('aria-expanded', 'true');
                            renderHistory();
                            setTimeout(() => input.focus(), 100);
                          }

                          function closeChat() {
                            if (!win.classList.contains('open')) return;
                            win.classList.remove('open');
                            document.body.classList.remove('chat-open');
                            trigger.setAttribute('aria-expanded', 'false');
                            let target = state.lastFocused;
                            state.lastFocused = null;
                            // Ne jamais rendre le focus à un élément caché avec le panneau.
                            if (!target || target === document.body || !target.isConnected || win.contains(target)) {
                              target = trigger;
                            }
                            target.focus();
                          }

                          function toggleChat() {
                            win.classList.contains('open') ? closeChat() : openChat();
                          }

                          trigger.addEventListener('click', toggleChat);
                          close.addEventListener('click', closeChat);

                          // Échap ferme le panneau, Tab reste à l'intérieur.
                          document.addEventListener('keydown', e => {
                            if (e.key === 'Escape' && win.classList.contains('open')) closeChat();
                          });

                          win.addEventListener('keydown', e => {
                            if (e.key !== 'Tab' || !win.classList.contains('open')) return;
                            const focusables = [...win.querySelectorAll(
                              'button:not([disabled]), a[href], input:not([disabled]), [tabindex]:not([tabindex="-1"])'
                            )].filter(el => el.offsetParent !== null);
                            if (focusables.length === 0) return;
                            const first = focusables[0];
                            const last = focusables[focusables.length - 1];
                            if (e.shiftKey && document.activeElement === first) {
                              e.preventDefault();
                              last.focus();
                            } else if (!e.shiftKey && document.activeElement === last) {
                              e.preventDefault();
                              first.focus();
                            }
                          });

                          input.addEventListener('keydown', e => {
                            if (e.key === 'Enter' && !e.shiftKey) {
                              e.preventDefault();
                              sendMessage();
                            }
                          });

                          send.addEventListener('click', () => {
                            if (state.sending) {
                              stopGeneration();
                            } else {
                              sendMessage();
                            }
                          });

      //  Initialisation
      setSending(false);
      renderHistory();
    }

    //  Fonctions utilitaires

    function loadHistory() {
      try {
        const raw = sessionStorage.getItem(CHATBOT_STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed)
          ? parsed.filter(item => item && typeof item.role === 'string' && typeof item.content === 'string')
          : [];
      } catch {
        return [];
      }
    }

    function saveHistory(history) {
      try {
        sessionStorage.setItem(CHATBOT_STORAGE_KEY, JSON.stringify(history));
      } catch { /* ignore */ }
    }

    function createBubble(role, content, isActionFeedback) {
      const wrapper = document.createElement('div');
      wrapper.className = `chatbot-message ${role}`;
      if (isActionFeedback) wrapper.classList.add('action-feedback');

      const bubble = document.createElement('div');
      bubble.className = 'chatbot-message-content';

      if (role === 'assistant') {
        bubble.innerHTML = renderMarkdown(content);
      } else {
        bubble.textContent = content;
      }

      wrapper.appendChild(bubble);
      return wrapper;
    }

    function renderMarkdown(text) {
      if (typeof marked !== 'undefined') {
        marked.setOptions({ breaks: true, gfm: true });
        return sanitizeChatHtml(marked.parse(text));
      }
      return escapeHtml(text).replace(/\n/g, '<br>');
    }

    //  Le modèle est une source non fiable : on ne garde que le Markdown utile.
    function sanitizeChatHtml(html) {
      const allowed = new Set([
        'P', 'BR', 'STRONG', 'B', 'EM', 'I', 'UL', 'OL', 'LI', 'A', 'CODE', 'PRE',
        'BLOCKQUOTE', 'H1', 'H2', 'H3', 'H4', 'HR'
      ]);
      const dangerous = new Set([
        'SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'FORM', 'INPUT', 'BUTTON',
        'TEXTAREA', 'SELECT', 'LINK', 'META', 'IMG', 'SVG', 'VIDEO', 'AUDIO'
      ]);
      const doc = new DOMParser().parseFromString(
        '<div id="chat-root">' + html + '</div>',
        'text/html'
      );
      const root = doc.getElementById('chat-root');
      if (!root) return '';

      const clean = (node) => {
        [...node.children].forEach((el) => {
          clean(el); // nettoie les enfants avant d'éventuellement déplier le parent
          if (dangerous.has(el.tagName)) {
            el.remove();
            return;
          }
          if (!allowed.has(el.tagName)) {
            el.replaceWith(...el.childNodes);
            return;
          }
          [...el.attributes].forEach((attr) => {
            if (!(el.tagName === 'A' && attr.name.toLowerCase() === 'href')) {
              el.removeAttribute(attr.name);
            }
          });
          if (el.tagName === 'A') {
            const href = (el.getAttribute('href') || '').trim();
            if (!/^(https?:|mailto:|tel:|#|\/)/i.test(href)) {
              el.removeAttribute('href');
            } else if (/^https?:/i.test(href)) {
              el.setAttribute('target', '_blank');
              el.setAttribute('rel', 'noopener noreferrer');
            }
          }
        });
      };

      clean(root);
      return root.innerHTML;
    }

    function escapeHtml(text) {
      const div = document.createElement('div');
      div.textContent = text;
      return div.innerHTML;
    }

    //  Exposer pour le debug
    window.DC_Chatbot = {
      getHistory: () => JSON.parse(sessionStorage.getItem(CHATBOT_STORAGE_KEY) || '[]'),
      clearHistory: () => {
        sessionStorage.removeItem(CHATBOT_STORAGE_KEY);
        if (window.DC_IA_Core) DC_IA_Core.clearHistory();
        location.reload();
      }
    };

    // ── BURGER MENU MOBILE ──
    (function() {
      const burger = document.getElementById('navBurger');
      const menu   = document.getElementById('mobileMenu');
      if (!burger || !menu) return;

      burger.addEventListener('click', function() {
        menu.classList.toggle('open');
        burger.querySelector('use')?.setAttribute('href', menu.classList.contains('open') ? '#icon-close' : '#icon-menu');
        burger.setAttribute('aria-label', menu.classList.contains('open') ? 'Fermer le menu' : 'Ouvrir le menu');
        burger.setAttribute('aria-expanded', String(menu.classList.contains('open')));
      });

      // Fermer si on clique en dehors du menu
      document.addEventListener('click', function(e) {
        if (!menu.contains(e.target) && !burger.contains(e.target)) {
          menu.classList.remove('open');
          burger.querySelector('use')?.setAttribute('href', '#icon-menu');
          burger.setAttribute('aria-label', 'Ouvrir le menu');
          burger.setAttribute('aria-expanded', 'false');
        }
      });
    })();

    function closeMobileMenu() {
      const menu   = document.getElementById('mobileMenu');
      const burger = document.getElementById('navBurger');
      if (menu)   menu.classList.remove('open');
      if (burger) {
        burger.querySelector('use')?.setAttribute('href', '#icon-menu');
        burger.setAttribute('aria-label', 'Ouvrir le menu');
        burger.setAttribute('aria-expanded', 'false');
      }
    }

    // ── DÉSACTIVER LE CURSEUR CUSTOM SUR MOBILE ──
    (function() {
      const isTouchDevice = () => window.matchMedia('(pointer: coarse)').matches;
      if (isTouchDevice()) {
        document.body.style.cursor = 'auto';
        const cursor = document.getElementById('cursor');
        const ring   = document.getElementById('cursorRing');
        if (cursor) cursor.style.display = 'none';
        if (ring)   ring.style.display   = 'none';
        // Rétablir le curseur sur tous les boutons/liens
        document.querySelectorAll('a, button, [style*="cursor: none"]').forEach(el => {
          el.style.cursor = 'auto';
        });
      }
    })();

  </script>
  <script src="{{ asset('js/dk-home.js') }}?v={{ filemtime(public_path('js/dk-home.js')) }}" defer></script>
  @include('partials.analytics')
</body>

</html>
