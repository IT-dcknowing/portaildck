@extends('cga.layout')

{{-- Ticket d'adhésion au CGA (§3.1) : page consultable uniquement par lien signé, jamais indexée. --}}
@php
  use App\Models\AdhesionRequest;
  $d = $demande;
  $banque = $centre['banque'] ?? [];
  $enAttente = $ticket->statut === 'emis';
@endphp

@section('contenu')
  <div class="cga-wrap">
    <section class="cga-sec" style="padding-top:40px" aria-labelledby="cga-ticket">
      <div class="cga-ticket-head">
        <div>
          <span class="cga-pill">Ticket d'adhésion au CGA</span>
          <h1 class="cga-h1" id="cga-ticket" style="margin-bottom:4px">Votre <em>ticket</em></h1>
          <p class="cga-ref">{{ $ticket->reference }}</p>
          <p class="cga-small" style="margin:6px 0 0">Émis le {{ $emis->format('d/m/Y') }} pour {{ $d->raison_sociale }}</p>
        </div>
        <div style="text-align:right">
          <span class="cga-badge @unless($enAttente) cga-badge-off @endunless">{{ $ticket->libelleStatut() }}</span>
          <div class="cga-actions cga-noprint" style="justify-content:flex-end;margin-top:16px">
            <a class="dk-btn dk-btn-primary" href="{{ $lienPdf }}" target="_blank" rel="noopener">Télécharger le PDF</a>
            <button type="button" class="dk-btn dk-btn-ghost" onclick="window.print()">Imprimer</button>
          </div>
        </div>
      </div>

      @if($vientDEtreEmis)
        <div class="cga-alert" role="status" style="margin-top:24px">
          Votre demande est enregistrée. Ce ticket vous a été envoyé par e-mail à <strong>{{ $d->email }}</strong>, avec le PDF en pièce jointe. Conservez ce lien : il permet de revenir sur cette page.
        </div>
      @endif

      <div class="cga-grid cga-grid-2" style="margin-top:28px">
        <div class="cga-box cga-box-dark">
          <p class="cga-k">Total à régler</p>
          <p class="cga-ref" style="color:#FFD700;margin:0 0 8px">{{ $f($ticket->total) }}</p>
          <p class="cga-p" style="margin:0">Avant le <strong style="color:#FFF">{{ $limite->format('d/m/Y') }}</strong> (validité {{ $ticket->detail['parametres']['ticket_validite_jours'] ?? '' }} jours). Rappelez la référence <strong style="color:#FFF">{{ $ticket->reference }}</strong> avec votre paiement.</p>
        </div>
        <div class="cga-box">
          <p class="cga-k">Détail des montants</p>
          <div class="cga-table-wrap" style="margin-top:0">
            <table class="cga-table">
              <tbody>
                <tr><td>Droit d'adhésion, une seule fois</td><td class="cga-amt">{{ $f($ticket->droit_adhesion) }}</td></tr>
                <tr><td>Socle des applications : {{ $f($ticket->socle_mensuel) }} × {{ $ticket->mois_avance }} mois d'avance</td><td class="cga-amt">{{ $f($ticket->socle_avance) }}</td></tr>
                <tr class="cga-row-total"><td>Total à régler</td><td class="cga-amt">{{ $f($ticket->total) }}</td></tr>
              </tbody>
            </table>
          </div>
          <p class="cga-small" style="margin:12px 0 0">Ensuite, cotisation CGA de {{ $f($ticket->cotisation_annuelle) }} par an, soit {{ $f($ticket->cotisation_mensuelle) }} facturés chaque mois (non comprise dans ce ticket).</p>
        </div>
      </div>

      <h2 class="cga-h2" style="font-size:26px;margin-top:40px">Moyens de paiement</h2>
      <div class="cga-pay">
        <div class="cga-box">
          <span class="cga-soon">Bientôt disponible</span>
          <h3 class="cga-h3">En ligne</h3>
          <p class="cga-p" style="margin:0">Mobile Money et carte bancaire : le paiement en ligne sera ouvert prochainement. En attendant, utilisez le virement ou le paiement au cabinet.</p>
        </div>
        <div class="cga-box">
          <h3 class="cga-h3">Par virement</h3>
          @if(! empty($banque['rib']))
            <p class="cga-p" style="margin:0">
              @if(! empty($banque['titulaire']))Titulaire : <strong>{{ $banque['titulaire'] }}</strong><br>@endif
              @if(! empty($banque['banque']))Banque : <strong>{{ $banque['banque'] }}</strong><br>@endif
              RIB : <strong>{{ $banque['rib'] }}</strong><br>
              Libellé : <strong>{{ $ticket->reference }}</strong>
            </p>
          @else
            <p class="cga-p" style="margin:0">Demandez les coordonnées bancaires du centre au {{ $centre['telephones'][1] ?? $centre['telephones'][0] }} ou à {{ $centre['email'] }}, puis indiquez la référence <strong>{{ $ticket->reference }}</strong> dans le libellé du virement.</p>
          @endif
        </div>
        <div class="cga-box">
          <h3 class="cga-h3">Au cabinet</h3>
          <p class="cga-p" style="margin:0">{{ $centre['adresse'] }}. Présentez la référence <strong>{{ $ticket->reference }}</strong>.</p>
        </div>
      </div>

      <h2 class="cga-h2" style="font-size:26px;margin-top:40px">Récapitulatif de la demande</h2>
      <div class="cga-grid cga-grid-2" style="margin-top:16px">
        <div class="cga-recap">
          <dl>
            <dt>Raison sociale</dt><dd>{{ $d->raison_sociale }}@if($d->sigle) ({{ $d->sigle }})@endif</dd>
            <dt>Forme juridique</dt><dd>{{ AdhesionRequest::FORMES[$d->forme_juridique] ?? $d->forme_juridique }}</dd>
            <dt>Capital social</dt><dd>{{ $f((int) $d->capital) }}</dd>
            <dt>RCCM</dt><dd>{{ $d->rccm }}</dd>
            <dt>Compte contribuable</dt><dd>{{ $d->ncc }}</dd>
            <dt>Siège</dt><dd>{{ $d->adresseSiege() }}</dd>
            <dt>Contact</dt><dd>{{ $d->telephone }} · {{ $d->email }}</dd>
          </dl>
        </div>
        <div class="cga-recap">
          <dl>
            <dt>Chiffre d'affaires déclaré</dt><dd>{{ $f((int) $d->chiffre_affaires) }}</dd>
            <dt>Régime d'imposition</dt><dd>{{ AdhesionRequest::REGIMES[$d->regime] ?? $d->regime }}</dd>
            <dt>CDI de rattachement</dt><dd>{{ $d->cdi }}</dd>
            <dt>Signataire</dt><dd>{{ $d->signataire_nom }}, {{ $d->signataire_qualite }}</dd>
            <dt>Pièces reçues</dt>
            <dd>
              @foreach($pieces as $p)
                <a class="dk-link" href="{{ $p['lien'] }}" target="_blank" rel="noopener">{{ $p['libelle'] }}</a><br>
              @endforeach
            </dd>
          </dl>
        </div>
      </div>

      <h2 class="cga-h2" style="font-size:26px;margin-top:40px">Frais hors honoraires, pour information</h2>
      <p class="cga-p">Non compris dans le ticket ni dans la cotisation, facturés seulement si vous en avez besoin.</p>
      <div class="cga-table-wrap">
        <table class="cga-table">
          <tbody>
            @foreach($frais as $libelle => $prix)
              <tr><td>{{ $libelle }}</td><td>{{ $prix }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="cga-grid cga-grid-2" style="margin-top:40px">
        <div class="cga-box cga-box-yellow">
          <h2 class="cga-h3">Après votre paiement</h2>
          <ul class="cga-list">
            <li>Le centre vous attribue votre numéro d'adhérent.</li>
            <li>Votre contrat d'adhésion et votre attestation sont établis, puis signés.</li>
            <li>Vos applications sont ouvertes et votre dossier est suivi par le centre.</li>
          </ul>
          <p class="cga-small" style="margin:10px 0 0">Aucun contrat ni attestation n'est remis avant le paiement. Sans paiement à la date limite, le ticket expire ; le centre peut le réactiver sur demande.</p>
        </div>
        <div class="cga-box">
          <h2 class="cga-h3">{{ $centre['nom'] }}</h2>
          <p class="cga-p" style="margin:0">
            {{ $centre['societe'] }}, {{ $centre['agrement'] }}<br>
            {{ $centre['adresse'] }}<br>
            {{ implode(' · ', $centre['telephones']) }}<br>
            <a class="dk-link" href="mailto:{{ $centre['email'] }}">{{ $centre['email'] }}</a>
          </p>
        </div>
      </div>
    </section>
  </div>
@endsection

@if($vientDEtreEmis)
  @push('scripts')
    {{-- Mesure : ticket émis (aucune donnée personnelle). --}}
    <script>
      window.addEventListener('load', function () {
        if (typeof window.dckTrack === 'function') window.dckTrack('generate_lead', { form_name: 'adhesion_cga', offer_id: 'cga' });
      });
    </script>
  @endpush
@endif
