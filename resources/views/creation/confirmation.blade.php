@extends('creation.layout')

{{-- Confirmation après la demande de création (spécification §1) : accessible juste après l'envoi (session). --}}
@section('contenu')
  <div class="cga-wrap" data-dck-lead-success="creation">
    <section class="cga-sec" style="padding-top:40px" aria-labelledby="crea-titre">
      <div class="cga-ticket-head">
        <div>
          <span class="cga-pill">Création d'entreprise · {{ $dossier->libelleForme() }}</span>
          <h1 class="cga-h1" id="crea-titre" style="margin-bottom:4px">Votre demande est <em>bien reçue</em></h1>
          <p class="cga-small" style="margin:8px 0 0">Référence de votre dossier</p>
          <p class="cga-ref">{{ $dossier->reference }}</p>
        </div>
        <div class="crea-head-actions">
          <a class="dk-btn dk-btn-primary" href="{{ $lienSuivi }}">Suivre mon dossier</a>
        </div>
      </div>

      <div class="cga-alert" role="status" style="margin-top:24px">
        Un e-mail vient de partir à <strong>{{ $dossier->client_email }}</strong> avec cette liste, les moyens de paiement et votre code d'accès à l'espace de suivi. Conservez la référence <strong>{{ $dossier->reference }}</strong>.
      </div>

      @include('creation.suivi._conseiller', ['contact' => $contact, 'titre' => $contact['est_conseiller'] ? 'Votre conseiller' : 'Votre contact au cabinet'])
    </section>

    <section class="cga-sec" aria-labelledby="crea-pieces">
      <p class="cga-k">Étape suivante</p>
      <h2 class="cga-h2" id="crea-pieces" style="font-size:28px">Les pièces à fournir</h2>
      <p class="cga-p">Liste établie pour une {{ mb_strtolower($dossier->libelleForme()) === 'autre forme / je ne sais pas' ? 'forme juridique à préciser avec votre conseiller' : $dossier->libelleForme() }}, d'après les listes officielles du CEPICI.</p>
      @include('creation._pieces', ['pieces' => $dossier->pieces, 'avecDepot' => false])

      <h3 class="cga-h3" style="margin-top:32px">Trois façons de remettre vos pièces</h3>
      <div class="cga-grid cga-grid-3" style="margin-top:12px">
        <div class="cga-box"><span class="cga-num">1</span><p class="cga-p" style="margin:0"><strong>En ligne</strong> : déposez les fichiers (PDF, JPG ou PNG, 10 Mo max) dans votre espace de suivi.</p></div>
        <div class="cga-box"><span class="cga-num">2</span><p class="cga-p" style="margin:0"><strong>Par e-mail</strong> : envoyez-les à <a href="mailto:{{ $contact['email'] }}?subject={{ rawurlencode('Pièces dossier '.$dossier->reference) }}">{{ $contact['email'] }}</a> en indiquant la référence {{ $dossier->reference }}.</p></div>
        <div class="cga-box"><span class="cga-num">3</span><p class="cga-p" style="margin:0"><strong>Au cabinet</strong> : apportez-les à {{ config('dck.cga.adresse') }}.</p></div>
      </div>
    </section>

    <section class="cga-sec" aria-labelledby="crea-paiement">
      <h2 class="cga-h2" id="crea-paiement" style="font-size:28px">Les moyens de paiement</h2>
      <p class="cga-p">Votre conseiller vous transmet le devis dans votre espace de suivi. Vous pourrez régler au cabinet, par Wave ou par Orange Money.</p>
      @include('creation._paiement-moyens', ['dossier' => $dossier])
    </section>

    <section class="cga-sec" aria-label="Suivre mon dossier">
      <div class="cga-cta">
        <div>
          <h2 class="cga-h2">Suivez votre dossier en ligne</h2>
          <p>Répondez aux 4 questions de votre conseiller, consultez votre devis, déposez vos pièces et votre preuve de paiement.</p>
        </div>
        <a class="dk-btn dk-btn-primary" href="{{ $lienSuivi }}">Suivre mon dossier</a>
      </div>
    </section>
  </div>
@endsection
