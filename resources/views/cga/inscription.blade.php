@extends('cga.layout')

{{--
  Formulaire d'adhésion au CGA en 5 étapes (document du 9 décembre 2026, §2).
  Chaque « Suivant » enregistre l'étape côté serveur (brouillon) ; la validation
  finale revalide tout et émet le ticket. Montants : App\Support\Tarifs uniquement.
--}}
@php
  use App\Models\AdhesionRequest;
  use App\Models\Document;
  use App\Support\Tarifs;
  $F = fn (int $n) => Tarifs::fcfa($n);
  $docs = $d->exists ? $d->documents()->get()->keyBy('type') : collect();
  $etapeInitiale = $d->exists ? max(1, min(5, (int) $d->etape)) : 1;
  $libellesEtapes = [1 => 'Entreprise', 2 => 'Activité et fiscalité', 3 => 'Signataire et social', 4 => 'Pièces', 5 => 'Récapitulatif'];
  $montantAffiche = fn ($v) => $v === null || $v === '' ? null : Tarifs::montant((int) $v);
@endphp

@section('contenu')
  <div class="cga-wrap">
    <nav class="dck-breadcrumb cga-noprint" aria-label="Retour" style="padding-left:0;padding-right:0">
      <a href="{{ route('services.cga') }}">← Présentation du Centre de Gestion Agréé</a>
    </nav>

    <section class="cga-sec" style="padding-top:24px" aria-labelledby="cga-insc">
      <span class="cga-pill">Adhésion en ligne</span>
      <h1 class="cga-h1" id="cga-insc">Inscription au <em>CGA</em></h1>
      <p class="cga-lead">Cinq étapes. Votre demande est enregistrée à chaque étape et un lien pour la reprendre vous est envoyé par e-mail. À la fin, vous recevez votre ticket avec le montant à régler.</p>

      @if($d->exists)
        <div class="cga-alert" style="margin-top:20px">
          Vous reprenez la demande enregistrée pour <strong>{{ $d->raison_sociale ?: 'votre entreprise' }}</strong>.
          <form method="POST" action="{{ route('cga.nouvelle') }}" style="display:inline">
            @csrf
            <button type="submit" class="dk-link" style="background:none;border:0;padding:0;font:inherit;cursor:pointer">Commencer une nouvelle demande</button>
          </form>
        </div>
      @endif

      <div class="cga-form-shell">
        <div class="cga-box">
          <ol class="cga-progress" aria-label="Étapes du formulaire">
            @foreach($libellesEtapes as $n => $libelle)
              <li data-progress="{{ $n }}"><span>Étape {{ $n }}</span>{{ $libelle }}</li>
            @endforeach
          </ol>

          <div class="cga-alert" data-cga-doublon role="status" @unless($d->doublon_signale) hidden @endunless>
            <strong>Attention :</strong> ce compte contribuable (NCC) ou ce RCCM figure déjà dans une demande d'adhésion. Vous pouvez continuer ; le centre vérifiera avant de traiter votre dossier. En cas de doute, appelez le {{ config('dck.contact_phone') }}.
          </div>
          <div class="cga-alert cga-alert-error" data-cga-erreur-globale role="alert" hidden></div>

          <form id="cgaForm" method="POST" action="{{ route('cga.valider') }}" enctype="multipart/form-data" novalidate
                data-dck-form data-url-etape="{{ url('/cga/inscription/etape') }}" data-etape="{{ $etapeInitiale }}">
            @csrf

            {{-- ═══ Étape 1 : entreprise ═══ --}}
            <fieldset class="cga-step" data-step="1" tabindex="-1" style="border:0;padding:0;margin:0">
              <legend class="cga-step-title">1. L'entreprise</legend>
              <p class="cga-small" style="margin:0 0 18px">Les champs marqués <span class="cga-req">*</span> sont obligatoires.</p>
              <div class="cga-row">
                @include('cga._champ', ['name' => 'raison_sociale', 'label' => 'Raison sociale', 'required' => true, 'value' => $d->raison_sociale, 'attrs' => 'maxlength="255" autocomplete="organization"'])
                @include('cga._champ', ['name' => 'sigle', 'label' => 'Sigle', 'value' => $d->sigle, 'attrs' => 'maxlength="100"'])
              </div>
              <div class="cga-row">
                @include('cga._champ', ['name' => 'forme_juridique', 'label' => 'Forme juridique', 'type' => 'select', 'required' => true, 'options' => AdhesionRequest::FORMES, 'value' => $d->forme_juridique])
                @include('cga._champ', ['name' => 'capital', 'label' => 'Capital social (F CFA)', 'type' => 'montant', 'required' => true, 'value' => $montantAffiche($d->capital), 'hint' => 'Chiffres uniquement. Entreprise individuelle : 0.'])
              </div>
              <div class="cga-row">
                @include('cga._champ', ['name' => 'rccm', 'label' => 'Numéro RCCM', 'required' => true, 'value' => $d->rccm, 'attrs' => 'maxlength="100" placeholder="CI-ABJ-..." autocapitalize="characters"'])
                @include('cga._champ', ['name' => 'ncc', 'label' => 'Compte contribuable (NCC)', 'required' => true, 'value' => $d->ncc, 'attrs' => 'maxlength="50" autocapitalize="characters"'])
              </div>
              <p class="cga-k" style="margin:8px 0 10px">Siège</p>
              <div class="cga-row cga-row-3">
                @include('cga._champ', ['name' => 'siege_commune', 'label' => 'Commune', 'required' => true, 'value' => $d->siege_commune, 'attrs' => 'maxlength="100" autocomplete="address-level2"'])
                @include('cga._champ', ['name' => 'siege_section', 'label' => 'Section', 'value' => $d->siege_section, 'attrs' => 'maxlength="50"'])
                @include('cga._champ', ['name' => 'siege_parcelle', 'label' => 'Parcelle', 'value' => $d->siege_parcelle, 'attrs' => 'maxlength="50"'])
              </div>
              <div class="cga-row">
                @include('cga._champ', ['name' => 'telephone', 'label' => "Téléphone de l'entreprise", 'type' => 'tel', 'required' => true, 'value' => $d->telephone, 'attrs' => 'maxlength="30" autocomplete="tel" inputmode="tel"'])
                @include('cga._champ', ['name' => 'email', 'label' => "E-mail de l'entreprise", 'type' => 'email', 'required' => true, 'value' => $d->email, 'hint' => 'Le ticket et le lien de reprise sont envoyés à cette adresse.', 'attrs' => 'maxlength="255" autocomplete="email"'])
              </div>
            </fieldset>

            {{-- ═══ Étape 2 : activité et fiscalité ═══ --}}
            <fieldset class="cga-step" data-step="2" tabindex="-1" style="border:0;padding:0;margin:0">
              <legend class="cga-step-title">2. Activité et fiscalité</legend>
              @include('cga._champ', ['name' => 'activites', 'label' => 'Principales activités', 'type' => 'textarea', 'required' => true, 'value' => $d->activites, 'attrs' => 'maxlength="2000"'])
              <div class="cga-row">
                @include('cga._champ', ['name' => 'code_activite', 'label' => 'Code activité', 'value' => $d->code_activite, 'attrs' => 'maxlength="50"', 'hint' => 'Indiqué sur votre DFE, si vous le connaissez.'])
                @include('cga._champ', ['name' => 'date_debut_activite', 'label' => "Date de début d'activité", 'type' => 'date', 'required' => true, 'value' => optional($d->date_debut_activite)->format('Y-m-d')])
              </div>
              @include('cga._champ', ['name' => 'chiffre_affaires', 'label' => "Chiffre d'affaires du dernier exercice ou prévisionnel (F CFA)", 'type' => 'montant', 'required' => true, 'value' => $montantAffiche($d->chiffre_affaires), 'hint' => 'Il fixe votre cotisation et votre éligibilité au CGA.', 'attrs' => 'data-cga-ca'])
              <div class="cga-stop" data-cga-stop role="alert" style="margin-bottom:18px" @if(! $etat || $etat['eligible']) hidden @endif>
                <strong>Votre entreprise relève du cabinet d'expertise</strong>
                <p>Le CGA est réservé aux entreprises dont le chiffre d'affaires ne dépasse pas {{ $F($cga['plafond_eligibilite_ca']) }}. Le cabinet DC-KNOWING vous propose ses offres, de Basique à Personnalisation.</p>
                <a class="dk-btn dk-btn-accent" href="{{ route('services.offres') }}">Voir les offres du cabinet</a>
              </div>
              <div class="cga-row">
                @include('cga._champ', ['name' => 'regime', 'label' => "Régime d'imposition", 'type' => 'select', 'required' => true, 'options' => AdhesionRequest::REGIMES, 'value' => $d->regime])
                @include('cga._champ', ['name' => 'cdi', 'label' => 'Centre des impôts (CDI) de rattachement', 'required' => true, 'value' => $d->cdi, 'attrs' => 'maxlength="150"'])
              </div>
              @include('cga._champ', ['name' => 'exercice_comptable', 'label' => 'Exercice comptable', 'type' => 'select', 'required' => true, 'options' => AdhesionRequest::EXERCICES, 'value' => $d->exercice_comptable])
            </fieldset>

            {{-- ═══ Étape 3 : signataire et social ═══ --}}
            <fieldset class="cga-step" data-step="3" tabindex="-1" style="border:0;padding:0;margin:0">
              <legend class="cga-step-title">3. Signataire et social</legend>
              <p class="cga-small" style="margin:0 0 18px">La personne qui signera le contrat d'adhésion.</p>
              <div class="cga-row">
                @include('cga._champ', ['name' => 'signataire_nom', 'label' => 'Nom et prénoms du signataire', 'required' => true, 'value' => $d->signataire_nom, 'attrs' => 'maxlength="255" autocomplete="name"'])
                @include('cga._champ', ['name' => 'signataire_qualite', 'label' => 'Qualité', 'required' => true, 'value' => $d->signataire_qualite, 'attrs' => 'maxlength="100" placeholder="Gérant, directeur général, entrepreneur..."'])
              </div>
              <div class="cga-row">
                @include('cga._champ', ['name' => 'signataire_telephone', 'label' => 'Téléphone du signataire', 'type' => 'tel', 'value' => $d->signataire_telephone, 'attrs' => 'maxlength="30" inputmode="tel"'])
                @include('cga._champ', ['name' => 'signataire_email', 'label' => 'E-mail du signataire', 'type' => 'email', 'value' => $d->signataire_email, 'attrs' => 'maxlength="255"'])
              </div>
              <p class="cga-k" style="margin:8px 0 10px">Social</p>
              <div class="cga-row cga-row-3">
                @include('cga._champ', ['name' => 'nb_salaries', 'label' => 'Nombre de salariés', 'type' => 'number', 'value' => $d->nb_salaries, 'attrs' => 'min="0" max="100000" step="1" inputmode="numeric"'])
                @include('cga._champ', ['name' => 'cnps_immatricule', 'label' => 'Immatriculé à la CNPS', 'type' => 'select', 'options' => AdhesionRequest::CNPS, 'value' => $d->cnps_immatricule])
                @include('cga._champ', ['name' => 'cnps_numero', 'label' => 'Numéro CNPS', 'value' => $d->cnps_numero, 'attrs' => 'maxlength="50"'])
              </div>
            </fieldset>

            {{-- ═══ Étape 4 : pièces ═══ --}}
            <fieldset class="cga-step" data-step="4" tabindex="-1" style="border:0;padding:0;margin:0">
              <legend class="cga-step-title">4. Pièces</legend>
              <p class="cga-small" style="margin:0 0 18px">Fichiers PDF, JPG ou PNG, 5 Mo au maximum chacun. Vos pièces sont conservées hors du site public et consultées seulement par l'équipe du centre.</p>
              @foreach(Document::TYPES as $type => $libelle)
                @php
                  $present = $docs->get($type);
                  $obligatoire = $type !== 'liasse';
                @endphp
                <div class="cga-field" data-champ="pieces.{{ $type }}" data-piece="{{ $type }}">
                  <label for="f-piece-{{ $type }}">{{ $libelle }}@if($type === 'statuts') (sociétés)@endif @if($type === 'liasse') (si disponible)@endif @if($obligatoire)<span class="cga-req" aria-hidden="true" data-req-piece> *</span>@endif</label>
                  <input type="file" id="f-piece-{{ $type }}" name="pieces[{{ $type }}]" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                         data-max="5242880" data-obligatoire="{{ $obligatoire ? '1' : '0' }}" aria-describedby="d-{{ $type }} e-pieces.{{ $type }}"
                         @if($obligatoire && ! $present && ($type !== 'statuts' || $d->forme_juridique !== 'EI')) required @endif>
                  <span class="cga-file-ok" id="d-{{ $type }}" data-doc="{{ $type }}">@if($present)Reçu : {{ $present->nom_original }} ({{ $present->tailleLisible() }}). Vous pouvez le remplacer.@endif</span>
                  <span class="cga-err" id="e-pieces.{{ $type }}" data-err="pieces.{{ $type }}" role="alert">{{ $errors->first('pieces.' . $type) }}</span>
                </div>
              @endforeach
            </fieldset>

            {{-- ═══ Étape 5 : récapitulatif ═══ --}}
            <fieldset class="cga-step" data-step="5" tabindex="-1" style="border:0;padding:0;margin:0">
              <legend class="cga-step-title">5. Récapitulatif</legend>
              <div class="cga-recap" data-cga-recap></div>

              <h2 class="cga-h3" style="margin-top:8px">Montants</h2>
              <div class="cga-table-wrap">
                <table class="cga-table">
                  <tbody>
                    <tr><td>Droit d'adhésion</td><td class="cga-amt" data-cga-out="droit_adhesion">{{ $F($cga['droit_adhesion']) }}</td></tr>
                    <tr><td>Socle des applications : {{ $F($cga['socle_mensuel']) }} × {{ $cga['mois_avance'] }} mois</td><td class="cga-amt" data-cga-out="socle_avance">{{ $F($cga['socle_mensuel'] * $cga['mois_avance']) }}</td></tr>
                    <tr class="cga-row-total"><td>Total à régler à l'entrée (ticket)</td><td class="cga-amt" data-cga-out="total_entree">{{ $F($cga['droit_adhesion'] + $cga['socle_mensuel'] * $cga['mois_avance']) }}</td></tr>
                    <tr><td>Cotisation CGA annuelle</td><td class="cga-amt" data-cga-out="cotisation_annuelle"></td></tr>
                    <tr><td>Cotisation mensuelle, facturée chaque mois</td><td class="cga-amt" data-cga-out="cotisation_mensuelle"></td></tr>
                  </tbody>
                </table>
              </div>
              <p class="cga-small" style="margin:10px 0 0">Périodicité de l'avance du socle : {{ $cga['mois_avance'] }} mois, payés à l'entrée. Le ticket est valable {{ $cga['ticket_validite_jours'] }} jours.</p>

              <h2 class="cga-h3" style="margin-top:24px">Frais hors honoraires, pour information</h2>
              <div class="cga-table-wrap" style="margin-bottom:20px">
                <table class="cga-table">
                  <tbody>
                    @foreach($frais as $libelle => $prix)
                      <tr><td>{{ $libelle }}</td><td>{{ $prix }}</td></tr>
                    @endforeach
                  </tbody>
                </table>
              </div>

              <label class="cga-check">
                <input type="checkbox" name="accepte_contrat" value="1" required @checked(old('accepte_contrat'))>
                <span>J'ai pris connaissance de la <a class="dk-link" href="{{ route('services.cga') }}" target="_blank" rel="noopener">présentation du centre</a> et j'accepte d'adhérer selon le contrat d'adhésion du Centre de Gestion Agréé, qui me sera remis pour signature après le paiement. <span class="cga-req">*</span></span>
              </label>
              <span class="cga-err" data-err="accepte_contrat" role="alert">{{ $errors->first('accepte_contrat') }}</span>
              <label class="cga-check">
                <input type="checkbox" name="accepte_frais" value="1" required @checked(old('accepte_frais'))>
                <span>J'ai pris connaissance des frais hors honoraires et de leurs prix. <span class="cga-req">*</span></span>
              </label>
              <span class="cga-err" data-err="accepte_frais" role="alert">{{ $errors->first('accepte_frais') }}</span>
              <label class="cga-check">
                <input type="checkbox" name="consentement_donnees" value="1" required @checked(old('consentement_donnees'))>
                <span>J'accepte que DC-KNOWING traite ces informations et ces pièces pour établir mon contrat d'adhésion et mon attestation, et pour suivre mon dossier. Seule l'équipe du centre y a accès. <a class="dk-link" href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Politique de confidentialité</a>. <span class="cga-req">*</span></span>
              </label>
              <span class="cga-err" data-err="consentement_donnees" role="alert">{{ $errors->first('consentement_donnees') }}</span>
            </fieldset>

            <div class="cga-nav cga-noprint">
              <button type="button" class="dk-btn dk-btn-ghost" data-cga-prev hidden>← Étape précédente</button>
              <span></span>
              <button type="button" class="dk-btn dk-btn-primary" data-cga-next>Enregistrer et continuer →</button>
              <button type="submit" class="dk-btn dk-btn-accent" data-cga-submit hidden>Valider et recevoir mon ticket</button>
            </div>
            <p class="cga-saved" data-cga-saved aria-live="polite">@if($d->exists && $d->reprise_envoyee_at)Brouillon enregistré. Le lien pour reprendre votre demande a été envoyé à {{ $d->email }}.@endif</p>
          </form>
        </div>

        {{-- Montants calculés en direct --}}
        <aside class="cga-aside">
          <div class="cga-box cga-res" aria-live="polite">
            <p class="cga-k">Vos montants</p>
            <dl>
              <div><dt>Droit d'adhésion</dt><dd data-cga-out="droit_adhesion">{{ $F($cga['droit_adhesion']) }}</dd></div>
              <div><dt>Socle, {{ $cga['mois_avance'] }} mois d'avance</dt><dd data-cga-out="socle_avance">{{ $F($cga['socle_mensuel'] * $cga['mois_avance']) }}</dd></div>
              <div class="cga-total"><dt>Total à l'entrée</dt><dd data-cga-out="total_entree">{{ $F($cga['droit_adhesion'] + $cga['socle_mensuel'] * $cga['mois_avance']) }}</dd></div>
              <div><dt>Cotisation par an</dt><dd data-cga-out="cotisation_annuelle" data-vide="Selon votre CA"></dd></div>
              <div><dt>Cotisation par mois</dt><dd data-cga-out="cotisation_mensuelle" data-vide="Selon votre CA"></dd></div>
            </dl>
            <p class="cga-small" style="margin:12px 0 0">Calcul automatique avec les prix en vigueur, recalculé par le centre à la validation.</p>
          </div>
        </aside>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
  @php
    $dckCga = [
      'parametres' => $cga,
      'erreurs' => array_keys($errors->getMessages()),
      'telephone' => config('dck.contact_phone'),
      'etat' => $etat,
    ];
  @endphp
  <script>
    window.DCK_CGA = @json($dckCga);
  </script>
  <script src="{{ asset('js/forms.js') }}"></script>
  <script src="{{ asset('js/cga-adhesion.js') }}?v={{ filemtime(public_path('js/cga-adhesion.js')) }}" defer></script>
@endpush
