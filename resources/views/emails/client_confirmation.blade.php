<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $label }} — demande bien reçue</title>
</head>
<body style="margin:0;padding:0;background:#0A0A0A;font-family:Montserrat,'Segoe UI',Arial,sans-serif;color:#FAF8F4;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#0A0A0A;padding:32px 12px;">
    <tr><td align="center">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#121211;border:1px solid #3A3010;">
        <tr><td style="height:3px;background:#FFD700;background-image:linear-gradient(90deg,#B8860B,#FFD700 60%,#C9970C);font-size:0;line-height:0;">&nbsp;</td></tr>
        <tr><td style="padding:32px 36px 8px;">
          <div style="font-size:20px;font-weight:800;letter-spacing:2px;color:#FFD700;">DC-KNOWING</div>
          <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#8C8778;margin-top:4px;">Cabinet agréé MBPE &amp; FDFP — Côte d'Ivoire</div>
        </td></tr>
        <tr><td style="padding:24px 36px 0;">
          <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#FFD700;">{{ $label }}</div>
          <h1 style="margin:8px 0 16px;font-size:24px;line-height:1.3;font-weight:800;color:#FAF8F4;">Demande bien reçue</h1>
          <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#FAF8F4;">Bonjour{{ $name ? ' ' . $name : '' }},</p>
          <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#D9D5CB;">{{ $intro }}</p>
          <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#D9D5CB;">{{ $next }}</p>
        </td></tr>

        @if(!empty($summary))
        <tr><td style="padding:0 36px 24px;">
          <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#FFD700;margin-bottom:8px;">Récapitulatif</div>
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#1C1C1A;border:1px solid #2A2A28;">
            @foreach($summary as $k => $v)
            <tr>
              <td style="padding:10px 14px;border-bottom:1px solid #2A2A28;font-size:13px;color:#8C8778;width:42%;vertical-align:top;">{{ $k }}</td>
              <td style="padding:10px 14px;border-bottom:1px solid #2A2A28;font-size:13px;color:#FAF8F4;font-weight:600;vertical-align:top;">{{ $v }}</td>
            </tr>
            @endforeach
          </table>
        </td></tr>
        @endif

        <tr><td style="padding:0 36px 32px;">
          <p style="margin:0;font-size:13px;line-height:1.6;color:#8C8778;">
            Une question ? Répondez simplement à cet e-mail ou contactez-nous au
            <span style="color:#FFD700;">{{ $phone }}</span> —
            <a href="mailto:{{ $email }}" style="color:#FFD700;text-decoration:none;">{{ $email }}</a>.
          </p>
        </td></tr>
        <tr><td style="padding:16px 36px;border-top:1px solid #2A2A28;font-size:11px;color:#5E5A50;">
          © {{ date('Y') }} DC-KNOWING — Abidjan, Côte d'Ivoire. Cet e-mail confirme la réception de votre demande envoyée depuis notre site.
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
