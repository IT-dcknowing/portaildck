{{-- PDF du ticket d'adhésion au CGA (dompdf, police DejaVu Sans pour les accents). --}}
@php
  use App\Models\AdhesionRequest;
  $d = $demande;
  $banque = $centre['banque'] ?? [];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Ticket {{ $ticket->reference }}</title>
  <style>
    @page { margin: 22px 30px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #000; line-height: 1.35; }
    .bandeau { height: 5px; background: #FFD700; margin-bottom: 14px; }
    .marque { display: inline-block; background: #FFD700; font-weight: bold; font-size: 15px; padding: 2px 7px; letter-spacing: 1px; }
    .k { font-size: 8.5px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; color: #785C03; margin: 10px 0 4px; }
    h1 { font-size: 19px; margin: 10px 0 2px; }
    .ref { font-size: 16px; font-weight: bold; letter-spacing: 1px; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 3px 6px; border-bottom: 1px solid #E0E0E0; vertical-align: top; text-align: left; }
    .amt { text-align: right; white-space: nowrap; font-weight: bold; }
    .total td { background: #FEF9E7; font-size: 12.5px; font-weight: bold; }
    .cadre { border: 1px solid #E0E0E0; padding: 8px 10px; }
    .noir { background: #000; color: #FFF; padding: 10px 12px; }
    .noir .gros { color: #FFD700; font-size: 18px; font-weight: bold; }
    .col { width: 50%; vertical-align: top; padding: 0 6px 0 0; border: 0; }
    .petit { font-size: 9px; color: #404040; }
  </style>
</head>
<body>
  <div class="bandeau"></div>
  <table><tr>
    <td class="col" style="border:0">
      <span class="marque">DC-KNOWING</span><br>
      <span class="petit">{{ $centre['nom'] }}, {{ $centre['agrement'] }}</span>
    </td>
    <td class="col" style="border:0;text-align:right">
      <span class="petit">Émis le {{ $emis->format('d/m/Y') }}</span><br>
      <span class="ref">{{ $ticket->reference }}</span>
    </td>
  </tr></table>

  <h1>Ticket d'adhésion au Centre de Gestion Agréé</h1>
  <p class="petit" style="margin:0">{{ $ticket->libelleStatut() }}</p>

  <div class="noir" style="margin-top:12px">
    Total à régler : <span class="gros">{{ $f($ticket->total) }}</span><br>
    Date limite : <strong>{{ $limite->format('d/m/Y') }}</strong>. Référence à rappeler avec le paiement : <strong>{{ $ticket->reference }}</strong>.
  </div>

  <div class="k">Détail des montants</div>
  <table>
    <tr><td>Droit d'adhésion, une seule fois</td><td class="amt">{{ $f($ticket->droit_adhesion) }}</td></tr>
    <tr><td>Socle des applications : {{ $f($ticket->socle_mensuel) }} × {{ $ticket->mois_avance }} mois d'avance</td><td class="amt">{{ $f($ticket->socle_avance) }}</td></tr>
    <tr class="total"><td>Total à régler</td><td class="amt">{{ $f($ticket->total) }}</td></tr>
  </table>
  <p class="petit">Ensuite : cotisation CGA de {{ $f($ticket->cotisation_annuelle) }} par an, soit {{ $f($ticket->cotisation_mensuelle) }} facturés chaque mois (non comprise dans ce ticket).</p>

  <div class="k">Entreprise</div>
  <table>
    <tr><td style="width:38%">Raison sociale</td><td>{{ $d->raison_sociale }}@if($d->sigle) ({{ $d->sigle }})@endif</td></tr>
    <tr><td>Forme juridique · capital</td><td>{{ AdhesionRequest::FORMES[$d->forme_juridique] ?? $d->forme_juridique }} · {{ $f((int) $d->capital) }}</td></tr>
    <tr><td>RCCM · compte contribuable</td><td>{{ $d->rccm }} · {{ $d->ncc }}</td></tr>
    <tr><td>Siège</td><td>{{ $d->adresseSiege() }}</td></tr>
    <tr><td>Chiffre d'affaires déclaré · régime</td><td>{{ $f((int) $d->chiffre_affaires) }} · {{ AdhesionRequest::REGIMES[$d->regime] ?? $d->regime }}</td></tr>
    <tr><td>Signataire</td><td>{{ $d->signataire_nom }}, {{ $d->signataire_qualite }}</td></tr>
    <tr><td>Contact</td><td>{{ $d->telephone }} · {{ $d->email }}</td></tr>
  </table>

  <div class="k">Moyens de paiement</div>
  <table>
    <tr><td style="width:24%"><strong>En ligne</strong></td><td>Bientôt disponible (Mobile Money et carte bancaire).</td></tr>
    <tr><td><strong>Virement</strong></td><td>
      @if(! empty($banque['rib']))
        @if(! empty($banque['titulaire'])){{ $banque['titulaire'] }}, @endif @if(! empty($banque['banque'])){{ $banque['banque'] }}, @endif RIB {{ $banque['rib'] }}. Libellé : {{ $ticket->reference }}.
      @else
        Coordonnées bancaires communiquées par le centre sur demande ({{ $centre['telephones'][1] ?? $centre['telephones'][0] }}, {{ $centre['email'] }}). Libellé : {{ $ticket->reference }}.
      @endif
    </td></tr>
    <tr><td><strong>Au cabinet</strong></td><td>{{ $centre['adresse'] }}, avec la référence {{ $ticket->reference }}.</td></tr>
  </table>

  <div class="k">Frais hors honoraires, pour information (non compris dans ce ticket)</div>
  <table>
    @foreach($frais as $libelle => $prix)
      <tr><td style="width:46%">{{ $libelle }}</td><td>{{ $prix }}</td></tr>
    @endforeach
  </table>

  <div class="k">Suite</div>
  <p style="margin:0">Après le paiement : numéro d'adhérent, contrat d'adhésion et attestation, puis ouverture des applications et suivi du dossier. Aucun contrat ni attestation n'est remis avant le paiement. Sans paiement à la date limite, le ticket expire ; le centre peut le réactiver sur demande.</p>

  <div class="k">Centre</div>
  <p class="petit" style="margin:0">{{ $centre['nom'] }} · {{ $centre['societe'] }}, {{ $centre['agrement'] }} · {{ $centre['adresse'] }} · {{ implode(' · ', $centre['telephones']) }} · {{ $centre['email'] }}</p>
</body>
</html>
