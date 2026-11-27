{{-- E-mail interne générique : $label (type de demande), $sections = [titre => [libellé => valeur]] --}}
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Nouvelle demande — {{ $label }}</title>
</head>
<body style="margin:0;padding:0;background:#0A0A0A;font-family:Montserrat,'Segoe UI',Arial,sans-serif;color:#FAF8F4;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#0A0A0A;padding:24px 12px;">
    <tr><td align="center">
      <table role="presentation" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%;background:#121211;border:1px solid #3A3010;">
        <tr><td style="height:3px;background:#FFD700;font-size:0;line-height:0;">&nbsp;</td></tr>
        <tr><td style="padding:24px 28px 8px;">
          <div style="font-size:18px;font-weight:800;letter-spacing:2px;color:#FFD700;">DC-KNOWING</div>
          <h1 style="margin:12px 0 4px;font-size:20px;font-weight:800;color:#FAF8F4;">Nouvelle demande : {{ $label }}</h1>
          <p style="margin:0 0 8px;font-size:13px;color:#8C8778;">Reçue le {{ now()->timezone('Africa/Abidjan')->format('d/m/Y à H:i') }} depuis le portail. Répondre à cet e-mail écrit directement au client.</p>
        </td></tr>
        @foreach($sections as $title => $rows)
          @if(!empty($rows))
          <tr><td style="padding:12px 28px;">
            <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#FFD700;margin-bottom:6px;">{{ $title }}</div>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#1C1C1A;border:1px solid #2A2A28;">
              @foreach($rows as $k => $v)
              <tr>
                <td style="padding:8px 12px;border-bottom:1px solid #2A2A28;font-size:13px;color:#8C8778;width:40%;vertical-align:top;">{{ $k }}</td>
                <td style="padding:8px 12px;border-bottom:1px solid #2A2A28;font-size:13px;color:#FAF8F4;font-weight:600;vertical-align:top;white-space:pre-line;">{{ $v }}</td>
              </tr>
              @endforeach
            </table>
          </td></tr>
          @endif
        @endforeach
        <tr><td style="padding:16px 28px 24px;font-size:11px;color:#5E5A50;">E-mail généré automatiquement par le portail DC-KNOWING.</td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
