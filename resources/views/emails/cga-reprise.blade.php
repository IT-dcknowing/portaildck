{{-- Lien de reprise du brouillon d'adhésion au CGA. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reprendre votre demande d'adhésion au CGA</title>
</head>
<body style="margin:0;padding:0;background:#F4F4F0;font-family:'Montserrat','Segoe UI',Arial,sans-serif;color:#000000;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F4F0;padding:32px 12px;">
    <tr><td align="center">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFFFFF;border:1px solid #E0E0E0;">
        <tr><td style="height:3px;background:#FFD700;font-size:0;line-height:0;">&nbsp;</td></tr>
        <tr><td style="padding:28px 32px 8px;">
          <div style="display:inline-block;font-size:20px;font-weight:800;letter-spacing:1px;color:#000000;background:#FFD700;padding:2px 8px;">DC-KNOWING</div>
        </td></tr>
        <tr><td style="padding:20px 32px 28px;">
          <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#785C03;">Adhésion au CGA</div>
          <h1 style="margin:8px 0 16px;font-size:22px;line-height:1.3;font-weight:800;">Votre demande est enregistrée</h1>
          <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#262626;">Bonjour,</p>
          <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#262626;">Vous avez commencé la demande d'adhésion au Centre de Gestion Agréé pour <strong>{{ $demande->raison_sociale }}</strong>. Chaque étape est enregistrée : ce lien vous permet de la reprendre où vous l'avez laissée, pendant 30 jours.</p>
          <p style="margin:20px 0;"><a href="{{ $lien }}" style="display:inline-block;background:#000000;color:#FFFFFF;text-decoration:none;font-weight:700;font-size:14px;padding:12px 22px;border-radius:14px;">Reprendre ma demande</a></p>
          <p style="margin:0;font-size:13px;line-height:1.6;color:#525252;">Ce lien est personnel : ne le transférez pas. Une question ? Répondez à cet e-mail ou appelez le {{ $phone }}.</p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
