@extends('creation.layout', ['sansTiers' => true])

{{-- Espace « Suivi de mon dossier » (spécification §2) : avancement, informations, devis,
     paiement, pièces, conseiller, documents. Aucun script tiers sur cette page. --}}
@php
  use App\Services\CreationEspaceClient as Espace;
  $infos = (array) ($dossier->infos ?? []);
  $form = (array) ($dossier->formulaire ?? []);
  $moyens = config('creation.paiement', []);
  $devisPublie = Espace::devisPublie($dossier);
  $montantDu = Espace::montantAPayer($dossier);
  $piecesClient = $dossier->pieces->where('par', 'client');
  $aFournir = $piecesClient->whereIn('statut', ['manquante', 'a_refaire'])->count();
  $courante = collect($etapes)->firstWhere('etat', 'courant');
  $fichiers = config('creation.fichiers');
  $rdv = url('/').'#contact';
@endphp

@section('contenu')
  <div class="cga-wrap">
    <section class="cga-sec" style="padding-top:32px" aria-labelledby="crea-dossier">
      <div class="cga-ticket-head">
        <div>
          <span class="cga-pill">Suivi de mon dossier · {{ $dossier->libelleForme() }}</span>
          <h1 class="cga-h1" id="crea-dossier" style="margin-bottom:4px">{{ $dossier->denomination ?: 'Création de votre entreprise' }}</h1>
          <p class="cga-ref" style="font-size:22px">{{ $dossier->reference }}</p>
        </div>
        <div class="crea-head-actions">
          <span class="cga-badge @if($dossier->statut === 'annule') cga-badge-off @endif">{{ $dossier->libelleStatut() }}</span>
          <form method="POST" action="{{ route('creation.suivi.deconnexion') }}">
            @csrf
            <button type="submit" class="dk-btn dk-btn-ghost crea-btn-sm">Se déconnecter</button>
          </form>
        </div>
      </div>

      <div style="margin-top:20px">@include('creation.suivi._flash')</div>

      {{-- Avancement --}}
      <div class="cga-box crea-bloc" id="avancement" aria-labelledby="t-avancement">
        <h2 class="crea-bloc__titre" id="t-avancement">Avancement</h2>
        @if($dossier->statut === 'annule')
          <p class="cga-p">Ce dossier est annulé. Contactez votre conseiller pour toute question.</p>
        @else
          <p class="cga-small" style="margin:0 0 14px">Étape en cours : <strong>{{ $courante['libelle'] ?? $dossier->libelleStatut() }}</strong>@if($dossier->cepici_numero) · n° de dossier CEPICI : <strong>{{ $dossier->cepici_numero }}</strong>@endif</p>
          <ol class="crea-etapes">
            @foreach($etapes as $i => $e)
              <li class="crea-etape crea-etape--{{ $e['etat'] }}" @if($e['etat'] === 'courant') aria-current="step" @endif>
                <span class="crea-etape__num">{{ $e['etat'] === 'fait' ? '✓' : $i + 1 }}</span>
                <span class="crea-etape__lib">{{ $e['libelle'] }}</span>
              </li>
            @endforeach
          </ol>
        @endif
      </div>

      <div class="crea-espace">
        <div class="crea-espace__main">

          {{-- Mes informations : les 4 questions --}}
          <div class="cga-box crea-bloc" id="infos">
            <h2 class="crea-bloc__titre">Mes informations</h2>
            <p class="cga-small" style="margin:0 0 16px">{{ $infos ? 'Vos réponses sont enregistrées ; vous pouvez les corriger.' : 'Répondez à ces 4 questions : votre conseiller pourra établir votre devis.' }}</p>
            @if($suggestion)<p class="cga-note" style="margin:0 0 16px">{{ $suggestion }}</p>@endif
            <form method="POST" action="{{ route('creation.suivi.infos') }}">
              @csrf
              <div class="cga-field">
                <label for="nombre_associes">1. Combien d'associés ? <span class="cga-req">*</span></label>
                <input id="nombre_associes" name="nombre_associes" type="number" min="1" max="500" required value="{{ old('nombre_associes', $infos['nombre_associes'] ?? ($form['nombre_associes'] ?? '')) }}">
                @unless($suggestion || in_array($dossier->forme, ['ei', 'sarlu', 'sasu'], true))
                  <span class="cga-hint" data-suggestion-un hidden>Un seul associé : on propose une SARLU ou une SASU (société à associé unique).</span>
                @endunless
              </div>
              <div class="cga-field">
                <label for="activite">2. Quelle est l'activité exacte de l'entreprise ? <span class="cga-req">*</span></label>
                <textarea id="activite" name="activite" required maxlength="2000">{{ old('activite', $infos['activite'] ?? ($form['objet_social'] ?? ($form['objet'] ?? ''))) }}</textarea>
              </div>
              <fieldset class="cga-field crea-fieldset">
                <legend class="cga-label">3. Le local <span class="cga-req">*</span></legend>
                <div class="crea-choix">
                  @foreach(Espace::LOCAUX as $cle => $lib)
                    <label class="cga-check"><input type="radio" name="local" value="{{ $cle }}" required @checked(old('local', $infos['local'] ?? null) === $cle)> <span>{{ $lib }}</span></label>
                  @endforeach
                </div>
              </fieldset>
              <div class="cga-field">
                <label for="nom_souhaite">4. Le nom souhaité <span class="cga-req">*</span></label>
                <input id="nom_souhaite" name="nom_souhaite" type="text" maxlength="150" required value="{{ old('nom_souhaite', $infos['nom_souhaite'] ?? ($dossier->denomination ?? '')) }}">
              </div>
              <div class="cga-row">
                <div class="cga-field">
                  <label for="nom_variante_1">Variante de secours n° 1 <span class="cga-req">*</span></label>
                  <input id="nom_variante_1" name="nom_variante_1" type="text" maxlength="150" required value="{{ old('nom_variante_1', $infos['nom_variante_1'] ?? '') }}">
                </div>
                <div class="cga-field">
                  <label for="nom_variante_2">Variante de secours n° 2 <span class="cga-req">*</span></label>
                  <input id="nom_variante_2" name="nom_variante_2" type="text" maxlength="150" required value="{{ old('nom_variante_2', $infos['nom_variante_2'] ?? '') }}">
                </div>
              </div>
              <button type="submit" class="dk-btn dk-btn-primary">Enregistrer mes réponses</button>
            </form>
          </div>

          {{-- Mon devis --}}
          <div class="cga-box crea-bloc" id="devis">
            <h2 class="crea-bloc__titre">Mon devis</h2>
            @if($devisPublie)
              <dl class="crea-montants">
                <div><dt>Honoraires du cabinet</dt><dd>{{ Espace::montant($dossier->devis_montant) }}</dd></div>
                @if($dossier->acompte_montant)
                  <div class="crea-montants__fort"><dt>Acompte pour démarrer</dt><dd>{{ Espace::montant($dossier->acompte_montant) }}</dd></div>
                @endif
              </dl>
              @if($dossier->devis_detail)
                <div class="crea-detail">{!! nl2br(e($dossier->devis_detail)) !!}</div>
              @endif
              @if($dossier->devis_accepte_le)
                <p class="cga-alert" style="margin:16px 0 0">Devis accepté le {{ $dossier->devis_accepte_le->timezone('Africa/Abidjan')->format('d/m/Y') }}.</p>
              @else
                <form method="POST" action="{{ route('creation.suivi.devis') }}" style="margin-top:16px">
                  @csrf
                  <button type="submit" class="dk-btn dk-btn-primary">Accepter le devis</button>
                </form>
              @endif
            @else
              <p class="cga-p">Votre devis est en préparation. Votre conseiller le publie ici dès qu'il a vos réponses aux 4 questions ; vous recevez aussi un e-mail.</p>
            @endif
            <details class="crea-frais" @if($devisPublie) open @endif>
              <summary>Frais officiels, en plus des honoraires</summary>
              <ul class="cga-list">@foreach(config('creation.frais_officiels', []) as $frais)<li>{{ $frais }}</li>@endforeach</ul>
            </details>
          </div>

          {{-- Paiement --}}
          <div class="cga-box crea-bloc" id="paiement">
            <h2 class="crea-bloc__titre">Paiement</h2>
            @if($paiement && $paiement->statut === 'valide')
              <p class="cga-alert" style="margin:0">Paiement validé{{ $paiement->montant ? ' ('.Espace::montant($paiement->montant).')' : '' }}. Merci : les démarches sont lancées.</p>
            @elseif($paiement && $paiement->statut === 'en_verification')
              <p class="cga-alert" style="margin:0">Paiement reçu, en cours de vérification ({{ $moyens[$paiement->mode]['libelle'] ?? $paiement->mode }}, déposé le {{ $paiement->created_at->timezone('Africa/Abidjan')->format('d/m/Y') }}). Votre conseiller vous confirme la validation par e-mail.</p>
            @else
              @if($paiement && $paiement->statut === 'refuse')
                <div class="cga-alert cga-alert-error" role="alert">Votre dernier paiement n'a pas pu être confirmé. Motif : {{ $paiement->motif_refus ?: 'non précisé' }}. Vous pouvez déposer une nouvelle preuve ou contacter votre conseiller.</div>
              @endif
              @if(! $devisPublie)
                <p class="cga-p">Le paiement sera possible dès la publication de votre devis. Pour information, voici les moyens proposés :</p>
                @include('creation._paiement-moyens', ['dossier' => $dossier])
              @else
                <p class="cga-p">Montant à régler maintenant : <strong>{{ Espace::montant($montantDu) }}</strong>{{ $dossier->acompte_montant ? ' (acompte)' : '' }}. Aucune démarche ne commence avant la validation du paiement.</p>

                <div class="crea-paiements">
                  <div class="crea-paiement">
                    <h3 class="cga-h3">Au cabinet</h3>
                    <p class="cga-small">{{ config('dck.cga.adresse') }}. Présentez la référence <strong>{{ $dossier->reference }}</strong> ; un reçu vous est envoyé à l'encaissement.</p>
                    @if($paiement && $paiement->statut === 'prevu')
                      <p class="crea-ok">Vous avez choisi de régler au cabinet.</p>
                    @else
                      <form method="POST" action="{{ route('creation.suivi.paiement.cabinet') }}">
                        @csrf
                        <button type="submit" class="dk-btn dk-btn-ghost crea-btn-plein">Je règle au cabinet</button>
                      </form>
                    @endif
                    <a class="dk-btn dk-btn-primary crea-btn-plein" style="margin-top:10px" href="{{ $rdv }}">Prendre rendez-vous</a>
                  </div>

                  <div class="crea-paiement">
                    <h3 class="cga-h3">Wave ou Orange Money</h3>
                    <ul class="crea-numeros">
                      @foreach(['wave', 'orange_money'] as $m)
                        <li><strong>{{ $moyens[$m]['libelle'] }}</strong> : {{ ! empty($moyens[$m]['numero']) ? $moyens[$m]['numero'].' ('.($moyens[$m]['titulaire'] ?? 'DC-KNOWING').')' : 'numéro communiqué par votre conseiller' }}</li>
                      @endforeach
                    </ul>
                    <p class="cga-small">Indiquez la référence <strong>{{ $dossier->reference }}</strong> dans le motif, puis déposez la capture ou le reçu.</p>
                    <form method="POST" action="{{ route('creation.suivi.paiement.preuve') }}" enctype="multipart/form-data">
                      @csrf
                      <fieldset class="cga-field crea-fieldset">
                        <legend class="cga-label">Moyen utilisé <span class="cga-req">*</span></legend>
                        <div class="crea-choix crea-choix--ligne">
                          @foreach(['wave', 'orange_money'] as $m)
                            <label class="cga-check"><input type="radio" name="mode" value="{{ $m }}" required @checked(old('mode') === $m)> <span>{{ $moyens[$m]['libelle'] }}</span></label>
                          @endforeach
                        </div>
                      </fieldset>
                      <div class="cga-field">
                        <label for="preuve">Capture ou reçu (PDF, JPG ou PNG, {{ (int) round($fichiers['taille_max_ko'] / 1024) }} Mo max) <span class="cga-req">*</span></label>
                        <input id="preuve" name="preuve" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                      </div>
                      <div class="cga-field">
                        <label for="transaction_id">Identifiant de transaction (facultatif)</label>
                        <input id="transaction_id" name="transaction_id" type="text" maxlength="100" value="{{ old('transaction_id') }}">
                      </div>
                      <button type="submit" class="dk-btn dk-btn-primary crea-btn-plein">Envoyer ma preuve de paiement</button>
                    </form>
                    <p class="cga-small" style="margin:10px 0 0">Vous pouvez aussi l'envoyer par e-mail ou par WhatsApp à votre conseiller, avec la référence.</p>
                  </div>
                </div>
              @endif
            @endif
          </div>

          {{-- Mes pièces --}}
          <div class="cga-box crea-bloc" id="pieces">
            <h2 class="crea-bloc__titre">Mes pièces</h2>
            <p class="cga-small" style="margin:0 0 14px">
              {{ $aFournir > 0 ? $aFournir.' pièce'.($aFournir > 1 ? 's' : '').' à fournir.' : 'Toutes vos pièces sont transmises.' }}
              Vous pouvez aussi les envoyer par e-mail à {{ $contact['email'] }} (avec la référence) ou les apporter au cabinet.
            </p>
            @include('creation._pieces', ['pieces' => $dossier->pieces, 'avecDepot' => true])
          </div>

          {{-- Mes documents --}}
          <div class="cga-box crea-bloc" id="documents">
            <h2 class="crea-bloc__titre">Mes documents</h2>
            @if($dossier->documents->isEmpty())
              <p class="cga-p" style="margin:0">En fin de dossier, vous téléchargerez ici votre RCCM, votre IDU, votre DFE et vos statuts.</p>
            @else
              <ul class="crea-documents">
                @foreach($dossier->documents as $doc)
                  <li>
                    <span><strong>{{ $doc->libelle ?: config('creation.documents_finaux.'.$doc->type, $doc->type) }}</strong><br><span class="cga-small">{{ $doc->nom }}</span></span>
                    <a class="dk-btn dk-btn-ghost crea-btn-sm" href="{{ route('creation.suivi.document', $doc->id) }}">Télécharger</a>
                  </li>
                @endforeach
              </ul>
            @endif
          </div>
        </div>

        <aside class="crea-espace__aside" aria-label="Mon conseiller">
          @include('creation.suivi._conseiller', ['contact' => $contact, 'titre' => $contact['est_conseiller'] ? 'Mon conseiller' : 'Mon contact au cabinet'])
          <nav class="cga-box crea-sommaire" aria-label="Sections du dossier">
            <a href="#avancement">Avancement</a><a href="#infos">Mes informations</a><a href="#devis">Mon devis</a>
            <a href="#paiement">Paiement</a><a href="#pieces">Mes pièces</a><a href="#documents">Mes documents</a>
          </nav>
        </aside>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
<script>
  // Suggestion SARLU / SASU dès que le nombre d'associés vaut 1.
  (function () {
    var nb = document.getElementById('nombre_associes'), aide = document.querySelector('[data-suggestion-un]');
    if (!nb || !aide) return;
    var maj = function () { aide.hidden = String(nb.value).trim() !== '1'; };
    nb.addEventListener('input', maj); maj();
  })();
</script>
@endpush
