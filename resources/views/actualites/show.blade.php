@extends('layouts.golden')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/ressources.css') }}">
@endsection

@section('content')
@php
  $estEvenement = $a['type'] === 'evenement';
  $ouvert = $estEvenement && $a['statut'] !== 'termine';
  $inscriptionUrl = $a['inscription_url'] ?? null;
  $base = rtrim(config('seo.base_url', 'https://portaildck.dc-knowing.com'), '/');
  $urlPage = $base . '/actualites/' . $a['slug'];
  $ville = $a['ville'] ?? 'Abidjan';
  $pays = $a['pays'] ?? "Côte d'Ivoire";

  // JSON-LD Event : uniquement les informations affichées sur la page (dates au fuseau d'Abidjan, +00:00).
  $eventLd = $estEvenement ? [
    '@context'            => 'https://schema.org',
    '@type'               => 'Event',
    '@id'                 => $urlPage . '#event',
    'name'                => $a['titre'],
    'description'         => $a['accroche'],
    'url'                 => $urlPage,
    'startDate'           => \Illuminate\Support\Carbon::parse($a['debut'], \App\Support\Actualites::FUSEAU)->toIso8601String(),
    'endDate'             => \Illuminate\Support\Carbon::parse($a['fin'], \App\Support\Actualites::FUSEAU)->toIso8601String(),
    'eventStatus'         => 'https://schema.org/EventScheduled',
    'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
    'location'            => [
      '@type'   => 'Place',
      'name'    => $a['lieu'],
      'address' => [
        '@type'           => 'PostalAddress',
        'streetAddress'   => $a['adresse'],
        'addressLocality' => $ville,
        'addressCountry'  => $a['code_pays'] ?? 'CI',
      ],
    ],
    'image'               => collect($a['affiches'] ?? [])->map(fn ($img) => $base . '/' . ltrim($img['src'], '/'))->all(),
    'organizer'           => ['@id' => $base . '/#organization'],
    'isAccessibleForFree' => true,
    'inLanguage'          => 'fr-CI',
  ] : null;
  if ($eventLd && empty($eventLd['image'])) unset($eventLd['image']);
