{{-- Ticket d'adhésion au CGA envoyé au demandeur (émission et relances), PDF joint. --}}
@php
  $relance = in_array($motif, ['relance_1', 'relance_2'], true);
  $d = $demande;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ticket {{ $ticket->reference }}</title>
</head>
<body style="margin:0;padding:0;background:#F4F4F0;font-family:'Montserrat','Segoe UI',Arial,sans-serif;color:#000000;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F4F0;padding:32px 12px;">
    <tr><td align="center">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFFFFF;border:1px solid #E0E0E0;">
        <tr><td style="height:3px;background:#FFD700;font-size:0;line-height:0;">&nbsp;</td></tr>
        <tr><td style="padding:28px 32px 8px;">
          <div style="display:inline-block;font-size:20px;font-weight:800;letter-spacing:1px;color:#000000;background:#FFD700;padding:2px 8px;">DC-KNOWING</div>
          <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#525252;margin-top:4px;">{{ $centre['nom'] }}</div>
        </td></tr>
        <tr><td style="padding:20px 32px 0;">
          <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#785C03;">Ticket {{ $ticket->reference }}</div>
          <h1 style="margin:8px 0 16px;font-size:22px;line-height:1.3;font-weight:800;">{{ $relance ? 'Votre ticket attend son paiement' : "Votre ticket d'adhésion au CGA" }}</h1>
          <p style="margin:0 0 12px;font-size:15px;line-height:1.6;">Bonjour{{ $d->signataire_nom ? ' ' . $d->signataire_nom : '' }},</p>
          @if($relance)
            <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#262626;">Le ticket d'adhésion de <strong>{{ $d->raison_sociale }}</strong> n'est pas encore réglé. Il reste valable jusqu'au <strong>{{ $limite->format('d/m/Y') }}</strong> ; passé cette date, il expire.</p>
          @else
            <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#262626;">Votre demande d'adhésion pour <strong>{{ $d->raison_sociale }}</strong> est enregistrée. Voici votre ticket : le PDF est joint à cet e-mail.</p>
          @endif
        </td></tr>
        <tr><td style="padding:8px 32px 16px;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FAFAF7;border:1px solid #E0E0E0;">
            <tr><td style="padding:10px 14px;border-bottom:1px solid #E0E0E0;font-size:13px;color:#525252;">Droit d'adhésion</td><td align="right" style="padding:10px 14px;border-bottom:1px solid #E0E0E0;font-size:13px;font-weight:700;">{{ $f($ticket->droit_adhesion) }}</td></tr>
            <tr><td style="padding:10px 14px;border-bottom:1px solid #E0E0E0;font-size:13px;color:#525252;">Socle des applications, {{ $ticket->mois_avance }} mois d'avance</td><td align="right" style="padding:10px 14px;border-bottom:1px solid #E0E0E0;font-size:13px;font-weight:700;">{{ $f($ticket->socle_avance) }}</td></tr>
            <tr><td style="padding:12px 14px;font-size:15px;font-weight:800;background:#FEF9E7;">Total à régler avant le {{ $limite->format('d/m/Y') }}</td><td align="right" style="padding:12px 14px;font-size:15px;font-weight:800;background:#FEF9E7;">{{ $f($ticket->total) }}</td></tr>
          </table>
          <p style="margin:12px 0 0;font-size:13px;line-height:1.6;color:#525252;">Paiement par virement ou au cabinet ({{ $centre['adresse'] }}), en rappelant la référence <strong style="color:#000;">{{ $ticket->reference }}</strong>. Le paiement en ligne sera bientôt disponible.</p>
        </td></tr>
        <tr><td style="padding:0 32px 24px;">
          <a href="{{ $lien }}" style="display:inline-block;background:#000000;color:#FFFFFF;text-decoration:none;font-weight:700;font-size:14px;padding:12px 22px;border-radius:14px;">Voir mon ticket en ligne</a>
          <p style="margin:16px 0 0;font-size:13px;line-height:1.6;color:#525252;">Aucun contrat ni attestation n'est remis avant le paiement. Une question ? Répondez à cet e-mail ou appelez le {{ implode(' ou le ', $centre['telephones']) }}.</p>
        </td></tr>
        <tr><td style="padding:16px 32px;border-top:1px solid #E0E0E0;font-size:11px;color:#6B6B6B;">
          {{ $centre['societe'] }}, {{ $centre['agrement'] }}, {{ $centre['adresse'] }}. Ce lien est personnel : ne le transférez pas.
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
