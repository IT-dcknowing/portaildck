<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $label }} — demande bien reçue</title>
</head>
<body style="margin:0;padding:0;background:#F4F4F0;font-family:'Plus Jakarta Sans','Segoe UI',Arial,sans-serif;color:#000000;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F4F0;padding:32px 12px;">
    <tr><td align="center">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFFFFF;border:1px solid #E0E0E0;border-radius:24px;overflow:hidden;">
        <tr><td style="height:3px;background:#FFD700;font-size:0;line-height:0;">&nbsp;</td></tr>
        <tr><td style="padding:32px 36px 8px;">
          <div style="display:inline-block;font-size:20px;font-weight:800;letter-spacing:1px;color:#000000;background:#FFD700;padding:2px 8px;border-radius:6px;">DC-KNOWING</div>
          <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#525252;margin-top:4px;">Cabinet agréé MBPE &amp; FDFP — Côte d'Ivoire</div>
        </td></tr>
        <tr><td style="padding:24px 36px 0;">
          <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#785C03;">{{ $label }}</div>
          <h1 style="margin:8px 0 16px;font-size:24px;line-height:1.3;font-weight:800;color:#000000;">Demande bien reçue</h1>
          <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#000000;">Bonjour{{ $name ? ' ' . $name : '' }},</p>
          <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#262626;">{{ $intro }}</p>
          <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#262626;">{{ $next }}</p>
        </td></tr>

        @if(!empty($summary))
        <tr><td style="padding:0 36px 24px;">
          <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#785C03;margin-bottom:8px;">Récapitulatif</div>
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FAFAF7;border:1px solid #E0E0E0;border-radius:12px;">
            @foreach($summary as $k => $v)
            <tr>
              <td style="padding:10px 14px;border-bottom:1px solid #E0E0E0;font-size:13px;color:#525252;width:42%;vertical-align:top;">{{ $k }}</td>
              <td style="padding:10px 14px;border-bottom:1px solid #E0E0E0;font-size:13px;color:#000000;font-weight:600;vertical-align:top;">{{ $v }}</td>
            </tr>
            @endforeach
          </table>
        </td></tr>
        @endif

        <tr><td style="padding:0 36px 32px;">
          <p style="margin:0;font-size:13px;line-height:1.6;color:#525252;">
            Une question ? Répondez simplement à cet e-mail ou contactez-nous au
            <strong style="color:#000000;">{{ $phone }}</strong> —
            <a href="mailto:{{ $email }}" style="color:#000000;font-weight:700;text-decoration:underline;text-decoration-color:#FFD700;">{{ $email }}</a>.
          </p>
        </td></tr>
        <tr><td style="padding:16px 36px;border-top:1px solid #E0E0E0;font-size:11px;color:#6B6B6B;">
          © {{ date('Y') }} DC-KNOWING — Abidjan, Côte d'Ivoire. Cet e-mail confirme la réception de votre demande envoyée depuis notre site.
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