@endphp
<article class="actu-page actu-detail">
  @include('partials.ressources.fil-ariane', ['items' => [
    ['nom' => 'Accueil', 'url' => url('/')],
    ['nom' => 'Actualités', 'url' => route('actualites.index')],
    ['nom' => $a['titre'], 'url' => route('actualites.show', $a['slug'])],
  ]])

  <section class="jpo" aria-labelledby="actu-title">
    <div class="jpo-inner">
      <div class="jpo-text">
        <div class="actu-meta">
          <span class="actu-type">{{ $estEvenement ? 'Événement' : 'Actualité' }}</span>
          <span class="actu-status actu-status--{{ $a['statut'] }}">{{ \App\Support\Actualites::libelleStatut($a['statut']) }}</span>
        </div>
        @if($a['slug'] === 'journees-portes-ouvertes-2026')
          <p class="jpo-invite">Le cabinet DC-KNOWING vous invite aux</p>
          <h1 class="jpo-title" id="actu-title">
            <span class="dck-script jpo-script">Journées</span>
            <span class="jpo-caps">Portes ouvertes</span>
            <svg class="jpo-brush" viewBox="0 0 300 24" aria-hidden="true" focusable="false"><path d="M4 14 C 80 4, 200 2, 296 8 M 40 21 C 120 13, 210 12, 270 15" fill="none" stroke="#000" stroke-width="4" stroke-linecap="round"/></svg>
          </h1>
        @else
          <h1 class="jpo-title jpo-caps" id="actu-title">{{ $a['titre'] }}</h1>
        @endif
        <p class="jpo-lead">{{ $a['accroche'] }}</p>

        @if($estEvenement)
        <ol class="jpo-days" aria-label="Dates, {{ $a['mois'] }}">
          @foreach($a['jours'] as $i => $d)
          <li class="jpo-day {{ $i % 2 === 1 ? 'jpo-day--light' : '' }}">
            <span class="jpo-day-name">{{ $d['jour'] }}</span>
            <span class="jpo-day-num {{ $i % 2 === 1 ? '' : 'dck-tile-dark' }}">{{ $d['date'] }}</span>
            <span class="jpo-day-time">{{ $d['heure'] }}</span>
          </li>
          @endforeach
        </ol>
        <p class="jpo-month">{{ $a['mois'] }}</p>

        <p class="jpo-place">
          <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z" fill="#000"/><circle cx="12" cy="10" r="2.6" fill="#FFD700"/></svg>
          <span><strong>{{ $a['lieu'] }}</strong><br>{{ $a['adresse'] }}, {{ $ville }}, {{ $pays }}</span>
        </p>
        @endif

        @if(!empty($a['points']))
        <ul class="actu-points">
          @foreach($a['points'] as $p)<li>{{ $p }}</li>@endforeach
        </ul>
        @endif

        @if($ouvert)
        <div class="jpo-actions">
          @if($inscriptionUrl)
            <a href="{{ $inscriptionUrl }}" target="_blank" rel="noopener" class="btn-primary">Réserver ma place →</a>
          @else
            <a href="#inscription" class="btn-primary">Réserver ma place →</a>
          @endif
          <a href="tel:+2250767131993" class="btn-secondary">Appeler le 07 67 13 19 93</a>
        </div>
        @elseif($estEvenement)
        <p class="actu-closed">Cet événement est terminé. Merci à toutes et à tous pour votre venue !</p>
        @endif
      </div>

      @if(!empty($a['affiches']))
      <figure class="jpo-poster">
        <a href="{{ asset($a['affiches'][0]['src']) }}" target="_blank" rel="noopener">
          <img src="{{ asset($a['affiches'][0]['src']) }}" alt="{{ $a['affiches'][0]['alt'] }}" width="1000" height="1260">
        </a>
      </figure>
      @endif
    </div>
  </section>

  @include('partials.ressources.partage', ['titre' => $a['titre'], 'url' => $inscriptionUrl ?: $urlPage, 'resume' => $a['accroche'], 'nature' => $estEvenement ? 'evenement' : 'article'])

  @if($ouvert && ! $inscriptionUrl)
  <section class="actu-register dck-band-dark dck-diagonal" id="inscription" aria-labelledby="inscription-title">
    <div class="actu-register-inner">
      <div>
        <span class="section-tag">Inscription gratuite</span>
        <h2 class="section-title" id="inscription-title">Réservez <em>votre place</em></h2>
        <p class="actu-intro">Choisissez votre jour : nous vous confirmons votre venue par téléphone.</p>
        <div class="contact-hotline">
          <span class="dck-label">Pour plus d'infos</span>
          <div class="contact-phones">
            <a href="tel:+2252722421443">27 22 42 14 43</a><span aria-hidden="true">/</span><a href="tel:+2250767131993">07 67 13 19 93</a>
          </div>
        </div>
      </div>

      <form class="actu-form contact-form" id="inscriptionForm" data-action="{{ route('actualites.inscription', $a['slug']) }}" novalidate>
        <fieldset class="actu-jours">
          <legend>Jour choisi *</legend>
          @foreach($a['jours'] as $i => $d)
          <label class="actu-jour">
            <input type="radio" name="jour" value="{{ $d['date'] }}" {{ $i === 0 ? 'required' : '' }}>
            <span>{{ $d['jour'] }} {{ $d['date'] }} · {{ $d['heure'] }}</span>
          </label>
          @endforeach
        </fieldset>
        <div class="actu-row">
          <label>Nom complet *<input type="text" name="nom" required autocomplete="name"></label>
          <label>E-mail *<input type="email" name="email" required autocomplete="email"></label>
        </div>
        <div class="actu-row">
          <label>Téléphone *<input type="tel" name="telephone" required autocomplete="tel" placeholder="+225 XX XX XX XX XX"></label>
          <label>Entreprise<input type="text" name="entreprise" autocomplete="organization"></label>
        </div>
        <label>Message<textarea name="message" rows="3" placeholder="Votre activité, ce que vous souhaitez voir ou diagnostiquer…"></textarea></label>
        <button type="submit" class="btn-primary actu-submit">Confirmer mon inscription →</button>
        <p class="actu-form-msg" role="status" aria-live="polite"></p>
      </form>
    </div>
  </section>
  @endif

  @if(count($a['affiches'] ?? []) > 1)
  <section class="actu-gallery" aria-label="Affiches">
    @foreach(array_slice($a['affiches'], 1) as $img)
    <a href="{{ asset($img['src']) }}" target="_blank" rel="noopener" class="actu-gallery-item">
      <img src="{{ asset($img['src']) }}" alt="{{ $img['alt'] }}" width="1000" height="1260" loading="lazy">
    </a>
    @endforeach
  </section>
  @endif

  <p class="actu-more-links">
    <a href="{{ route('actualites.index') }}">Toutes les actualités</a>
    <a href="{{ route('ressources.index') }}">Centre de ressources du cabinet</a>
  </p>

  @if($eventLd)
  <script type="application/ld+json">@json($eventLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
  @endif
</article>
@endsection

@section('scripts')
<script>
  (function () {
    var form = document.getElementById('inscriptionForm');
    if (!form) return;
    var msg = form.querySelector('.actu-form-msg');
    var btn = form.querySelector('.actu-submit');
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!form.checkValidity()) { form.reportValidity(); return; }
      btn.disabled = true; btn.textContent = 'Envoi en cours…';
      msg.textContent = ''; msg.className = 'actu-form-msg';
      var controller = new AbortController();
      var timer = setTimeout(function () { controller.abort(); }, 15000);
      fetch(form.dataset.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify(Object.fromEntries(new FormData(form).entries())),
        signal: controller.signal
      })
      .then(function (r) { return r.json().catch(function () { return {}; }); })
      .then(function (res) {
        msg.textContent = res.success
          ? res.message + ' Un e-mail de confirmation vous a été envoyé.'
          : (res.message || 'Inscription impossible pour le moment. Appelez-nous.');
        msg.classList.add(res.success ? 'is-ok' : 'is-error');
        if (res.success) {
          form.reset();
          if (typeof window.dckTrack === 'function') window.dckTrack('generate_lead', { form_name: 'inscription_evenement' });
        }
      })
      .catch(function (err) {
        msg.textContent = (err && err.name === 'AbortError')
          ? 'Délai dépassé (15 s). Réessayez ou appelez-nous.'
          : 'Connexion impossible. Réessayez ou appelez-nous.';
        msg.classList.add('is-error');
      })
      .finally(function () { clearTimeout(timer); btn.disabled = false; btn.textContent = 'Confirmer mon inscription →'; });
    });
  })();
</script>
@endsection
