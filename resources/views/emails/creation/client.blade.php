{{-- E-mail au prospect d'une demande de formalisation (App\Mail\DossierCreationMail). Aucun prix, aucun devis. --}}
@php
  $wa = $conseiller?->whatsapp ? preg_replace('/\D/', '', $conseiller->whatsapp) : null;
  $lettres = range('A', 'Z');
  $sousTitre = 'font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#785C03;margin:0 0 8px;';
  $para = 'margin:0 0 12px;font-size:15px;line-height:1.6;color:#262626;';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>{{ $confirmation ? 'Demande de formalisation reçue' : 'Éléments complémentaires' }}</title></head>
<body style="margin:0;padding:0;background:#F4F4F0;font-family:Montserrat,'Segoe UI',Arial,sans-serif;color:#000;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F4F0;padding:32px 12px;"><tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFF;border:1px solid #E0E0E0;">
  <tr><td style="height:3px;background:#FFD700;font-size:0;line-height:0;">&nbsp;</td></tr>
  <tr><td style="padding:28px 32px 8px;">
    <div style="display:inline-block;font-size:20px;font-weight:800;letter-spacing:1px;color:#000;background:#FFD700;padding:2px 8px;">DC-KNOWING</div>
  </td></tr>
  <tr><td style="padding:18px 32px 0;">
    <div style="{{ $sousTitre }}">Assistance à la formalisation · {{ $dossier->reference }}</div>
    <h1 style="margin:8px 0 16px;font-size:24px;line-height:1.3;font-weight:800;">{{ $confirmation ? 'Votre demande est bien reçue' : 'Quelques éléments à compléter' }}</h1>
    <p style="{{ $para }}">Bonjour {{ $dossier->client_nom }},</p>
    @if($confirmation)
      <p style="{{ $para }}">Nous vous remercions d'avoir sollicité DC-KNOWING pour vous accompagner dans votre projet de création d'entreprise.</p>
      <p style="{{ $para }}">Nous vous confirmons la bonne réception de votre demande d'assistance à la formalisation. Votre dossier porte la référence <strong>{{ $dossier->reference }}</strong>.</p>
      <p style="{{ $para }}">Afin de mieux comprendre votre projet et de préparer une proposition adaptée à vos besoins, nous vous invitons à prendre connaissance des informations et des pièces à fournir ci-dessous.</p>
    @else
      <p style="{{ $para }}">Pour avancer sur votre dossier <strong>{{ $dossier->reference }}</strong>, nous avons besoin des éléments suivants.</p>
      @if($messageCabinet)
        <div style="margin:0 0 12px;padding:12px 14px;border-left:3px solid #FFD700;background:#FAFAF7;font-size:15px;line-height:1.6;color:#262626;">{!! nl2br(e($messageCabinet)) !!}</div>
      @endif
    @endif
  </td></tr>

  @if($recapitulatif)
  <tr><td style="padding:8px 32px 16px;">
    <div style="{{ $sousTitre }}">Ce que vous nous avez déjà indiqué</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #E0E0E0;">
      @foreach($recapitulatif as $libelle => $valeur)
        <tr>
          <td style="padding:8px 12px;border-bottom:1px solid #E0E0E0;font-size:13px;color:#525252;width:38%;vertical-align:top;">{{ $libelle }}</td>
          <td style="padding:8px 12px;border-bottom:1px solid #E0E0E0;font-size:14px;color:#000;vertical-align:top;">{{ $valeur }}</td>
        </tr>
      @endforeach
    </table>
    <p style="margin:8px 0 0;font-size:13px;line-height:1.5;color:#525252;">Inutile de nous renvoyer ces informations ; signalez-nous seulement une correction s'il y en a une.</p>
  </td></tr>
  @endif

  @if($pieces)
  <tr><td style="padding:8px 32px 16px;">
    <div style="{{ $sousTitre }}">Documents à fournir @if($dossier->forme !== 'autre')({{ $dossier->libelleForme() }})@endif</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FAFAF7;border:1px solid #E0E0E0;">
      @foreach($pieces as $piece)
        <tr><td style="padding:9px 12px;border-bottom:1px solid #E0E0E0;font-size:14px;line-height:1.5;">
          {{ $piece['libelle'] }}@if(!empty($piece['si'])) <span style="color:#525252;">({{ $piece['si'] }})</span>@endif
        </td></tr>
      @endforeach
    </table>
    <p style="margin:8px 0 0;font-size:13px;line-height:1.5;color:#525252;">Les actes (statuts, déclarations, formulaires officiels) sont préparés par le cabinet : vous n'avez pas à les fournir.@if($dossier->forme === 'autre') La liste sera précisée dès que la forme juridique sera arrêtée avec vous.@endif</p>
    <p style="margin:8px 0 0;font-size:14px;line-height:1.6;color:#000;"><strong>Dans votre réponse, indiquez pour chaque document : « joint », « plus tard » ou « je ne l'ai pas ».</strong></p>
  </td></tr>
  @endif

  @if($piecesDemandees)
  <tr><td style="padding:8px 32px 16px;">
    <div style="{{ $sousTitre }}">Éléments manquants</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FAFAF7;border:1px solid #E0E0E0;">
      @foreach($piecesDemandees as $libelle)
        <tr><td style="padding:9px 12px;border-bottom:1px solid #E0E0E0;font-size:14px;line-height:1.5;">{{ $libelle }}</td></tr>
      @endforeach
    </table>
  </td></tr>
  @endif

  @if($questions)
  <tr><td style="padding:8px 32px 16px;">
    <div style="{{ $sousTitre }}">Informations complémentaires</div>
    <p style="margin:0 0 10px;font-size:14px;line-height:1.6;color:#262626;">Merci de répondre aux questions suivantes dans votre réponse :</p>
    @foreach($questions as $i => $groupe)
      <p style="margin:10px 0 4px;font-size:14px;font-weight:700;">{{ $lettres[$i] }}. {{ $groupe['titre'] }}</p>
      <ul style="margin:0 0 6px;padding-left:20px;font-size:14px;line-height:1.6;color:#262626;">
        @foreach($groupe['questions'] as $q)<li>{{ $q }}</li>@endforeach
      </ul>
    @endforeach
  </td></tr>
  @endif

  @if($confirmation && ($pieces || $questions))
  <tr><td style="padding:8px 32px 16px;">
    <div style="{{ $sousTitre }}">Modèle de réponse à compléter</div>
    <p style="margin:0 0 8px;font-size:13px;line-height:1.5;color:#525252;">Copiez ce modèle dans votre réponse et complétez chaque ligne.</p>
    <div style="background:#FAFAF7;border:1px dashed #B0B0B0;padding:12px 14px;font-family:Consolas,'Courier New',monospace;font-size:13px;line-height:1.7;color:#000;">
      @if($pieces)
        <strong>Documents</strong><br>
        @foreach($pieces as $piece){{ $piece['libelle'] }} : joint / plus tard / je ne l'ai pas<br>@endforeach
        <br>
      @endif
      @foreach($questions as $i => $groupe)
        <strong>{{ $lettres[$i] }}. {{ $groupe['titre'] }}</strong><br>
        @foreach($groupe['questions'] as $q){{ $q }}<br>Réponse :<br>@endforeach
        <br>
      @endforeach
    </div>
    <p style="margin:8px 0 0;font-size:14px;line-height:1.6;color:#000;"><strong>Merci de nous répondre même si vous n'avez pas encore tous les documents</strong> : nous avançons avec ce que vous avez.</p>
  </td></tr>
  @endif

  <tr><td style="padding:8px 32px 20px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#000;"><tr><td style="padding:16px 18px;color:#FFF;font-size:14px;line-height:1.6;">
      <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#FFD700;margin-bottom:6px;">Comment nous répondre</div>
      Répondez directement à cet e-mail (il arrivera à <strong style="color:#FFD700;">{{ $adresseReception }}</strong>), en gardant la référence <strong style="color:#FFD700;">{{ $dossier->reference }}</strong> dans l'objet.<br>
      Joignez vos documents à votre réponse ({{ implode(', ', array_map('strtoupper', array_unique(array_map(fn ($e) => $e === 'jpeg' ? 'jpg' : $e, $extensions)))) }} ; {{ $tailleMaxMo }} Mo maximum par fichier). Vous pouvez répondre en plusieurs fois : tout est rattaché à votre dossier.
    </td></tr></table>
  </td></tr>

  <tr><td style="padding:0 32px 28px;font-size:13px;line-height:1.6;color:#525252;">
    @if($confirmation)
      <p style="margin:0 0 10px;">Dès réception de vos éléments, un conseiller étudie votre dossier et revient vers vous avec une proposition adaptée.</p>
    @endif
    @if($conseiller)
      Votre conseiller : <strong style="color:#000;">{{ $conseiller->name }}</strong>@if($wa) · WhatsApp : <a href="https://wa.me/{{ $wa }}" style="color:#000;">{{ $conseiller->whatsapp }}</a>@endif<br>
    @endif
    DC-KNOWING · {{ config('dck.contact_phone') }} · {{ config('dck.contact_email') }}
  </td></tr>
</table>
</td></tr></table>
</body>
</html>
