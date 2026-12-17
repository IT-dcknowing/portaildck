{{-- Message au client du parcours « Création d'entreprise » (App\Mail\DossierCreationMail). --}}
@php
  $conseiller = $dossier->conseiller;
  $wa = $conseiller?->whatsapp ? preg_replace('/\D/', '', $conseiller->whatsapp) : null;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>{{ $titre }}</title></head>
<body style="margin:0;padding:0;background:#F4F4F0;font-family:Montserrat,'Segoe UI',Arial,sans-serif;color:#000;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F4F0;padding:32px 12px;"><tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFF;border:1px solid #E0E0E0;">
  <tr><td style="height:3px;background:#FFD700;font-size:0;line-height:0;">&nbsp;</td></tr>
  <tr><td style="padding:28px 32px 8px;">
    <div style="display:inline-block;font-size:20px;font-weight:800;letter-spacing:1px;color:#000;background:#FFD700;padding:2px 8px;">DC-KNOWING</div>
  </td></tr>
  <tr><td style="padding:18px 32px 0;">
    <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#785C03;">Création d'entreprise · {{ $dossier->reference }}</div>
    <h1 style="margin:8px 0 16px;font-size:24px;line-height:1.3;font-weight:800;">{{ $titre }}</h1>
    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;">Bonjour {{ $dossier->client_nom }},</p>
    @foreach($paragraphes as $p)
      <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#262626;">{{ $p }}</p>
    @endforeach
  </td></tr>

  @if($code)
  <tr><td style="padding:8px 32px 16px;">
    <div style="font-size:13px;color:#525252;margin-bottom:6px;">Votre code d'accès au suivi (avec la référence {{ $dossier->reference }}) :</div>
    <div style="display:inline-block;font-size:28px;font-weight:800;letter-spacing:6px;background:#000;color:#FFD700;padding:8px 16px;">{{ $code }}</div>
  </td></tr>
  @endif

  @if($avecPieces && $dossier->pieces->isNotEmpty())
  <tr><td style="padding:8px 32px 16px;">
    <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#785C03;margin-bottom:8px;">Pièces à fournir ({{ $dossier->libelleForme() }})</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FAFAF7;border:1px solid #E0E0E0;">
      @foreach($dossier->pieces as $piece)
        @continue($piece->statut === 'validee' || $piece->statut === 'non_concernee')
        <tr><td style="padding:9px 12px;border-bottom:1px solid #E0E0E0;font-size:13px;line-height:1.5;">
          {{ $piece->libelle }}@if($piece->condition) <span style="color:#525252;">({{ $piece->condition }})</span>@endif
          @if($piece->par === 'cabinet')<br><span style="color:#785C03;font-weight:700;">Préparée par le cabinet : vous la signez seulement.</span>@endif
        </td></tr>
      @endforeach
    </table>
    <p style="margin:10px 0 0;font-size:13px;line-height:1.6;color:#525252;">Pour remettre vos pièces : déposez-les dans votre espace de suivi, envoyez-les à {{ config('dck.contact_email') }} en indiquant {{ $dossier->reference }}, ou apportez-les au cabinet.</p>
  </td></tr>
  @endif

  @if($avecPaiement)
  <tr><td style="padding:8px 32px 16px;">
    <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#785C03;margin-bottom:8px;">Moyens de paiement</div>
    @if($dossier->devis_montant)
      <p style="margin:0 0 8px;font-size:14px;">Montant du devis : <strong>{{ number_format($dossier->devis_montant, 0, ',', ' ') }} F CFA</strong>@if($dossier->acompte_montant) · acompte pour démarrer : <strong>{{ number_format($dossier->acompte_montant, 0, ',', ' ') }} F CFA</strong>@endif</p>
    @endif
    <ul style="margin:0;padding-left:18px;font-size:14px;line-height:1.7;">
      <li><strong>Au cabinet</strong> : {{ config('dck.cga.adresse', 'Cocody Riviera 2, Abidjan') }}.</li>
      @foreach(['wave', 'orange_money'] as $m)
        <li><strong>{{ $moyens[$m]['libelle'] }}</strong> :
          @if(!empty($moyens[$m]['numero'])) {{ $moyens[$m]['numero'] }} ({{ $moyens[$m]['titulaire'] }}), en indiquant <strong>{{ $dossier->reference }}</strong> dans le motif.
          @else numéro communiqué par votre conseiller. @endif
        </li>
      @endforeach
    </ul>
    <p style="margin:8px 0 0;font-size:13px;color:#525252;">Après un paiement Wave ou Orange Money, déposez la capture ou le reçu dans votre espace de suivi. Aucune démarche ne commence avant la validation du paiement.</p>
  </td></tr>
  @endif

  <tr><td style="padding:8px 32px 20px;">
    <a href="{{ $lien }}" style="display:inline-block;background:#FFD700;color:#000;font-weight:800;font-size:15px;text-decoration:none;padding:12px 20px;">Suivre mon dossier</a>
  </td></tr>

  <tr><td style="padding:0 32px 28px;font-size:13px;line-height:1.6;color:#525252;">
    @if($conseiller)
      Votre conseiller : <strong style="color:#000;">{{ $conseiller->name }}</strong>@if($wa) · WhatsApp : <a href="https://wa.me/{{ $wa }}" style="color:#000;">{{ $conseiller->whatsapp }}</a>@endif<br>
    @endif
    DC-KNOWING · {{ config('dck.contact_phone') }} · {{ config('dck.contact_email') }}
  </td></tr>
</table>
</td></tr></table>
</body>
</html>
