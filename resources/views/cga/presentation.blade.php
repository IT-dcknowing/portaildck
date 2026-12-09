@extends('cga.layout')

{{--
  Page de présentation du Centre de Gestion Agréé (/cga), parcours §1 points 1 à 3
  du document du 9 décembre 2026. Tous les montants viennent de fee_settings
  (App\Support\Tarifs) : aucun prix n'est écrit dans cette vue.
--}}
@php
  use App\Support\Tarifs;
  $F = fn (int $n) => Tarifs::fcfa($n);
  $M = fn (int $n) => Tarifs::montant($n);
@endphp

@section('contenu')
  @include('partials.fil-ariane', ['route' => 'services.cga'])

  <div class="cga-wrap">
    {{-- ═══ Présentation ═══ --}}
    <section class="cga-hero" aria-labelledby="cga-titre">
      <div>
        <span class="cga-pill">Centre de Gestion Agréé · {{ config('dck.cga.agrement') }}</span>
        <h1 class="cga-h1" id="cga-titre">Adhérer au <em>Centre de Gestion Agréé</em> <span style="white-space:nowrap">DC-KNOWING</span></h1>
        <p class="cga-lead">DC-KNOWING pilote votre conformité fiscale et vous fait bénéficier des avantages légaux réservés aux adhérents des Centres de Gestion Agréés en Côte d'Ivoire.</p>
        <p class="cga-p" style="margin-top:14px">L'adhésion se fait entièrement en ligne : vous lisez cette présentation, vous remplissez le formulaire, vous recevez un ticket avec le montant à régler, puis le centre établit votre contrat et votre attestation après le paiement.</p>
        <div class="cga-actions">
          <a class="dk-btn dk-btn-accent dk-btn-lg" href="{{ route('cga.inscription') }}">S'inscrire au CGA</a>
          <a class="dk-btn dk-btn-ghost dk-btn-lg" href="#simulateur">Calculer ma cotisation</a>
        </div>
      </div>
      <aside class="cga-hero-box" aria-label="Montant à régler à l'entrée">
        <p class="cga-k">À régler pour entrer au centre</p>
        <dl>
          <div><dt>Droit d'adhésion, une seule fois</dt><dd>{{ $F($cga['droit_adhesion']) }}</dd></div>
          <div><dt>Socle des applications : {{ $M($cga['socle_mensuel']) }} × {{ $cga['mois_avance'] }} mois d'avance</dt><dd>{{ $F($exemple['socle_avance']) }}</dd></div>
          <div class="cga-total"><dt>Total à l'entrée</dt><dd>{{ $F($exemple['total_entree']) }}</dd></div>
        </dl>
        <p class="cga-small" style="color:#D4D4D4;margin:14px 0 0">Puis la cotisation CGA, calculée sur votre chiffre d'affaires et facturée chaque mois.</p>
      </aside>
    </section>

    {{-- ═══ Le centre et sa prise en charge ═══ --}}
    <section class="cga-sec" id="prise-en-charge" aria-labelledby="cga-pec">
      <span class="cga-pill">Le centre</span>
      <h2 class="cga-h2" id="cga-pec">Ce que le centre <em>fait pour vous</em></h2>
      <p class="cga-lead">Le centre accompagne ses adhérents sur quatre volets : la gestion, la fiscalité, la comptabilité et le social.</p>
      <div class="cga-grid cga-grid-4">
        <div class="cga-box">
          <h3 class="cga-h3">Assistance en gestion</h3>
          <ul class="cga-list">
            <li>Dossier de gestion annuel</li>
            <li>Tableaux de bord et indicateurs clés</li>
            <li>Prévisions de trésorerie</li>
          </ul>
        </div>
        <div class="cga-box">
          <h3 class="cga-h3">Assistance fiscale</h3>
          <ul class="cga-list">
            <li>Contrôle de cohérence des déclarations</li>
            <li>Application des avantages prévus par la loi</li>
            <li>Alerte sur les nouvelles obligations</li>
          </ul>
        </div>
        <div class="cga-box">
          <h3 class="cga-h3">Assistance comptable</h3>
          <ul class="cga-list">
            <li>Examen de conformité des états financiers</li>
            <li>Concordance entre comptabilité et fiscalité</li>
            <li>Formation du personnel comptable</li>
          </ul>
        </div>
        <div class="cga-box">
          <h3 class="cga-h3">Assistance sociale</h3>
          <ul class="cga-list">
            <li>Contrôle des déclarations CNPS et CMU</li>
            <li>Vérification des bulletins de paie</li>
            <li>Conformité au Code du travail</li>
          </ul>
        </div>
      </div>

      <div class="cga-grid cga-grid-2">
        <div class="cga-box cga-box-dark">
          <p class="cga-k">Après votre paiement</p>
          <h3 class="cga-h3">Votre prise en charge</h3>
          <ul class="cga-list">
            <li>Attribution de votre numéro d'adhérent, puis contrat d'adhésion et attestation à signer</li>
            <li>Ouverture de vos applications : Sell Flow, Compta Flow et RH Flow</li>
            <li>Création de votre dossier, suivi par un collaborateur du centre</li>
            <li>Suivi de vos échéances : déclarations, situation semestrielle au 31 août, dossier de gestion</li>
          </ul>
        </div>
        <div class="cga-box">
          <p class="cga-k">Le dossier de gestion</p>
          <h3 class="cga-h3">Vos livrables</h3>
          <ul class="cga-list">
            <li>Analyse d'exploitation : soldes intermédiaires de gestion, marges, charges</li>
            <li>Ratios de votre secteur d'activité</li>
            <li>Prévisionnel de trésorerie</li>
            <li>Tableau de bord du dirigeant : chiffre d'affaires, BFR, résultat, marge</li>
            <li>Attestation d'adhésion au centre</li>
          </ul>
        </div>
      </div>
    </section>

    {{-- ═══ Ce que le centre attend de l'adhérent ═══ --}}
    <section class="cga-sec" id="engagements" aria-labelledby="cga-eng">
      <span class="cga-pill">Notre relation avec vous</span>
      <h2 class="cga-h2" id="cga-eng">Ce que le centre <em>attend de vous</em></h2>
      <div class="cga-grid cga-grid-3">
        <div class="cga-box cga-box-yellow">
          <span class="cga-num" aria-hidden="true">1</span>
          <h3 class="cga-h3">Vos pièces avant le 5 du mois suivant</h3>
          <p class="cga-p">Les pièces du mois (achats, ventes, banque, paie) sont transmises au centre <strong>avant le 5 du mois suivant</strong>. Sans pièces, le centre vous relance dès le premier mois.</p>
        </div>
        <div class="cga-box">
          <span class="cga-num" aria-hidden="true">2</span>
          <h3 class="cga-h3">Des règlements à l'échéance</h3>
          <p class="cga-p">La cotisation CGA est facturée chaque mois. Le socle des applications est payé d'avance, par périodes de {{ $cga['mois_avance'] }} mois.</p>
        </div>
        <div class="cga-box">
          <span class="cga-num" aria-hidden="true">3</span>
          <h3 class="cga-h3">Une adhésion dans la durée</h3>
          <p class="cga-p">Signalez au centre tout changement (adresse, dirigeant, activité, régime). L'avantage fiscal suppose de rester adhérent : en cas de départ dans les trois ans, l'impôt économisé devient exigible.</p>
        </div>
      </div>
    </section>

    {{-- ═══ Les prix ═══ --}}
    <section class="cga-sec" id="prix" aria-labelledby="cga-prix">
      <span class="cga-pill">Les prix</span>
      <h2 class="cga-h2" id="cga-prix">Ce que vous <em>payez</em></h2>
      <p class="cga-lead">Les montants sont les mêmes pour tous les adhérents au même chiffre d'affaires. Le CGA est réservé aux entreprises dont le chiffre d'affaires ne dépasse pas {{ $F($cga['plafond_eligibilite_ca']) }} ; au-delà, votre entreprise relève des <a class="dk-link" href="{{ route('services.offres') }}">offres du cabinet</a>.</p>

      <div class="cga-grid cga-grid-2">
        <div>
          <div class="cga-table-wrap">
            <table class="cga-table">
              <caption>1. À l'entrée (montant du ticket)</caption>
              <thead><tr><th scope="col">Ligne</th><th scope="col" class="cga-amt">Montant</th></tr></thead>
              <tbody>
                <tr><td>Droit d'adhésion, une seule fois</td><td class="cga-amt">{{ $F($cga['droit_adhesion']) }}</td></tr>
                <tr><td>Socle des applications : {{ $F($cga['socle_mensuel']) }} par mois, {{ $cga['mois_avance'] }} mois d'avance</td><td class="cga-amt">{{ $F($exemple['socle_avance']) }}</td></tr>
                <tr class="cga-row-total"><td>Total à régler à l'entrée</td><td class="cga-amt">{{ $F($exemple['total_entree']) }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>
        <div>
          <div class="cga-table-wrap">
            <table class="cga-table">
              <caption>2. La cotisation CGA, selon votre chiffre d'affaires</caption>
              <thead><tr><th scope="col">Chiffre d'affaires annuel</th><th scope="col" class="cga-amt">Cotisation par an</th></tr></thead>
              <tbody>
                <tr><td>Jusqu'à {{ $F($cga['cotisation_seuil_ca']) }}</td><td class="cga-amt">{{ $F($cga['cotisation_forfait']) }}</td></tr>
                <tr><td>Au-delà de {{ $F($cga['cotisation_seuil_ca']) }}, jusqu'à {{ $F($cga['plafond_eligibilite_ca']) }}</td><td class="cga-amt">{{ $tauxCotisation }}&nbsp;% du chiffre d'affaires</td></tr>
              </tbody>
            </table>
          </div>
          <p class="cga-small" style="margin-top:10px">La cotisation annuelle est facturée chaque mois, par douzièmes.</p>
        </div>
      </div>

      <h3 class="cga-h3" style="margin-top:36px">3. Prestations en plus, pour information</h3>
      <p class="cga-p">Ces travaux ne sont pas compris dans la cotisation et ne figurent pas sur le ticket. Ils sont facturés seulement si vous en avez besoin.</p>
      <div class="cga-table-wrap">
        <table class="cga-table">
          <thead><tr><th scope="col">Prestation hors honoraires</th><th scope="col">Prix</th></tr></thead>
          <tbody>
            @foreach($frais as $libelle => $prix)
              <tr><td>{{ $libelle }}</td><td>{{ $prix }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>

    {{-- ═══ Simulateur ═══ --}}
    <section class="cga-sec" id="simulateur" aria-labelledby="cga-sim">
      <span class="cga-pill">Simulateur</span>
      <h2 class="cga-h2" id="cga-sim">Calculez votre <em>cotisation</em></h2>
      <div class="cga-sim" data-cga-sim>
        <div class="cga-box">
          <div class="cga-field">
            <label for="sim-ca">Chiffre d'affaires du dernier exercice ou prévisionnel (F CFA)</label>
            <input type="text" id="sim-ca" inputmode="numeric" autocomplete="off" class="cga-input-amt" placeholder="Exemple : 30 000 000" data-cga-montant data-cga-ca aria-describedby="sim-aide">
            <span class="cga-hint" id="sim-aide">Chiffres uniquement : les espaces s'ajoutent tout seuls.</span>
          </div>
          <p class="cga-small">Résultat indicatif, calculé avec les prix en vigueur. Les montants définitifs figurent sur votre ticket.</p>
        </div>
        <div class="cga-box cga-res" aria-live="polite">
          <div data-cga-vide>
            <p class="cga-k">Votre résultat</p>
            <p class="cga-p">Saisissez votre chiffre d'affaires pour voir le montant à l'entrée et votre cotisation.</p>
          </div>
          <div data-cga-ok hidden>
            <p class="cga-k">Votre résultat</p>
            <dl>
              <div><dt>Droit d'adhésion</dt><dd data-cga-out="droit_adhesion"></dd></div>
              <div><dt>Socle des applications, {{ $cga['mois_avance'] }} mois d'avance</dt><dd data-cga-out="socle_avance"></dd></div>
              <div class="cga-total"><dt>Total à l'entrée</dt><dd data-cga-out="total_entree"></dd></div>
              <div><dt>Cotisation CGA par an</dt><dd data-cga-out="cotisation_annuelle"></dd></div>
              <div><dt>Soit par mois</dt><dd data-cga-out="cotisation_mensuelle"></dd></div>
            </dl>
            <div class="cga-actions"><a class="dk-btn dk-btn-primary" href="{{ route('cga.inscription') }}">S'inscrire au CGA</a></div>
          </div>
          <div class="cga-stop" data-cga-stop hidden>
            <strong>Votre entreprise relève du cabinet d'expertise</strong>
            <p>Le CGA est réservé aux entreprises dont le chiffre d'affaires ne dépasse pas {{ $F($cga['plafond_eligibilite_ca']) }}. Le cabinet DC-KNOWING vous propose ses offres, de Basique à Personnalisation.</p>
            <a class="dk-btn dk-btn-accent" href="{{ route('services.offres') }}">Voir les offres du cabinet</a>
          </div>
        </div>
      </div>
    </section>

    {{-- ═══ Avantages fiscaux (CGI 2026) ═══ --}}
    <section class="cga-sec" id="avantages" aria-labelledby="cga-av">
      <span class="cga-pill">Avantages fiscaux</span>
      <h2 class="cga-h2" id="cga-av">Ce que prévoit <em>le Code général des impôts</em></h2>
      <div class="cga-fisc">
        <div class="cga-box">
          <p class="cga-big">TEE réduite de moitié</p>
          <p class="cga-p">La taxe d'État de l'entreprenant (TEE) est réduite de moitié pendant la durée de l'adhésion (article 80 du CGI).</p>
        </div>
        <div class="cga-box">
          <p class="cga-big">4&nbsp;% au lieu de 6&nbsp;%</p>
          <p class="cga-p">L'impôt des microentreprises est ramené de 6&nbsp;% à 4&nbsp;% du chiffre d'affaires pour les adhérents d'un CGA.</p>
        </div>
      </div>
      <div class="cga-note">
        <strong>Conditions.</strong> Adhérer au plus tard le 31 janvier, ou dans les 30 jours suivant la déclaration fiscale d'existence (DFE). En cas de départ du centre dans les trois ans, l'impôt économisé devient exigible.<br>
        <strong>L'avantage est accordé par l'État, le centre facture le travail.</strong>
      </div>
    </section>

    {{-- ═══ Parcours ═══ --}}
    <section class="cga-sec" id="parcours" aria-labelledby="cga-parcours">
      <span class="cga-pill">Le parcours</span>
      <h2 class="cga-h2" id="cga-parcours">De l'inscription à <em>l'intégration</em></h2>
      <ol class="cga-steps">
        <li><strong>Présentation</strong>Vous prenez connaissance du centre, des prix et de vos engagements.</li>
        <li><strong>Formulaire</strong>Cinq étapes, avec vos pièces. Votre brouillon est enregistré à chaque étape.</li>
        <li><strong>Ticket</strong>Référence, montants, total à régler et date limite, à l'écran et par e-mail.</li>
        <li><strong>Paiement</strong>Droit d'adhésion et socle d'avance, par virement ou au cabinet.</li>
        <li><strong>Contrat et attestation</strong>Établis après le paiement, puis signés.</li>
        <li><strong>Intégration</strong>Ouverture des applications, dossier et suivi par le centre.</li>
      </ol>
      <p class="cga-note"><strong>Aucun contrat ni attestation n'est remis avant le paiement.</strong></p>
    </section>

    {{-- ═══ S'inscrire ═══ --}}
    <section class="cga-sec" aria-labelledby="cga-go">
      <div class="cga-cta">
        <div>
          <h2 class="cga-h2" id="cga-go">Prêt à adhérer ?</h2>
          <p>Préparez votre RCCM, les statuts (pour une société), la pièce d'identité du signataire, votre DFE et, si vous l'avez, votre dernière liasse fiscale : fichiers PDF, JPG ou PNG de 5 Mo au plus.</p>
        </div>
        <a class="dk-btn dk-btn-accent dk-btn-lg" href="{{ route('cga.inscription') }}">S'inscrire au CGA</a>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
  <script>window.DCK_CGA = @json(['parametres' => $cga]);</script>
  <script src="{{ asset('js/cga-adhesion.js') }}?v={{ filemtime(public_path('js/cga-adhesion.js')) }}" defer></script>
@endpush
