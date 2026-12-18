@extends('admin.layout')
@section('title', 'Dossier '.$dossier->reference)
@push('head')
  <link rel="stylesheet" href="{{ asset('css/admin-demandes.css') }}?v={{ @filemtime(public_path('css/admin-demandes.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/admin-creations.css') }}?v={{ @filemtime(public_path('css/admin-creations.css')) }}">
@endpush
@section('content')
  @php
    $tz = 'Africa/Abidjan';
    $f = fn ($dt) => $dt ? \Illuminate\Support\Carbon::parse($dt)->timezone($tz)->format('d/m/Y à H:i') : '';
    $etapes = array_diff(array_keys(config('creation.statuts')), config('creation.statuts_termines', []));
    $rang = array_search($dossier->statut, $etapes, true);
    $recues = (array) ($dossier->pieces_recues ?? []);
    $types = ['confirmation' => 'Email de confirmation', 'pieces_manquantes' => 'Demande de pièces manquantes', 'reponse' => 'Réponse du prospect'];
    $taille = fn ($o) => $o >= 1048576 ? number_format($o / 1048576, 1, ',', ' ').' Mo' : max(1, (int) round($o / 1024)).' Ko';
    $libellesFormulaire = (array) config('demandes.libelles_par_type.'.($dossier->source === 'devis' ? 'devis' : 'creation'), []) + (array) config('demandes.libelles', []) + ['ville' => 'Ville', 'email' => 'E-mail', 'telephone' => 'Téléphone', 'offre_id' => "Identifiant de l'offre"];
  @endphp

  <div class="a-top">
    <div>
      <h1>{{ $dossier->reference }}</h1>
      <p>{{ $dossier->client_nom }}@if($dossier->denomination) · {{ $dossier->denomination }}@endif · {{ $dossier->libelleForme() }} · @include('admin.creations._statut', ['statut' => $dossier->statut])</p>
    </div>
    <div class="a-actions">
      <a class="a-btn" href="{{ route('admin.creations.index') }}">Retour à la liste</a>
    </div>
  </div>

  @if($errors->any())
    <div class="a-flash a-flash-err" role="alert">@foreach($errors->all() as $e){{ $e }}@if(! $loop->last)<br>@endif @endforeach</div>
  @endif

  <ol class="ac-etapes" aria-label="Avancement">
    @foreach($etapes as $i => $cle)
      <li class="{{ $dossier->statut === $cle ? 'courant' : ($rang !== false && $i < $rang ? 'fait' : '') }}" @if($dossier->statut === $cle) aria-current="step" @endif>{{ config('creation.statuts.'.$cle) }}</li>
    @endforeach
  </ol>

  <div class="ac-fiche">
    <div class="ac-col">

      {{-- ── E-mails échangés ─────────────────────────────── --}}
      <section class="a-carte" id="fil" aria-labelledby="t-fil">
        <h2 id="t-fil">E-mails échangés</h2>
        @forelse($dossier->messages as $m)
          <article class="ac-message {{ $m->estEntrant() ? 'ac-entrant' : 'ac-sortant' }}">
            <header class="ac-message-tete">
              <strong>{{ $m->estEntrant() ? 'Réponse du prospect' : ($types[$m->type] ?? 'E-mail envoyé') }}</strong>
              @if(in_array($m->id, $nonLus, true))<span class="a-badge a-badge-jaune">Nouveau</span>@endif
              <time datetime="{{ $m->date_message?->toIso8601String() }}">{{ $f($m->date_message) }}</time>
            </header>
            <p class="ac-message-meta">
              @if($m->estEntrant())De : {{ $m->de_nom ? $m->de_nom.' ' : '' }}&lt;{{ $m->de }}&gt;@if($m->de !== $dossier->client_email) <span class="a-badge">autre adresse</span>@endif · reçu par {{ ['imap' => 'relève de la boîte', 'webhook' => 'webhook', 'manuel' => 'saisie'][$m->canal] ?? $m->canal }}@if(! empty($m->details['rattache_manuellement'])) · rattaché à la main @endif
              @else À : {{ $m->a }}@if($m->user) · par {{ $m->user->name ?: $m->user->email }}@endif @endif
              <br>Objet : {{ $m->objet }}
            </p>
            @if($m->estEntrant())
              <div class="ac-texte">{{ $m->texte !== null && $m->texte !== '' ? $m->texte : '(message vide)' }}</div>
              @if($m->texte_complet && trim($m->texte_complet) !== trim((string) $m->texte))
                <details class="ac-complet"><summary>Afficher le message complet (avec la citation)</summary><div class="ac-texte">{{ $m->texte_complet }}</div></details>
              @endif
            @elseif($m->type === 'pieces_manquantes' && $m->texte)
              <div class="ac-texte">{{ $m->texte }}</div>
            @endif
            @if($m->pieces_jointes)
              <ul class="ac-fichiers" aria-label="Pièces jointes">
                @foreach($m->pieces_jointes as $i => $pj)
                  <li><span>{{ $pj['nom'] }} <span class="a-muted">({{ $taille((int) ($pj['taille'] ?? 0)) }})</span></span>
                    <a href="{{ route('admin.creations.piece', [$dossier, $m, $i]) }}" target="_blank" rel="noopener">Voir</a>
                    <a href="{{ route('admin.creations.piece', [$dossier, $m, $i, 'telecharger' => 1]) }}">Télécharger</a></li>
                @endforeach
              </ul>
            @endif
            @if($m->pieces_ignorees)
              <p class="ac-note">Pièces écartées : @foreach($m->pieces_ignorees as $pi){{ $pi['nom'] }} ({{ $pi['raison'] }})@if(! $loop->last), @endif @endforeach. Demandez-les au prospect dans un format accepté si besoin.</p>
            @endif
            @if(! $m->estEntrant() && $m->message_id)<p class="ac-id">Message-ID : {{ $m->message_id }}</p>@endif
          </article>
        @empty
          <p class="a-muted">Aucun e-mail pour l'instant : la confirmation part automatiquement {{ (int) config('creation.confirmation.delai_minutes', 5) }} minutes après la demande.</p>
        @endforelse
      </section>

      {{-- ── Pièces manquantes ─────────────────────────────── --}}
      @unless($dossier->estTermine())
      <section class="a-carte" id="pieces-manquantes" aria-labelledby="t-manquantes">
        <h2 id="t-manquantes">Demander des pièces manquantes</h2>
        <p class="ac-note">Cochez les éléments à demander et ajoutez un message : le prospect reçoit un e-mail avec la référence dans l'objet ; il y répond comme au premier.</p>
        <form method="POST" action="{{ route('admin.creations.pieces_manquantes', $dossier) }}" class="ac-form">
          @csrf
          <fieldset class="ac-cases">
            <legend class="a-sr">Éléments manquants</legend>
            @foreach($pieces as $p)
              <label class="a-check"><input type="checkbox" name="manquantes[]" value="{{ $p['cle'] }}" @checked(in_array($p['cle'], (array) old('manquantes', []), true))> <span>{{ $p['libelle'] }}@if(!empty($p['si'])) <span class="a-muted">({{ $p['si'] }})</span>@endif</span></label>
            @endforeach
          </fieldset>
          <div class="a-champ"><label for="autre">Autre élément (facultatif)</label>
            <input class="a-input" id="autre" name="autre" maxlength="500" value="{{ old('autre') }}" placeholder="Ex. : répartition des parts entre les associés"></div>
          <div class="a-champ"><label for="message">Message au prospect</label>
            <textarea class="a-textarea" id="message" name="message" rows="4" maxlength="3000" placeholder="Bonjour, merci pour votre réponse. Pour compléter votre dossier, il nous manque encore…">{{ old('message') }}</textarea>
            <small>Pas de prix ni de devis dans ce message : l'offre est envoyée séparément.</small></div>
          <div><button class="a-btn a-btn-primaire">Envoyer la demande</button></div>
        </form>
      </section>
      @endunless

      {{-- ── Documents attendus ────────────────────────────── --}}
      <section class="a-carte" id="documents" aria-labelledby="t-documents">
        <h2 id="t-documents">Documents attendus ({{ $dossier->libelleForme() }})</h2>
        <p class="ac-note">Aide-mémoire : cochez ce que vous avez reçu (facultatif). Notaire : {{ config('creation.notaire.'.(config('creation.alias_formes.'.$dossier->forme, $dossier->forme)), 'à préciser') }}.</p>
        <form method="POST" action="{{ route('admin.creations.pieces', $dossier) }}" class="ac-form">
          @csrf
          <fieldset class="ac-cases">
            <legend class="a-sr">Documents reçus</legend>
            @foreach($pieces as $p)
              <label class="a-check"><input type="checkbox" name="recues[]" value="{{ $p['cle'] }}" @checked(in_array($p['cle'], $recues, true))> <span>{{ $p['libelle'] }}@if(!empty($p['si'])) <span class="a-muted">({{ $p['si'] }})</span>@endif</span></label>
            @endforeach
          </fieldset>
          <div><button class="a-btn">Enregistrer</button> <span class="a-muted">{{ count(array_intersect($recues, array_column($pieces, 'cle'))) }} sur {{ count($pieces) }} reçu(s)</span></div>
        </form>
      </section>
    </div>

    <div class="ac-col">
      <section class="a-carte" id="statut" aria-labelledby="t-statut">
        <h2 id="t-statut">Suivi</h2>
        <p>Statut actuel : @include('admin.creations._statut', ['statut' => $dossier->statut])</p>
        <p class="ac-note">Les premiers statuts évoluent seuls (confirmation envoyée, réponse ou documents reçus). Les suivants se posent ici.</p>
        <form method="POST" action="{{ route('admin.creations.statut', $dossier) }}" class="ac-form">
          @csrf
          <div class="a-champ"><label for="statut-choix">Passer le dossier en</label>
            <select class="a-select" id="statut-choix" name="statut" required>
              @foreach($statutsManuels as $cle => $libelle)<option value="{{ $cle }}" @selected($dossier->statut === $cle)>{{ $libelle }}</option>@endforeach
            </select></div>
          <div class="a-champ"><label for="note">Note pour l'historique (facultatif)</label>
            <input class="a-input" id="note" name="note" maxlength="1000"></div>
          <div><button class="a-btn a-btn-primaire">Mettre à jour</button></div>
        </form>
      </section>

      <section class="a-carte" id="confirmation" aria-labelledby="t-confirmation">
        <h2 id="t-confirmation">Email de confirmation</h2>
        <dl class="a-dl ac-dl">
          @if($dossier->confirmation_envoyee_le)
            <dt>Envoyé le</dt><dd>{{ $f($dossier->confirmation_envoyee_le) }}</dd>
            @php($conf = $dossier->messages->where('type', 'confirmation')->where('sens', 'sortant')->last())
            @if($conf)<dt>Message-ID</dt><dd class="ac-id">{{ $conf->message_id }}</dd>@endif
          @else
            <dt>Prévu le</dt><dd>{{ $f($dossier->confirmation_prevue_le) }}</dd>
          @endif
          <dt>Adresse de réponse</dt><dd>{{ \App\Services\CreationDossiers::adresseReception() }}</dd>
          @if($dossier->confirmation_tentatives)<dt>Échecs d'envoi</dt><dd>{{ $dossier->confirmation_tentatives }} sur {{ (int) config('creation.confirmation.tentatives_max', 5) }}@if($dossier->confirmationEnEchec()) <span class="a-badge a-badge-rouge">Envoi automatique arrêté</span>@endif</dd>@endif
          @if($dossier->confirmation_erreur)<dt>Dernière erreur</dt><dd>{{ $dossier->confirmation_erreur }}</dd>@endif
        </dl>
        <form method="POST" action="{{ route('admin.creations.confirmation', $dossier) }}" onsubmit="return confirm('Envoyer maintenant l\'email de confirmation au prospect ?')">
          @csrf
          <button class="a-btn">{{ $dossier->confirmation_envoyee_le ? 'Renvoyer la confirmation' : 'Envoyer maintenant' }}</button>
        </form>
      </section>

      <section class="a-carte ad-cote" aria-labelledby="t-prospect">
        <h2 id="t-prospect">Prospect</h2>
        <dl class="a-dl ac-dl">
          <dt>Nom</dt><dd>{{ $dossier->client_nom }}</dd>
          <dt>E-mail</dt><dd><a href="mailto:{{ $dossier->client_email }}?subject={{ rawurlencode('Votre demande de formalisation ['.$dossier->reference.']') }}">{{ $dossier->client_email }}</a></dd>
          <dt>Téléphone</dt><dd>@if($dossier->client_telephone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $dossier->client_telephone) }}">{{ $dossier->client_telephone }}</a> · <a href="https://wa.me/{{ preg_replace('/\D/', '', $dossier->client_telephone) }}" target="_blank" rel="noopener">WhatsApp</a>@else<span class="a-muted">Non indiqué</span>@endif</dd>
          <dt>Demande reçue</dt><dd>{{ $f($dossier->created_at) }} <span class="a-muted">({{ $dossier->source === 'devis' ? 'devis « Mes devis » / « Nos offres »' : 'formulaire /creation' }}@if($dossier->devis_reference), {{ $dossier->devis_reference }}@endif)</span></dd>
          @if($demandeUrl)<dt>Demande d'origine</dt><dd><a href="{{ $demandeUrl }}">Voir dans « Demandes »</a></dd>@endif
          @if($dossier->derniere_reponse_le)<dt>Dernière réponse</dt><dd>{{ $f($dossier->derniere_reponse_le) }}</dd>@endif
          @if($dossier->alerte_sans_reponse_le)<dt>Sans réponse</dt><dd>Cabinet prévenu le {{ $f($dossier->alerte_sans_reponse_le) }}</dd>@endif
        </dl>
      </section>

      <section class="a-carte" aria-labelledby="t-conseiller">
        <h2 id="t-conseiller">Conseiller</h2>
        <form method="POST" action="{{ route('admin.creations.conseiller', $dossier) }}" class="ac-ligne">
          @csrf
          <div class="a-champ"><label for="conseiller_id">Conseiller attribué</label>
            <select class="a-select" id="conseiller_id" name="conseiller_id">
              <option value="">Aucun (équipe prévenue)</option>
              @foreach($conseillers as $c)<option value="{{ $c->id }}" @selected($dossier->conseiller_id === $c->id)>{{ $c->name ?: $c->email }}</option>@endforeach
            </select></div>
          <button class="a-btn">Attribuer</button>
        </form>
        <p class="ac-note">Le conseiller reçoit les notifications de ce dossier (réponses, alertes).</p>
      </section>

      <section class="a-carte ad-cote ad-reponses" aria-labelledby="t-formulaire">
        <h2 id="t-formulaire">Demande initiale</h2>
        @if(empty($dossier->formulaire))
          <p class="a-muted">Aucune réponse enregistrée.</p>
        @else
          <dl class="a-dl">
            @foreach($dossier->formulaire as $cle => $valeur)
              <dt>{{ $libellesFormulaire[$cle] ?? \Illuminate\Support\Str::ucfirst(str_replace('_', ' ', (string) $cle)) }}</dt><dd>@include('admin.creations._valeur', ['valeur' => $cle === 'formejuridique' ? config('creation.formes.'.$valeur, $valeur) : $valeur])</dd>
            @endforeach
          </dl>
        @endif
      </section>

      <section class="a-carte" aria-labelledby="t-historique">
        <h2 id="t-historique">Historique</h2>
        <ul class="ac-historique">
          @foreach($dossier->evenements as $ev)
            <li><time datetime="{{ $ev->created_at?->toIso8601String() }}">{{ $f($ev->created_at) }} · {{ $ev->user ? ($ev->user->name ?: $ev->user->email) : (['prospect' => 'Prospect', 'conseiller' => 'Conseiller', 'systeme' => 'Système'][$ev->acteur] ?? $ev->acteur) }}</time>
              {{ $ev->message }}@if($ev->statut_apres && $ev->statut_avant && $ev->message !== config('creation.statuts.'.$ev->statut_apres)) <span class="a-muted">({{ config('creation.statuts.'.$ev->statut_avant, $ev->statut_avant) }} vers {{ config('creation.statuts.'.$ev->statut_apres, $ev->statut_apres) }})</span>@endif</li>
          @endforeach
        </ul>
      </section>
    </div>
  </div>
@endsection
