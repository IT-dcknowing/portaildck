{{--
  Journées Portes Ouvertes — section de l'accueil, reprise des affiches.
  Visible jusqu'à config('dck.jpo.fin') (fuseau d'Abidjan), puis masquée.
--}}
@php
  $jpo = config('dck.jpo');
  $jpoVisible = $jpo && now('Africa/Abidjan')->lt(\Illuminate\Support\Carbon::parse($jpo['fin'], 'Africa/Abidjan'));
@endphp
@if($jpoVisible)
<section class="jpo" id="portes-ouvertes" aria-labelledby="jpo-title">
  <div class="jpo-inner">
    <div class="jpo-text">
      <p class="jpo-invite">Le cabinet DC-KNOWING vous invite aux</p>
      <h2 class="jpo-title" id="jpo-title">
        <span class="dck-script jpo-script">Journées</span>
        <span class="jpo-caps">Portes ouvertes</span>
        <svg class="jpo-brush" viewBox="0 0 300 24" aria-hidden="true" focusable="false"><path d="M4 14 C 80 4, 200 2, 296 8 M 40 21 C 120 13, 210 12, 270 15" fill="none" stroke="#000" stroke-width="4" stroke-linecap="round"/></svg>
      </h2>
      <p class="jpo-lead">Découvrez <strong>La Suite Flow</strong> et repartez avec le <strong>diagnostic de votre entreprise</strong> à partir de vos données et de sa santé financière : finances, conformité, performance.</p>

      <ol class="jpo-days" aria-label="Dates des Journées Portes Ouvertes — {{ $jpo['mois'] }}">
        @foreach($jpo['jours'] as $i => $d)
        <li class="jpo-day {{ $i % 2 === 1 ? 'jpo-day--light' : '' }}">
          <span class="jpo-day-name">{{ $d['jour'] }}</span>
          <span class="jpo-day-num {{ $i % 2 === 1 ? '' : 'dck-tile-dark' }}">{{ $d['date'] }}</span>
          <span class="jpo-day-time">{{ $d['heure'] }}</span>
        </li>
        @endforeach
      </ol>
      <p class="jpo-month">{{ $jpo['mois'] }}</p>

      <p class="jpo-place">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z" fill="#000"/><circle cx="12" cy="10" r="2.6" fill="#FFD700"/></svg>
        <span><strong>{{ $jpo['lieu'] }}</strong><br>{{ $jpo['adresse'] }}</span>
      </p>

      <div class="jpo-actions">
        <a href="#contact" class="btn-primary jpo-reserve">Réserver ma place →</a>
        <a href="tel:+2250767131993" class="btn-secondary">Appeler le 07 67 13 19 93</a>
      </div>
    </div>

    <figure class="jpo-poster">
      <a href="{{ asset('images/jpo/affiche-jpo-invitation.webp') }}" target="_blank" rel="noopener">
        <img src="{{ asset('images/jpo/affiche-jpo-invitation.webp') }}" width="1000" height="1260" loading="lazy"
             alt="Affiche : le cabinet DC-KNOWING vous invite aux Journées Portes Ouvertes, mercredi 16, jeudi 17 et vendredi 18 décembre, au siège, Cocody Riviera 2. Propulsé par La Suite Flow.">
      </a>
    </figure>
  </div>
</section>
<script>
  // « Réserver ma place » pré-remplit le formulaire de contact.
  document.querySelector('.jpo-reserve')?.addEventListener('click', function () {
    var besoin = document.querySelector('#contactForm [name="besoin"]');
    if (besoin && !besoin.value) {
      besoin.value = "Je souhaite réserver ma place aux Journées Portes Ouvertes DC-KNOWING ({{ collect($jpo['jours'])->pluck('date')->implode(', ') }} {{ mb_strtolower($jpo['mois']) }}). Jour préféré : ";
    }
  });
</script>
@endif
